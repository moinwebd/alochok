<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\PremiumPlan;
use App\Models\Speaker;
use App\Models\User;
use App\Services\CalendarService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class AlochokTestCase extends TestCase
{
    use RefreshDatabase;

    protected function admin(): User
    {
        return User::factory()->create(['is_admin' => true, 'role' => 'speaker']);
    }

    protected function organiser(): User
    {
        return User::factory()->create(['role' => 'organiser']);
    }

    protected function speakerUser(): User
    {
        return User::factory()->create(['role' => 'speaker']);
    }

    protected function premiumPlan(array $overrides = []): PremiumPlan
    {
        return PremiumPlan::create(array_merge([
            'name' => 'প্রিমিয়াম — মাসিক',
            'name_en' => 'Premium — Monthly',
            'price_bdt' => 500,
            'duration_days' => 30,
            'is_active' => true,
            'is_draft' => true,
        ], $overrides));
    }

    /** A confirmed booking 30 days out, via the real calendar service. */
    protected function confirmedBooking(Speaker $speaker, ?User $organiser = null): Booking
    {
        $organiser ??= $this->organiser();
        $calendar = app(CalendarService::class);
        $booking = $calendar->requestBooking($speaker, $organiser, [
            'date' => now()->addDays(30)->toDateString(),
            'district' => 'ঢাকা',
        ]);

        return $calendar->confirmBooking($booking, $this->admin());
    }

    protected function publishedSpeaker(array $overrides = []): Speaker
    {
        $owner = $this->speakerUser();
        return Speaker::create(array_merge([
            'user_id' => $owner->id,
            'name' => 'পরীক্ষা বক্তা',
            'name_en' => 'Test Speaker',
            'slug' => 'test-speaker-'.uniqid(),
            'designation' => 'খতিব',
            'topics' => ['tafsir'],
            'fee_type' => 'negotiable',
            'verified' => true,
            'verified_at' => now(),
            'verified_what' => ['identity', 'degree', 'institution', 'social'],
            'status' => 'published',
        ], $overrides));
    }
}
