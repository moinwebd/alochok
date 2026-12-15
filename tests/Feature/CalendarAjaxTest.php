<?php

namespace Tests\Feature;

use App\Models\ScheduleSlot;
use App\Models\Speaker;

/**
 * Calendar without full page refresh (Moin, 15 Dec 2026):
 * month navigation fetches only the calendar partial
 * (X-Calendar-Fragment), the speaker block/unblock form answers
 * JSON for fetch and keeps the plain POST + redirect behaviour
 * without JS. Access rules are identical on both paths.
 */
class CalendarAjaxTest extends AlochokTestCase
{
    private function fragmentHeaders(): array
    {
        return ['X-Calendar-Fragment' => '1', 'X-Requested-With' => 'XMLHttpRequest'];
    }

    public function test_speaker_calendar_fragment_returns_partial_only_for_requested_month(): void
    {
        $speaker = $this->publishedSpeaker();
        $nextMonth = today()->addMonth();
        ScheduleSlot::create([
            'speaker_id' => $speaker->id,
            'date' => $nextMonth->copy()->day(10)->toDateString(),
            'status' => 'blocked',
        ]);

        $response = $this->actingAs($speaker->user)
            ->withHeaders($this->fragmentHeaders())
            ->get(route('speaker.calendar', ['month' => $nextMonth->format('Y-m')]));

        $response->assertOk()
            ->assertSee('data-calendar data-calendar-month="'.$nextMonth->format('Y-m').'"', false)
            ->assertSee('data-calendar-nav="prev"', false)
            ->assertSee('data-action="unblock"', false)
            // Partial only: no page shell, summary or other sections.
            ->assertDontSee('আমার ক্যালেন্ডার')
            ->assertDontSee('id="block-form"', false)
            ->assertDontSee('অপেক্ষমাণ তালিকা');
    }

    public function test_speaker_calendar_fragment_clamps_month_bounds(): void
    {
        $speaker = $this->publishedSpeaker();

        $this->actingAs($speaker->user)
            ->withHeaders($this->fragmentHeaders())
            ->get(route('speaker.calendar', ['month' => today()->subMonths(3)->format('Y-m')]))
            ->assertOk()
            ->assertSee('data-calendar-month="'.today()->format('Y-m').'"', false)
            ->assertDontSee('data-calendar-nav="prev"', false);

        $max = today()->addMonths(24);
        $this->actingAs($speaker->user)
            ->withHeaders($this->fragmentHeaders())
            ->get(route('speaker.calendar', ['month' => today()->addMonths(40)->format('Y-m')]))
            ->assertOk()
            ->assertSee('data-calendar-month="'.$max->format('Y-m').'"', false)
            ->assertDontSee('data-calendar-nav="next"', false);
    }

    public function test_speaker_calendar_fragment_requires_speaker_access(): void
    {
        // Guest: auth middleware sends them to login, never data.
        $this->withHeaders($this->fragmentHeaders())
            ->get(route('speaker.calendar'))
            ->assertRedirect(route('login'));

        // Organiser (not an assistant): 403 JSON so JS falls back
        // to the plain link, which shows the proper redirect.
        $this->actingAs($this->organiser())
            ->withHeaders($this->fragmentHeaders())
            ->get(route('speaker.calendar'))
            ->assertForbidden()
            ->assertJsonStructure(['message']);

        // Speaker account without a verified profile: same 403.
        $this->actingAs($this->speakerUser())
            ->withHeaders($this->fragmentHeaders())
            ->get(route('speaker.calendar'))
            ->assertForbidden();
    }

    public function test_assistant_can_load_speaker_calendar_fragment(): void
    {
        $speaker = $this->publishedSpeaker();
        $assistant = $this->speakerUser();
        $speaker->update(['assistant_user_id' => $assistant->id]);

        $this->actingAs($assistant)
            ->withHeaders($this->fragmentHeaders())
            ->get(route('speaker.calendar'))
            ->assertOk()
            ->assertSee('data-calendar', false);
    }

    public function test_public_profile_fragment_returns_partial_only_without_counting_view(): void
    {
        $speaker = $this->publishedSpeaker();
        $before = (int) $speaker->views_count;
        $nextMonth = today()->addMonth();

        $response = $this->withHeaders($this->fragmentHeaders())
            ->get(route('speakers.show', ['speaker' => $speaker->slug, 'month' => $nextMonth->format('Y-m')]));

        $response->assertOk()
            ->assertSee('data-calendar data-calendar-month="'.$nextMonth->format('Y-m').'"', false)
            ->assertSee('data-book-date=', false)
            ->assertDontSee('শিডিউল ক্যালেন্ডার — আগামী ২৪ মাস')
            ->assertDontSee('id="booking-form"', false);

        $this->assertSame($before, (int) $speaker->fresh()->views_count);
    }

    public function test_public_profile_fragment_404_for_unpublished_speaker(): void
    {
        $speaker = $this->publishedSpeaker();
        $speaker->forceFill(['status' => 'draft'])->save();

        $this->withHeaders($this->fragmentHeaders())
            ->get(route('speakers.show', $speaker->slug))
            ->assertNotFound();
    }

