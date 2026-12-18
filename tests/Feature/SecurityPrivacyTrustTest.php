<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\Question;
use App\Models\Speaker;
use App\Models\User;
use App\Models\VerificationApplication;
use App\Services\CalendarService;
use App\Support\AdminGuard;
use App\Support\ImageUpload;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Audit 13 Dec 2026 — Area A: security / privacy / trust fixes.
 * C1, H1, H4, H6, H7, M1–M3, M9–M12 + LOW items.
 */
class SecurityPrivacyTrustTest extends AlochokTestCase
{
    // ---------- C1: private disk ----------

    public function test_private_disk_is_configured_private_and_not_public(): void
    {
        $disk = config('filesystems.disks.private');
        $this->assertNotNull($disk, 'private disk must exist (audit C1)');
        $this->assertSame('local', $disk['driver']);
        $this->assertSame(storage_path('app/private'), $disk['root']);
        $this->assertFalse($disk['serve']);
        $this->assertSame('private', $disk['visibility']);
        $this->assertArrayNotHasKey('url', $disk);
    }

    public function test_document_upload_and_admin_download_roundtrip_on_real_disk(): void
    {
        // Real disk config, only the root is redirected to a temp
        // dir so the test does not write into storage/. No
        // Storage::fake('private') — that hid the missing config.
        $root = sys_get_temp_dir().'/alochok-private-'.uniqid();
        config(['filesystems.disks.private.root' => $root]);
        Storage::purge('private');

        $user = $this->speakerUser(); // factory email is verified
        $this->actingAs($user)->post(route('applications.store'), [
            'name' => 'নথি বক্তা',
            'topics' => ['tafsir'],
            'nid_document' => UploadedFile::fake()->image('nid.jpg', 40, 40),
            'consent' => '1',
        ])->assertRedirect(route('speaker.dashboard'))->assertSessionHasNoErrors();

        $application = VerificationApplication::firstOrFail();
        $this->assertNotNull($application->nid_document_path);
        $this->assertTrue(Storage::disk('private')->exists($application->nid_document_path));
        $this->assertFileExists($root.'/'.$application->nid_document_path);

        // No public URL / public reachability for the document.
        $this->get('/storage/'.$application->nid_document_path)->assertNotFound();
        $this->actingAs($user)
            ->get(route('admin.verification.document', [$application, 'nid']))
            ->assertForbidden();

        $this->actingAs($this->admin())
            ->get(route('admin.verification.document', [$application, 'nid']))
            ->assertOk();

        Storage::disk('private')->deleteDirectory('verification');
        @rmdir($root);
    }

    public function test_failed_document_upload_leaves_no_stuck_application(): void
    {
        // Point the private root at a regular file: storing must fail.
        $blocker = tempnam(sys_get_temp_dir(), 'alochok-blocker-');
        config(['filesystems.disks.private.root' => $blocker.'/sub']);
        Storage::purge('private');

        $user = $this->speakerUser();
        $this->actingAs($user)->post(route('applications.store'), [
            'name' => 'আটকে যাওয়া বক্তা',
            'nid_document' => UploadedFile::fake()->image('nid.jpg', 40, 40),
            'consent' => '1',
        ])->assertServerError();

        // Atomic: neither profile nor pending application survives,
        // so the applicant can simply try again.
        $this->assertSame(0, Speaker::count());
        $this->assertSame(0, VerificationApplication::count());
        @unlink($blocker);
    }

    // ---------- H1: JSON-LD stored XSS ----------

    public function test_profile_json_ld_neutralizes_script_breakout_in_bio(): void
    {
        $speaker = $this->publishedSpeaker([
            'bio' => '</script><script>alert(1)</script>',
            'designation' => 'খতিব "><script>alert(2)</script>',
        ]);

        $this->get(route('speakers.show', $speaker->slug))
            ->assertOk()
            ->assertDontSee('</script><script>alert(1)</script>', false)
            ->assertDontSee('"><script>alert(2)</script>', false)
            ->assertSee('\u003C/script\u003E', false);
    }

