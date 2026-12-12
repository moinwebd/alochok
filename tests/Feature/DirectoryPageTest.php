<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\District;
use App\Models\Division;
use App\Models\Review;
use App\Models\Speaker;

class DirectoryPageTest extends AlochokTestCase
{
    public function test_multiple_categories_and_subjects_filter_together(): void
    {
        $islamic = $this->publishedSpeaker([
            'name' => 'তাফসির বক্তা', 'name_en' => 'Tafsir Speaker',
            'slug' => 'directory-tafsir', 'category' => 'islamic', 'topics' => ['tafsir'],
        ]);
        $career = $this->publishedSpeaker([
            'name' => 'চাকরি উপদেষ্টা', 'name_en' => 'Jobs Advisor',
            'slug' => 'directory-jobs', 'category' => 'career', 'topics' => ['jobs'],
        ]);
        $business = $this->publishedSpeaker([
            'name' => 'ব্যবসা উপদেষ্টা', 'name_en' => 'Business Advisor',
            'slug' => 'directory-business', 'category' => 'business', 'topics' => ['marketing'],
        ]);
        $hadith = $this->publishedSpeaker([
            'name' => 'হাদিস বক্তা', 'name_en' => 'Hadith Speaker',
            'slug' => 'directory-hadith', 'category' => 'islamic', 'topics' => ['hadith'],
        ]);

        $this->get(route('speakers.index', [
            'category' => ['islamic', 'career'],
            'topic' => ['tafsir', 'jobs'],
        ]))->assertOk()
            ->assertSee($islamic->name)
            ->assertSee($career->name)
            ->assertDontSee($business->name)
            ->assertDontSee($hadith->name);

        // Old single-value links from the homepage/topic chips work.
        $this->get(route('speakers.index', ['category' => 'career', 'topic' => 'jobs']))
            ->assertOk()
            ->assertSee($career->name)
            ->assertDontSee($islamic->name);
    }

    public function test_combined_single_value_directory_filters_without_sidebar(): void
    {
        $division = Division::create(['name' => 'ঢাকা বিভাগ', 'name_en' => 'Dhaka Division', 'slug' => 'dhaka-division']);
        $district = District::create([
            'division_id' => $division->id, 'name' => 'ঢাকা জেলা',
            'name_en' => 'Dhaka District', 'slug' => 'dhaka-district',
        ]);
        $otherDistrict = District::create([
            'division_id' => $division->id, 'name' => 'গাজীপুর জেলা',
            'name_en' => 'Gazipur District', 'slug' => 'gazipur-district',
        ]);
        $date = today()->addDays(14)->toDateString();

        $match = $this->publishedSpeaker([
            'name' => 'মিলে যাওয়া বক্তা', 'name_en' => 'Matching Speaker',
            'slug' => 'directory-matching', 'category' => 'islamic',
            'topics' => ['tafsir', 'seerat'], 'district_id' => $district->id,
            'division_id' => $division->id, 'fee_type' => 'fixed',
            'online_available' => true,
        ]);
        $wrongDistrict = $this->publishedSpeaker([
            'name' => 'অন্য জেলার বক্তা', 'name_en' => 'Other District Speaker',
            'slug' => 'directory-other-district', 'category' => 'islamic',
            'topics' => ['tafsir'], 'district_id' => $otherDistrict->id,
            'division_id' => $division->id, 'fee_type' => 'fixed',
            'online_available' => true,
        ]);
        $booked = $this->publishedSpeaker([
            'name' => 'বুকড বক্তা', 'name_en' => 'Booked Speaker',
            'slug' => 'directory-booked', 'category' => 'islamic',
            'topics' => ['tafsir'], 'district_id' => $district->id,
            'division_id' => $division->id, 'fee_type' => 'fixed',
            'online_available' => true,
        ]);
        $booked->slots()->create(['date' => $date, 'status' => 'booked', 'district' => 'ঢাকা']);

        // The restored form submits single values; division/online
        // remain backend-only parameters from shared links.
        $response = $this->get(route('speakers.index', [
            'q' => 'Matching',
            'category' => 'islamic',
            'topic' => 'tafsir',
            'district' => $district->id,
            'division' => $division->id,
            'fee_type' => 'fixed',
            'online' => 1,
            'date' => $date,
        ]))->assertOk()
            ->assertSee($match->name)
            ->assertDontSee($wrongDistrict->name)
            ->assertDontSee($booked->name)
            ->assertSee('সবাই যাচাইকৃত। নাম, বিষয়, জেলা, ফি বা তারিখ ধরে ছাঁকুন।')
            ->assertSee('name="category"', false)
            ->assertSee('name="topic"', false)
            ->assertDontSee('directory-sidebar', false)
            ->assertDontSee('directory-chip', false)
            ->assertDontSee('name="division"', false)
            ->assertDontSee('name="online"', false);

        $html = $response->getContent();
        $this->assertMatchesRegularExpression('/<option value="islamic"[^>]*selected[^>]*>/', $html);
        $this->assertMatchesRegularExpression('/<option value="tafsir"[^>]*selected[^>]*>/', $html);
        $this->assertMatchesRegularExpression('/<option value="'.$district->id.'"[^>]*selected[^>]*>/', $html);

        // "সব দেখুন" is simply the unfiltered directory.
        $this->get(route('speakers.index'))->assertOk()
            ->assertSee($match->name)
            ->assertSee($wrongDistrict->name)
            ->assertSee($booked->name);
    }

