<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Division;
use App\Models\User;
use App\Models\VerificationApplication;
use App\Notifications\NewApplicationNotification;
use Illuminate\Support\Facades\Notification;

class NewApplicationAdminMailTest extends AlochokTestCase
{
    public function test_admins_are_emailed_when_a_new_application_arrives(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $secondAdmin = $this->admin();
        $disabledAdmin = User::factory()->create([
            'is_admin' => true, 'role' => 'speaker', 'disabled_at' => now(),
        ]);
        $applicant = $this->speakerUser();

        $division = Division::create(['name' => 'ঢাকা বিভাগ', 'slug' => 'dhaka-division']);
        $district = District::create([
            'name' => 'গাজীপুর', 'slug' => 'gazipur', 'division_id' => $division->id,
        ]);

        $this->actingAs($applicant)->post('/abedon', [
            'name' => 'নতুন আবেদনকারী বক্তা',
            'district_id' => $district->id,
            'topics' => ['tafsir'],
            'reference_1_name' => 'রেফারেন্স',
            'reference_1_phone' => '01700000000',
            'nid_document' => $this->nidFile(),
            'consent' => '1',
        ])->assertSessionHasNoErrors();

        $application = VerificationApplication::firstOrFail();

        Notification::assertSentTo($admin, NewApplicationNotification::class);
        Notification::assertSentTo($secondAdmin, NewApplicationNotification::class);
        Notification::assertNotSentTo($disabledAdmin, NewApplicationNotification::class);
        Notification::assertNotSentTo($applicant, NewApplicationNotification::class);

        // Mail content: name, district, time and panel link — but
        // never NID or phone details.
        $mail = (new NewApplicationNotification($application))->toMail($admin);
        $this->assertSame('আলোচক — নতুন বক্তা আবেদন', $mail->subject);
        $body = implode("\n", $mail->introLines);
        $this->assertStringContainsString('নতুন আবেদনকারী বক্তা', $body);
        $this->assertStringContainsString('গাজীপুর', $body);
        $this->assertStringContainsString($application->created_at->format('d M Y'), $body);
        $this->assertStringNotContainsString('01700000000', $body);
        $this->assertSame(
            route('admin.verification.show', $application),
            $mail->actionUrl
        );
    }

    public function test_no_admin_mail_when_application_is_rejected_by_validation(): void
    {
        Notification::fake();
        $admin = $this->admin();

        // No consent tick — submission fails, no mail may go out.
        $this->actingAs($this->speakerUser())->post('/abedon', [
            'name' => 'সম্মতি ছাড়া বক্তা',
            'topics' => ['tafsir'],
            'nid_document' => $this->nidFile(),
        ])->assertSessionHasErrors('consent');

        Notification::assertNotSentTo($admin, NewApplicationNotification::class);
    }
}
