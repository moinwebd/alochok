<?php

namespace App\Http\Controllers\Speaker\Concerns;

use App\Models\Speaker;
use App\Models\VerificationApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Shared access rules for the speaker area.
 *
 * A speaker-role account normally exists BEFORE its profile does:
 * registration creates only the account, and the profile is created
 * by the verification application. That in-between state must never
 * 404 — it is the normal onboarding state, and registration sends a
 * new speaker straight to the dashboard. Organisers and admins who
 * land here are sent to their own dashboard instead.
 */
trait ResolvesSpeakerProfile
{
    /** Every profile this account manages: its own + assisted ones. */
    protected function managedSpeakers($user)
    {
        $own = $user->speaker()->get();
        $assisted = $user->assistedSpeakers()->get();

        return $own->concat($assisted)->unique('id')->values();
    }

    protected function speakerFor($user): ?Speaker
    {
        // Query, not the cached relation: the profile may have been
        // created moments ago in this same process (application flow).
        // An account can own one profile and assist others; the
        // dashboard selector stores the chosen one in the session.
        $managed = $this->managedSpeakers($user);
        $selectedId = session('managed_speaker_id');
        if ($selectedId) {
            $selected = $managed->firstWhere('id', (int) $selectedId);
            if ($selected) {
                return $selected;
            }
        }

        return $managed->first();
    }

    /**
     * If this account should not be in the speaker area at all,
     * return the redirect to its own dashboard; otherwise null.
     */
    protected function wrongAreaRedirect(Request $request): ?RedirectResponse
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard')
                ->with('status', 'এটি বক্তাদের এলাকা — আপনি অ্যাডমিন ড্যাশবোর্ডে আছেন।');
        }

        // Assistant is a relationship, not only a role: an organiser
        // assigned as someone's assistant may use the speaker area.
        if ($user->isOrganiser() && ! $user->assistedSpeakers()->exists()) {
            return redirect()->route('organiser.dashboard')
                ->with('status', 'এটি বক্তাদের এলাকা — আপনার বুকিংগুলো আয়োজক ড্যাশবোর্ডে আছে।');
        }

        return null;
    }

    /**
     * Resolve the profile for a speaker-area page, or the friendly
     * redirect that replaces the old 404:
     *  - organiser/admin  -> their own dashboard (wrongAreaRedirect)
     *  - speaker/assistant without a profile yet -> the get-started
     *    dashboard, with a clear Bengali status message. POST actions
     *    land there too, so nothing fails silently or confusingly.
     *
     * Returns [?Speaker, ?RedirectResponse] — exactly one is non-null.
     */
    protected function speakerOrRedirect(Request $request): array
    {
        if ($redirect = $this->wrongAreaRedirect($request)) {
            return [null, $redirect];
        }

        // Profile selector may submit straight to the current page
        // (calendar, profile, import, premium...): honour a managed
        // speaker_id here so switching never bounces via dashboard.
        if (is_scalar($request->input('speaker_id'))) {
            $chosen = $this->managedSpeakers($request->user())
                ->firstWhere('id', (int) $request->input('speaker_id'));
            if ($chosen) {
                session(['managed_speaker_id' => $chosen->id]);
            }
        }

        $speaker = $this->speakerFor($request->user());
        if ($speaker) {
            return [$speaker, null];
        }

        return [null, redirect()->route('speaker.dashboard')
            ->with('status', 'আপনার বক্তা প্রোফাইল এখনো তৈরি হয়নি — আগে যাচাইয়ের আবেদন করুন। আবেদন অনুমোদিত হলে এই পাতাগুলো খুলবে।')];
    }

    /** Latest verification application for this account, if any. */
    protected function latestApplication($user): ?VerificationApplication
    {
        return VerificationApplication::where('user_id', $user->id)
            ->latest('id')->first();
    }

    /**
     * Parse a ?month= value strictly as YYYY-MM; anything else
     * (relative strings like "next month", impossible months,
     * full dates that would roll over) falls back to this month.
     */
    protected function parseMonth($value): \Carbon\Carbon
    {
        if (is_string($value)
            && preg_match('/^(\d{4})-(\d{2})$/', trim($value), $m)
            && checkdate((int) $m[2], 1, (int) $m[1])) {
            return \Carbon\Carbon::createFromFormat('!Y-m', trim($value))->startOfMonth();
        }

        return today()->startOfMonth();
    }
}