    public function test_pagination_preserves_multi_value_filters(): void
    {
        for ($i = 1; $i <= 13; $i++) {
            $this->publishedSpeaker([
                'name' => sprintf('পৃষ্ঠা বক্তা %02d', $i),
                'name_en' => sprintf('Page Speaker %02d', $i),
                'slug' => 'directory-page-'.$i,
                'category' => 'islamic',
                'topics' => ['tafsir'],
            ]);
        }
        $this->publishedSpeaker([
            'name' => 'পৃষ্ঠার বাইরের বক্তা', 'name_en' => 'Outside Page Speaker',
            'slug' => 'directory-outside-page', 'category' => 'career', 'topics' => ['jobs'],
        ]);

        $response = $this->get(route('speakers.index', [
            'category' => ['islamic'],
            'topic' => ['tafsir'],
        ]))->assertOk()
            ->assertDontSee('দেখানো হচ্ছে')
            ->assertDontSee('পৃষ্ঠার বাইরের বক্তা');

        // Page links preserve the multi-value filters.
        $this->assertStringContainsString('category%5B0%5D=islamic', $response->getContent());
        $this->assertStringContainsString('topic%5B0%5D=tafsir', $response->getContent());
        $this->assertStringContainsString('page=2', $response->getContent());

        // Fair ranking rotates equals daily, so assert set-wise:
        // page 1 (12) + page 2 (1) = all 13, no repeats, stable today.
        $pageOne = $response->viewData('speakers');
        $this->assertSame(13, $pageOne->total());
        $this->assertCount(12, $pageOne->items());

        $pageTwoResponse = $this->get(route('speakers.index', [
            'category' => ['islamic'],
            'topic' => ['tafsir'],
            'page' => 2,
        ]))->assertOk()
            ->assertDontSee('পৃষ্ঠার বাইরের বক্তা');

        $pageTwo = $pageTwoResponse->viewData('speakers');
        $this->assertCount(1, $pageTwo->items());

        $names = collect($pageOne->items())->merge($pageTwo->items())
            ->map(fn ($speaker) => $speaker->name);
        $this->assertCount(13, $names->unique());
        $this->assertEqualsCanonicalizing(
            collect(range(1, 13))->map(fn ($i) => sprintf('পৃষ্ঠা বক্তা %02d', $i))->all(),
            $names->all()
        );
    }

    public function test_invalid_filter_input_is_ignored_safely(): void
    {
        $speaker = $this->publishedSpeaker([
            'name' => 'নিরাপদ বক্তা', 'name_en' => 'Safe Speaker', 'slug' => 'directory-safe',
        ]);

        $this->get('/bokta?'.http_build_query([
            'q' => ['nested'],
            'category' => [['islamic'], 'unknown'],
            'topic' => [['tafsir'], 'unknown'],
            'district' => ['not-a-number'],
            'division' => 'missing',
            'fee_type' => ['fixed'],
            'online' => ['yes'],
            'date' => ['tomorrow'],
        ]))->assertOk()->assertSee($speaker->name);

        $this->get(route('speakers.index', [
            'category' => 'unknown',
            'topic' => 'unknown',
            'district' => 999999,
            'fee_type' => 'unknown',
            'date' => today()->subDay()->toDateString(),
        ]))->assertOk()->assertSee($speaker->name);
    }

