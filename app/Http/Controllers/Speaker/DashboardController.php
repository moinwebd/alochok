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

        return view('speaker.dashboard', compact('speaker', 'month', 'slots', 'requests', 'upcoming'));
    }

    public function confirm(Request $request, Booking $booking, CalendarService $calendar)
    {
        abort_unless($request->user()->managesSpeaker($booking->speaker), 403);
        $calendar->confirmBooking($booking, $request->user());
        return back()->with('status', 'বুকিং নিশ্চিত হয়েছে — রিমাইন্ডার সাজানো হয়েছে।');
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
            // Photo: ≤200KB, like MadrasaKhoj's rep uploads.
            'photo' => 'nullable|image|mimes:jpeg,png,webp|max:200',
        ]);

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('speakers/'.$speaker->id, 'public');
        }
        unset($data['photo']);
        $data['online_available'] = $request->boolean('online_available');
        $data['allow_multiple_per_day'] = $request->boolean('allow_multiple_per_day');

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
