<?php

namespace Tests\Feature;

use App\Models\VerificationApplication;
use Illuminate\Support\Facades\Storage;

class PrivacyConsentTest extends AlochokTestCase
{
    public function test_privacy_page_shows_policy_with_date_and_old_url_redirects(): void
    {
        $this->get('/goponiyota')->assertOk()
            ->assertSee('গোপনীয়তা নীতি')
            ->assertSee('যাচাইয়ের সিদ্ধান্তের সর্বোচ্চ ৩০ দিনের মধ্যে সার্ভার থেকে মুছে ফেলা হয়')
            ->assertSee('সর্বশেষ হালনাগাদ: ১৮ ডিসেম্বর ২০২৬')
            ->assertSee('support@alochok.com');

        $this->get('/privacy-policy')->assertRedirect('/goponiyota');

        // Footer + sitemap point at the Bengali URL.
        $this->get('/')->assertSee(route('privacy.show'), false);
        $this->get('/sitemap.xml')->assertOk()->assertSee('/goponiyota', false);
    }

    public function test_application_form_shows_nid_notice_and_consent_checkbox(): void
    {
        $this->actingAs($this->speakerUser())->get('/abedon')->assertOk()
            ->assertSee('এনআইডির ছবি কেন লাগবে?')
            ->assertSee('name="consent"', false)
            ->assertSee('আমি সম্মতি দিচ্ছি যে আলোচক')
            ->assertSee('পড়েছি ও বুঝেছি');
    }

    public function test_application_without_consent_is_rejected_server_side(): void
    {
        $response = $this->actingAs($this->speakerUser())->post('/abedon', [
            'name' => 'সম্মতি ছাড়া বক্তা',
            'topics' => ['tafsir'],
            'nid_document' => $this->nidFile(),
        ]);

        $response->assertSessionHasErrors('consent');
        $this->assertSame(0, VerificationApplication::count());
    }

    public function test_consent_time_is_recorded_with_application(): void
    {
        $this->actingAs($this->speakerUser())->post('/abedon', [
            'name' => 'সম্মতিসহ বক্তা',
            'topics' => ['tafsir'],
            'nid_document' => $this->nidFile(),
            'consent' => '1',
        ])->assertSessionHasNoErrors();

        $application = VerificationApplication::firstOrFail();
        $this->assertNotNull($application->consent_given_at);
    }

    public function test_documents_purged_30_days_after_decision_only(): void
    {
        Storage::fake('private');
        $speaker = $this->publishedSpeaker();

        $make = function (array $attrs) use ($speaker) {
            $id = uniqid();
            Storage::disk('private')->put("verification/x/nid-{$id}.jpg", 'x');
            Storage::disk('private')->put("verification/x/cert-{$id}.jpg", 'x');

            return VerificationApplication::create(array_merge([
                'speaker_id' => $speaker->id,
                'user_id' => $this->speakerUser()->id,
                'nid_document_path' => "verification/x/nid-{$id}.jpg",
                'certificate_document_path' => "verification/x/cert-{$id}.jpg",
            ], $attrs));
        };

        $old = $make(['status' => 'approved', 'reviewed_at' => now()->subDays(31)]);
        $recent = $make(['status' => 'rejected', 'reviewed_at' => now()->subDays(10)]);
        $pending = $make(['status' => 'pending', 'reviewed_at' => now()->subDays(60)]);
        $undated = $make(['status' => 'approved', 'reviewed_at' => null]);

        $this->artisan('verification:purge-documents')
            ->expectsOutputToContain('Purged documents for 1 application(s).')
            ->assertSuccessful();

        $old->refresh();
        $this->assertNull($old->nid_document_path);
        $this->assertNull($old->certificate_document_path);
        $this->assertNotNull($old->documents_deleted_at);
        Storage::disk('private')->assertMissing('verification/x/nid-'.basename($old->nid_document_path ?? 'gone'));

        foreach ([$recent, $pending, $undated] as $kept) {
            $kept->refresh();
            $this->assertNotNull($kept->nid_document_path);
            $this->assertNull($kept->documents_deleted_at);
            Storage::disk('private')->assertExists($kept->nid_document_path);
        }
    }
}
