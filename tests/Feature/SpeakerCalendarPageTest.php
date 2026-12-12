<?php

namespace Tests\Feature;

use App\Http\Controllers\NotificationController;
use App\Models\ScheduleSlot;
use App\Models\User;
use App\Models\WaitlistEntry;
use App\Services\CalendarService;

/**
 * Separate booking-calendar page (Moin, 12 Dec 2026): calendar,
 * requests, upcoming and waitlist moved off the dashboard; the
 * dashboard is a clean overview that links there. Old dashboard
 * #calendar/#requests links and stored notification URLs land on
 * the new page.
 */
class SpeakerCalendarPageTest extends AlochokTestCase
{
    public function test_calendar_page_has_calendar_requests_upcoming_and_waitlist(): void
    {
        $speaker = $this->publishedSpeaker();
        $calendar = app(CalendarService::class);
        $requested = $calendar->requestBooking($speaker, $this->organiser(), [
            'date' => now()->addDays(10)->toDateString(), 'district' => 'ঢাকা',
        ]);
        $confirmed = $this->confirmedBooking($speaker);
        WaitlistEntry::create([
            'speaker_id' => $speaker->id, 'organiser_id' => $this->organiser()->id,
            'date' => now()->addDays(30)->toDateString(), 'status' => 'waiting', 'position' => 1,
        ]);

        $this->actingAs($speaker->user)->get(route('speaker.calendar'))
            ->assertOk()
            ->assertSee('বুকিং ক্যালেন্ডার')
            ->assertSee('id="requests"', false)
            ->assertSee('id="calendar"', false)
            ->assertSee('আমার ক্যালেন্ডার')
            ->assertSee('id="block-form"', false)
            ->assertSee('আসন্ন নিশ্চিত বুকিং')
            ->assertSee('অপেক্ষমাণ তালিকা')
            ->assertSee('action="'.route('speaker.bookings.confirm', $requested).'"', false)
            ->assertSee(route('bookings.show', $confirmed), false);
    }

    public function test_dashboard_is_overview_without_calendar_duplication(): void
    {
        $speaker = $this->publishedSpeaker();

        $this->actingAs($speaker->user)->get(route('speaker.dashboard'))
            ->assertOk()
            ->assertSee('স্বাগতম')
            ->assertSee(route('speaker.calendar'), false)
            ->assertSee(route('speaker.calendar').'#requests', false)
            ->assertDontSee('id="block-form"', false)
            ->assertDontSee('id="calendar"', false)
            ->assertDontSee('id="requests"', false)
            ->assertSee('id="questions"', false);
    }

    public function test_calendar_page_states_redirect_or_render_gracefully(): void
    {
        // No profile yet.
        $newSpeaker = $this->speakerUser();
        $this->actingAs($newSpeaker)->get(route('speaker.calendar'))
            ->assertRedirect(route('speaker.dashboard'))
            ->assertSessionHas('status');

        // Draft / unverified profile.
        $draft = $this->publishedSpeaker([
            'verified' => false, 'verified_at' => null, 'status' => 'draft',
        ]);
        $this->actingAs($draft->user)->get(route('speaker.calendar'))
            ->assertRedirect(route('speaker.dashboard'));

        // Verified but unpublished still gets the calendar.
        $unpublished = $this->publishedSpeaker(['status' => 'draft']);
        $this->actingAs($unpublished->user)->get(route('speaker.calendar'))
            ->assertOk()->assertSee('আমার ক্যালেন্ডার');

        // Assistant of a verified speaker.
        $speaker = $this->publishedSpeaker();
        $assistant = User::factory()->create(['role' => 'assistant']);
        $speaker->update(['assistant_user_id' => $assistant->id]);
        $this->actingAs($assistant)->get(route('speaker.calendar'))
            ->assertOk()->assertSee('আমার ক্যালেন্ডার');

        // Organiser / admin / guest never land on the speaker calendar.
        $this->actingAs($this->organiser())->get(route('speaker.calendar'))
            ->assertRedirect(route('organiser.dashboard'));
        $this->actingAs($this->admin())->get(route('speaker.calendar'))
            ->assertRedirect(route('admin.dashboard'));
        auth()->logout();
        $this->get(route('speaker.calendar'))->assertRedirect(route('login'));
    }

