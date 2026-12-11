<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\Speaker;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function store(Request $request, Speaker $speaker)
    {
        $data = $request->validate([
            'reason' => 'required|string|max:255',
            'details' => 'nullable|string|max:1000',
        ]);

        Report::create([
            'reportable_type' => Speaker::class,
            'reportable_id' => $speaker->id,
            'reporter_id' => $request->user()?->id,
            'reason' => $data['reason'],
            'details' => $data['details'] ?? null,
        ]);

        return back()->with('status', 'রিপোর্ট জমা হয়েছে। অ্যাডমিন যাচাই করে দেখবেন।');
    }
}
