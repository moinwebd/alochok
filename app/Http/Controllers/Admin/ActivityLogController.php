<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    /** Bengali label per action code — search matches these too. */
    public const ACTION_LABELS = [
        'booking.requested' => 'বুকিং অনুরোধ', 'booking.confirmed' => 'বুকিং নিশ্চিত',
        'booking.cancelled' => 'বুকিং বাতিল', 'booking.completed' => 'বুকিং সম্পন্ন',
        'booking.hold_expired' => 'বুকিংয়ের ধরে-রাখা শেষ',
        'verification.approved' => 'যাচাই অনুমোদিত', 'verification.rejected' => 'যাচাই বাতিল',
        'verification.steps' => 'যাচাইয়ের ধাপ হালনাগাদ',
        'verification.reverification_started' => 'পুনঃযাচাই শুরু',
        'speaker.unpublished' => 'প্রোফাইল প্রকাশ থেকে সরানো', 'speaker.republished' => 'প্রোফাইল আবার প্রকাশ',
        'speaker.deleted' => 'প্রোফাইল মুছে ফেলা', 'speaker.restored' => 'প্রোফাইল ফেরত আনা',
        'speaker.category' => 'ক্যাটাগরি বদল', 'speaker.assistant' => 'সহকারী বদল',
        'speaker.owner_linked' => 'মালিক যুক্ত', 'speaker.profile_updated' => 'প্রোফাইল হালনাগাদ',
        'prospect.status' => 'প্রার্থীর অবস্থা', 'prospect.converted' => 'প্রার্থী থেকে খসড়া বক্তা',
        'prospect.updated' => 'প্রার্থীর তথ্য হালনাগাদ',
        'prospect.checklist' => 'প্রার্থীর চেকলিস্ট হালনাগাদ',
        'prospect.contact_logged' => 'প্রার্থীর যোগাযোগের রেকর্ড',
        'premium.requested' => 'প্রিমিয়াম অনুরোধ', 'premium.approved' => 'প্রিমিয়াম অনুমোদিত',
        'premium.rejected' => 'প্রিমিয়াম বাতিল', 'premium.plan_updated' => 'প্রিমিয়াম প্ল্যান হালনাগাদ',
        'premium.plan_created' => 'প্রিমিয়াম প্ল্যান তৈরি',
        'premium.plan_deleted' => 'প্রিমিয়াম প্ল্যান মোছা',
        'premium.plan_deactivated' => 'প্রিমিয়াম প্ল্যান নিষ্ক্রিয়',
        'payment.approved' => 'পেমেন্ট অনুমোদিত', 'payment.rejected' => 'পেমেন্ট বাতিল',
        'payment.refunded' => 'পেমেন্ট ফেরত',
        'review.approved' => 'রিভিউ অনুমোদিত', 'review.rejected' => 'রিভিউ বাতিল',
        'report.resolved' => 'রিপোর্ট নিষ্পত্তি', 'report.dismissed' => 'রিপোর্ট খারিজ',
        'question.answered' => 'প্রশ্নের উত্তর', 'question.published' => 'প্রশ্নোত্তর প্রকাশ',
        'question.rejected' => 'প্রশ্ন বাতিল', 'question.to_blog' => 'প্রশ্নোত্তর ব্লগে',
        'blog.created' => 'লেখা তৈরি', 'blog.updated' => 'লেখা হালনাগাদ',
        'blog.deleted' => 'লেখা মুছে ফেলা', 'blog.category_created' => 'ব্লগ ক্যাটাগরি তৈরি',
        'schedule.imported' => 'শিডিউল তোলা', 'schedule.blocked' => 'দিন বন্ধ',
        'schedule.unblocked' => 'দিন ফাঁকা',
        'contact.read' => 'যোগাযোগ বার্তা পড়া', 'contact.deleted' => 'যোগাযোগ বার্তা মোছা',
    ];

    /** Bengali label per meta key. */
    public const META_LABELS = [
        'speaker' => 'বক্তা', 'date' => 'তারিখ', 'reason' => 'কারণ',
        'status' => 'অবস্থা', 'category' => 'ক্যাটাগরি', 'owner_id' => 'মালিকের আইডি',
        'assistant_id' => 'সহকারীর আইডি', 'speaker_id' => 'বক্তার আইডি',
        'booking_id' => 'বুকিংয়ের আইডি', 'amount_bdt' => 'পরিমাণ (৳)',
        'trx_id' => 'TrxID', 'plan' => 'প্ল্যান', 'price_bdt' => 'মূল্য (৳)',
        'is_draft' => 'খসড়া মূল্য', 'count' => 'সংখ্যা', 'skipped' => 'বাদ গেছে',
        'consent' => 'প্রকাশের সম্মতি', 'post_id' => 'লেখার আইডি',
        'step' => 'ধাপ', 'value' => 'মান', 'channel' => 'মাধ্যম',
        'outcome' => 'ফলাফল', 'contacted_at' => 'যোগাযোগের তারিখ',
        'admin_notes' => 'অ্যাডমিনের নোট', 'email' => 'ইমেইল', 'name' => 'নাম',
        'reverification' => 'পুনঃযাচাই',
    ];

    public function index(Request $request)
    {
        $action = is_string($request->input('action')) ? $request->input('action') : null;
        $q = is_string($request->input('q')) ? trim($request->input('q')) : null;

        // Search matches the action code AND its Bengali label, so
        // "পুনঃযাচাই" or "বুকিং বাতিল" find the right rows.
        $labelMatches = $q
            ? array_keys(array_filter(self::ACTION_LABELS, fn ($label) => mb_stripos($label, $q) !== false))
            : [];

        $logs = ActivityLog::with(['user', 'subject'])
            ->when($action, fn ($query) => $query->where('action', $action))
            ->when($q, fn ($query) => $query->where(fn ($w) => $w
                ->whereRaw("action like ? escape '\\'", ['%'.addcslashes($q, '%_\\').'%'])
                ->when($labelMatches, fn ($w2) => $w2->orWhereIn('action', $labelMatches))))
            ->latest('id')->paginate(30)->withQueryString();
        $actions = ActivityLog::select('action')->distinct()->orderBy('action')->pluck('action');

        return view('admin.activity.index', [
            'logs' => $logs, 'actions' => $actions, 'action' => $action, 'q' => $q,
            'actionLabels' => self::ACTION_LABELS, 'metaLabels' => self::META_LABELS,
        ]);
    }
}
