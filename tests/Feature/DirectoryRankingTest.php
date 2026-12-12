<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Division;
use App\Models\PremiumRequest;
use App\Models\Speaker;
use App\Support\DirectoryRanking;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Moin's 12 Dec 2026 fairness rule: no profile permanently stays at
 * the top of the directory. Requirements (completeness, recent
 * activity, genuine engagement, availability) move a profile up;
 * lapsing drops it down; equals rotate daily. Premium payment buys
 * guaranteed placement in the labelled premium strip (basic quality
 * gate only), never main-list position.
 */
class DirectoryRankingTest extends AlochokTestCase
{
    private function district(): District
    {
        $division = Division::firstOrCreate(
            ['slug' => 'ranking-division'],
            ['name' => 'র‍্যাংকিং বিভাগ', 'name_en' => 'Ranking Division']
        );

        return District::firstOrCreate(
            ['slug' => 'ranking-district'],
            ['division_id' => $division->id, 'name' => 'র‍্যাংকিং জেলা', 'name_en' => 'Ranking District']
        );
    }

    /** All 12 completeness fields filled. */
    private function completeSpeaker(array $overrides = []): Speaker
    {
        $district = $this->district();

        return $this->publishedSpeaker(array_merge([
            'photo_path' => 'speakers/x/photo.jpg',
            'institution' => 'নমুনা মাদ্রাসা',
            'district_id' => $district->id,
            'division_id' => $district->division_id,
            'bio' => 'সংক্ষিপ্ত জীবনী।',
            'education' => [['degree' => 'কামিল', 'institution' => 'নমুনা জামিয়া']],
            'experience_years' => 10,
            'demo_video_url' => 'https://example.com/demo',
            'facebook_url' => 'https://facebook.com/example',
        ], $overrides));
    }

    private function makePremium(Speaker $speaker): void
    {
        PremiumRequest::create([
            'speaker_id' => $speaker->id,
            'premium_plan_id' => $this->premiumPlan()->id,
            'user_id' => $speaker->user_id,
            'status' => 'approved',
            'payment_method' => 'bkash',
            'trx_id' => 'RANK-'.$speaker->id,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDays(29),
        ]);
    }

    /** Backdate activity without Eloquent touching updated_at. */
    private function makeStale(Speaker $speaker, int $days): void
    {
        DB::table('speakers')->where('id', $speaker->id)->update([
            'created_at' => now()->subDays($days),
            'updated_at' => now()->subDays($days),
        ]);
    }

    private function rankedIds(): array
    {
        return DirectoryRanking::sort(
            DirectoryRanking::withRankingData(Speaker::published()->verified())->get()
        )->pluck('id')->all();
    }

    public function test_complete_active_profile_outranks_incomplete(): void
    {
        $incomplete = $this->publishedSpeaker(['name' => 'অসম্পূর্ণ বক্তা', 'slug' => 'ranking-incomplete']);
        $complete = $this->completeSpeaker(['name' => 'সম্পূর্ণ বক্তা', 'slug' => 'ranking-complete']);

        $this->assertSame([$complete->id, $incomplete->id], $this->rankedIds());

        // And in the rendered directory main list.
        $html = $this->get(route('speakers.index'))->assertOk()->getContent();
        $this->assertLessThan(
            strpos($html, 'অসম্পূর্ণ বক্তা'),
            strpos($html, 'সম্পূর্ণ বক্তা')
        );
    }

    public function test_stale_profile_sinks_below_active_equal(): void
    {
        $stale = $this->completeSpeaker(['name' => 'পুরোনো বক্তা', 'slug' => 'ranking-stale']);
        $fresh = $this->completeSpeaker(['name' => 'সক্রিয় বক্তা', 'slug' => 'ranking-fresh']);
        $this->makeStale($stale, 270); // 6 half-lives of inactivity

        $this->assertSame([$fresh->id, $stale->id], $this->rankedIds());
        $this->assertGreaterThan(
            DirectoryRanking::score($stale->fresh()),
            DirectoryRanking::score($fresh->fresh())
        );
    }

