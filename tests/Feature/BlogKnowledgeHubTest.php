<?php

namespace Tests\Feature;

use App\Models\BlogCategory;
use App\Models\BlogPost;

/**
 * Blog Knowledge Hub (Moin's brief, 12 Dec 2026): hero + search,
 * real categories only, honest featured/popular rules, reading
 * time, related articles, sample marking. Plus the About page
 * premium redesign honesty checks.
 */
class BlogKnowledgeHubTest extends AlochokTestCase
{
    private function makePost(array $overrides = []): BlogPost
    {
        return BlogPost::create(array_merge([
            'author_id' => $this->admin()->id,
            'title' => 'পরীক্ষার লেখা',
            'slug' => 'post-'.uniqid(),
            'excerpt' => 'সংক্ষিপ্ত বিবরণ।',
            'body' => "প্রথম অনুচ্ছেদ।\n\nদ্বিতীয় অনুচ্ছেদ।",
            'status' => 'published',
            'published_at' => now()->subDay(),
            'is_sample' => false,
        ], $overrides));
    }

    private function blogGrid(string $html): string
    {
        $start = strpos($html, 'data-blog-grid');
        $this->assertNotFalse($start, 'blog grid should render');

        // Grid + pagination only; the mobile collapsible sidebar
        // that follows inside the section is site-wide navigation.
        $end = strpos($html, 'space-y-4 lg:hidden', $start);

        return substr($html, $start, ($end === false ? strlen($html) : $end) - $start);
    }

    public function test_blog_search_by_title_and_keyword(): void
    {
        $this->makePost(['title' => 'মাহফিল আয়োজনের গাইড', 'body' => 'মাহফিলের প্রস্তুতি নিয়ে লেখা।']);
        $this->makePost(['title' => 'অন্য বিষয়ের লেখা', 'body' => 'সম্পূর্ণ আলাদা বিষয়।']);

        // The sidebar's recent list is site-wide; the grid itself
        // must contain only matching articles.
        $grid = $this->blogGrid($this->get(route('blog.index', ['q' => 'মাহফিল']))->assertOk()->getContent());
        $this->assertStringContainsString('মাহফিল আয়োজনের গাইড', $grid);
        $this->assertStringNotContainsString('অন্য বিষয়ের লেখা', $grid);

        $this->get(route('blog.index', ['q' => 'নেইএমনশব্দ']))
            ->assertOk()
            ->assertSee('কোনো লেখা পাওয়া যায়নি');
    }

    public function test_category_filter_and_nav_shows_only_categories_with_posts(): void
    {
        $guide = BlogCategory::create(['name' => 'গাইড', 'slug' => 'guide']);
        BlogCategory::create(['name' => 'টিপস', 'slug' => 'tips']); // empty — must not appear
        $qa = BlogCategory::create(['name' => 'প্রশ্নোত্তর', 'slug' => 'prosno-uttor']);

        $this->makePost(['title' => 'গাইডের লেখা', 'category_id' => $guide->id]);
        $this->makePost(['title' => 'প্রশ্নোত্তরের লেখা', 'category_id' => $qa->id]);

        $html = $this->get(route('blog.index'))->assertOk()->getContent();
        $this->assertStringContainsString('গাইড', $html);
        $this->assertStringNotContainsString('টিপস', $html);

        $response = $this->get(route('blog.index', ['category' => 'guide']))->assertOk();
        $grid = $this->blogGrid($response->getContent());
        $this->assertStringContainsString('গাইডের লেখা', $grid);
        $this->assertStringNotContainsString('প্রশ্নোত্তরের লেখা', $grid);
        $response->assertSee('blog-cat-link-active', false);
    }

    public function test_featured_is_latest_real_post_and_hidden_with_samples_only(): void
    {
        // Samples only: no featured section, no fake popularity.
        $this->makePost(['title' => 'নমুনা গাইড', 'is_sample' => true, 'views_count' => 500]);

        $this->get(route('blog.index'))
            ->assertOk()
            ->assertSee('নমুনা লেখা')
            ->assertDontSee('সর্বশেষ লেখা')
            ->assertDontSee('জনপ্রিয় লেখা');

        // A real post becomes the honestly-labelled latest article.
        $this->makePost(['title' => 'আসল নতুন লেখা', 'published_at' => now()]);

        $this->get(route('blog.index'))
            ->assertOk()
            ->assertSee('সর্বশেষ লেখা')
            ->assertSee('আসল নতুন লেখা');
    }

