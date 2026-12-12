<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $action = is_string($request->input('action')) ? $request->input('action') : null;
        $q = is_string($request->input('q')) ? trim($request->input('q')) : null;
        $logs = ActivityLog::with('user')
            ->when($action, fn ($query) => $query->where('action', $action))
            ->when($q, fn ($query) => $query->where('action', 'like', '%'.$q.'%'))
            ->latest('id')->paginate(30)->withQueryString();
        $actions = ActivityLog::select('action')->distinct()->orderBy('action')->pluck('action');
        return view('admin.activity.index', compact('logs', 'actions', 'action', 'q'));
    }
}