    public function test_multi_profile_selector_works_on_calendar_page(): void
    {
        $own = $this->publishedSpeaker(['name' => 'নিজের প্রোফাইল']);
        $assisted = $this->publishedSpeaker(['name' => 'সহকারী প্রোফাইল']);
        $assisted->update(['assistant_user_id' => $own->user_id]);

        // Selector submits back to the calendar page itself.
        $this->actingAs($own->user)->get(route('speaker.calendar'))
            ->assertOk()
            ->assertSee('action="'.route('speaker.calendar').'"', false)
            ->assertSee('কোন প্রোফাইল চালাবেন');

        $this->get(route('speaker.calendar', ['speaker_id' => $assisted->id]))
            ->assertOk()
            ->assertSee('প্রোফাইল: <strong class="text-emerald-950">সহকারী প্রোফাইল</strong>', false);
    }

    public function test_month_navigation_and_block_return_to_calendar_page(): void
    {
        $speaker = $this->publishedSpeaker();
        $next = today()->addMonth()->startOfMonth();

        $response = $this->actingAs($speaker->user)
            ->get(route('speaker.calendar', ['month' => $next->format('Y-m')]));
        $response->assertOk();
        $this->assertSame(
            $next->toDateString(),
            $response->viewData('month')->toDateString()
        );

        $date = now()->addDays(7)->toDateString();
        $this->from(route('speaker.calendar'))
            ->post(route('speaker.block'), ['date' => $date, 'blocked' => 1])
            ->assertRedirect(route('speaker.calendar'))
            ->assertSessionHas('status');
        $this->assertSame('blocked', ScheduleSlot::where('speaker_id', $speaker->id)
            ->whereDate('date', $date)->first()?->status);
    }

    public function test_confirm_and_reject_from_calendar_page_return_there(): void
    {
        $speaker = $this->publishedSpeaker();
        $calendar = app(CalendarService::class);
        $toConfirm = $calendar->requestBooking($speaker, $this->organiser(), [
            'date' => now()->addDays(12)->toDateString(), 'district' => 'ঢাকা',
        ]);
        $toReject = $calendar->requestBooking($speaker, $this->organiser(), [
            'date' => now()->addDays(14)->toDateString(), 'district' => 'খুলনা',
        ]);

        $this->actingAs($speaker->user)
            ->from(route('speaker.calendar').'#requests')
            ->post(route('speaker.bookings.confirm', $toConfirm))
            ->assertRedirect(route('speaker.calendar').'#requests');
        $this->assertSame('confirmed', $toConfirm->fresh()->status);

        $this->from(route('speaker.calendar').'#requests')
            ->post(route('bookings.cancel', $toReject), ['reason' => 'ওই দিন ব্যস্ত।'])
            ->assertRedirect(route('speaker.calendar').'#requests');
        $this->assertSame('cancelled', $toReject->fresh()->status);
    }

    public function test_sidebar_links_and_old_notification_urls_point_to_calendar_page(): void
    {
        $speaker = $this->publishedSpeaker();

        $this->actingAs($speaker->user)->get(route('speaker.dashboard'))
            ->assertOk()
            ->assertSee('href="'.route('speaker.calendar').'"', false)
            ->assertSee('href="'.route('speaker.calendar').'#requests"', false)
            ->assertDontSee('href="'.route('speaker.dashboard').'#calendar"', false)
            ->assertDontSee('href="'.route('speaker.dashboard').'#requests"', false);

        // Stored pre-split notification URLs resolve to the new page.
        $controller = app(NotificationController::class);
        $this->assertSame(
            route('speaker.calendar').'#requests',
            $controller->targetUrl($speaker->user, [
                'type' => 'booking_requested',
                'url' => route('speaker.dashboard').'#requests',
            ])
        );
        $this->assertSame(
            route('speaker.calendar').'#calendar',
            $controller->targetUrl($speaker->user, [
                'type' => 'reminder',
                'url' => '/bokta/dashboard#calendar',
            ])
        );
    }

    public function test_speaker_pages_use_clean_shared_patterns(): void
    {
        $speaker = $this->publishedSpeaker();

        foreach ([
            'speaker.dashboard', 'speaker.calendar', 'speaker.profile.edit',
            'speaker.import', 'speaker.premium.index', 'speaker.premium.report',
        ] as $route) {
            $this->actingAs($speaker->user)->get(route($route))
                ->assertOk()
                ->assertSee('eyebrow', false);
        }

        $this->get(route('speaker.profile.edit'))
            ->assertSee('পরিচিতি ও প্রতিষ্ঠান')
            ->assertSee('শিক্ষাগত যোগ্যতা')
            ->assertSee('বিষয় ও জীবনী')
            ->assertSee('speaker-input', false);
    }
}
