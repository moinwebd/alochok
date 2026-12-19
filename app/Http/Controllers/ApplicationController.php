<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\Speaker;
use App\Models\User;
use App\Models\VerificationApplication;
use App\Notifications\NewApplicationNotification;
use App\Support\SafeNotify;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ApplicationController extends Controller
{
    public function create(Request $request)
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard')
                ->with('status', 'যাচাইয়ের আবেদন বক্তা অ্যাকাউন্ট থেকে করা হয় — আপনি অ্যাডমিন ড্যাশবোর্ডে আছেন।');
        }

        if ($user->isOrganiser()) {
            return redirect()->route('organiser.dashboard')
                ->with('status', 'যাচাইয়ের আবেদন করতে বক্তা অ্যাকাউন্ট দরকার — আপনার বুকিংগুলো আয়োজক ড্যাশবোর্ডে আছে।');
        }

        if ($user->isAssistant()) {
            return redirect()->route('speaker.dashboard')
                ->with('status', 'সহকারী অ্যাকাউন্ট থেকে যাচাইয়ের আবেদন করা যায় না — বক্তা নিজের অ্যাকাউন্ট থেকে আবেদন করবেন।');
        }

        // Email is the identity link (audit H6): verify first.
        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice')
                ->with('status', 'যাচাইয়ের আবেদন করার আগে আপনার ইমেইল যাচাই করুন — যাচাই লিংক আপনার ইমেইলে পাঠানো হয়েছে।');
        }

        // A soft-deleted profile must not be bypassed by simply
        // applying again — admin decides on restore first.
        if (Speaker::onlyTrashed()->where('user_id', $user->id)->exists()) {
            return redirect()->route('speaker.dashboard')
                ->with('status', 'আপনার আগের প্রোফাইলটি অ্যাডমিন সরিয়ে দিয়েছেন — নতুন আবেদনের আগে অ্যাডমিনের সঙ্গে যোগাযোগ করুন।');
        }

        $speaker = $user->speaker()->first();
        $application = VerificationApplication::where('user_id', $user->id)->latest('id')->first();

        if ($speaker?->verified) {
            return redirect()->route('speaker.dashboard')
                ->with('status', 'আপনার প্রোফাইল ইতিমধ্যে যাচাইকৃত — নতুন করে আবেদনের দরকার নেই।');
        }

        if ($application?->status === 'pending') {
            return redirect()->route('speaker.dashboard')
                ->with('status', 'আপনার আবেদন ইতিমধ্যে জমা আছে এবং যাচাই চলছে।');
        }

        $districts = District::with('division')->orderBy('name')->get();

        return view('applications.create', compact('districts', 'speaker', 'application'));
    }

    public function store(Request $request)
    {
        $user = $request->user();
        abort_unless($user && $user->isSpeaker(), 403, 'আবেদন করতে বক্তা অ্যাকাউন্টে লগইন করুন।');
        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice')
                ->with('status', 'যাচাইয়ের আবেদন করার আগে আপনার ইমেইল যাচাই করুন — যাচাই লিংক আপনার ইমেইলে পাঠানো হয়েছে।');
        }

        // A soft-deleted profile must not be bypassed by simply
        // applying again — admin decides on restore first.
        if (Speaker::onlyTrashed()->where('user_id', $user->id)->exists()) {
            return redirect()->route('speaker.dashboard')
                ->with('status', 'আপনার আগের প্রোফাইলটি অ্যাডমিন সরিয়ে দিয়েছেন — নতুন আবেদনের আগে অ্যাডমিনের সঙ্গে যোগাযোগ করুন।');
        }

        $existingSpeaker = $user->speaker()->first();
        $latestApplication = VerificationApplication::where('user_id', $user->id)->latest('id')->first();

        if ($existingSpeaker?->verified) {
            return redirect()->route('speaker.dashboard')
                ->with('status', 'আপনার প্রোফাইল ইতিমধ্যে যাচাইকৃত — নতুন করে আবেদনের দরকার নেই।');
        }

        if ($latestApplication?->status === 'pending') {
            return redirect()->route('speaker.dashboard')
                ->with('status', 'আপনার আবেদন ইতিমধ্যে জমা আছে এবং যাচাই চলছে।');
        }

        $category = $request->input('category', $existingSpeaker?->category ?? 'islamic');
        if (! array_key_exists($category, Speaker::CATEGORIES)) {
            $category = 'islamic';
        }
        $topicKeys = array_keys(Speaker::TOPICS_BY_CATEGORY[$category]);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'category' => ['nullable', Rule::in(array_keys(Speaker::CATEGORIES))],
            'designation' => 'nullable|string|max:255',
            'institution' => 'nullable|string|max:255',
            'district_id' => 'nullable|integer|exists:districts,id',
            'topics' => 'nullable|array',
            'topics.*' => ['string', Rule::in($topicKeys)],
            'bio' => 'nullable|string|max:3000',
            'education_degree' => 'nullable|string|max:255',
            'education_institution' => 'nullable|string|max:255',
            'facebook_url' => 'nullable|url|max:255',
            'youtube_url' => 'nullable|url|max:255',
            'demo_video_url' => 'nullable|url|max:255',
            'reference_1_name' => 'nullable|string|max:255',
            'reference_1_phone' => 'nullable|string|max:20',
            'reference_2_name' => 'nullable|string|max:255',
            'reference_2_phone' => 'nullable|string|max:20',
            // NID is mandatory for verification (Moin, 15 Dec 2026);
            // the certificate stays optional.
            'nid_document' => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'certificate_document' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
            // Mandatory consent (privacy policy, 18 Dec 2026):
            // no tick, no submission — enforced server-side too.
            'consent' => 'accepted',
        ], [
            'consent.accepted' => 'আবেদন জমা দিতে সম্মতির ঘরে টিক দিতে হবে।',
            'nid_document.required' => 'যাচাইয়ের জন্য এনআইডি / পরিচয়পত্রের ছবি দেওয়া বাধ্যতামূলক — ছবি বা PDF আপলোড করুন।',
        ]);

        // Duplicate-name warning: another speaker/application already
        // carries this name — the admin will compare and decide. The
        // applicant's own existing profile never counts as a duplicate.
        $duplicate = Speaker::where('name', $data['name'])
                ->when($existingSpeaker, fn ($q) => $q->whereKeyNot($existingSpeaker->id))
                ->exists()
            || VerificationApplication::where('user_id', '!=', $user->id)
                ->whereHas('speaker', fn ($q) => $q->where('name', $data['name']))
                ->where('status', 'pending')->exists();

        $district = isset($data['district_id'])
            ? District::find($data['district_id'])
            : null;

        $profile = [
            'user_id' => $user->id,
            'name' => $data['name'],
            'category' => $category,
            'designation' => $data['designation'] ?? null,
            'institution' => $data['institution'] ?? null,
            'district_id' => $district?->id,
            'division_id' => $district?->division_id,
            'topics' => $data['topics'] ?? [],
            'bio' => $data['bio'] ?? null,
            'education' => (($data['education_degree'] ?? null) || ($data['education_institution'] ?? null)) ? [[
                'degree' => $data['education_degree'] ?? '',
                'institution' => $data['education_institution'] ?? '',
                'year' => null,
            ]] : null,
            'facebook_url' => $data['facebook_url'] ?? null,
            'youtube_url' => $data['youtube_url'] ?? null,
            'demo_video_url' => $data['demo_video_url'] ?? null,
            // status defaults to 'draft' and is not mass-assignable.
        ];

        // Atomic (audit C1): profile + application + document
        // uploads succeed together or not at all. A failed upload
        // must never leave a half-created pending application that
        // blocks the applicant from applying again, and any file
        // already stored is removed on failure.
        $storedPaths = [];
        $application = null;
        try {
            DB::transaction(function () use ($request, $user, $existingSpeaker, $profile, $data, $duplicate, &$storedPaths, &$application) {
                // Re-applying after a rejection updates the same
                // profile — one account, one speaker profile, slug
                // kept stable. New slugs are uniquified (audit M8),
                // including against soft-deleted speakers.
                if ($existingSpeaker) {
                    $existingSpeaker->update($profile);
                    $speaker = $existingSpeaker->fresh();
                } else {
                    $profile['slug'] = \App\Support\Slugger::unique(
                        Speaker::class,
                        (Str::slug($data['name']) ?: 'bokta').'-'.Str::lower(Str::random(4)),
                        'bokta');
                    $speaker = Speaker::create($profile);
                }

                $application = VerificationApplication::create([
                    'speaker_id' => $speaker->id,
                    'user_id' => $user->id,
                    'consent_given_at' => now(),
                    'duplicate_warning' => $duplicate,
                    'references' => array_values(array_filter([
                        ($data['reference_1_name'] ?? null) ? ['name' => $data['reference_1_name'], 'phone' => $data['reference_1_phone'] ?? null] : null,
                        ($data['reference_2_name'] ?? null) ? ['name' => $data['reference_2_name'], 'phone' => $data['reference_2_phone'] ?? null] : null,
                    ])),
                ]);

                // Documents go to the PRIVATE disk — no public URL.
                if ($request->hasFile('nid_document')) {
                    $application->nid_document_path = $request->file('nid_document')
                        ->store('verification/'.$speaker->id, 'private');
                    $storedPaths[] = $application->nid_document_path;
                }
                if ($request->hasFile('certificate_document')) {
                    $application->certificate_document_path = $request->file('certificate_document')
                        ->store('verification/'.$speaker->id, 'private');
                    $storedPaths[] = $application->certificate_document_path;
                }
                if ($storedPaths !== []) {
                    if (in_array(false, $storedPaths, true)) {
                        throw new \RuntimeException('Verification document upload failed.');
                    }
                    $application->save();
                }
            });
        } catch (\Throwable $e) {
            foreach (array_filter($storedPaths) as $path) {
                Storage::disk('private')->delete($path);
            }
            throw $e;
        }

        // Let every admin know at once (queued mail + in-app), so a
        // new application never waits unseen in the panel.
        if ($application) {
            User::where('is_admin', true)->whereNull('disabled_at')->each(
                fn (User $admin) => SafeNotify::send($admin, new NewApplicationNotification($application))
            );
        }

        return redirect()->route('speaker.dashboard')
            ->with('status', 'আপনার আবেদন জমা হয়েছে। যাচাই শেষ হলে জানানো হবে।');
    }
}
