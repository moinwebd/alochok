<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Prospect;
use App\Models\Speaker;
use App\Models\User;
use App\Models\District;
use App\Models\VerificationApplication;
use App\Services\VerificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Admin-only prospect pipeline for the 20 APPROVED candidates.
 *
 * Prospects are candidates, never verified speakers: this controller
 * is the only place they exist, behind the admin login. Nothing
 * here is public. A prospect becomes a speaker only through
 * convert(), which creates a DRAFT, unverified Speaker that must
 * still pass the normal 4-step verification before publication.
 */
class ProspectController extends Controller
{
    public function index(Request $request)
    {
        $status = is_string($request->input('status')) ? $request->input('status') : null;
        $counts = Prospect::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
        $routeCounts = Prospect::selectRaw('contact_route_status, count(*) as c')->groupBy('contact_route_status')->pluck('c', 'contact_route_status');

        $prospects = Prospect::query()
            // Dashboard card combines contacted + verification in progress.
            ->when($status === 'in_progress', fn ($q) => $q->whereIn('status', ['contacted', 'verification_in_progress']))
            ->when($status !== 'in_progress', fn ($q) => $q->byStatus($status))
            ->with('district')->orderBy('name')->paginate(20)->withQueryString();

        return view('admin.prospects.index', compact('prospects', 'counts', 'routeCounts', 'status'));
    }

    public function show(Prospect $prospect)
    {
        $prospect->load(['district', 'contactLogs.admin', 'speaker']);
        $districts = District::orderBy('name')->get();
        return view('admin.prospects.show', compact('prospect', 'districts'));
    }