    public function test_empty_results_offer_clear_filters(): void
    {
        $this->publishedSpeaker(['name' => 'আছেন এমন বক্তা', 'slug' => 'directory-present']);

        $this->get(route('speakers.index', ['q' => 'একেবারেই নেই এমন নাম']))
            ->assertOk()
            ->assertSee('এই ছাঁকনিতে কোনো বক্তা পাওয়া যায়নি')
            ->assertSee('সব ফিল্টার মুছে সবাইকে দেখুন')
            ->assertDontSee('আছেন এমন বক্তা');
    }

    public function test_discovery_sections_stay_hidden_for_samples_only(): void
    {
        $sample = $this->publishedSpeaker([
            'name' => 'নমুনা বক্তা আলফা', 'name_en' => 'Sample Popular',
            'slug' => 'directory-sample-popular', 'is_sample' => true,
            'views_count' => 999,
        ]);
        $organiser = $this->organiser();
        $booking = Booking::create([
            'speaker_id' => $sample->id, 'organiser_id' => $organiser->id,
            'date' => today()->addDays(20), 'status' => 'confirmed', 'district' => 'ঢাকা',
        ]);
        Review::create([
            'speaker_id' => $sample->id, 'booking_id' => $booking->id,
            'organiser_id' => $organiser->id, 'rating' => 5,
            'body' => 'নমুনা রিভিউ কখনো আসল অভিজ্ঞতা নয়', 'status' => 'approved',
        ]);

        $this->get(route('speakers.index'))->assertOk()
            ->assertSee($sample->name)
            ->assertSee('নমুনা তথ্য — আসল বক্তা নন')
            ->assertDontSee('জনপ্রিয় বক্তা')
            ->assertDontSee('নতুন যুক্ত হওয়া বক্তা')
            ->assertDontSee('ব্যবহারকারীর অভিজ্ঞতা')
            ->assertDontSee('নমুনা রিভিউ কখনো আসল অভিজ্ঞতা নয়')
            ->assertSee('ডিরেক্টরি এক নজরে')
            ->assertSee('বক্তা হিসেবে যোগ দিন');
    }

    public function test_popular_recent_reviews_and_stats_use_real_data(): void
    {
        $division = Division::create(['name' => 'চট্টগ্রাম বিভাগ', 'name_en' => 'Chattogram Division', 'slug' => 'chattogram-division']);
        $districtA = District::create([
            'division_id' => $division->id, 'name' => 'চট্টগ্রাম জেলা',
            'name_en' => 'Chattogram District', 'slug' => 'chattogram-district',
        ]);
        $districtB = District::create([
            'division_id' => $division->id, 'name' => 'কুমিল্লা জেলা',
            'name_en' => 'Cumilla District', 'slug' => 'cumilla-district',
        ]);

        $viewed = $this->publishedSpeaker([
            'name' => 'বেশি দেখা বক্তা', 'name_en' => 'Most Viewed Speaker',
            'slug' => 'directory-most-viewed', 'category' => 'islamic',
            'district_id' => $districtA->id, 'division_id' => $division->id,
            'views_count' => 500,
        ]);
        $booked = $this->publishedSpeaker([
            'name' => 'বেশি বুকিং বক্তা', 'name_en' => 'Most Booked Speaker',
            'slug' => 'directory-most-booked', 'category' => 'career',
            'topics' => ['jobs'], 'district_id' => $districtB->id,
            'division_id' => $division->id, 'views_count' => 10,
        ]);
        $newest = $this->publishedSpeaker([
            'name' => 'সবচেয়ে নতুন বক্তা', 'name_en' => 'Newest Speaker',
            'slug' => 'directory-newest', 'category' => 'business',
            'topics' => ['marketing'], 'district_id' => $districtB->id,
            'division_id' => $division->id, 'views_count' => 0,
        ]);

        $viewed->forceFill(['created_at' => now()->subDays(10)])->save();
        $booked->forceFill(['created_at' => now()->subDays(5)])->save();
        $newest->forceFill(['created_at' => now()->subHour()])->save();

        $organiser = $this->organiser();
        $completed = Booking::create([
            'speaker_id' => $booked->id, 'organiser_id' => $organiser->id,
            'date' => today()->subDays(2), 'status' => 'completed', 'district' => 'কুমিল্লা',
        ]);
        Booking::create([
            'speaker_id' => $booked->id, 'organiser_id' => $this->organiser()->id,
            'date' => today()->addDays(9), 'status' => 'confirmed', 'district' => 'কুমিল্লা',
        ]);
        Review::create([
            'speaker_id' => $booked->id, 'booking_id' => $completed->id,
            'organiser_id' => $organiser->id, 'rating' => 5,
            'body' => 'সময়মতো এসেছেন এবং আলোচনা খুব উপকারী ছিল।', 'status' => 'approved',
        ]);
        Review::create([
            'speaker_id' => $viewed->id, 'booking_id' => Booking::create([
                'speaker_id' => $viewed->id, 'organiser_id' => $this->organiser()->id,
                'date' => today()->subDays(3), 'status' => 'completed', 'district' => 'চট্টগ্রাম',
            ])->id,
            'organiser_id' => $this->organiser()->id, 'rating' => 1,
            'body' => 'অনুমোদনহীন রিভিউ দেখা যাবে না', 'status' => 'pending',
        ]);

        $response = $this->get(route('speakers.index'))->assertOk()
            ->assertViewHas('stats', ['total' => 3, 'districts' => 2, 'categories' => 3])
            ->assertSee('জনপ্রিয় বক্তা')
            ->assertSee('2টি নিশ্চিত/সম্পন্ন বুকিং')
            ->assertSee('500বার প্রোফাইল দেখা হয়েছে')
            ->assertSee('নতুন যুক্ত হওয়া বক্তা')
            ->assertSee('ব্যবহারকারীর অভিজ্ঞতা')
            ->assertSee('সময়মতো এসেছেন এবং আলোচনা খুব উপকারী ছিল।')
            ->assertDontSee('অনুমোদনহীন রিভিউ দেখা যাবে না');

        $html = $response->getContent();
        $popularSection = substr($html, strpos($html, 'জনপ্রিয় বক্তা'));
        $this->assertLessThan(
            strpos($popularSection, $viewed->name),
            strpos($popularSection, $booked->name),
            'Confirmed/completed bookings should rank before profile views.'
        );

        $recentSection = substr($html, strpos($html, 'নতুন যুক্ত হওয়া বক্তা'));
        $this->assertLessThan(
            strpos($recentSection, $booked->name),
            strpos($recentSection, $newest->name),
            'Recently added speakers should be newest first.'
        );
    }

