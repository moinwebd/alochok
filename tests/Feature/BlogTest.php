<?php

namespace Tests\Feature;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class BlogTest extends AlochokTestCase
{
    public function test_draft_post_is_not_public_but_published_post_is(): void
    {
        $admin = $this->admin();
        $category = BlogCategory::create(['name' => 'গাইড', 'slug' => 'guide']);

        $this->actingAs($admin)->post(route('admin.blog.store'), [
            'category_id' => $category->id,
            'title' => 'খসড়া লেখা',
            'body' => 'খসড়া দেহ',
            'status' => 'draft',
        ]);
        $post = BlogPost::first();
        $this->assertSame('draft', $post->status);

        $this->get(route('blog.show', $post->slug))->assertNotFound();
        $this->get(route('blog.index'))->assertDontSee('খসড়া লেখা');

        // Publish it: now public, with SEO meta + JSON-LD.
        $this->actingAs($admin)->post(route('admin.blog.update', $post), [
            'category_id' => $category->id,
            'title' => 'খসড়া লেখা',
            'body' => 'খসড়া দেহ',
            'status' => 'published',
            'meta_description' => 'পরীক্ষার বিবরণ',
        ]);
        $post = $post->fresh();
        $this->assertTrue($post->isPublished());

        $this->get(route('blog.show', $post->slug))
            ->assertOk()
            ->assertSee('খসড়া লেখা')
            ->assertSee('পরীক্ষার বিবরণ', false)
            ->assertSee('"@type":"BlogPosting"', false);
        $this->get(route('blog.index'))->assertSee('খসড়া লেখা');
    }

    public function test_featured_image_over_200kb_is_compressed_not_rejected(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        // 12 Dec 2026: big images are accepted and stored compressed
        // under 200KB instead of being rejected.
        $response = $this->actingAs($admin)->post(route('admin.blog.store'), [
            'title' => 'বড় ছবির লেখা',
            'body' => 'দেহ',
            'status' => 'draft',
            'featured_image' => UploadedFile::fake()->image('cover.jpg', 2000, 1500)->size(201),
        ]);
        $response->assertSessionHasNoErrors();
        $this->assertSame(1, BlogPost::count());
        $stored = BlogPost::first()->featured_image_path;
        $this->assertNotNull($stored);
        $this->assertLessThan(200 * 1024, strlen(Storage::disk('public')->get($stored)));

        $response = $this->actingAs($admin)->post(route('admin.blog.store'), [
            'title' => 'ছোট ছবির লেখা',
            'body' => 'দেহ',
            'status' => 'draft',
            'featured_image' => UploadedFile::fake()->image('cover.jpg')->size(100),
        ]);
        $response->assertSessionHasNoErrors();
        $this->assertSame(2, BlogPost::count());
    }

    public function test_published_posts_appear_in_sitemap(): void
    {
        $admin = $this->admin();
        BlogPost::create([
            'author_id' => $admin->id,
            'title' => 'সাইটম্যাপ লেখা',
            'slug' => 'sitemap-lekha',
            'body' => 'দেহ',
            'status' => 'published',
            'published_at' => now(),
        ]);
        BlogPost::create([
            'author_id' => $admin->id,
            'title' => 'খসড়া লেখা',
            'slug' => 'draft-lekha',
            'body' => 'দেহ',
            'status' => 'draft',
        ]);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('sitemap-lekha', false)
            ->assertDontSee('draft-lekha', false);
    }

    public function test_non_admin_cannot_manage_blog(): void
    {
        $this->actingAs($this->organiser())
            ->get(route('admin.blog.index'))
            ->assertForbidden();
    }
}