    public function update(Request $request, Prospect $prospect)
    {
        $data = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'base_location' => 'nullable|string|max:255',
            'district_id' => 'nullable|integer|exists:districts,id',
            'topics_text' => 'nullable|string|max:1000',
            'contact_route' => 'nullable|string|max:500',
            'contact_route_status' => 'nullable|in:found,not_found,partial',
            'contact_route_note' => 'nullable|string|max:1000',
            'email' => 'nullable|email|max:255',
            'facebook_url' => 'nullable|url|max:255',
            'youtube_url' => 'nullable|url|max:255',
            'website_url' => 'nullable|url|max:255',
            'notes' => 'nullable|string|max:5000',
        ]);
        if (array_key_exists('topics_text', $data)) {
            $data['topics'] = array_values(array_filter(array_map('trim',
                preg_split('/[,\n]+/u', (string) $data['topics_text']))));
            unset($data['topics_text']);
        }
        $prospect->update($data);
        ActivityLog::record($request->user(), 'prospect.updated', $prospect);

        return back()->with('status', 'প্রার্থীর তথ্য হালনাগাদ হয়েছে।');
    }

    public function updateStatus(Request $request, Prospect $prospect)
    {
        // 'verified' is NOT settable directly: it means the linked
        // speaker actually passed the 4-step verification.
        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', Prospect::SETTABLE_STATUSES).',verified'],
            'rejection_reason' => ['nullable', 'string', 'max:1000'],
        ]);
        $linkedLive = $prospect->speaker_id
            && $prospect->speaker?->verified
            && $prospect->speaker?->status === 'published';
        if ($data['status'] === 'verified' && ! $linkedLive) {
            return back()->withErrors(['status' => 'যাচাই সম্পন্ন বলা যাবে শুধু যখন সংযুক্ত বক্তা সত্যিই যাচাইকৃত ও প্রকাশিত।']);
        }
        // A verified prospect whose speaker is live cannot be moved
        // backwards by hand — that would desync the pipeline from
        // reality. Unpublish the speaker first (that syncs the
        // prospect back automatically).
        if ($prospect->status === 'verified' && $linkedLive && $data['status'] !== 'verified') {
            return back()->withErrors(['status' => 'যাচাই সম্পন্ন প্রার্থীকে পেছনের অবস্থায় নেওয়া যাবে না — আগে বক্তা প্রোফাইল প্রকাশ থেকে সরান, তাহলে অবস্থা নিজে থেকেই মিলে যাবে।']);
        }
        if ($data['status'] === 'rejected' && empty(trim($data['rejection_reason'] ?? ''))) {
            return back()->withErrors(['rejection_reason' => 'বাতিলের কারণ লিখতে হবে।']);
        }
        if ($data['status'] !== 'rejected') {
            $data['rejection_reason'] = null;
        }
        $prospect->update($data);
        ActivityLog::record($request->user(), 'prospect.status', $prospect, ['status' => $data['status']]);

        return back()->with('status', 'অবস্থা হালনাগাদ হয়েছে।');
    }

    public function updateChecklist(Request $request, Prospect $prospect)
    {
        $data = $request->validate([
            'step' => ['required', 'in:'.implode(',', array_keys(Prospect::CHECKLIST_STEPS))],
            'value' => ['required', 'in:pending,done'],
        ]);
        $checklist = $prospect->checklist();
        $checklist[$data['step']] = $data['value'];
        $prospect->update(['verification_checklist' => $checklist]);
        ActivityLog::record($request->user(), 'prospect.checklist', $prospect, [
            'step' => $data['step'], 'value' => $data['value'],
        ]);

        return back()->with('status', 'চেকলিস্ট হালনাগাদ হয়েছে।');
    }

    public function storeContactLog(Request $request, Prospect $prospect)
    {
        $data = $request->validate([
            'contacted_at' => ['required', 'date', 'before_or_equal:today'],
            'channel' => ['required', 'in:'.implode(',', array_keys(\App\Models\ProspectContactLog::CHANNELS))],
            'outcome' => ['required', 'in:'.implode(',', array_keys(\App\Models\ProspectContactLog::OUTCOMES))],
            'note' => ['nullable', 'string', 'max:2000'],
        ], [
            'contacted_at.before_or_equal' => 'যোগাযোগের তারিখ ভবিষ্যতের হতে পারে না।',
        ]);
        $prospect->contactLogs()->create($data + ['admin_id' => $request->user()->id]);
        if ($prospect->status === 'not_contacted') {
            $prospect->update(['status' => 'contacted']);
        }
        ActivityLog::record($request->user(), 'prospect.contact_logged', $prospect, [
            'channel' => $data['channel'], 'outcome' => $data['outcome'],
            'contacted_at' => $data['contacted_at'],
        ]);

        return back()->with('status', 'যোগাযোগের রেকর্ড যোগ হয়েছে।');
    }

    /**
     * Create the draft Speaker for a prospect whose verification is
     * in progress. The speaker is DRAFT and UNVERIFIED — it must go
     * through the normal 4-step verification centre before it can
     * ever be published. Only the mapped topics carry over; the rest
     * is recorded in the prospect notes, never invented.
     */
    public function convert(Request $request, Prospect $prospect)
    {
        if ($prospect->speaker_id) {
            return back()->withErrors(['convert' => 'এই প্রার্থীর বক্তা প্রোফাইল ইতিমধ্যে তৈরি হয়েছে।']);
        }
        if ($prospect->status !== 'verification_in_progress') {
            return back()->withErrors(['convert' => 'রূপান্তরের আগে অবস্থা "যাচাই চলছে" করতে হবে।']);
        }
        // M8: slug collision (incl. a soft-deleted speaker holding
        // the slug) uniquifies to slug-2 instead of erroring/500.
        $speakerSlug = \App\Support\Slugger::unique(Speaker::class, $prospect->slug, 'bokta');

        // Optional owner account: linking it now creates the pending
        // verification application, so the draft can actually reach
        // the verification centre. Without an owner, link one later
        // from the admin speaker page.
        $data = $request->validate(['owner_email' => 'nullable|email|max:255']);
        $owner = null;
        if (! empty($data['owner_email'])) {
            $owner = User::where('email', $data['owner_email'])->first();
            if (! $owner) {
                return back()->withErrors(['owner_email' => 'এই ইমেইলে কোনো অ্যাকাউন্ট পাওয়া যায়নি — বক্তাকে আগে বক্তা হিসেবে নিবন্ধন করতে বলুন।']);
            }
            if (! $owner->isSpeaker()) {
                return back()->withErrors(['owner_email' => 'এই অ্যাকাউন্টটি বক্তা অ্যাকাউন্ট নয়।']);
            }
            if ($owner->speaker()->exists()) {
                return back()->withErrors(['owner_email' => 'এই অ্যাকাউন্টের ইতিমধ্যে একটি বক্তা প্রোফাইল আছে।']);
            }
            if (! $owner->hasVerifiedEmail()) {
                return back()->withErrors(['owner_email' => 'এই অ্যাকাউন্টের ইমেইল এখনো যাচাই করা হয়নি — বক্তাকে আগে ইমেইল যাচাই করতে বলুন, তারপর মালিক যুক্ত করুন।']);
            }
        }

        [$topicKeys, $unmapped] = $prospect->topicKeys();

        $speaker = DB::transaction(function () use ($prospect, $topicKeys, $unmapped, $owner, $speakerSlug) {
            $speaker = Speaker::create([
                'user_id' => $owner?->id,
                'name' => $prospect->name,
                'slug' => $speakerSlug,
                'district_id' => $prospect->district_id,
                'category' => $prospect->category,
                'topics' => $topicKeys,
                'facebook_url' => $prospect->facebook_url,
                'youtube_url' => $prospect->youtube_url,
                'fee_type' => 'negotiable',
                // verified/status default to false/draft and are
                // not mass-assignable.
            ]);
            // Status stays 'verification_in_progress': the speaker is
            // a draft and must still pass the 4-step verification.
            // Only when that speaker is verified may the prospect be
            // marked 'verified' (see updateStatus).
            $prospect->update([
                'speaker_id' => $speaker->id,
                'notes' => trim(($prospect->notes ? $prospect->notes."\n" : '').($unmapped
                    ? 'রূপান্তরে যেসব বিষয় মেলেনি (বক্তার কাছে নিশ্চিত করতে হবে): '.implode(', ', $unmapped).'।'
                    : 'সব বিষয় মিলেছে।')),
            ]);
            if ($owner) {
                VerificationApplication::create([
                    'speaker_id' => $speaker->id,
                    'user_id' => $owner->id,
                    'status' => 'pending',
                    'duplicate_warning' => VerificationService::duplicateWarningFor($speaker),
                ]);
            }
            return $speaker;
        });

        ActivityLog::record($request->user(), 'prospect.converted', $prospect, [
            'speaker_id' => $speaker->id,
        ]);

        return redirect()->route('admin.speakers.show', $speaker)
            ->with('status', $owner ? 'খসড়া বক্তা প্রোফাইল ও যাচাই আবেদন তৈরি হয়েছে — যাচাই কেন্দ্র থেকে ৪ ধাপ শেষ করুন।' : 'খসড়া বক্তা প্রোফাইল তৈরি হয়েছে — মালিক অ্যাকাউন্ট যুক্ত করলে যাচাই আবেদন তৈরি হবে।');
    }
}
