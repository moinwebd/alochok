<?php

namespace App\Http\Controllers;

use App\Mail\ContactMessageMail;
use App\Models\ContactMessage;
use App\Support\SpamGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class PageController extends Controller
{
    public function about()
    {
        return view('pages.about');
    }

    public function privacy()
    {
        return view('pages.privacy');
    }

    public function terms()
    {
        return view('pages.terms');
    }

    public function how()
    {
        return view('pages.how-verification-works');
    }

    public function contact()
    {
        return view('pages.contact');
    }

    public function contactStore(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'subject' => 'required|string|in:'.implode(',', array_keys(ContactMessage::SUBJECTS)),
            'message' => 'required|string|max:2000',
            // Honeypot: invisible to people, bots fill it in.
            'website' => 'prohibited',
            // Signed render timestamp for the time-trap below.
            'form_started_at' => 'nullable|string',
        ], [
            'website.prohibited' => 'ফরমটি আবার যাচাই করে পাঠান।',
            'subject.required' => 'বিষয় নির্বাচন করুন।',
            'subject.in' => 'বিষয় নির্বাচন করুন।',
        ]);

        // Anti-spam (19 Dec 2026): bots submit instantly and stuff
        // links or sales phrases into the name/message. A genuine
        // message needs none of those, so reject politely in
        // Bengali and let a real person resend without the link.
        if (! SpamGuard::timestampIsHuman($data['form_started_at'] ?? null)) {
            throw ValidationException::withMessages([
                'message' => 'ফরমটি আবার যাচাই করে পাঠান।',
            ]);
        }

        if (SpamGuard::containsLink($data['name']) || SpamGuard::containsLink($data['message'])) {
            throw ValidationException::withMessages([
                'message' => 'বার্তায় লিংক দেওয়া যাবে না — লিংক ছাড়া লিখে আবার পাঠান।',
            ]);
        }

        if (SpamGuard::containsSpamPhrase($data['name'].' '.$data['message'])) {
            throw ValidationException::withMessages([
                'message' => 'বার্তাটি পাঠানো যায়নি। অনুগ্রহ করে নিজের ভাষায় লিখে আবার চেষ্টা করুন।',
            ]);
        }

        unset($data['form_started_at']);

        // Store first: even if mail is down or still on the log
        // driver, the message survives and the admin can read it.
        $contact = ContactMessage::create($data);

        try {
            // Queued mail (audit H9): the visitor never waits on
            // SMTP. email_sent means "handed to the queue" (or sent
            // immediately on the sync connection); delivery failures
            // land in failed_jobs and the admin inbox still has it.
            Mail::to(config('mail.from.address'))->queue(new ContactMessageMail($contact));
            if (config('mail.default') !== 'log') {
                $contact->update(['email_sent' => true]);
            }
        } catch (\Throwable) {
            // Stored already — the admin inbox is the safety net.
        }

        return back()->with('status', 'আপনার বার্তা পাঠানো হয়েছে। আমরা শীঘ্রই যোগাযোগ করব।');
    }
}
