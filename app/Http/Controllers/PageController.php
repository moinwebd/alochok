<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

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
            'message' => 'required|string|max:2000',
        ]);

        // Store first: even if mail is down or still on the log
        // driver, the message survives and the admin can read it.
        $contact = ContactMessage::create($data);

        try {
            Mail::raw(
                "Alochok contact form\n\nName: {$data['name']}\nEmail: {$data['email']}\n\n{$data['message']}",
                fn ($m) => $m->to(config('mail.from.address'))->subject('Alochok — যোগাযোগ ফরম')
            );
            if (config('mail.default') !== 'log') {
                $contact->update(['email_sent' => true]);
            }
        } catch (\Throwable) {
            // Stored already — the admin inbox is the safety net.
        }

        return back()->with('status', 'আপনার বার্তা পাঠানো হয়েছে। আমরা শীঘ্রই যোগাযোগ করব।');
    }
}