    public function test_directory_markup_has_previous_top_form_and_faq(): void
    {
        $this->publishedSpeaker(['slug' => 'directory-markup']);

        $this->get(route('speakers.index'))->assertOk()
            ->assertSee('বক্তাদের তালিকা')
            ->assertSee('সবাই যাচাইকৃত। নাম, বিষয়, জেলা, ফি বা তারিখ ধরে ছাঁকুন।')
            ->assertSee('data-directory-form', false)
            ->assertSee('নাম দিয়ে খুঁজুন')
            ->assertSee('placeholder="বাংলা বা ইংরেজি নাম"', false)
            ->assertSee('ক্যাটাগরি')
            ->assertSee('সব ক্যাটাগরি')
            ->assertSee('বিষয়')
            ->assertSee('সব বিষয়')
            ->assertSee('জেলা')
            ->assertSee('সব জেলা')
            ->assertSee('ফি')
            ->assertSee('সব ধরন')
            ->assertSee('এই তারিখে ফাঁকা')
            ->assertSee('খুঁজুন')
            ->assertSee('সব দেখুন')
            ->assertSee('name="q"', false)
            ->assertSee('name="category"', false)
            ->assertSee('name="topic"', false)
            ->assertSee('name="district"', false)
            ->assertSee('name="fee_type"', false)
            ->assertSee('name="date"', false)
            ->assertDontSee('name="category[]"', false)
            ->assertDontSee('name="topic[]"', false)
            ->assertDontSee('directory-sidebar', false)
            ->assertDontSee('data-filter-panel', false)
            ->assertDontSee('data-district-search', false)
            ->assertDontSee('directory-chip', false)
            ->assertDontSee('ফিল্টার প্রয়োগ করুন')
            ->assertSee('কীভাবে উপযুক্ত বক্তা খুঁজব?')
            ->assertSee('৭২ ঘণ্টা')
            ->assertSee(route('register'), false);
    }

    public function test_subject_options_follow_selected_category(): void
    {
        $response = $this->get(route('speakers.index', [
            'category' => 'career',
            'topic' => 'jobs',
        ]))->assertOk();

        $html = $response->getContent();
        $this->assertMatchesRegularExpression('/<option value="career"[^>]*selected[^>]*>/', $html);
        $this->assertMatchesRegularExpression('/<option value="jobs"[^>]*selected[^>]*>চাকরি ও সিভি<\/option>/', $html);
        $this->assertStringContainsString('data-directory-category', $html);
        $this->assertStringContainsString('data-directory-topic', $html);
        $this->assertStringContainsString('data-topic-groups=', $html);
    }
}
