<?php

namespace Tests\Feature;

use App\Mail\ContactMessageMail;
use App\Support\SpamGuard;
use App\Models\ContactMessage;
use App\Models\PremiumRequest;
use App\Models\Report;
use App\Models\Speaker;
use App\Models\User;
use App\Notifications\DecisionNotification;
use App\Support\DirectoryCache;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use ZipArchive;

/**
 * Audit-fix area C (13 Dec 2026): directory ranking cache (H8),
 * queued notifications/mail (H9a), SQLite concurrency config (H9b),
 * backup mechanism + terms sections (C2), honeypot + health check
 * (Low). Ranking fairness semantics must be unchanged.
 */
class AuditFixPerformanceTest extends AlochokTestCase
{
    private function directoryOrder(): array
    {
        $html = $this->get(route('speakers.index'))->assertOk()->getContent();
        // First occurrence of each profile link = main-list order
        // (discovery rails repeat real speakers further down).
        preg_match_all('#/bokta/(cache-[a-z-]+)#', $html, $matches);

        return array_values(array_unique($matches[1]));
    }

    public function test_ranking_order_unchanged_and_cached_until_speaker_change(): void
    {
        $incomplete = $this->publishedSpeaker(['name' => 'অসম্পূর্ণ', 'slug' => 'cache-incomplete']);
        $complete = $this->publishedSpeaker([
            'name' => 'সম্পূর্ণ', 'slug' => 'cache-complete',
            'photo_path' => 'speakers/x/photo.jpg', 'institution' => 'নমুনা মাদ্রাসা',
            'bio' => 'সংক্ষিপ্ত জীবনী।', 'experience_years' => 10,
            'education' => [['degree' => 'কামিল', 'institution' => 'নমুনা জামিয়া']],
            'demo_video_url' => 'https://example.com/demo',
            'facebook_url' => 'https://facebook.com/example',
        ]);
        $sample = $this->publishedSpeaker([
            'name' => 'নমুনা', 'slug' => 'cache-sample', 'is_sample' => true,
            'photo_path' => 'speakers/x/photo.jpg', 'institution' => 'নমুনা মাদ্রাসা',
            'bio' => 'সংক্ষিপ্ত জীবনী।', 'experience_years' => 10,
        ]);

        // Fair order: complete real first, sample last despite basics.
        $first = $this->directoryOrder();
        $this->assertSame(
            ['cache-complete', 'cache-incomplete', 'cache-sample'],
            array_values(array_intersect($first, ['cache-complete', 'cache-incomplete', 'cache-sample']))
        );

        // Cache hit proof: change the DB behind Eloquent's back
        // (no model event) — the cached order must not move.
        DB::table('speakers')->where('id', $incomplete->id)->update([
            'photo_path' => 'speakers/x/photo.jpg', 'institution' => 'নমুনা মাদ্রাসা',
            'bio' => 'সংক্ষিপ্ত জীবনী।', 'experience_years' => 10,
            'education' => json_encode([['degree' => 'কামিল', 'institution' => 'নমুনা জামিয়া']]),
            'demo_video_url' => 'https://example.com/demo',
            'facebook_url' => 'https://facebook.com/example',
            'updated_at' => now(),
        ]);
        $this->assertSame($first, $this->directoryOrder());

        // Invalidation proof: a real speaker save bumps the version
        // and the next request re-scores (both now complete; the
        // previously-incomplete one must no longer be pinned second
        // by the stale cache — order may rotate, sample stays last).
        $version = DirectoryCache::version();
        $incomplete->refresh()->save();
        $this->assertGreaterThan($version, DirectoryCache::version());
        $after = $this->directoryOrder();
        $this->assertSame('cache-sample', end($after));
        $this->assertEqualsCanonicalizing(
            ['cache-complete', 'cache-incomplete'],
            array_slice($after, 0, 2)
        );
    }

    public function test_unpublish_delete_and_restore_invalidate_cache(): void
    {
        $speaker = $this->publishedSpeaker(['slug' => 'cache-visibility']);
        $this->assertContains('cache-visibility', $this->directoryOrder());

        $speaker->forceFill(['status' => 'draft'])->save();
        $this->assertNotContains('cache-visibility', $this->directoryOrder());

        $speaker->forceFill(['status' => 'published'])->save();
        $this->assertContains('cache-visibility', $this->directoryOrder());

        $speaker->delete();
        $this->assertNotContains('cache-visibility', $this->directoryOrder());

        $speaker->restore();
        $this->assertContains('cache-visibility', $this->directoryOrder());
    }

    public function test_premium_request_change_bumps_cache_version(): void
    {
        $speaker = $this->publishedSpeaker();
        $version = DirectoryCache::version();

        PremiumRequest::create([
            'speaker_id' => $speaker->id,
            'premium_plan_id' => $this->premiumPlan()->id,
            'user_id' => $speaker->user_id,
            'status' => 'approved',
            'payment_method' => 'bkash',
            'trx_id' => 'CACHE-TEST-1',
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDays(29),
        ]);

        $this->assertGreaterThan($version, DirectoryCache::version());
    }

    public function test_directory_indexes_exist(): void
    {
        foreach ([
            'speakers' => ['speakers_directory_category_index', 'speakers_directory_division_index',
                'speakers_directory_sample_index', 'speakers_division_id_index', 'speakers_category_index'],
            'premium_requests' => ['premium_requests_active_index'],
            'schedule_slots' => ['schedule_slots_date_status_index'],
            'bookings' => ['bookings_speaker_status_index'],
            'reviews' => ['reviews_speaker_status_index'],
            'questions' => ['questions_speaker_created_index'],
        ] as $table => $indexes) {
            foreach ($indexes as $index) {
                $this->assertTrue(Schema::hasIndex($table, $index), "{$table}.{$index} missing");
            }
        }
    }

