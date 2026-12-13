<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ContactMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ContactMessageController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->input('filter') === 'unread' ? 'unread' : null;
        $messages = ContactMessage::when($filter === 'unread', fn ($q) => $q->whereNull('read_at'))
            ->orderByRaw('CASE WHEN read_at IS NULL THEN 0 ELSE 1 END')
            ->latest('id')->paginate(20)->withQueryString();

        return view('admin.contact.index', compact('messages', 'filter'));
    }

    public function markRead(Request $request, ContactMessage $message)
    {
        if (! $message->read_at) {
            $message->update(['read_at' => now()]);
            ActivityLog::record($request->user(), 'contact.read', $message);
        }

        return back()->with('status', 'বার্তাটি পড়া হয়েছে হিসেবে চিহ্নিত হয়েছে।');
    }

    /**
     * Reply by email and record it. If SMTP is not configured
     * (log/array driver), say so honestly instead of pretending
     * the reply was delivered — the draft is still recorded.
     */
    public function reply(Request $request, ContactMessage $message)
    {
        $data = $request->validate(['reply_body' => 'required|string|max:5000']);
        $smtpConfigured = ! in_array(config('mail.default'), ['log', 'array'], true);
        $sent = false;
        if ($smtpConfigured) {
            try {
                Mail::raw($data['reply_body'], fn ($m) => $m
                    ->to($message->email)
                    ->subject('আলোচক — আপনার বার্তার উত্তর'));
                $sent = true;
            } catch (\Throwable) {
                $sent = false;
            }
        }
        $message->update([
            'reply_body' => $data['reply_body'],
            'replied_at' => $sent ? now() : null,
            'replied_by' => $request->user()->id,
            'read_at' => $message->read_at ?? now(),
        ]);
        ActivityLog::record($request->user(), 'contact.replied', $message, [
            'email' => $message->email, 'sent' => $sent,
        ]);

        return back()->with('status', $sent
            ? 'উত্তর ইমেইলে পাঠানো হয়েছে এবং এখানে রেকর্ড রাখা হয়েছে।'
            : 'উত্তরটি রেকর্ড করা হয়েছে, কিন্তু ইমেইল (SMTP) এখনো সেটআপ করা হয়নি বলে পাঠানো যায়নি — SMTP চালু হলে আবার পাঠান, অথবা নিজের ইমেইল থেকে উত্তর দিন।');
    }

    public function destroy(Request $request, ContactMessage $message)
    {
        ActivityLog::record($request->user(), 'contact.deleted', $message, [
            'email' => $message->email,
        ]);
        $message->delete();

        return back()->with('status', 'বার্তাটি মুছে ফেলা হয়েছে।');
    }
}