    public function test_equals_rotate_daily_and_order_is_stable_within_a_day(): void
    {
        $speakers = collect(range(1, 8))->map(fn ($i) => $this->completeSpeaker([
            'name' => 'সমান বক্তা '.$i,
            'slug' => 'ranking-equal-'.$i,
        ]));
        $loaded = DirectoryRanking::withRankingData(Speaker::published()->verified())->get();

        $orders = [];
        foreach (range(0, 29) as $offset) {
            $day = Carbon::today()->addDays($offset);
            $orders[] = DirectoryRanking::sort($loaded, $day)->pluck('id')->implode(',');
            // Same day, same order — pagination can never repeat/skip.
            $this->assertSame(
                $orders[$offset],
                DirectoryRanking::sort($loaded, $day)->pluck('id')->implode(',')
            );
        }

        $this->assertGreaterThan(
            1,
            count(array_unique($orders)),
            'Equal profiles must change places across days, not stay pinned.'
        );
        $this->assertCount(8, $speakers);
    }

    public function test_sample_profiles_rank_after_real_speakers(): void
    {
        $sample = $this->completeSpeaker([
            'name' => 'নমুনা সম্পূর্ণ', 'slug' => 'ranking-sample', 'is_sample' => true,
            'views_count' => 5000,
        ]);
        $real = $this->publishedSpeaker(['name' => 'আসল বক্তা', 'slug' => 'ranking-real']);

        $this->assertSame([$real->id, $sample->id], $this->rankedIds());
    }

    public function test_premium_does_not_pin_main_list(): void
    {
        // Incomplete premium (no photo/bio) vs complete free profile:
        // requirements win in the main list.
        $premium = $this->publishedSpeaker(['name' => 'প্রিমিয়াম অসম্পূর্ণ', 'slug' => 'ranking-premium-incomplete']);
        $this->makePremium($premium);
        $complete = $this->completeSpeaker(['name' => 'ফ্রি সম্পূর্ণ', 'slug' => 'ranking-free-complete']);

        $this->assertSame([$complete->id, $premium->id], $this->rankedIds());
    }

    public function test_complete_premium_is_guaranteed_strip_placement(): void
    {
        $premium = $this->completeSpeaker(['name' => 'প্রিমিয়াম সম্পূর্ণ', 'slug' => 'ranking-premium-complete']);
        $this->makePremium($premium);
        $this->completeSpeaker(['name' => 'সাধারণ বক্তা', 'slug' => 'ranking-ordinary']);

        $response = $this->get(route('speakers.index'))->assertOk()
            ->assertSee('প্রিমিয়াম বক্তা')
            ->assertSee('প্রিমিয়াম সম্পূর্ণ');

        $this->assertSame(
            [$premium->id],
            collect($response->viewData('premiumSpeakers'))->pluck('id')->all()
        );

        // Strip sits above the restored top filter form / main list.
        $html = $response->getContent();
        $this->assertLessThan(
            strpos($html, 'data-directory-form'),
            strpos($html, 'premium-speakers-title')
        );
    }

    public function test_incomplete_premium_waits_out_of_strip_until_completed(): void
    {
        // Basics missing: photo + bio (topics + fee are filled).
        $premium = $this->publishedSpeaker(['name' => 'প্রিমিয়াম অপেক্ষমাণ', 'slug' => 'ranking-premium-waiting']);
        $this->makePremium($premium);

        $this->get(route('speakers.index'))->assertOk()
            ->assertDontSee('premium-speakers-title', false)
            ->assertSee('প্রিমিয়াম অপেক্ষমাণ'); // still in the fair main list

        // Dashboard tells the speaker exactly what is missing.
        $this->actingAs($premium->user)->get(route('speaker.dashboard'))
            ->assertOk()
            ->assertSee('প্রিমিয়াম বক্তা')
            ->assertSee('প্রোফাইল ছবি, সংক্ষিপ্ত জীবনী');
        $this->actingAs($premium->user)->get(route('speaker.premium.index'))
            ->assertOk()
            ->assertSee('প্রোফাইল ছবি, সংক্ষিপ্ত জীবনী');

        // Completing the basics puts the profile in the strip.
        $premium->update([
            'photo_path' => 'speakers/x/photo.jpg',
            'bio' => 'সংক্ষিপ্ত জীবনী।',
        ]);

        $response = $this->get(route('speakers.index'))->assertOk()
            ->assertSee('premium-speakers-title', false);
        $this->assertSame(
            [$premium->id],
            collect($response->viewData('premiumSpeakers'))->pluck('id')->all()
        );
    }

