<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Prospect;
use App\Models\Speaker;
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
        $status = $request->input('status');
        $counts = Prospect::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
        $routeCounts = Prospect::selectRaw('contact_route_status, count(*) as c')->groupBy('contact_route_status')->pluck('c', 'contact_route_status');

        $prospects = Prospect::byStatus($status)->with('district')->orderBy('name')->paginate(20)->withQueryString();

        return view('admin.prospects.index', compact('prospects', 'counts', 'routeCounts', 'status'));
    }

    public function show(Prospect $prospect)
    {
        $prospect->load(['district', 'contactLogs.admin', 'speaker']);
        return view('admin.prospects.show', compact('prospect'));
    }

    public function updateStatus(Request $request, Prospect $prospect)
    {
        // 'verified' is NOT settable directly: it means the linked
        // speaker actually passed the 4-step verification.
        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', Prospect::SETTABLE_STATUSES).',verified'],
            'rejection_reason' => ['nullable', 'string', 'max:1000'],
        ]);
        if ($data['status'] === 'verified'
            && ! ($prospect->speaker_id && $prospect->speaker?->verified)) {
            return back()->withErrors(['status' => 'যাচাই সম্পন্ন বলা যাবে শুধু যখন সংযুক্ত বক্তা সত্যিই যাচাই করা হয়েছে।']);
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

        return back()->with('status', 'চেকলিস্ট হালনাগাদ হয়েছে।');
    }

    public function storeContactLog(Request $request, Prospect $prospect)
    {
        $data = $request->validate([
            'contacted_at' => ['required', 'date'],
            'channel' => ['required', 'in:'.implode(',', array_keys(\App\Models\ProspectContactLog::CHANNELS))],
            'outcome' => ['required', 'in:'.implode(',', array_keys(\App\Models\ProspectContactLog::OUTCOMES))],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);
        $prospect->contactLogs()->create($data + ['admin_id' => $request->user()->id]);
        if ($prospect->status === 'not_contacted') {
            $prospect->update(['status' => 'contacted']);
        }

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
        if (Speaker::where('slug', $prospect->slug)->exists()) {
            return back()->withErrors(['convert' => 'একই স্লাগের বক্তা ইতিমধ্যে আছেন।']);
        }

        [$topicKeys, $unmapped] = $prospect->topicKeys();

        $speaker = DB::transaction(function () use ($prospect, $topicKeys, $unmapped) {
            $speaker = Speaker::create([
                'name' => $prospect->name,
                'name_en' => $prospect->name_en,
                'slug' => $prospect->slug,
                'district_id' => $prospect->district_id,
                'category' => $prospect->category,
                'topics' => $topicKeys,
                'facebook_url' => $prospect->facebook_url,
                'youtube_url' => $prospect->youtube_url,
                'fee_type' => 'negotiable',
                'verified' => false,
                'status' => 'draft',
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
            return $speaker;
        });

        ActivityLog::record($request->user(), 'prospect.converted', $prospect, [
            'speaker_id' => $speaker->id,
        ]);

        return redirect()->route('admin.speakers.show', $speaker)
            ->with('status', 'খসড়া বক্তা প্রোফাইল তৈরি হয়েছে — এখনো যাচাই হয়নি, প্রকাশিত হয়নি।');
    }
}
