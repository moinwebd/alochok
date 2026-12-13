<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Report;
use App\Notifications\DecisionNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $status = is_string($request->input('status')) ? $request->input('status') : null;
        $reports = Report::with(['reporter', 'reportable'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByRaw("CASE WHEN status='pending' THEN 0 ELSE 1 END")
            ->latest('id')->paginate(20)->withQueryString();
        return view('admin.reports.index', compact('reports', 'status'));
    }

    public function resolve(Request $request, Report $report)
    {
        return DB::transaction(function () use ($request, $report) {
        $report = Report::whereKey($report->id)->lockForUpdate()->firstOrFail();
        if ($report->status !== 'pending') {
            return back()->withErrors(['report' => 'এই রিপোর্টটি ইতিমধ্যে নিষ্পত্তি হয়ে গেছে।']);
        }
        $data = $request->validate(['admin_notes' => 'nullable|string|max:2000']);
        $report->update(['status' => 'resolved', 'admin_notes' => $data['admin_notes'] ?? null]);
        ActivityLog::record($request->user(), 'report.resolved', $report, [
            'admin_notes' => $data['admin_notes'] ?? null,
        ]);
        \App\Support\SafeNotify::send($report->reporter, new DecisionNotification(
            'report_resolved', 'আপনার রিপোর্ট নিষ্পত্তি হয়েছে',
            'আপনার করা রিপোর্টটি যাচাই করে নিষ্পত্তি করা হয়েছে। ধন্যবাদ।',
        ));
        return back()->with('status', 'রিপোর্ট নিষ্পত্তি হয়েছে।');
        });
    }

    public function dismiss(Request $request, Report $report)
    {
        return DB::transaction(function () use ($request, $report) {
        $report = Report::whereKey($report->id)->lockForUpdate()->firstOrFail();
        if ($report->status !== 'pending') {
            return back()->withErrors(['report' => 'এই রিপোর্টটি ইতিমধ্যে নিষ্পত্তি হয়ে গেছে।']);
        }
        $data = $request->validate(['admin_notes' => 'nullable|string|max:2000']);
        $report->update(['status' => 'dismissed', 'admin_notes' => $data['admin_notes'] ?? null]);
        ActivityLog::record($request->user(), 'report.dismissed', $report, [
            'admin_notes' => $data['admin_notes'] ?? null,
        ]);
        \App\Support\SafeNotify::send($report->reporter, new DecisionNotification(
            'report_dismissed', 'আপনার রিপোর্ট যাচাই করা হয়েছে',
            'আপনার করা রিপোর্টটি যাচাই করা হয়েছে — ব্যবস্থা নেওয়ার মতো কিছু পাওয়া যায়নি।',
        ));
        return back()->with('status', 'রিপোর্ট খারিজ হয়েছে।');
        });
    }
}
