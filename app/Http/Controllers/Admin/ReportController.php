<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Report;

class ReportController extends Controller
{
    public function index()
    {
        $reports = Report::with('reporter')->latest()->paginate(20);
        return view('admin.reports.index', compact('reports'));
    }

    public function resolve(Report $report)
    {
        $report->update(['status' => 'resolved']);
        return back()->with('status', 'রিপোর্ট নিষ্পত্তি হয়েছে।');
    }

    public function dismiss(Report $report)
    {
        $report->update(['status' => 'dismissed']);
        return back()->with('status', 'রিপোর্ট খারিজ হয়েছে।');
    }
}
