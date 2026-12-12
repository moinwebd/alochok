@extends('layouts.dashboard')

@section('title', 'যাচাইকেন্দ্র — আলোচক')
@section('page_title', 'যাচাই কেন্দ্র')
@section('dashboard_area', 'admin')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">যাচাইকেন্দ্র</h1>
<p class="mt-1 text-stone-600">৪ ধাপ সম্পন্ন না হলে কাউকে অনুমোদন করা যায় না।</p>
<div class="mt-5 overflow-x-auto rounded-lg border border-line bg-white">
    <table class="w-full text-left text-sm">
        <thead><tr class="border-b border-line"><th class="px-4 py-3">বক্তা</th><th class="px-4 py-3">আবেদনকারী</th><th class="px-4 py-3">অবস্থা</th><th class="px-4 py-3">ধাপ</th><th class="px-4 py-3">তারিখ</th><th class="px-4 py-3"></th></tr></thead>
        <tbody>
            @forelse($applications as $app)
                <tr class="border-b border-line">
                    <td class="px-4 py-3 font-semibold">{{ $app->speaker->name }} @if($app->is_reverification)<span class="badge-soft">পুনঃযাচাই</span>@endif @if($app->duplicate_warning)<span class="badge-pending">নাম মিল আছে — যাচাই করুন</span>@endif</td>
                    <td class="px-4 py-3">{{ $app->user->name }}</td>
                    <td class="px-4 py-3">{{ __('ui.status.'.$app->status) }}</td>
                    <td class="px-4 py-3">{{ collect([$app->step_identity, $app->step_video_call, $app->step_institution, $app->step_social])->filter()->count() }} / ৪</td>
                    <td class="px-4 py-3">{{ $app->created_at->format('d M Y') }}</td>
                    <td class="px-4 py-3"><a href="{{ route('admin.verification.show', $app) }}" class="text-emerald-800 underline">দেখুন</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-6 text-center text-stone-500">কোনো আবেদন নেই।</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $applications->links() }}</div>
@endsection