    public function test_blog_json_ld_neutralizes_script_breakout_in_title(): void
    {
        $post = BlogPost::create([
            'author_id' => $this->admin()->id,
            'title' => '</script><script>alert(3)</script>',
            'slug' => 'xss-post-'.uniqid(),
            'body' => 'লেখা',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->get(route('blog.show', $post->slug))
            ->assertOk()
            ->assertDontSee('</script><script>alert(3)</script>', false)
            ->assertSee('\u003C/script\u003E', false);
    }

    // ---------- H4: post-verification re-review flag ----------

    public function test_verified_identity_edit_flags_re_review_and_admin_can_clear(): void
    {
        $admin = $this->admin();
        $speaker = $this->publishedSpeaker(['designation' => 'খতিব', 'bio' => 'জীবনী']);

        $this->actingAs($speaker->user)->post(route('speaker.profile.update'), [
            'designation' => 'নতুন পদবি',
            'topics' => ['tafsir'],
            'bio' => 'জীবনী',
        ])->assertSessionHasNoErrors();

        $speaker->refresh();
        $this->assertTrue($speaker->verified, 'badge stays up during re-review');
        $this->assertTrue($speaker->needs_re_review);
        $this->assertContains('designation', $speaker->re_review_fields);
        $this->assertNotNull($speaker->re_review_requested_at);
        // Admin was notified in-app.
        $this->assertTrue($admin->notifications()->where('type', 'like', '%DecisionNotification%')->exists());

        $this->actingAs($admin)->get(route('admin.speakers.index', ['re_review' => 1]))
            ->assertOk()->assertSee('আবার দেখুন')->assertSee($speaker->name);
        $this->actingAs($admin)->get(route('admin.speakers.show', $speaker))
            ->assertOk()->assertSee('আবার দেখুন — যাচাইয়ের পর তথ্য বদলেছে')->assertSee('পদবি');

        $this->actingAs($admin)->post(route('admin.speakers.clear_re_review', $speaker))
            ->assertSessionHasNoErrors();
        $speaker->refresh();
        $this->assertFalse($speaker->needs_re_review);
        $this->assertNull($speaker->re_review_fields);
    }

    public function test_non_identity_edit_and_unverified_edit_do_not_flag(): void
    {
        $speaker = $this->publishedSpeaker(['experience_years' => 5]);
        $this->actingAs($speaker->user)->post(route('speaker.profile.update'), [
            'designation' => $speaker->designation,
            'topics' => ['tafsir'],
            'experience_years' => 6,
            'online_available' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertFalse($speaker->fresh()->needs_re_review);

        $unverified = $this->publishedSpeaker(['verified' => false, 'status' => 'draft', 'designation' => 'খতিব']);
        $this->actingAs($unverified->user)->post(route('speaker.profile.update'), [
            'designation' => 'বদলানো পদবি',
            'topics' => ['tafsir'],
        ])->assertSessionHasNoErrors();
        $this->assertFalse($unverified->fresh()->needs_re_review);
    }

    // ---------- H6: email verification ----------

    public function test_registration_sends_verification_and_unverified_can_browse_and_login(): void
    {
        Notification::fake();
        $this->post(route('register.store'), [
            'name' => 'নতুন আয়োজক',
            'email' => 'new-organiser@test.local',
            'password' => 'Porikkha123',
            'password_confirmation' => 'Porikkha123',
            'role' => 'organiser',
        ])->assertRedirect(route('organiser.dashboard'));

        $user = User::where('email', 'new-organiser@test.local')->firstOrFail();
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, \App\Notifications\QueuedVerifyEmail::class); // queued subclass (H9a)

        $this->actingAs($user)->get(route('home'))->assertOk();
        $this->actingAs($user)->get(route('verification.notice'))
            ->assertOk()->assertSee('ইমেইল যাচাই করুন');
        $this->actingAs($user)->post(route('verification.send'))
            ->assertSessionHas('status', 'verification-link-sent');
    }

    public function test_signed_verification_link_verifies_email(): void
    {
        $user = User::factory()->unverified()->create(['role' => 'organiser']);
        $url = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'verification.verify', now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );
        $this->actingAs($user)->get($url)->assertRedirect();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_unverified_user_cannot_apply_or_book(): void
    {
        $speakerApplicant = User::factory()->unverified()->create(['role' => 'speaker']);
        $this->actingAs($speakerApplicant)->get(route('applications.create'))
            ->assertRedirect(route('verification.notice'));
        $this->actingAs($speakerApplicant)->post(route('applications.store'), ['name' => 'বক্তা'])
            ->assertRedirect(route('verification.notice'));
        $this->assertSame(0, VerificationApplication::count());

        $speaker = $this->publishedSpeaker();
        $organiser = User::factory()->unverified()->create(['role' => 'organiser']);
        $this->actingAs($organiser)->post(route('bookings.store', $speaker->slug), [
            'date' => now()->addDays(10)->toDateString(),
        ])->assertRedirect(route('verification.notice'));
        $this->assertSame(0, $speaker->bookings()->count());
    }

    public function test_admin_cannot_link_unverified_owner_or_assistant(): void
    {
        $admin = $this->admin();
        $speaker = $this->publishedSpeaker(['verified' => false, 'status' => 'draft']);
        $speaker->forceFill(['user_id' => null])->save();

        $owner = User::factory()->unverified()->create(['role' => 'speaker']);
        $this->actingAs($admin)->post(route('admin.speakers.link_owner', $speaker), [
            'owner_email' => $owner->email,
        ])->assertSessionHasErrors('owner_email');
        $this->assertNull($speaker->fresh()->user_id);

        $assistant = User::factory()->unverified()->create(['role' => 'assistant']);
        $this->actingAs($admin)->post(route('admin.speakers.assistant', $speaker), [
            'email' => $assistant->email,
        ])->assertSessionHasErrors('email');
        $this->assertNull($speaker->fresh()->assistant_user_id);

        // Verified accounts link normally.
        $owner->markEmailAsVerified();
        $this->actingAs($admin)->post(route('admin.speakers.link_owner', $speaker), [
            'owner_email' => $owner->email,
        ])->assertSessionHasNoErrors();
        $this->assertSame($owner->id, $speaker->fresh()->user_id);
    }

    // ---------- H7: assistant scope ----------

    private function assistedSpeaker(): array
    {
        $assistant = User::factory()->create(['role' => 'assistant']);
        $speaker = $this->publishedSpeaker([
            'assistant_user_id' => $assistant->id,
            'designation' => 'খতিব',
            'fee_type' => 'fixed', 'fee_online' => 1000,
            'whatsapp_number' => '01700000000', 'whatsapp_opt_in' => true,
            'bio' => 'আসল জীবনী',
        ]);

        return [$assistant, $speaker];
    }

    public function test_assistant_cannot_change_identity_fee_or_whatsapp_but_can_edit_bio(): void
    {
        [$assistant, $speaker] = $this->assistedSpeaker();

        $this->actingAs($assistant)->post(route('speaker.profile.update'), [
            'designation' => 'ভুয়া পদবি', 'topics' => ['tafsir'], 'bio' => 'আসল জীবনী',
        ])->assertSessionHasErrors('profile');
        $this->assertSame('খতিব', $speaker->fresh()->designation);

        $this->actingAs($assistant)->post(route('speaker.profile.update'), [
            'fee_online' => 1, 'topics' => ['tafsir'],
        ])->assertSessionHasErrors('profile');
        $this->assertSame(1000, $speaker->fresh()->fee_online);

        $this->actingAs($assistant)->post(route('speaker.profile.update'), [
            'whatsapp_number' => '01999999999', 'topics' => ['tafsir'],
        ])->assertSessionHasErrors('profile');
        $this->assertSame('01700000000', $speaker->fresh()->whatsapp_number);

        // Allowed: bio + availability, restricted fields preserved.
        $this->actingAs($assistant)->post(route('speaker.profile.update'), [
            'bio' => 'হালনাগাদ জীবনী', 'online_available' => 1,
        ])->assertSessionHasNoErrors();
        $fresh = $speaker->fresh();
        $this->assertSame('হালনাগাদ জীবনী', $fresh->bio);
        $this->assertSame('খতিব', $fresh->designation);
        $this->assertSame(['tafsir'], $fresh->topics);
        $this->assertTrue((bool) $fresh->whatsapp_opt_in);
    }

    public function test_assistant_turning_online_off_does_not_delete_online_fee(): void
    {
        // Fees are owner-only (H7), so an assistant switching
        // online_available off must not indirectly wipe the stored
        // fee_online via the fee coupling. The speaker doing the
        // same themselves still clears it (previous behaviour).
        [$assistant, $speaker] = $this->assistedSpeaker();
        $speaker->update(['online_available' => true]);

        $this->actingAs($assistant)->post(route('speaker.profile.update'), [
            'bio' => 'আসল জীবনী', 'online_available' => 0,
        ])->assertSessionHasNoErrors();

        $fresh = $speaker->fresh();
        $this->assertFalse((bool) $fresh->online_available);
        $this->assertSame(1000, $fresh->fee_online);

        $own = $this->publishedSpeaker([
            'fee_type' => 'fixed', 'fee_online' => 1000, 'fee_inperson' => 5000,
            'online_available' => true,
        ]);
        $this->actingAs($own->user)->post(route('speaker.profile.update'), [
            'fee_type' => 'fixed', 'fee_online' => 1000, 'fee_inperson' => 5000,
            'online_available' => 0, 'topics' => ['tafsir'],
        ])->assertSessionHasNoErrors();
        $this->assertNull($own->fresh()->fee_online);
        $this->assertSame(5000, $own->fresh()->fee_inperson);
    }

    public function test_assistant_edit_profile_hides_restricted_sections(): void
    {
        [$assistant, $speaker] = $this->assistedSpeaker();
        $this->actingAs($assistant)->get(route('speaker.profile.edit'))
            ->assertOk()
            ->assertSee('আপনি এই প্রোফাইলের সহকারী')
            ->assertDontSee('name="designation"', false)
            ->assertDontSee('name="fee_online"', false)
            ->assertDontSee('name="whatsapp_number"', false)
            ->assertDontSee('name="photo"', false)
            ->assertSee('name="bio"', false);
    }

    public function test_assistant_cannot_consent_but_can_answer_and_manage_calendar(): void
    {
        [$assistant, $speaker] = $this->assistedSpeaker();
        $asker = $this->organiser();
        $question = Question::create([
            'speaker_id' => $speaker->id, 'asker_id' => $asker->id,
            'question' => 'প্রশ্ন?', 'status' => 'answered',
            'answer' => 'উত্তর', 'speaker_consent' => false,
        ]);

        $this->actingAs($assistant)->post(route('questions.consent', $question), [
            'speaker_consent' => 1,
        ])->assertSessionHasErrors('speaker_consent');
        $this->assertFalse((bool) $question->fresh()->speaker_consent);

        $this->actingAs($assistant)->post(route('questions.answer', $question), [
            'answer' => 'নতুন উত্তর', 'speaker_consent' => 1,
        ])->assertSessionHasErrors('speaker_consent');

        $this->actingAs($assistant)->post(route('questions.answer', $question), [
            'answer' => 'নতুন উত্তর',
        ])->assertSessionHasNoErrors();
        $this->assertSame('নতুন উত্তর', $question->fresh()->answer);
        $this->assertFalse((bool) $question->fresh()->speaker_consent);

        // Calendar management stays allowed.
        $this->actingAs($assistant)->post(route('speaker.block'), [
            'date' => now()->addDays(20)->toDateString(), 'blocked' => 1,
        ])->assertSessionHasNoErrors();
    }

    public function test_assistant_cannot_buy_premium_or_view_payment_report(): void
    {
        [$assistant, $speaker] = $this->assistedSpeaker();
        $this->actingAs($assistant)->get(route('speaker.premium.index'))
            ->assertRedirect(route('speaker.dashboard'))->assertSessionHasErrors('premium');
        $this->actingAs($assistant)->get(route('speaker.premium.report'))
            ->assertRedirect(route('speaker.dashboard'))->assertSessionHasErrors('premium');
        // Owner still can.
        $this->actingAs($speaker->user)->get(route('speaker.premium.index'))->assertOk();
        $this->actingAs($speaker->user)->get(route('speaker.premium.report'))->assertOk();
    }

    // ---------- M1: security headers ----------

    public function test_security_headers_present_and_pages_still_work(): void
    {
        foreach (['/', '/bokta', '/login'] as $path) {
            $response = $this->get($path)->assertOk();
            $csp = $response->headers->get('Content-Security-Policy');
            $this->assertStringContainsString("default-src 'self'", $csp);
            $this->assertStringContainsString('https://www.youtube-nocookie.com', $csp);
            $this->assertStringContainsString("frame-ancestors 'none'", $csp);
            $this->assertStringContainsString("object-src 'none'", $csp);
            $response->assertHeader('X-Frame-Options', 'DENY');
            $response->assertHeader('X-Content-Type-Options', 'nosniff');
            $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
            $this->assertNotNull($response->headers->get('Permissions-Policy'));
            // No HSTS over plain http.
            $this->assertNull($response->headers->get('Strict-Transport-Security'));
        }

        $this->get('https://localhost/')
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    // ---------- M2: admin slug / seeder hardening ----------

    public function test_admin_guard_rejects_placeholder_slug_and_password_in_production(): void
    {
        $this->assertFalse(AdminGuard::slugUsable('admin', 'production'));
        $this->assertFalse(AdminGuard::slugUsable('', 'production'));
        $this->assertFalse(AdminGuard::slugUsable(null, 'production'));
        $this->assertFalse(AdminGuard::slugUsable('change-me-to-a-random-24-char-slug', 'production'));
        $this->assertTrue(AdminGuard::slugUsable('x7k9randomslugvalue123456', 'production'));
        $this->assertTrue(AdminGuard::slugUsable('admin', 'local'));

        $this->assertFalse(AdminGuard::passwordUsable('change-me-before-live', 'production'));
        $this->assertFalse(AdminGuard::passwordUsable(null, 'production'));
        $this->assertTrue(AdminGuard::passwordUsable('S3cure-real-password', 'production'));
        $this->assertTrue(AdminGuard::passwordUsable(null, 'local'));
    }

    public function test_database_seeder_skips_samples_in_production(): void
    {
        config(['admin.email' => 'prod-admin@test.local', 'admin.password' => 'S3cure-real-password']);
        $this->app->detectEnvironment(fn () => 'production');

        (new DatabaseSeeder)->run();

        $this->assertSame(0, Speaker::count(), 'no sample speakers in production');
        $this->assertSame(0, BlogPost::count(), 'no sample blog posts in production');
        $admin = User::where('email', 'prod-admin@test.local')->firstOrFail();
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->hasVerifiedEmail());
    }

    public function test_admin_seeder_refuses_placeholder_password_in_production(): void
    {
        config(['admin.email' => 'prod-admin2@test.local', 'admin.password' => 'change-me-before-live']);
        $this->app->detectEnvironment(fn () => 'production');

        $this->expectException(\RuntimeException::class);
        (new AdminUserSeeder)->run();
    }

    // ---------- M3 + M9: sitemap / canonical / robots ----------

    public function test_sitemap_excludes_sample_speakers_and_sample_blog_posts(): void
    {
        $real = $this->publishedSpeaker(['slug' => 'real-speaker-x']);
        $sample = $this->publishedSpeaker(['slug' => 'nomuna-bokta-99', 'is_sample' => true]);
        $author = \App\Models\User::factory()->create();
        \App\Models\BlogPost::create([
            'author_id' => $author->id,
            'title' => 'আসল পোস্ট', 'slug' => 'real-post-x', 'body' => 'লেখা',
            'status' => 'published', 'published_at' => now(), 'is_sample' => false,
        ]);
        \App\Models\BlogPost::create([
            'author_id' => $author->id,
            'title' => 'নমুনা পোস্ট', 'slug' => 'nomuna-post-99', 'body' => 'লেখা',
            'status' => 'published', 'published_at' => now(), 'is_sample' => true,
        ]);

        $this->get('/sitemap.xml')->assertOk()
            ->assertSee('real-speaker-x')
            ->assertDontSee('nomuna-bokta-99')
            ->assertSee('real-post-x')
            ->assertDontSee('nomuna-post-99');
    }

    public function test_auth_mails_are_queued_and_bengali(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $user = \App\Models\User::factory()->create();

        $user->sendEmailVerificationNotification();
        $user->sendPasswordResetNotification('test-token');

        \Illuminate\Support\Facades\Notification::assertSentTo(
            $user, \App\Notifications\QueuedVerifyEmail::class);
        \Illuminate\Support\Facades\Notification::assertSentTo(
            $user, \App\Notifications\QueuedResetPassword::class);
        $this->assertInstanceOf(
            \Illuminate\Contracts\Queue\ShouldQueue::class,
            new \App\Notifications\QueuedVerifyEmail);
        $this->assertInstanceOf(
            \Illuminate\Contracts\Queue\ShouldQueue::class,
            new \App\Notifications\QueuedResetPassword('x'));

        $mail = (new \App\Notifications\QueuedResetPassword('tok'))->toMail($user);
        $this->assertSame('আলোচক — পাসওয়ার্ড বদলান', $mail->subject);
    }

    public function test_canonical_og_and_noindex_basics(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('<link rel="canonical" href="'.route('home').'">', false)
            ->assertSee('<meta property="og:url" content="'.route('home').'">', false)
            ->assertSee('<meta property="og:locale" content="bn_BD">', false)
            ->assertSee('class="skip-link"', false)
            ->assertSee('id="main-content"', false);

        foreach (['/jogajog', '/goponiyota', '/shortaboli', '/faka-tarik'] as $path) {
            $this->get($path)->assertOk()->assertSee('rel="canonical"', false);
        }

        $this->get('/login')->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
        $this->get(route('register'))->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        $robots = file_get_contents(public_path('robots.txt'));
        $this->assertStringContainsString('Sitemap: https://alochok.com/sitemap.xml', $robots);
    }

    // ---------- M10: Bengali 419/500 ----------

    public function test_bengali_419_and_500_error_pages_render(): void
    {
        $this->assertStringContainsString('পাতাটির মেয়াদ শেষ', view('errors.419')->render());
        $this->assertStringContainsString('কিছু একটা ভুল হয়েছে', view('errors.500')->render());
    }

    // ---------- M11 + M12 ----------

    public function test_locale_pinned_bn_and_validation_messages_bengali(): void
    {
        $this->assertSame('bn', config('app.locale'));
        $this->assertSame('bn', config('app.fallback_locale'));

        $validator = Validator::make(
            ['date' => 'not-a-date', 'password' => 'onlyletters'],
            ['date' => 'date_format:Y-m-d', 'password' => [\Illuminate\Validation\Rules\Password::min(8)->letters()->numbers()]]
        );
        $messages = implode(' ', $validator->errors()->all());
        $this->assertStringNotContainsString('validation.', $messages);
        $this->assertStringContainsString('সংখ্যা', $messages);
    }

    public function test_registration_password_needs_letters_and_numbers(): void
    {
        $this->post(route('register.store'), [
            'name' => 'দুর্বল পাসওয়ার্ড', 'email' => 'weak@test.local',
            'password' => 'onlyletters', 'password_confirmation' => 'onlyletters',
            'role' => 'organiser',
        ])->assertSessionHasErrors('password');
        $this->assertNull(User::where('email', 'weak@test.local')->first());
    }

    public function test_admin_login_ignores_remember_me(): void
    {
        $admin = $this->admin();
        $admin->forceFill(['password' => bcrypt('Porikkha123'), 'remember_token' => null])->save();

        $this->post(route('admin.login.store'), [
            'email' => $admin->email, 'password' => 'Porikkha123', 'remember' => 1,
        ])->assertRedirect(route('admin.dashboard'));
        $this->assertNull($admin->fresh()->remember_token);
    }

    // ---------- LOW ----------

    public function test_pending_day_district_not_shown_publicly_booked_is(): void
    {
        $speaker = $this->publishedSpeaker();
        $speaker->slots()->create([
            'date' => now()->addDays(5)->toDateString(), 'status' => 'pending',
            'district' => 'PendingDistrictXYZ',
        ]);
        $speaker->slots()->create([
            'date' => now()->addDays(6)->toDateString(), 'status' => 'booked',
            'district' => 'BookedDistrictXYZ',
        ]);

        $this->get(route('speakers.show', $speaker->slug))->assertOk()
            ->assertDontSee('PendingDistrictXYZ')
            ->assertSee('BookedDistrictXYZ');
    }

    public function test_image_upload_rejects_oversized_dimensions_before_decode(): void
    {
        $image = imagecreatetruecolor(8001, 2);
        $path = tempnam(sys_get_temp_dir(), 'big-').'.png';
        imagepng($image, $path);
        imagedestroy($image);

        $file = new UploadedFile($path, 'big.png', 'image/png', null, true);
        try {
            ImageUpload::storeUnder200Kb($file, 'speakers/test', 'photo', 800);
            $this->fail('oversized image must be rejected');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('photo', $e->errors());
        } finally {
            @unlink($path);
        }
    }

    public function test_mass_assignment_cannot_set_admin_or_verified_status(): void
    {
        $user = User::create([
            'name' => 'চেষ্টা', 'email' => 'mass@test.local',
            'password' => bcrypt('Porikkha123'), 'role' => 'organiser',
            'is_admin' => true,
        ]);
        $this->assertFalse($user->fresh()->isAdmin());

        $speaker = Speaker::create([
            'name' => 'চেষ্টা বক্তা', 'slug' => 'mass-'.uniqid(),
            'verified' => true, 'status' => 'published',
        ]);
        $this->assertFalse((bool) $speaker->fresh()->verified);
        $this->assertSame('draft', $speaker->fresh()->status);
    }
}
