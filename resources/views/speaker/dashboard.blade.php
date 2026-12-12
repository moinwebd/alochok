@extends('layouts.app')

@section('title', 'বক্তা ড্যাশবোর্ড | আলোচক')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">বক্তা ড্যাশবোর্ড</h1>

@if(($managedSpeakers ?? collect())->count() > 1)
    <form method="GET" action="{{ route('speaker.dashboard') }}" class="mt-3 flex flex-wrap items-center gap-2 text-sm">
        <label for="speaker_id" class="font-semibold">কোন প্রোফাইল চালাবেন:</label>
        <select id="speaker_id" name="speaker_id" class="rounded-md border border-line px-3 py-2">
            @foreach($managedSpeakers as $managed)
                <option value="{{ $managed->id }}" @selected($speaker && $managed->id === $speaker->id)>{{ $managed->name }}{{ $managed->user_id === auth()->id() ? ' (নিজের)' : ' (সহকারী)' }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-outline btn-sm">বদলান</button>
    </form>
@endif
<p class="mt-1 text-stone-600">{{ $speaker->name }} @if($speaker->verified) · যাচাইকৃত @else · যাচাই হয়নি — <a href="{{ route('applications.create') }}" class="text-emerald-800 underline">আবেদন করুন</a> @endif</p>

@if($speaker->verified && $speaker->status !== 'published')
    <div class="mt-4 rounded-xl border border-amber-200 bg-amber-100 px-4 py-3 text-amber-900" role="status">
        আপনার প্রোফাইল যাচাইকৃত, কিন্তু এই মুহূর্তে প্রকাশিত নয় — তাই তালিকায় দেখা যাচ্ছে না এবং নতুন বুকিং আসবে না।
        কারণ জানতে অ্যাডমিনের সঙ্গে <a href="{{ route('contact') }}" class="font-semibold underline">যোগাযোগ করুন</a>।
    </div>
@endif

<div class="mt-4 flex flex-wrap gap-2">
    <a href="{{ route('speaker.profile.edit') }}" class="btn-outline btn-sm">প্রোফাইল সম্পাদনা</a>
    <a href="{{ route('speaker.premium.index') }}" class="btn-outline btn-sm">প্রিমিয়াম প্রোফাইল</a>
    <a href="{{ route('speaker.premium.report') }}" class="btn-outline btn-sm">মাসের রিপোর্ট</a>
    <a href="{{ route('speaker.import') }}" class="btn-outline btn-sm">পুরোনো শিডিউল তুলুন</a>
    <a href="{{ route('chat.index') }}" class="btn-outline btn-sm">চ্যাট</a>
    @if($speaker->status === 'published')
        <a href="{{ route('speakers.show', $speaker->slug) }}" class="btn-outline btn-sm">পাবলিক প্রোফাইল দেখুন</a>
    @endif
</div>

@if($requests->isNotEmpty())
<section class="mt-6 rounded-lg border border-amber-200 bg-amber-100 p-5">
    <h2 class="font-semibold text-amber-900">অপেক্ষমাণ বুকিং অনুরোধ ({{ $requests->count() }}টি)</h2>
    <p class="text-sm text-amber-900">৭২ ঘণ্টার মধ্যে সাড়া দিন — নইলে তারিখটি নিজে থেকে ছেড়ে দেওয়া হবে।</p>
    <ul class="mt-3 space-y-2">
        @foreach($requests as $booking)
            <li class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-amber-200 bg-white p-3 text-sm">
                <span><strong>{{ $booking->date->format('d M Y') }}</strong> · {{ $booking->district ?? '—' }} · {{ $booking->event_type ?? '' }} · আয়োজক: {{ $booking->organiser->name }}</span>
                <span class="flex gap-2">
                    <form method="POST" action="{{ route('speaker.bookings.confirm', $booking) }}">@csrf<button type="submit" class="btn-primary btn-sm">নিশ্চিত করুন</button></form>
                    <a href="{{ route('bookings.show', $booking) }}" class="btn-outline btn-sm">বিস্তারিত</a>
                </span>
            </li>
        @endforeach
    </ul>
</section>
@endif

<section class="mt-6">
    <h2 class="text-xl font-bold text-emerald-950">আমার ক্যালেন্ডার</h2>
    <div class="mt-3">@include('partials.calendar', ['month' => $month, 'slots' => $slots, 'speaker' => $speaker, 'linkBooking' => false])</div>
    <form method="POST" action="{{ route('speaker.block') }}" class="mt-3 flex max-w-xl flex-wrap items-end gap-2 rounded-lg border border-line bg-white p-4">
        @csrf
        <div>
            <label for="block-date" class="text-sm font-semibold">তারিখ</label>
            <input id="block-date" type="date" name="date" required class="mt-1 rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="blocked" class="text-sm font-semibold">অবস্থা</label>
            <select id="blocked" name="blocked" class="mt-1 rounded-md border border-line px-3 py-2">
                <option value="1">বন্ধ করুন (ছুটি/সফর)</option>
                <option value="0">আবার ফাঁকা করুন</option>
            </select>
        </div>
        <button type="submit" class="btn-outline">সংরক্ষণ</button>
    </form>
</section>

@if($upcoming->isNotEmpty())
<section class="mt-6">
    <h2 class="text-xl font-bold text-emerald-950">আসন্ন নিশ্চিত বুকিং</h2>
    <ul class="mt-3 space-y-2">
        @foreach($upcoming as $booking)
            <li class="rounded-lg border border-line bg-white p-4 text-sm">
                <strong>{{ $booking->date->format('d M Y') }}</strong> · {{ $booking->district ?? '—' }} · {{ $booking->venue ?? '' }} · {{ $booking->event_type ?? '' }}
                <a href="{{ route('bookings.show', $booking) }}" class="ml-2 text-emerald-800 underline">বিস্তারিত</a>
            </li>
        @endforeach
    </ul>
</section>
@endif

@if($questions->isNotEmpty())
<section class="mt-6">
    <h2 class="text-xl font-bold text-emerald-950">প্রশ্নোত্তর — উত্তর দিন</h2>
    <p class="mt-1 text-sm text-stone-600">উত্তর প্রকাশ হবে শুধু আপনি অনুমতি দিলে। অনুমতি তুলে নিলে প্রকাশিত উত্তরও নেমে যাবে।</p>
    <ul class="mt-3 space-y-3">
        @foreach($questions as $question)
            <li class="rounded-lg border border-line bg-white p-4 text-sm">
                <p><strong>{{ $question->asker->name }}</strong> · {{ $question->created_at->format('d M Y') }} · অবস্থা: {{ $question->status }}</p>
                <p class="mt-1">প্রশ্ন: {{ $question->question }}</p>
                <form method="POST" action="{{ route('questions.answer', $question) }}" class="mt-3 space-y-2">
                    @csrf
                    <label class="text-sm font-semibold">উত্তর *</label>
                    <textarea name="answer" rows="3" required class="w-full rounded-md border border-line px-3 py-2">{{ old('answer', $question->answer) }}</textarea>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="speaker_consent" value="1" @checked($question->speaker_consent)> এই উত্তর প্রকাশের অনুমতি দিচ্ছি</label>
                    <button type="submit" class="btn-primary btn-sm">উত্তর সংরক্ষণ করুন</button>
                </form>
                @if($question->status === 'answered')
                    <form method="POST" action="{{ route('questions.consent', $question) }}" class="mt-2">
                        @csrf
                        <input type="hidden" name="speaker_consent" value="{{ $question->speaker_consent ? 0 : 1 }}">
                        <button type="submit" class="btn-outline btn-sm">{{ $question->speaker_consent ? 'প্রকাশের অনুমতি তুলে নিন' : 'প্রকাশের অনুমতি দিন' }}</button>
                    </form>
                @endif
            </li>
        @endforeach
    </ul>
</section>
@endif
@if(($importedSlots ?? collect())->isNotEmpty())
<section class="mt-6">
    <h2 class="text-xl font-bold text-emerald-950">তুলে আনা বুকড তারিখ</h2>
    <p class="mt-1 text-sm text-stone-600">ভুল করে তোলা তারিখ এখান থেকে সরানো যায়।</p>
    <ul class="mt-3 space-y-2">
        @foreach($importedSlots as $slot)
            <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-line bg-white p-3 text-sm">
                <span><strong>{{ $slot->date->format('d M Y') }}</strong>@if($slot->district) · {{ $slot->district }}@endif</span>
                <form method="POST" action="{{ route('speaker.block') }}" data-confirm="এই তারিখটি ফাঁকা করে দিতে চান?">
                    @csrf
                    <input type="hidden" name="date" value="{{ $slot->date->toDateString() }}">
                    <input type="hidden" name="blocked" value="0">
                    <button type="submit" class="btn-outline btn-sm">সরিয়ে ফাঁকা করুন</button>
                </form>
            </li>
        @endforeach
    </ul>
</section>
@endif

@if(($publishedQuestions ?? collect())->isNotEmpty())
<section class="mt-6">
    <h2 class="text-xl font-bold text-emerald-950">প্রকাশিত প্রশ্নোত্তর</h2>
    <p class="mt-1 text-sm text-stone-600">প্রকাশের অনুমতি তুলে নিলে উত্তরটি সঙ্গে সঙ্গে পাবলিক প্রোফাইল থেকে নেমে যাবে।</p>
    <ul class="mt-3 space-y-3">
        @foreach($publishedQuestions as $question)
            <li class="rounded-lg border border-line bg-white p-4 text-sm">
                <p>প্রশ্ন: {{ $question->question }}</p>
                <p class="mt-1">উত্তর: {{ $question->answer }}</p>
                <form method="POST" action="{{ route('questions.consent', $question) }}" data-confirm="প্রকাশের অনুমতি তুলে নিতে চান? উত্তরটি প্রোফাইল থেকে নেমে যাবে।" class="mt-2">
                    @csrf
                    <input type="hidden" name="speaker_consent" value="0">
                    <button type="submit" class="btn-outline-danger btn-sm">প্রকাশের অনুমতি তুলে নিন</button>
                </form>
            </li>
        @endforeach
    </ul>
</section>
@endif
@endsection
