@extends('layouts.dashboard')

@section('title', 'চ্যাট — '.$thread->speaker->name.' | আলোচক')
@section('page_title', 'চ্যাট')
@section('dashboard_area', auth()->id() === $thread->organiser_id && ! auth()->user()->managesSpeaker($thread->speaker) ? 'organiser' : 'speaker')
@section('content')
<h1 class="text-2xl font-bold text-emerald-950">{{ $thread->speaker->name }} <span class="text-base font-normal text-stone-500">· {{ $thread->subject ?? '' }}</span></h1>
<p class="mt-1 text-sm text-stone-500">বার্তাগুলো শুধু দুই পক্ষ ও অ্যাডমিন দেখতে পারেন। গালি বা হয়রানি করলে অ্যাকাউন্ট বন্ধ হবে।</p>
<div class="mt-4 max-w-2xl space-y-3 rounded-lg border border-line bg-white p-5">
    @forelse($thread->messages as $message)
        <div class="@if($message->user_id === auth()->id()) text-right @endif">
            <p class="text-xs text-stone-500">{{ $message->user->name }} · {{ $message->created_at->format('d M Y H:i') }}</p>
            <p class="mt-0.5 inline-block rounded-lg bg-emerald-50 px-3 py-2 text-sm">{{ $message->body }}</p>
        </div>
    @empty
        <p class="text-stone-500">এখনো কোনো বার্তা নেই।</p>
    @endforelse
</div>
<form method="POST" action="{{ route('chat.store', $thread) }}" class="mt-3 max-w-2xl rounded-lg border border-line bg-white p-4">
    @csrf
    <label for="body" class="sr-only">বার্তা লিখুন</label>
    <div class="flex gap-2">
        <input id="body" type="text" name="body" required maxlength="1000" placeholder="বার্তা লিখুন…" class="min-w-0 flex-1 rounded-md border border-line px-3 py-2">
        <button type="submit" class="btn-primary">পাঠান</button>
    </div>
</form>
@endsection
