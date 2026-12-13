@extends('layouts.app')

@section('title', 'যোগাযোগ | আলোচক')
@section('canonical', route('contact'))
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">যোগাযোগ</h1>
<p class="mt-2 max-w-2xl text-stone-600">প্রশ্ন, পরামর্শ বা অভিযোগ — নিচের ফরমে লিখুন।</p>
<form method="POST" action="{{ route('contact.store') }}" class="mt-5 max-w-xl rounded-lg border border-line bg-white p-6">
    @csrf
    @include('partials.honeypot')
    <div class="space-y-3">
        <div>
            <label for="name" class="text-sm font-semibold">নাম *</label>
            <input id="name" type="text" name="name" required class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="email" class="text-sm font-semibold">ইমেইল *</label>
            <input id="email" type="email" name="email" required class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="message" class="text-sm font-semibold">বার্তা *</label>
            <textarea id="message" name="message" rows="5" required class="mt-1 w-full rounded-md border border-line px-3 py-2"></textarea>
        </div>
        <button type="submit" class="btn-primary">পাঠান</button>
    </div>
</form>
@endsection
