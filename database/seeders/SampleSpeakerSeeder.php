<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\ChatThread;
use App\Models\District;
use App\Models\Division;
use App\Models\Review;
use App\Models\Speaker;
use App\Models\User;
use App\Services\ReminderService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * FIVE clearly-marked SAMPLE speakers for testing only.
 *
 * These are NOT real people: names are "নমুনা বক্তা ০১" etc., with
 * no real degrees, no real demo links, no real schedules. Every
 * sample is flagged is_sample=true and shown with a "নমুনা তথ্য"
 * badge. The real 20–30 speakers come from later — never invent a
 * real person here.
 *
 * SECURITY: sample accounts get a random, unguessable password on
 * every seed run (never a known one like "password"), so the seeded
 * verified+published sample profiles can never be logged into.
 * Re-seeding also rotates the password of already-seeded samples,
 * closing the hole on databases seeded with the old known password.
 */
class SampleSpeakerSeeder extends Seeder
{
    public function run(): void
    {
        $samples = [
            [
                'name' => 'নমুনা বক্তা ০১', 'name_en' => 'Sample Speaker 01',
                'slug' => 'nomuna-bokta-01', 'designation' => 'খতিব ও শিক্ষক',
                'institution' => 'নমুনা মসজিদ ও মাদ্রাসা', 'district' => 'dhaka',
                'topics' => ['tafsir', 'seerat'], 'fee_type' => 'negotiable',
                'education' => [['degree' => 'নমুনা ডিগ্রি', 'institution' => 'নমুনা প্রতিষ্ঠান', 'year' => 2015]],
                'experience_years' => 10,
                'bio' => 'এটি একটি নমুনা প্রোফাইল — পরীক্ষার জন্য তৈরি। আসল বক্তা নন।',
            ],
            [
                'name' => 'নমুনা বক্তা ০২', 'name_en' => 'Sample Speaker 02',
                'slug' => 'nomuna-bokta-02', 'designation' => 'মুহাদ্দিস',
                'institution' => 'নমুনা জামিয়া', 'district' => 'chattogram',
                'topics' => ['hadith', 'fiqh'], 'fee_type' => 'fixed',
                'fee_online' => 3000, 'fee_inperson' => 5000,
                'education' => [['degree' => 'নমুনা ডিগ্রি', 'institution' => 'নমুনা প্রতিষ্ঠান', 'year' => 2012]],
                'experience_years' => 14,
                'bio' => 'এটি একটি নমুনা প্রোফাইল — পরীক্ষার জন্য তৈরি। আসল বক্তা নন।',
            ],
            [
                'name' => 'নমুনা বক্তা ০৩', 'name_en' => 'Sample Speaker 03',
                'slug' => 'nomuna-bokta-03', 'designation' => 'ইসলামি আলোচক',
                'institution' => null, 'district' => 'mymensingh',
                'topics' => ['youth', 'family'], 'fee_type' => 'free',
                'education' => [['degree' => 'নমুনা ডিগ্রি', 'institution' => 'নমুনা প্রতিষ্ঠান', 'year' => 2018]],
                'experience_years' => 6,
                'bio' => 'এটি একটি নমুনা প্রোফাইল — পরীক্ষার জন্য তৈরি। আসল বক্তা নন।',
            ],
            [
                'name' => 'নমুনা বক্তা ০৪', 'name_en' => 'Sample Speaker 04',
                'slug' => 'nomuna-bokta-04', 'designation' => 'কারী ও শিক্ষক',
                'institution' => 'নমুনা হিফজ মাদ্রাসা', 'district' => 'sylhet',
                'topics' => ['quran', 'tafsir'], 'fee_type' => 'negotiable',
                'education' => [['degree' => 'নমুনা ডিগ্রি', 'institution' => 'নমুনা প্রতিষ্ঠান', 'year' => 2010]],
                'experience_years' => 16,
                'bio' => 'এটি একটি নমুনা প্রোফাইল — পরীক্ষার জন্য তৈরি। আসল বক্তা নন।',
            ],
            [
                'name' => 'নমুনা বক্তা ০৫', 'name_en' => 'Sample Speaker 05',
                'slug' => 'nomuna-bokta-05', 'designation' => 'আলোচক',
                'institution' => null, 'district' => 'rajshahi',
                'topics' => ['aqidah', 'family'], 'fee_type' => 'fixed',
                'fee_online' => 2000, 'fee_inperson' => 4000,
                'education' => [['degree' => 'নমুনা ডিগ্রি', 'institution' => 'নমুনা প্রতিষ্ঠান', 'year' => 2016]],
                'experience_years' => 8,
                'bio' => 'এটি একটি নমুনা প্রোফাইল — পরীক্ষার জন্য তৈরি। আসল বক্তা নন।',
            ],
        ];

        foreach ($samples as $data) {
            $district = District::where('slug', $data['district'])->first();
            $user = User::firstOrCreate(
                ['email' => $data['slug'].'@sample.alochok.test'],
                ['name' => $data['name'], 'password' => Hash::make(Str::random(64)), 'role' => 'speaker'],
            );
            // Rotate on every run: an existing sample account (e.g.
            // seeded earlier with a known password) becomes unusable.
            $user->forceFill(['password' => Hash::make(Str::random(64))])->save();
            Speaker::firstOrCreate(['slug' => $data['slug']], [
                'user_id' => $user->id,
                'name' => $data['name'],
                'name_en' => $data['name_en'],
                'designation' => $data['designation'],
                'institution' => $data['institution'],
                'division_id' => $district?->division_id,
                'district_id' => $district?->id,
                'topics' => $data['topics'],
                'bio' => $data['bio'],
                'education' => $data['education'],
                'experience_years' => $data['experience_years'],
                'fee_type' => $data['fee_type'],
                'fee_online' => $data['fee_online'] ?? null,
                'fee_inperson' => $data['fee_inperson'] ?? null,
                'verified' => true,
                'verified_at' => now(),
                'verified_what' => ['identity', 'degree', 'institution', 'social'],
                'reverify_due_at' => now()->addYear(),
                'status' => 'published',
                'is_sample' => true,
            ]);
        }

        // Demo calendar + booking flow on sample 01 (clearly sample data).
        $speaker = Speaker::where('slug', 'nomuna-bokta-01')->first();
        $organiser = User::firstOrCreate(
            ['email' => 'sample-organiser@alochok.test'],
            ['name' => 'নমুনা আয়োজক', 'password' => Hash::make(Str::random(64)), 'role' => 'organiser', 'phone' => '01000000000'],
        );
        $organiser->forceFill(['password' => Hash::make(Str::random(64))])->save();
        if ($speaker && ! Booking::where('speaker_id', $speaker->id)->exists()) {
            $speaker->slots()->create(['date' => now()->addDays(3)->toDateString(), 'status' => 'booked', 'district' => 'ঢাকা', 'note' => 'sample']);
            $speaker->slots()->create(['date' => now()->addDays(5)->toDateString(), 'status' => 'blocked', 'note' => 'sample']);
            $booking = Booking::create([
                'speaker_id' => $speaker->id, 'organiser_id' => $organiser->id,
                'date' => now()->addDays(10)->toDateString(), 'status' => 'confirmed',
                'event_type' => 'মাহফিল', 'district' => 'ঢাকা', 'venue' => 'নমুনা মাঠ',
                'contact_phone' => '01000000000', 'contact_email' => 'sample-organiser@alochok.test',
                'confirmed_at' => now(),
            ]);
            $speaker->slots()->create(['date' => $booking->date->toDateString(), 'status' => 'booked', 'booking_id' => $booking->id, 'district' => 'ঢাকা']);
            app(ReminderService::class)->scheduleFor($booking);

            $done = Booking::create([
                'speaker_id' => $speaker->id, 'organiser_id' => $organiser->id,
                'date' => now()->subDays(5)->toDateString(), 'status' => 'completed',
                'event_type' => 'সেমিনার', 'district' => 'ঢাকা',
                'contact_phone' => '01000000000', 'contact_email' => 'sample-organiser@alochok.test',
                'confirmed_at' => now()->subDays(6),
            ]);
            Review::create([
                'speaker_id' => $speaker->id, 'booking_id' => $done->id, 'organiser_id' => $organiser->id,
                'rating' => 5, 'punctual' => true, 'communication' => 5, 'would_recommend' => true,
                'body' => 'নমুনা রিভিউ — পরীক্ষার জন্য।', 'status' => 'approved',
            ]);

            $thread = ChatThread::create([
                'speaker_id' => $speaker->id, 'organiser_id' => $organiser->id,
                'booking_id' => $booking->id, 'subject' => 'বুকিং — '.$booking->date->format('d M Y'),
                'last_message_at' => now(),
            ]);
            $thread->messages()->create(['user_id' => $organiser->id, 'body' => 'আসসালামু আলাইকুম, অনুষ্ঠানের সময় নিয়ে কথা বলতে চাই। (নমুনা বার্তা)']);
        }
    }
}