    public function test_premium_strip_rotates_among_premiums_and_hides_when_none(): void
    {
        // No premium at all: no strip.
        $this->completeSpeaker(['name' => 'শুধু ফ্রি', 'slug' => 'ranking-only-free']);
        $this->get(route('speakers.index'))->assertOk()
            ->assertDontSee('premium-speakers-title', false);

        $premiums = collect(range(1, 5))->map(function ($i) {
            $speaker = $this->completeSpeaker([
                'name' => 'প্রিমিয়াম বক্তা '.$i,
                'slug' => 'ranking-premium-'.$i,
            ]);
            $this->makePremium($speaker);

            return $speaker;
        });

        $loaded = DirectoryRanking::withRankingData(Speaker::published()->verified())->get()
            ->filter(fn (Speaker $s) => DirectoryRanking::premiumStripEligible($s));
        $this->assertCount(5, $loaded);

        $orders = [];
        foreach (range(0, 29) as $offset) {
            $orders[] = DirectoryRanking::sortPremiumStrip($loaded, Carbon::today()->addDays($offset))
                ->pluck('id')->implode(',');
        }
        $this->assertGreaterThan(
            1,
            count(array_unique($orders)),
            'No single premium profile should always be first in the strip.'
        );

        // Every eligible premium is in today's strip data (page shows 4).
        $response = $this->get(route('speakers.index'))->assertOk();
        $this->assertCount(4, $response->viewData('premiumSpeakers'));
        $this->assertCount(5, $premiums);
    }

    public function test_sample_premium_never_enters_strip(): void
    {
        $sample = $this->completeSpeaker([
            'name' => 'নমুনা প্রিমিয়াম', 'slug' => 'ranking-sample-premium', 'is_sample' => true,
        ]);
        $this->makePremium($sample);

        $this->get(route('speakers.index'))->assertOk()
            ->assertDontSee('premium-speakers-title', false);
    }

    public function test_pagination_stable_with_ranking_and_filters_preserved(): void
    {
        foreach (range(1, 15) as $i) {
            $this->completeSpeaker([
                'name' => sprintf('পৃষ্ঠা র‍্যাংক %02d', $i),
                'slug' => 'ranking-page-'.$i,
                'category' => 'islamic',
                'topics' => ['tafsir'],
            ]);
        }
        $this->completeSpeaker([
            'name' => 'ছাঁকনির বাইরে', 'slug' => 'ranking-page-outside',
            'category' => 'career', 'topics' => ['jobs'],
        ]);

        $pageOne = $this->get(route('speakers.index', [
            'category' => ['islamic'], 'topic' => ['tafsir'],
        ]))->assertOk()->assertDontSee('ছাঁকনির বাইরে');

        $this->assertStringContainsString('category%5B0%5D=islamic', $pageOne->getContent());
        $this->assertStringContainsString('topic%5B0%5D=tafsir', $pageOne->getContent());
        $this->assertStringContainsString('page=2', $pageOne->getContent());
        // Filtered view: no premium strip / discovery rails.
        $pageOne->assertDontSee('premium-speakers-title', false);

        $one = $pageOne->viewData('speakers');
        $this->assertSame(15, $one->total());
        $this->assertCount(12, $one->items());

        $two = $this->get(route('speakers.index', [
            'category' => ['islamic'], 'topic' => ['tafsir'], 'page' => 2,
        ]))->assertOk()->viewData('speakers');
        $this->assertCount(3, $two->items());

        $names = collect($one->items())->merge($two->items())
            ->map(fn ($speaker) => $speaker->name);
        $this->assertCount(15, $names->unique(), 'Pages must not repeat or skip anyone.');

        // Single page: no page-2 link, still fine.
        $this->get(route('speakers.index', ['category' => ['career']]))
            ->assertOk()
            ->assertSee('ছাঁকনির বাইরে')
            ->assertDontSee('page=2', false);
    }

    public function test_homepage_featured_uses_fair_ranking_not_views_alone(): void
    {
        $stale = $this->publishedSpeaker([
            'name' => 'পুরোনো জনপ্রিয়', 'slug' => 'ranking-home-stale', 'views_count' => 5000,
        ]);
        $this->makeStale($stale, 365);
        $fresh = $this->completeSpeaker(['name' => 'নতুন সম্পূর্ণ', 'slug' => 'ranking-home-fresh']);

        $html = $this->get(route('home'))->assertOk()->getContent();
        $this->assertLessThan(
            strpos($html, 'পুরোনো জনপ্রিয়'),
            strpos($html, 'নতুন সম্পূর্ণ'),
            'A stale, incomplete profile must not stay featured on old views alone.'
        );
        $this->assertNotNull($fresh);
    }
}
