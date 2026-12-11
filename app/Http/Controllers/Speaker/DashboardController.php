<?php

namespace App\Http\Controllers\Speaker;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Speaker;
use App\Services\CalendarService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DashboardController extends Controller
{
    /** Speaker dashboard: calendar month + pending requests. */
    public function index(Request $request)
    {
        $speaker = $this->speakerFor($request->user());
        abort_unless($speaker, 404);

        $month = $request->filled('month')
            ? Carbon::parse($request->input('month'))->startOfMonth()
            : today()->startOfMonth();
        $slots = $speaker->slots()
            ->whereDate('date', '>=', $month->toDateString())
            ->whereDate('date', '<=', $month->copy()->endOfMonth()->toDateString())
            ->get()->keyBy(fn ($s) => $s->date->toDateString());
        $requests = Booking::where('speaker_id', $speaker->id)
            ->where('status', 'requested')->with('organiser')->orderBy('date')->get();
        $upcoming = Booking::where('speaker_id', $speaker->id)
            ->where('status', 'confirmed')->where('date', '>=', today())
            ->orderBy('date')->take(10)->get();
        $questions = $speaker->questions()->with('asker')
            ->whereIn('status', ['pending', 'answered'])->latest()->take(10)->get();
        $publishedQuestions = $speaker->publishedQuestions()->latest()->take(5)->get();

        return view('speaker.dashboard', compact('speaker', 'month', 'slots', 'requests', 'upcoming', 'questions', 'publishedQuestions'));
    }

    public function confirm(Request $request, Booking $booking, CalendarService $calendar)
    {
        abort_unless($request->user()->managesSpeaker($booking->speaker), 403);
        $calendar->confirmBooking($booking, $request->user());
        return back()->with('status', 'বুকিং নিশ্চিত হয়েছে — রিমাইন্ডার সাজানো হয়েছে।');
    }

    /**
     * Set the meeting link for a CONFIRMED online booking. The link
     * is shown only to the two parties of that booking, never publicly.
     */
    public function setMeetingLink(Request $request, Booking $booking)
    {
        abort_unless($request->user()->managesSpeaker($booking->speaker), 403);
        abort_unless($booking->status === 'confirmed', 422, 'শুধু নিশ্চিত বুকিংয়ে মিটিং লিংক দেওয়া যায়।');

        $data = $request->validate([
            'meeting_link' => 'required|url|max:255',
        ]);
        $booking->update(['meeting_link' => $data['meeting_link']]);

        return back()->with('status', 'মিটিং লিংক সংরক্ষিত হয়েছে — শুধু এই বুকিংয়ের দুই পক্ষ দেখতে পাবেন।');
    }

    /**
     * Record an advance payment (manual bKash/Nagad, TrxID). Record
     * only — no money moves here; the admin verifies and approves.
     */
    public function recordPayment(Request $request, Booking $booking)
    {
        $user = $request->user();
        abort_unless($user && ($booking->organiser_id === $user->id
            || $user->managesSpeaker($booking->speaker)), 403);
        abort_unless(in_array($booking->status, ['requested', 'confirmed'], true), 422, 'শুধু চলমান বুকিংয়ে অগ্রিম রেকর্ড করা যায়।');

        $data = $request->validate([
            'amount_bdt' => 'required|integer|min:1|max:1000000',
            'payment_method' => 'required|in:bkash,nagad',
            'trx_id' => 'required|string|max:100',
        ]);

        $booking->payments()->create([
            'recorded_by' => $user->id,
            'amount_bdt' => $data['amount_bdt'],
            'payment_method' => $data['payment_method'],
            'trx_id' => $data['trx_id'],
            'status' => 'pending',
            // Draft commission snapshot from the booking, if set.
            'commission_percent' => $booking->commission_percent,
            'commission_amount_bdt' => $booking->commission_percent !== null
                ? (int) round($data['amount_bdt'] * (float) $booking->commission_percent / 100)
                : null,
        ]);

        return back()->with('status', 'অগ্রিম পেমেন্টের রেকর্ড জমা হয়েছে — অ্যাডমিন TrxID যাচাই করে অনুমোদন করবেন।');
    }

    public function editProfile(Request $request)
    {
        $speaker = $this->speakerFor($request->user());
        abort_unless($speaker, 404);
        return view('speaker.edit-profile', compact('speaker'));
    }

    public function updateProfile(Request $request)
    {
        $speaker = $this->speakerFor($request->user());
        abort_unless($speaker, 404);

        $data = $request->validate([
            'designation' => 'nullable|string|max:255',
            'institution' => 'nullable|string|max:255',
            'bio' => 'nullable|string|max:3000',
            'topics' => 'nullable|array',
            'topics.*' => 'in:'.implode(',', array_keys(Speaker::TOPICS)),
            'fee_type' => 'nullable|in:free,fixed,negotiable',
            'fee_online' => 'nullable|integer|min:0',
            'fee_inperson' => 'nullable|integer|min:0',
            'online_available' => 'nullable|boolean',
            'allow_multiple_per_day' => 'nullable|boolean',
            'demo_video_url' => 'nullable|url|max:255',
            'demo_audio_url' => 'nullable|url|max:255',
            'facebook_url' => 'nullable|url|max:255',
            'youtube_url' => 'nullable|url|max:255',
            // WhatsApp: shown publicly only when premium + opted in.
            'whatsapp_number' => 'nullable|string|max:20',
            'whatsapp_opt_in' => 'nullable|boolean',
            // Premium-only extra demo slots.
            'demo_video_url_3' => 'nullable|url|max:255',
            'demo_video_url_4' => 'nullable|url|max:255',
            // Photo: ≤200KB, like MadrasaKhoj's rep uploads.
            'photo' => 'nullable|image|mimes:jpeg,png,webp|max:200',
            // Premium-only gallery images (≤200KB each, max 4).
            'gallery_images.*' => 'nullable|image|mimes:jpeg,png,webp|max:200',
        ]);

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('speakers/'.$speaker->id, 'public');
        }
        unset($data['photo']);
        // Extra demo / gallery slots are premium-only: ignore them
        // silently for free profiles so nothing leaks by mistake.
        if (! $speaker->isPremium()) {
            unset($data['demo_video_url_3'], $data['demo_video_url_4']);
        }
        if ($request->hasFile('gallery_images') && $speaker->isPremium()) {
            $existing = $speaker->gallery_images ?? [];
            foreach ($request->file('gallery_images') as $file) {
                if (count($existing) < 4) {
                    $existing[] = $file->store('speakers/'.$speaker->id.'/gallery', 'public');
                }
            }
            $data['gallery_images'] = $existing;
        } else {
            // Not premium (or no new files): never store raw uploads.
            unset($data['gallery_images']);
        }
        $data['online_available'] = $request->boolean('online_available');
        $data['allow_multiple_per_day'] = $request->boolean('allow_multiple_per_day');
        $data['whatsapp_opt_in'] = $request->boolean('whatsapp_opt_in');

        $speaker->update($data);
        return back()->with('status', 'প্রোফাইল হালনাগাদ হয়েছে।');
    }

    /** Block / unblock a day, or bulk-import booked dates. */
    public function blockDay(Request $request, CalendarService $calendar)
    {
        $speaker = $this->speakerFor($request->user());
        abort_unless($speaker, 404);
        $data = $request->validate([
            'date' => 'required|date',
            'blocked' => 'required|boolean',
        ]);
        $calendar->setBlocked($speaker, Carbon::parse($data['date']), (bool) $data['blocked'], $request->user());
        return back()->with('status', 'ক্যালেন্ডার হালনাগাদ হয়েছে।');
    }

    public function importForm(Request $request)
    {
        $speaker = $this->speakerFor($request->user());
        abort_unless($speaker, 404);
        return view('speaker.import', compact('speaker'));
    }

    public function importStore(Request $request, CalendarService $calendar)
    {
        $speaker = $this->speakerFor($request->user());
        abort_unless($speaker, 404);
        $data = $request->validate([
            'dates' => 'required|string|max:10000',
            'district' => 'nullable|string|max:255',
        ]);
        $dates = array_values(array_filter(array_map('trim', preg_split('/[\n,]+/', $data['dates']))));
        $count = $calendar->importBookedDates($speaker, $dates, $data['district'] ?? null, $request->user());
        return back()->with('status', $count.'টি বুকড তারিখ ক্যালেন্ডারে তোলা হয়েছে।');
    }

    private function speakerFor($user): ?Speaker
    {
        if ($user->speaker) {
            return $user->speaker;
        }
        return $user->assistedSpeakers()->first();
    }
}