    public function test_popular_uses_real_views_on_real_posts_only(): void
    {
        $this->makePost(['title' => 'বেশি পড়া লেখা', 'views_count' => 120]);
        $this->makePost(['title' => 'কম পড়া লেখা', 'views_count' => 5]);
        $this->makePost(['title' => 'নমুনা বেশি ভিউ', 'is_sample' => true, 'views_count' => 9999]);

        $html = $this->get(route('blog.index'))->assertOk()->getContent();
        $this->assertStringContainsString('জনপ্রিয় লেখা', $html);
        // Popular order: real views descending; the sample never ranks.
        $popularSection = substr($html, strpos($html, 'জনপ্রিয় লেখা'));
        $this->assertLessThan(
            strpos($popularSection, 'কম পড়া লেখা'),
            strpos($popularSection, 'বেশি পড়া লেখা')
        );
    }

    public function test_reading_time_and_sample_marking_on_cards_and_article(): void
    {
        $longBody = implode(' ', array_fill(0, 400, 'শব্দ'));
        $post = $this->makePost(['title' => 'লম্বা লেখা', 'body' => $longBody, 'is_sample' => true]);

        // 400 words at ~180 wpm = 3 minutes, in Bengali numerals.
        $this->assertSame(3, $post->readingMinutes());
        $this->assertSame('৩ মিনিটে পড়ুন', $post->readingTimeLabel());

        $this->get(route('blog.index'))
            ->assertOk()
            ->assertSee('৩ মিনিটে পড়ুন')
            ->assertSee('নমুনা লেখা');

        $this->get(route('blog.show', $post->slug))
            ->assertOk()
            ->assertSee('নমুনা লেখা')
            ->assertSee('৩ মিনিটে পড়ুন')
            ->assertSee('data-copy-link', false)
            ->assertSee('facebook.com/sharer', false)
            ->assertSee('wa.me', false);
    }

    public function test_article_toc_from_real_headings_and_related_articles(): void
    {
        $category = BlogCategory::create(['name' => 'গাইড', 'slug' => 'guide']);
        $post = $this->makePost([
            'title' => 'ধাপে ধাপে গাইড',
            'category_id' => $category->id,
            'body' => "ভূমিকা অনুচ্ছেদ এখানে লেখা হলো বিস্তারিতভাবে।\n\nপ্রথম ধাপ\n\nপ্রথম ধাপের বিস্তারিত বর্ণনা এখানে।\n\nদ্বিতীয় ধাপ\n\nদ্বিতীয় ধাপের বিস্তারিত বর্ণনা এখানে।",
        ]);
        $this->makePost(['title' => 'সম্পর্কিত লেখা এক', 'category_id' => $category->id]);
        $this->makePost(['title' => 'অন্য বিভাগের লেখা']);

        $this->get(route('blog.show', $post->slug))
            ->assertOk()
            ->assertSee('এই লেখায় যা আছে')
            ->assertSee('id="section-1"', false)
            ->assertSee('id="section-2"', false)
            ->assertSee('সম্পর্কিত লেখা')
            ->assertSee('সম্পর্কিত লেখা এক')
            ->assertDontSee('অন্য বিভাগের লেখা');
    }

    public function test_search_category_and_pagination_work_together(): void
    {
        $category = BlogCategory::create(['name' => 'গাইড', 'slug' => 'guide']);
        foreach (range(1, 11) as $i) {
            $this->makePost([
                'title' => "বুকিং গাইড {$i}",
                'category_id' => $category->id,
                'published_at' => now()->subDays($i),
            ]);
        }

        $this->get(route('blog.index', ['category' => 'guide', 'q' => 'বুকিং']))
            ->assertOk()
            ->assertSee('বুকিং গাইড 1')
            ->assertSee('page=2', false);

        $this->get(route('blog.index', ['category' => 'guide', 'q' => 'বুকিং', 'page' => 2]))
            ->assertOk()
            ->assertSee('বুকিং গাইড 11');
    }

    public function test_about_page_renders_honest_premium_content(): void
    {
        $this->get(route('about'))
            ->assertOk()
            ->assertSee('আমাদের সম্পর্কে')
            ->assertSee('ভুয়া পেজের ভিড়ে')
            ->assertSee('যাচাই আগে, তালিকা পরে')
            ->assertSee('২০–৩০ জন ইসলামিক বক্তা')
            ->assertSee('MoinWeb')
            ->assertSee(route('how_verification_works'), false)
            ->assertSee(route('speakers.index'), false)
            // No invented team, testimonials or statistics.
            ->assertDontSee('আমাদের টিম')
            ->assertDontSee('সন্তুষ্ট গ্রাহক');
    }
}
