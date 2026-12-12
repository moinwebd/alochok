@extends('layouts.dashboard')

@section('title', 'চ্যাট | আলোচক')
@section('page_title', 'চ্যাট')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">চ্যাট</h1>
@if($threads->isEmpty())
    <p class="mt-5 rounded-lg border border-line bg-white p-6 text-stone-600">এখনো কোনো কথোপকথন নেই। বুকিং অনুরোধ পাঠালে এখানে চ্যাট খুলবে।</p>
@else
    <ul class="mt-5 space-y-2">
        @foreach($threads as $thread)
            <li>
                <a href="{{ route('chat.show', $thread) }}" class="block rounded-lg border border-line bg-white p-4 hover:border-emerald-700">
                    <p class="font-semibold">{{ $thread->speaker->name }} · {{ $thread->subject ?? '' }}</p>
                    <p class="text-sm text-stone-500">আয়োজক: {{ $thread->organiser->name }} @if($thread->last_message_at) · শেষ বার্তা: {{ $thread->last_message_at->diffForHumans() }} @endif</p>
                </a>
            </li>
        @endforeach
    </ul>
    <div class="mt-4">{{ $threads->links() }}</div>
@endif
@endsection
