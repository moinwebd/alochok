<?php

namespace App\Http\Controllers;

use App\Models\Speaker;
use App\Models\VerificationApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ApplicationController extends Controller
{
    public function create()
    {
        return view('applications.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'name_en' => 'nullable|string|max:255',
            'designation' => 'nullable|string|max:255',
            'institution' => 'nullable|string|max:255',
            'district' => 'nullable|string|max:255',
            'topics' => 'nullable|array',
            'topics.*' => 'in:'.implode(',', array_keys(Speaker::TOPICS)),
            'bio' => 'nullable|string|max:3000',
            'education_degree' => 'nullable|string|max:255',
            'education_institution' => 'nullable|string|max:255',
            'facebook_url' => 'nullable|url|max:255',
            'youtube_url' => 'nullable|url|max:255',
            'demo_video_url' => 'nullable|url|max:255',
            'reference_1_name' => 'nullable|string|max:255',
            'reference_1_phone' => 'nullable|string|max:20',
            'reference_2_name' => 'nullable|string|max:255',
            'reference_2_phone' => 'nullable|string|max:20',
            'nid_document' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'certificate_document' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ]);

        $user = $request->user();
        abort_unless($user && $user->isSpeaker(), 403, 'আবেদন করতে বক্তা অ্যাকাউন্টে লগইন করুন।');

        // Duplicate-name warning: another speaker/application already
        // carries this name — the admin will compare and decide.
        $duplicate = Speaker::where('name', $data['name'])->exists()
            || VerificationApplication::whereHas('speaker', fn ($q) => $q->where('name', $data['name']))
                ->where('status', 'pending')->exists();

        $speaker = Speaker::create([
            'user_id' => $user->id,
            'name' => $data['name'],
            'name_en' => $data['name_en'] ?? null,
            'slug' => (Str::slug($data['name_en'] ?? '') ?: Str::slug($data['name']) ?: 'bokta').'-'.Str::lower(Str::random(4)),
            'designation' => $data['designation'] ?? null,
            'institution' => $data['institution'] ?? null,
            'topics' => $data['topics'] ?? [],
            'bio' => $data['bio'] ?? null,
            'education' => ($data['education_degree'] ?? null) ? [[
                'degree' => $data['education_degree'],
                'institution' => $data['education_institution'] ?? '',
                'year' => null,
            ]] : null,
            'facebook_url' => $data['facebook_url'] ?? null,
            'youtube_url' => $data['youtube_url'] ?? null,
            'demo_video_url' => $data['demo_video_url'] ?? null,
            'status' => 'draft',
        ]);

        $application = VerificationApplication::create([
            'speaker_id' => $speaker->id,
            'user_id' => $user->id,
            'duplicate_warning' => $duplicate,
            'references' => array_values(array_filter([
                ($data['reference_1_name'] ?? null) ? ['name' => $data['reference_1_name'], 'phone' => $data['reference_1_phone'] ?? null] : null,
                ($data['reference_2_name'] ?? null) ? ['name' => $data['reference_2_name'], 'phone' => $data['reference_2_phone'] ?? null] : null,
            ])),
        ]);

        // Documents go to the PRIVATE disk — no public URL exists.
        if ($request->hasFile('nid_document')) {
            $application->nid_document_path = $request->file('nid_document')
                ->store('verification/'.$speaker->id, 'private');
        }
        if ($request->hasFile('certificate_document')) {
            $application->certificate_document_path = $request->file('certificate_document')
                ->store('verification/'.$speaker->id, 'private');
        }
        $application->save();

        return redirect()->route('speaker.dashboard')
            ->with('status', 'আপনার আবেদন জমা হয়েছে। যাচাই শেষ হলে জানানো হবে।');
    }
}
