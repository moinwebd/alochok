@extends('layouts.dashboard')

@section('title', 'যাচাইকেন্দ্র — আলোচক')
@section('page_title', 'যাচাই কেন্দ্র')
@section('dashboard_area', 'admin')
@section('content')
<x-admin.page-header title="যাচাইকেন্দ্র" subtitle="৪ ধাপ সম্পন্ন না হলে কাউকে অনুমোদন করা যায় না।" />
<div class="admin-table-wrap mt-5">
    <table class="admin-table">
        <thead><tr><th>বক্তা</th><th>আবেদনকারী</th><th>অবস্থা</th><th>ধাপ</th><th>তারিখ</th><th></th></tr></thead>
        <tbody>
            @forelse($applications as $app)
                <tr>
                    <td class="font-semibold">{{ $app->speaker->name }} @if($app->is_reverification)<span class="badge-soft">পুনঃযাচাই</span>@endif @if($app->duplicate_warning)<span class="badge-pending">নাম মিল আছে — যাচাই করুন</span>@endif</td>
                    <td>{{ $app->user->name }}</td>
                    <td><x-admin.status-badge :status="$app->status" /></td>
                    <td>{{ collect([$app->step_identity, $app->step_video_call, $app->step_institution, $app->step_social])->filter()->count() }} / ৪</td>
                    <td>{{ $app->created_at->format('d M Y') }}</td>
                    <td><a href="{{ route('admin.verification.show', $app) }}" class="admin-row-action">দেখুন</a></td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="admin-empty-state">কোনো আবেদন নেই।</div></td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $applications->links() }}</div>
@endsection
