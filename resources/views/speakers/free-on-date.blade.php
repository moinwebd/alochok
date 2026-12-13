@extends('layouts.app')

@section('title', 'এই দিনে কে ফাঁকা | আলোচক')
@section('canonical', route('speakers.free_on_date'))
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">এই দিনে কে ফাঁকা আছেন</h1>
<p class="mt-1 text-stone-600">তারিখ বাছুন — ওই দিন বুকড, অনুরোধ ঝুলে আছে বা বন্ধ, এমন বক্তারা তালিকায় আসবেন না।</p>

<form method="GET" action="{{ route('speakers.free_on_date') }}" class="mt-5 flex max-w-xl flex-col gap-2 rounded-lg border border-line bg-white p-4 sm:flex-row">
    <label class="sr-only" for="date">তারিখ</label>
    <input id="date" type="date" name="date" value="{{ $date->toDateString() }}" min="{{ today()->toDateString() }}" max="{{ today()->addMonths(24)->toDateString() }}" class="flex-1 rounded-md border border-line px-3 py-2">
    <label class="sr-only" for="category">ক্যাটাগরি</label>
    <select id="category" name="category" class="rounded-md border border-line px-3 py-2">
        <option value="">সব ক্যাটাগরি</option>
        @foreach($categories as $key => $label)
            <option value="{{ $key }}" @selected(($category ?? null) === $key)>{{ $label }}</option>
        @endforeach
    </select>
    <button type="submit" class="btn-primary">দেখুন</button>
</form>

<p class="mt-4 text-sm text-stone-600">{{ $date->locale('bn')->isoFormat('D MMMM YYYY') }} — <strong>{{ $speakers->total() }} জন</strong> ফাঁকা আছেন।</p>
<div class="mt-4 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
    @foreach($speakers as $speaker)
        @include('partials.speaker-card', ['speaker' => $speaker])
    @endforeach
</div>
<div class="mt-6">{{ $speakers->links() }}</div>
@endsection