    public function test_all_notifications_are_queued(): void
    {
        foreach (glob(app_path('Notifications/*.php')) as $file) {
            $class = 'App\\Notifications\\'.basename($file, '.php');
            $this->assertTrue(
                is_subclass_of($class, ShouldQueue::class),
                "{$class} must implement ShouldQueue"
            );
        }

        Queue::fake();
        $user = $this->organiser();
        $user->notify(new DecisionNotification('test', 'শিরোনাম', 'বার্তা'));
        Queue::assertPushed(SendQueuedNotifications::class);
    }

    public function test_contact_mail_is_queued_not_sent_synchronously(): void
    {
        Mail::fake();

        $this->post(route('contact.store'), [
            'name' => 'পরীক্ষক', 'email' => 'tester@example.com',
            'subject' => 'other', 'message' => 'আসসালামু আলাইকুম', 'website' => '',
            'form_started_at' => SpamGuard::timestampField(now()->subSeconds(10)->timestamp),
        ])->assertRedirect();

        $this->assertSame(1, ContactMessage::count());
        Mail::assertQueued(ContactMessageMail::class);
        Mail::assertNothingSent();
    }

    public function test_sqlite_concurrency_config(): void
    {
        $sqlite = config('database.connections.sqlite');
        $this->assertSame('WAL', $sqlite['journal_mode']);
        $this->assertSame(5000, (int) $sqlite['busy_timeout']);
        $this->assertSame('NORMAL', $sqlite['synchronous']);
        $this->assertTrue((bool) $sqlite['foreign_key_constraints']);
        // MySQL stays ready for the live decision.
        $this->assertSame('mysql', config('database.connections.mysql.driver'));
    }

    public function test_backup_command_creates_zip_and_prunes_old(): void
    {
        $root = storage_path('framework/testing/backup-'.uniqid());
        File::ensureDirectoryExists($root.'/private');
        File::ensureDirectoryExists($root.'/public');
        File::put($root.'/private/nid.txt', 'private-doc');
        File::put($root.'/public/photo.txt', 'public-photo');
        config([
            'backup.private_path' => $root.'/private',
            'backup.public_path' => $root.'/public',
        ]);

        // Three older archives; keep=2 must prune down to 2 total.
        File::ensureDirectoryExists($root.'/backups');
        foreach (['2026-01-01-030000', '2026-01-02-030000', '2026-01-03-030000'] as $stamp) {
            File::put($root."/backups/alochok-backup-{$stamp}.zip", 'old');
        }

        // VACUUM INTO cannot run inside RefreshDatabase's wrapping
        // transaction (production runs it standalone via cron).
        DB::commit();
        $this->artisan('alochok:backup', ['--path' => $root.'/backups', '--keep' => 2])
            ->assertExitCode(0);

        $archives = glob($root.'/backups/alochok-backup-*.zip');
        $this->assertCount(2, $archives);

        $newest = collect($archives)->sort()->last();
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($newest));
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $names[] = $zip->getNameIndex($i);
        }
        $zip->close();
        $this->assertContains('database/database.sqlite', $names);
        $this->assertContains('private-documents/nid.txt', $names);
        $this->assertContains('public-uploads/photo.txt', $names);

        File::deleteDirectory($root);
    }

    public function test_honeypot_rejects_bots_on_registration_contact_and_report(): void
    {
        // Registration
        $this->post(route('register.store'), [
            'name' => 'বট', 'email' => 'bot@example.com', 'role' => 'organiser',
            'password' => 'password123', 'password_confirmation' => 'password123',
            'website' => 'https://spam.example',
        ])->assertSessionHasErrors('website');
        $this->assertSame(0, User::where('email', 'bot@example.com')->count());

        // Contact
        $this->post(route('contact.store'), [
            'name' => 'বট', 'email' => 'bot@example.com', 'message' => 'স্প্যাম',
            'website' => 'https://spam.example',
        ])->assertSessionHasErrors('website');
        $this->assertSame(0, ContactMessage::count());

        // Report
        $speaker = $this->publishedSpeaker(['slug' => 'honeypot-target']);
        $this->post(route('reports.store', $speaker->slug), [
            'reason' => 'স্প্যাম', 'website' => 'https://spam.example',
        ])->assertSessionHasErrors('website');
        $this->assertSame(0, Report::count());

        // Empty honeypot still works (real person).
        $this->post(route('reports.store', $speaker->slug), [
            'reason' => 'আসল অভিযোগ', 'website' => '',
        ])->assertRedirect();
        $this->assertSame(1, Report::count());
    }

    public function test_health_check_is_minimal(): void
    {
        $response = $this->get('/up')->assertOk();
        $this->assertStringNotContainsString('sqlite', $response->getContent());
        $this->assertStringNotContainsString('APP_KEY', $response->getContent());
    }

    public function test_terms_cover_payment_refund_and_premium_honestly(): void
    {
        $this->get(route('terms.show'))
            ->assertOk()
            ->assertSee('পেমেন্ট')
            ->assertSee('ফেরত')
            ->assertSee('প্রিমিয়াম')
            ->assertSee('খসড়া মূল্য')
            ->assertSee('এখনো প্রকাশিত হয়নি');
    }
}