    public function test_block_day_ajax_returns_message_and_refreshed_calendar(): void
    {
        $speaker = $this->publishedSpeaker();
        $date = today()->addDays(5);

        $response = $this->actingAs($speaker->user)
            ->postJson(route('speaker.block'), [
                'date' => $date->toDateString(),
                'blocked' => 1,
                'calendar_month' => $date->format('Y-m'),
            ]);

        $response->assertOk()
            ->assertJsonPath('message', 'ক্যালেন্ডার হালনাগাদ হয়েছে।')
            ->assertJsonPath('month', $date->format('Y-m'));
        $html = $response->json('calendar_html');
        $this->assertStringContainsString('data-calendar', $html);
        $this->assertStringContainsString(
            'data-date="'.$date->toDateString().'" data-action="unblock"',
            $html
        );
        // Month links inside the POST response must point at the
        // calendar page, never at the form action, and must not
        // leak the CSRF token or form fields.
        $this->assertStringContainsString(route('speaker.calendar').'?month=', $html);
        $this->assertStringNotContainsString('_token', $html);
        $this->assertTrue(ScheduleSlot::where('speaker_id', $speaker->id)
            ->whereDate('date', $date->toDateString())
            ->where('status', 'blocked')->exists());
    }

    public function test_block_range_ajax_reports_changed_days(): void
    {
        $speaker = $this->publishedSpeaker();
        $from = today()->addDays(3);
        $to = today()->addDays(5);

        $this->actingAs($speaker->user)
            ->postJson(route('speaker.block'), [
                'date' => $from->toDateString(),
                'date_to' => $to->toDateString(),
                'blocked' => 1,
                'calendar_month' => $from->format('Y-m'),
            ])
            ->assertOk()
            ->assertJsonPath('message', '3টি দিন বন্ধ করা হয়েছে।');

        $this->assertSame(3, ScheduleSlot::where('speaker_id', $speaker->id)
            ->where('status', 'blocked')->count());
    }

    public function test_block_day_ajax_validation_errors_are_bengali_json(): void
    {
        $speaker = $this->publishedSpeaker();

        // Past date cannot be blocked.
        $this->actingAs($speaker->user)
            ->postJson(route('speaker.block'), [
                'date' => today()->subDay()->toDateString(),
                'blocked' => 1,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('date');

        // Booked day cannot be blocked (CalendarService conflict).
        $booked = today()->addDays(7);
        ScheduleSlot::create([
            'speaker_id' => $speaker->id,
            'date' => $booked->toDateString(),
            'status' => 'booked',
            'note' => 'imported',
        ]);
        $this->actingAs($speaker->user)
            ->postJson(route('speaker.block'), [
                'date' => $booked->toDateString(),
                'blocked' => 1,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('date');
    }

    public function test_block_day_ajax_permission_rules(): void
    {
        $speaker = $this->publishedSpeaker();
        $date = today()->addDays(4)->toDateString();

        // Organiser cannot block anyone's calendar.
        $this->actingAs($this->organiser())
            ->postJson(route('speaker.block'), ['date' => $date, 'blocked' => 1])
            ->assertForbidden();

        // Assistant keeps the block permission (audit H7 scope).
        $assistant = $this->speakerUser();
        $speaker->update(['assistant_user_id' => $assistant->id]);
        $this->actingAs($assistant)
            ->postJson(route('speaker.block'), ['date' => $date, 'blocked' => 1])
            ->assertOk();
        $this->assertTrue(ScheduleSlot::where('speaker_id', $speaker->id)
            ->whereDate('date', $date)
            ->where('status', 'blocked')->exists());
    }

    public function test_block_day_without_js_still_redirects_with_status(): void
    {
        $speaker = $this->publishedSpeaker();
        $date = today()->addDays(6)->toDateString();

        $this->actingAs($speaker->user)
            ->from(route('speaker.calendar'))
            ->post(route('speaker.block'), ['date' => $date, 'blocked' => 1])
            ->assertRedirect(route('speaker.calendar'))
            ->assertSessionHas('status', 'ক্যালেন্ডার হালনাগাদ হয়েছে।');

        // And the full page still renders the wrap + form hooks.
        $this->actingAs($speaker->user)
            ->get(route('speaker.calendar'))
            ->assertOk()
            ->assertSee('data-calendar-wrap', false)
            ->assertSee('data-calendar-swap', false)
            ->assertSee('data-block-form', false)
            ->assertSee('data-calendar-result', false);
    }

    public function test_public_profile_page_has_calendar_wrap_hooks(): void
    {
        $speaker = $this->publishedSpeaker();

        $this->get(route('speakers.show', $speaker->slug))
            ->assertOk()
            ->assertSee('data-calendar-wrap', false)
            ->assertSee('data-calendar-live', false)
            ->assertSee('data-calendar-nav="next"', false);
    }
}
