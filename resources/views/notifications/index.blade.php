@extends('layouts.app')

@section('title', 'বিজ্ঞপ্তি | আলোচক')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">বিজ্ঞপ্তি</h1>
<form method="POST" action="{{ route('notifications.read_all') }}" class="mt-3">@csrf<button type="submit" class="btn-outline btn-sm">সব পড়া হয়েছে চিহ্নিত করুন</button></form>
@if($notifications->isEmpty())
    <p class="mt-5 rounded-lg border border-line bg-white p-6 text-stone-600">কোনো বিজ্ঞপ্তি নেই।</p>
@else
    <ul class="mt-4 space-y-2">
        @foreach($notifications as $n)
            <li class="flex items-center justify-between gap-3 rounded-lg border border-line bg-white p-4 text-sm @if($n->read_at) opacity-60 @endif">
                <span>{{ $n->data['type'] ?? 'notification' }} — {{ $n->data['speaker'] ?? '' }} {{ $n->data['date'] ?? '' }} · {{ $n->created_at->diffForHumans() }}</span>
                @if(! $n->read_at)
                    <form method="POST" action="{{ route('notifications.read', $n->id) }}">@csrf<button type="submit" class="btn-outline btn-sm">পড়া হয়েছে</button></form>
                @endif
            </li>
        @endforeach
    </ul>
    <div class="mt-4">{{ $notifications->links() }}</div>
@endif
@endsection
