<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\PremiumPlan;
use App\Models\Speaker;
use App\Models\User;
use App\Services\CalendarService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

abstract class AlochokTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Payee numbers are "configured" in tests (H5 gate): tests
        // for the unconfigured case override these explicitly.
        config([
            'payments.bkash_number' => '01700000001',
            'payments.nagad_number' => '01700000002',
        ]);
    }

    /** Fill the premium strip basics (photo/bio) on a speaker. */
    protected function makePremiumEligible(Speaker $speaker): Speaker
    {
        $speaker->update([
            'photo_path' => $speaker->photo_path ?: 'speakers/test/photo.jpg',
            'bio' => $speaker->bio ?: 'সংক্ষিপ্ত জীবনী।',
        ]);

        return $speaker->fresh();
    }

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

    /** NID upload is mandatory on the application form. */
    protected function nidFile(): UploadedFile
    {
        return UploadedFile::fake()->create('nid.pdf', 100, 'application/pdf');
    }

    protected function premiumPlan(array $overrides = []): PremiumPlan
    {
        return PremiumPlan::create(array_merge([
            'name' => 'প্রিমিয়াম — মাসিক',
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
        $attributes = array_merge([
            'user_id' => $owner->id,
            'name' => 'পরীক্ষা বক্তা',
            'slug' => 'test-speaker-'.uniqid(),
            'designation' => 'খতিব',
            'topics' => ['tafsir'],
            'fee_type' => 'negotiable',
            'verified' => true,
            'verified_at' => now(),
            'verified_what' => ['identity', 'degree', 'institution', 'social'],
            'status' => 'published',
        ], $overrides);
        // verified/status are not mass-assignable (audit LOW).
        $verified = $attributes['verified'] ?? false;
        $status = $attributes['status'] ?? 'draft';
        unset($attributes['verified'], $attributes['status']);
        $speaker = Speaker::create($attributes);
        $speaker->forceFill(['verified' => $verified, 'status' => $status])->save();

        return $speaker;
    }
}
