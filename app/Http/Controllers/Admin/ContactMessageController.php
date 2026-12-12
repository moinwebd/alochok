<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\Request;

class ContactMessageController extends Controller
{
    public function index()
    {
        $messages = ContactMessage::orderByRaw('CASE WHEN read_at IS NULL THEN 0 ELSE 1 END')
            ->latest('id')->paginate(20);

        return view('admin.contact.index', compact('messages'));
    }

    public function markRead(Request $request, ContactMessage $message)
    {
        $message->update(['read_at' => now()]);

        return back()->with('status', 'বার্তাটি পড়া হয়েছে হিসেবে চিহ্নিত হয়েছে।');
    }
}
