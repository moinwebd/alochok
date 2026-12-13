<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Support\HtmlSanitizer;
use Illuminate\Support\Facades\Schema;

class BlogEditorAndEnglishRemovalTest extends AlochokTestCase
{
    public function test_english_columns_are_dropped(): void
    {
        foreach ([
            'divisions' => ['name_en'],
            'districts' => ['name_en'],
            'speakers' => ['name_en', 'designation_en', 'bio_en'],
            'blog_categories' => ['name_en'],
            'blog_posts' => ['title_en', 'excerpt_en', 'body_en'],
            'premium_plans' => ['name_en'],
            'prospects' => ['name_en'],
        ] as $table => $columns) {
            foreach ($columns as $column) {
                $this->assertFalse(Schema::hasColumn($table, $column), "{$table}.{$column} should be dropped");
            }
        }
        $this->assertDirectoryDoesNotExist(lang_path('en'));
    }

    public function test_dashboard_forms_have_no_english_fields(): void
    {
        $admin = $this->admin();
        $speaker = $this->publishedSpeaker();

        $this->actingAs($admin)->get(route('admin.blog.create'))
            ->assertOk()
            ->assertDontSee('title_en')->assertDontSee('body_en')
            ->assertDontSee('(English)')
            ->assertSee('data-blog-editor', false);

        $this->actingAs($speaker->user)->get(route('speaker.profile.edit'))
            ->assertOk()
            ->assertDontSee('designation_en')->assertDontSee('bio_en')
            ->assertDontSee('(ইংরেজি)');

        $this->actingAs($this->speakerUser())->get(route('applications.create'))
            ->assertOk()->assertDontSee('name_en');
    }

    public function test_editor_html_is_stored_sanitized_and_renders_publicly(): void
    {
        $admin = $this->admin();
        $body = '<h2>প্রথম শিরোনাম</h2><p>সাধারণ <strong>মোটা</strong> ও <em>বাঁকা</em> লেখা।</p>'
            .'<ul><li>এক</li><li>দুই</li></ul><blockquote><p>উদ্ধৃতি</p></blockquote>'
            .'<p><a href="https://example.com/page">ভালো লিংক</a></p>'
            .'<script>alert(1)</script><p onclick="alert(2)">ক্লিক</p>'
            .'<p><a href="javascript:alert(3)">খারাপ লিংক</a></p>'
            .'<img src=x onerror=alert(4)>';

        $this->actingAs($admin)->post(route('admin.blog.store'), [
            'title' => 'এডিটর পরীক্ষা',
            'slug' => 'editor-test',
            'excerpt' => 'সারাংশ',
            'body' => $body,
            'status' => 'published',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $post = BlogPost::where('slug', 'editor-test')->firstOrFail();
        $this->assertStringContainsString('<h2>প্রথম শিরোনাম</h2>', $post->body);
        $this->assertStringNotContainsString('<script', $post->body);
        $this->assertStringNotContainsString('onclick', $post->body);
        $this->assertStringNotContainsString('javascript:', $post->body);
        $this->assertStringNotContainsString('<img', $post->body);
        $this->assertStringContainsString('খারাপ লিংক', $post->body);

        $this->get(route('blog.show', $post->slug))
            ->assertOk()
            ->assertSee('<h2 id="section-1">প্রথম শিরোনাম</h2>', false)
            ->assertSee('<strong>মোটা</strong>', false)
            ->assertSee('<li>এক</li>', false)
            ->assertSee('<blockquote>', false)
            ->assertSee('href="https://example.com/page"', false)
            ->assertDontSee('alert(1)');
    }

    public function test_sanitizer_strips_dangerous_markup(): void
    {
        $clean = HtmlSanitizer::clean(
            '<div style="color:red"><p class="x">লেখা</p></div>'
            .'<a href="//evil.example">প্রোটোকল-রিলেটিভ</a>'
            .'<a href="/bokta">আপেক্ষিক</a>'
            .'<style>body{display:none}</style><iframe src="https://evil.example"></iframe>'
        );

        $this->assertStringContainsString('<p>লেখা</p>', $clean);
        $this->assertStringNotContainsString('style=', $clean);
        $this->assertStringNotContainsString('evil.example', $clean);
        $this->assertStringContainsString('href="/bokta"', $clean);
        $this->assertStringNotContainsString('<iframe', $clean);
    }

    public function test_legacy_plain_text_post_still_renders_and_opens_in_editor(): void
    {
        $admin = $this->admin();
        $post = BlogPost::create([
            'author_id' => $admin->id,
            'title' => 'পুরোনো লেখা',
            'slug' => 'legacy-post',
            'body' => "ভূমিকা অনুচ্ছেদটি এখানে লেখা হলো।\n\nপ্রথম অংশ\n\nবিস্তারিত বিবরণ এখানে দেওয়া হলো।\n\nদ্বিতীয় অংশ\n\nআরও বিস্তারিত বিবরণ এখানে।",
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->get(route('blog.show', $post->slug))
            ->assertOk()
            ->assertSee('<h2 id="section-1">প্রথম অংশ</h2>', false)
            ->assertSee('ভূমিকা অনুচ্ছেদটি এখানে লেখা হলো।');

        // Opening it in the editor converts blocks to HTML, losing nothing.
        $this->actingAs($admin)->get(route('admin.blog.edit', $post))
            ->assertOk()
            ->assertSee('data-editor-surface', false)
            ->assertSee('<h2>প্রথম অংশ</h2>', false)
            ->assertSee('বিস্তারিত বিবরণ এখানে দেওয়া হলো।');
    }

    public function test_profile_and_application_save_without_english_fields(): void
    {
        $speaker = $this->publishedSpeaker();

        $this->actingAs($speaker->user)->post(route('speaker.profile.update'), [
            'designation' => 'ইমাম ও খতিব',
            'bio' => 'নতুন জীবনী।',
            'fee_type' => 'negotiable',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('ইমাম ও খতিব', $speaker->fresh()->designation);
    }
}
