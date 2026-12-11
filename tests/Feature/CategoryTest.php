<?php

namespace Tests\Feature;

class CategoryTest extends AlochokTestCase
{
    public function test_category_filter_on_the_public_speaker_list(): void
    {
        $islamic = $this->publishedSpeaker(['slug' => 'islamic-one', 'topics' => ['tafsir']]);
        $career = $this->publishedSpeaker([
            'slug' => 'career-one', 'name' => 'ক্যারিয়ার বক্তা', 'name_en' => 'Career Speaker',
            'category' => 'career', 'topics' => ['jobs'],
        ]);

        $this->get(route('speakers.index'))->assertOk()
            ->assertSee($islamic->name)->assertSee($career->name);

        $this->get(route('speakers.index', ['category' => 'career']))->assertOk()
            ->assertSee($career->name)->assertDontSee($islamic->name);

        $this->get(route('speakers.index', ['category' => 'islamic']))->assertOk()
            ->assertSee($islamic->name)->assertDontSee($career->name);

        // An unknown category is ignored, not an error.
        $this->get(route('speakers.index', ['category' => 'nope']))->assertOk()
            ->assertSee($islamic->name)->assertSee($career->name);
    }

    public function test_topic_labels_follow_the_speakers_category(): void
    {
        $career = $this->publishedSpeaker([
            'slug' => 'career-labels', 'name' => 'ক্যারিয়ার বক্তা', 'name_en' => 'Career Speaker',
            'category' => 'career', 'topics' => ['jobs', 'planning'],
        ]);
        $this->assertSame(['চাকরি ও সিভি', 'ক্যারিয়ার পরিকল্পনা'], $career->topicLabels());
        $this->assertSame('ক্যারিয়ার উপদেষ্টা', $career->categoryLabel());

        // Islamic behaviour is unchanged.
        $islamic = $this->publishedSpeaker(['slug' => 'islamic-labels', 'topics' => ['tafsir']]);
        $this->assertSame(['তাফসির'], $islamic->topicLabels());
        $this->assertSame('ইসলামিক বক্তা', $islamic->categoryLabel());
    }

    public function test_free_on_date_respects_category(): void
    {
        $career = $this->publishedSpeaker([
            'slug' => 'career-free', 'name' => 'ক্যারিয়ার বক্তা', 'name_en' => 'Career Speaker',
            'category' => 'career', 'topics' => ['jobs'],
        ]);
        $this->get(route('speakers.free_on_date', ['category' => 'career']))->assertOk()
            ->assertSee($career->name);
        $this->get(route('speakers.free_on_date', ['category' => 'business']))->assertOk()
            ->assertDontSee($career->name);
    }

    public function test_admin_can_change_a_speakers_category(): void
    {
        $speaker = $this->publishedSpeaker(['slug' => 'change-category']);
        $this->actingAs($this->admin())->post(route('admin.speakers.category', $speaker), [
            'category' => 'business',
        ])->assertRedirect();
        $this->assertSame('business', $speaker->fresh()->category);

        $this->actingAs($this->admin())->post(route('admin.speakers.category', $speaker), [
            'category' => 'nope',
        ])->assertSessionHasErrors('category');
        $this->assertSame('business', $speaker->fresh()->category);
    }
}
