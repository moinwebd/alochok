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
            @php
                $viewer = auth()->user();
                $isOrganiser = $thread->organiser_id === $viewer->id;
                $isSpeakerSide = $thread->speaker->user_id === $viewer->id
                    || $thread->speaker->assistant_user_id === $viewer->id;
                $unread = (int) ($unreadCounts[$thread->id] ?? 0);
                $preview = $previews[$thread->id] ?? null;
            @endphp
            <li>
                <a href="{{ route('chat.show', $thread) }}" class="block rounded-lg border border-line bg-white p-4 hover:border-emerald-700">
                    <p class="flex flex-wrap items-center gap-2 font-semibold">
                        @if($isOrganiser && ! $isSpeakerSide)
                            <span>{{ $thread->speaker->name }}</span>
                            @if($thread->speaker->verified)<x-verified-badge :speaker="$thread->speaker" />@endif
                        @elseif($isSpeakerSide && ! $isOrganiser)
                            <span>{{ $thread->organiser->name }}</span>
                            <span class="text-sm font-normal text-stone-500">(আয়োজক) · {{ $thread->speaker->name }}</span>
                        @else
                            <span>{{ $thread->speaker->name }}</span>
                            @if($thread->speaker->verified)<x-verified-badge :speaker="$thread->speaker" />@endif
                            <span class="text-sm font-normal text-stone-500">· আয়োজক: {{ $thread->organiser->name }}</span>
                        @endif
                        @if($unread > 0)
                            <span class="rounded-full bg-emerald-700 px-2 py-0.5 text-xs font-bold text-white" data-unread-count="{{ $unread }}">{{ $unread }}টি নতুন</span>
                        @endif
                    </p>
                    <p class="text-sm text-stone-500">
                        {{ $thread->subject ?? '' }}
                        @if($thread->booking) · বুকিং: {{ $thread->booking->date->format('d M Y') }} · {{ __('ui.status.'.$thread->booking->status) }} @endif
                        @if($thread->last_message_at) · শেষ বার্তা: {{ $thread->last_message_at->diffForHumans() }} @endif
                    </p>
                    @if($preview)
                        <p class="mt-1 truncate text-sm {{ $unread > 0 ? 'font-semibold text-stone-800' : 'text-stone-600' }}">{{ $preview->user->name }}: {{ \Illuminate\Support\Str::limit($preview->body, 90) }}</p>
                    @endif
                </a>
            </li>
        @endforeach
    </ul>
    <div class="mt-4">{{ $threads->links() }}</div>
@endif
@endsection
