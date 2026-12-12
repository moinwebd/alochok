<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ContactMessage;
use Illuminate\Http\Request;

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

    public function destroy(Request $request, ContactMessage $message)
    {
        ActivityLog::record($request->user(), 'contact.deleted', $message, [
            'email' => $message->email,
        ]);
        $message->delete();

        return back()->with('status', 'বার্তাটি মুছে ফেলা হয়েছে।');
    }
}
