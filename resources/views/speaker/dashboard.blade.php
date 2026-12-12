@extends('layouts.dashboard')

@section('title', 'বক্তা ড্যাশবোর্ড | আলোচক')
@section('page_title', 'ড্যাশবোর্ড')
@section('dashboard_area', 'speaker')
@section('content')
<div class="flex flex-wrap items-start justify-between gap-4">
    <div class="min-w-0">
        <p class="eyebrow">বক্তা ড্যাশবোর্ড</p>
        <h1 class="mt-1 break-words text-3xl font-bold text-emerald-950">স্বাগতম, {{ $speaker->name }}</h1>
        <p class="mt-1 max-w-2xl text-stone-600">আপনার বক্তা অ্যাকাউন্টের কার্যক্রম এখানে পরিচালনা করুন — ক্যালেন্ডার, বুকিং অনুরোধ, প্রোফাইল ও প্রশ্নোত্তর।</p>
        <p class="mt-2 flex flex-wrap items-center gap-2 text-sm">
            @if($speaker->verified)
                <x-verified-badge :speaker="$speaker" label="যাচাইকৃত প্রোফাইল" />
            @else
                <span class="badge-pending">যাচাই হয়নি</span>
                <a href="{{ route('applications.create') }}" class="font-semibold text-emerald-800 underline">আবেদন করুন</a>
            @endif
            @if($speaker->is_sample)<span class="badge-pending">নমুনা প্রোফাইল</span>@endif
            @if($speaker->designation)<span class="break-words text-stone-500">{{ $speaker->designation }}</span>@endif
        </p>
    </div>
</div>

{{-- Quick actions — the previous dashboard's button row, restored
     after the sidebar removal (Moin, 12 Dec 2026). --}}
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

@if(($managedSpeakers ?? collect())->count() > 1)
    <form method="GET" action="{{ route('speaker.dashboard') }}" class="mt-4 flex flex-wrap items-center gap-2 text-sm">
        <label for="speaker_id" class="font-semibold">কোন প্রোফাইল চালাবেন:</label>
        <select id="speaker_id" name="speaker_id" class="min-h-11 rounded-xl border border-line bg-white px-3 py-2">
            @foreach($managedSpeakers as $managed)
                <option value="{{ $managed->id }}" @selected($speaker && $managed->id === $speaker->id)>{{ $managed->name }}{{ $managed->user_id === auth()->id() ? ' (নিজের)' : ' (সহকারী)' }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-outline btn-sm">বদলান</button>
    </form>
@endif

@if($speaker->verified && $speaker->status !== 'published')
    <div class="mt-4 rounded-xl border border-amber-200 bg-amber-100 px-4 py-3 text-amber-900" role="status">
        আপনার প্রোফাইল যাচাইকৃত, কিন্তু এই মুহূর্তে প্রকাশিত নয় — তাই তালিকায় দেখা যাচ্ছে না এবং নতুন বুকিং আসবে না।
        কারণ জানতে অ্যাডমিনের সঙ্গে <a href="{{ route('contact') }}" class="font-semibold underline">যোগাযোগ করুন</a>।
    </div>
@endif

@if(($reverificationPending ?? false) || ($reverifyDue ?? false))
    <div class="mt-4 rounded-xl border border-amber-200 bg-amber-100 px-4 py-3 text-amber-900" role="status">
        @if($reverificationPending ?? false)
            <strong>পুনঃযাচাই চলছে।</strong>
            বার্ষিক পুনঃযাচাই চলাকালীন আপনার প্রোফাইল {{ $speaker->status === 'published' ? 'প্রকাশিতই থাকবে' : 'এর প্রকাশ অবস্থা বদলাবে না' }} — কোনো বিরতি হবে না। দরকার হলে আমাদের টিম যোগাযোগ করবে।
        @else
            <strong>পুনঃযাচাইয়ের সময় হয়েছে।</strong>
            আপনার প্রোফাইলের বার্ষিক পুনঃযাচাই বাকি আছে{{ $speaker->reverify_due_at ? ' ('.$speaker->reverify_due_at->format('d M Y').' থেকে)' : '' }}। আপাতত প্রোফাইল {{ $speaker->status === 'published' ? 'প্রকাশিতই আছে' : 'এর প্রকাশ অবস্থা বদলায়নি' }} — আমাদের টিম যোগাযোগ করবে।
        @endif
    </div>
@endif

@if($speaker->isPremium() && ($speaker->is_sample || $speaker->status !== 'published' || ! empty($premiumBasicsMissing)))
    <div class="mt-4 rounded-xl border border-amber-200 bg-amber-100 px-4 py-3 text-amber-900" role="status">
        @if($speaker->is_sample)
            আপনার প্রিমিয়াম সক্রিয় আছে, কিন্তু এটি <strong>নমুনা প্রোফাইল</strong> — নমুনা প্রোফাইল ডিরেক্টরির “প্রিমিয়াম বক্তা” সেকশনে কখনো জায়গা পাবে না, সেকশনের জন্য এটি যোগ্য নয়।
            @if(! empty($premiumBasicsMissing)) প্রোফাইলে বাকি তথ্য: <strong>{{ implode(', ', $premiumBasicsMissing) }}</strong>। @endif
        @elseif($speaker->status !== 'published')
            আপনার প্রিমিয়াম সক্রিয় আছে, কিন্তু প্রোফাইল প্রকাশিত নয় — প্রকাশিত না হওয়া পর্যন্ত ডিরেক্টরির “প্রিমিয়াম বক্তা” সেকশনে এটি দেখা যাবে না।
            @if(! empty($premiumBasicsMissing)) পাশাপাশি প্রোফাইলে এই তথ্যগুলো বাকি: <strong>{{ implode(', ', $premiumBasicsMissing) }}</strong>। @endif
            প্রকাশের বিষয়ে জানতে অ্যাডমিনের সঙ্গে <a href="{{ route('contact') }}" class="font-semibold underline">যোগাযোগ করুন</a>।
        @else
            আপনার প্রিমিয়াম সক্রিয় আছে, কিন্তু ডিরেক্টরির “প্রিমিয়াম বক্তা” সেকশনে জায়গা পেতে প্রোফাইলে এই তথ্যগুলো বাকি:
            <strong>{{ implode(', ', $premiumBasicsMissing) }}</strong>।
            এগুলো দিলেই পুরো মেয়াদজুড়ে সেকশনে নিশ্চিত জায়গা পাবেন।
            <a href="{{ route('speaker.profile.edit') }}" class="font-semibold underline">প্রোফাইল সম্পূর্ণ করুন</a>
        @endif
    </div>
@endif

<section class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="বুকিং সারাংশ">
    <x-dashboard.summary-card label="মোট বুকিং" :value="$summary['total']" icon="calendar" note="সব বুকিং রেকর্ড" key="total" />
    <x-dashboard.summary-card label="নতুন বুকিং অনুরোধ" :value="$summary['requested']" icon="inbox" note="সিদ্ধান্তের অপেক্ষায়" key="requested" href="#requests" />
    <x-dashboard.summary-card label="সম্পন্ন বুকিং" :value="$summary['completed']" icon="check" note="অনুষ্ঠান হয়ে গেছে" key="completed" />
    <x-dashboard.summary-card label="নিশ্চিত আসন্ন বুকিং" :value="$summary['pending']" icon="clock" note="নিশ্চিত ও আসন্ন" key="pending" href="#calendar" />
</section>

<div class="mt-4 grid items-start gap-4 xl:grid-cols-2">
    <x-dashboard.profile-completion
        :percent="$completion['percent']"
        :missing="$completion['missing']"
        :status-label="$speaker->verified ? 'যাচাইকৃত' : 'যাচাই হয়নি'"
        :status-note="$completion['done'].'/'.$completion['total'].'টি তথ্য দেওয়া আছে।'"
        action-label="প্রোফাইল হালনাগাদ করুন"
        :action-url="route('speaker.profile.edit')" />
    <x-dashboard.recent-activity :activities="$activities" />
</div>

<section id="requests" class="mt-8 scroll-mt-24 rounded-[14px] border border-amber-200 bg-amber-100 p-5">
    <h2 class="text-xl font-bold text-amber-900">বুকিং অনুরোধ @if($requests->isNotEmpty())(মোট {{ $requestsTotal ?? $requests->count() }}টি অপেক্ষমাণ)@endif</h2>
    @if($requests->isEmpty())
        <p class="mt-2 text-sm text-amber-900">এই মুহূর্তে নতুন বুকিং অনুরোধ নেই। অনুরোধ এলে এখানে দেখা যাবে এবং ৭২ ঘণ্টার মধ্যে সাড়া দিতে হবে।</p>
    @else
    <p class="mt-1 text-sm text-amber-900">৭২ ঘণ্টার মধ্যে সাড়া দিন — নইলে তারিখটি নিজে থেকে ছেড়ে দেওয়া হবে।@if(($requestsTotal ?? $requests->count()) > $requests->count()) সবচেয়ে কাছের {{ $requests->count() }}টি দেখানো হচ্ছে — মোট {{ $requestsTotal }}টি অপেক্ষমাণ আছে।@endif</p>
    <ul class="mt-3 space-y-2">
        @foreach($requests as $booking)
            <li class="relative flex flex-wrap items-center justify-between gap-2 rounded-md border border-amber-200 bg-white p-3 text-sm hover:border-amber-400">
                {{-- Stretched link: the whole row opens the booking
                     detail; inner forms/buttons sit above it (z-10)
                     and keep working. --}}
                <a href="{{ route('bookings.show', $booking) }}" class="absolute inset-0 rounded-md" aria-label="{{ $booking->date->format('d M Y') }} তারিখের বুকিং অনুরোধের বিস্তারিত দেখুন" title="ক্লিক করলে বুকিংয়ের বিস্তারিত খুলবে"></a>
                <span class="min-w-0 break-words"><strong>{{ $booking->date->format('d M Y') }}</strong> · {{ $booking->district ?? '—' }} · {{ $booking->event_type ?? '' }} · আয়োজক: {{ $booking->organiser->name }}</span>
                <span class="relative z-10 flex flex-wrap items-center gap-2">
                    <form method="POST" action="{{ route('speaker.bookings.confirm', $booking) }}">@csrf<button type="submit" class="btn-primary btn-sm">নিশ্চিত করুন</button></form>
                    <form method="POST" action="{{ route('bookings.cancel', $booking) }}" data-confirm="এই বুকিং অনুরোধটি বাতিল করতে চান?" class="flex flex-wrap items-center gap-2">
                        @csrf
                        <label class="sr-only" for="reject-reason-{{ $booking->id }}">বাতিলের কারণ</label>
                        <input id="reject-reason-{{ $booking->id }}" type="text" name="reason" required maxlength="1000" placeholder="বাতিলের কারণ লিখুন" class="rounded-md border border-line px-3 py-2">
                        <button type="submit" class="btn-outline-danger btn-sm">অনুরোধ বাতিল করুন</button>
                    </form>
                    <a href="{{ route('bookings.show', $booking) }}" class="btn-outline btn-sm">বিস্তারিত</a>
                </span>
            </li>
        @endforeach
    </ul>
    @endif
</section>

<section id="calendar" class="mt-8 scroll-mt-24">
    <h2 class="text-xl font-bold text-emerald-950">আমার ক্যালেন্ডার</h2>
    <div class="mt-3">@include('partials.calendar', ['month' => $month, 'slots' => $slots, 'speaker' => $speaker, 'linkBooking' => false, 'interactive' => true, 'anchor' => 'calendar'])</div>
    <p class="mt-2 text-sm text-stone-600">দিনে ক্লিক করলে নিচের ফর্মে তারিখ বসবে; বুকড দিনে ক্লিক করলে বুকিংয়ের বিস্তারিত খুলবে।</p>
    <form id="block-form" method="POST" action="{{ route('speaker.block') }}" class="mt-3 flex max-w-xl scroll-mt-24 flex-wrap items-end gap-2 rounded-lg border border-line bg-white p-4">
        @csrf
        <div>
            <label for="block-date" class="text-sm font-semibold">তারিখ</label>
            <input id="block-date" type="date" name="date" required min="{{ today()->toDateString() }}" max="{{ today()->addMonths(24)->endOfMonth()->toDateString() }}" value="{{ old('date') }}" class="mt-1 rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="block-date-to" class="text-sm font-semibold">শেষ তারিখ (ঐচ্ছিক, একাধিক দিনের জন্য)</label>
            <input id="block-date-to" type="date" name="date_to" min="{{ today()->toDateString() }}" max="{{ today()->addMonths(24)->endOfMonth()->toDateString() }}" value="{{ old('date_to') }}" class="mt-1 rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="blocked" class="text-sm font-semibold">অবস্থা</label>
            <select id="blocked" name="blocked" class="mt-1 rounded-md border border-line px-3 py-2">
                <option value="1" @selected(old('blocked', '1') === '1')>বন্ধ করুন (ছুটি/সফর)</option>
                <option value="0" @selected(old('blocked') === '0')>আবার ফাঁকা করুন</option>
            </select>
        </div>
        <button type="submit" class="btn-outline">সংরক্ষণ</button>
    </form>
</section>

@if($upcoming->isNotEmpty())
<section class="mt-6">
    <h2 class="text-xl font-bold text-emerald-950">আসন্ন নিশ্চিত বুকিং (মোট {{ $upcomingTotal }}টি)</h2>
    @if($upcomingTotal > $upcoming->count())<p class="mt-1 text-sm text-stone-600">সবচেয়ে কাছের {{ $upcoming->count() }}টি দেখানো হচ্ছে — বাকিগুলো ক্যালেন্ডারে মাস বদলে দেখুন।</p>@endif
    <ul class="mt-3 space-y-2">
        @foreach($upcoming as $booking)
            <li class="relative rounded-lg border border-line bg-white p-4 text-sm hover:border-emerald-700">
                <a href="{{ route('bookings.show', $booking) }}" class="absolute inset-0 rounded-lg" aria-label="{{ $booking->date->format('d M Y') }} তারিখের বুকিংয়ের বিস্তারিত দেখুন" title="ক্লিক করলে বুকিংয়ের বিস্তারিত খুলবে"></a>
                <strong>{{ $booking->date->format('d M Y') }}</strong> · {{ $booking->district ?? '—' }} · {{ $booking->venue ?? '' }} · {{ $booking->event_type ?? '' }}
                <a href="{{ route('bookings.show', $booking) }}" class="relative z-10 ml-2 text-emerald-800 underline">বিস্তারিত</a>
            </li>
        @endforeach
    </ul>
</section>
@endif

@if($pendingQuestions->isNotEmpty() || $answeredQuestions->isNotEmpty())
<section id="questions" class="mt-6 scroll-mt-24">
    <h2 class="text-xl font-bold text-emerald-950">প্রশ্নোত্তর — উত্তর দিন</h2>
    <p class="mt-1 text-sm text-stone-600">উত্তর প্রকাশ হবে শুধু আপনি অনুমতি দিলে। অনুমতি তুলে নিলে প্রকাশিত উত্তরও নেমে যাবে।</p>
    @if($pendingQuestions->isNotEmpty())
    <h3 class="mt-4 font-bold text-emerald-950">উত্তরের অপেক্ষায় (মোট {{ $pendingQuestionsTotal }}টি)</h3>
    @if($pendingQuestionsTotal > $pendingQuestions->count())<p class="mt-1 text-sm text-stone-600">সবচেয়ে পুরোনো {{ $pendingQuestions->count() }}টি আগে দেখানো হচ্ছে।</p>@endif
    <ul class="mt-3 space-y-3">
        @foreach($pendingQuestions as $question)
            <li class="rounded-lg border border-line bg-white p-4 text-sm">
                <p><strong>{{ $question->asker->name }}</strong> · {{ $question->created_at->format('d M Y') }} · অবস্থা: {{ __('ui.status.'.$question->status) }}</p>
                <p class="mt-1 break-words">প্রশ্ন: {{ $question->question }}</p>
                <form method="POST" action="{{ route('questions.answer', $question) }}" class="mt-3 space-y-2">
                    @csrf
                    <input type="hidden" name="question_id" value="{{ $question->id }}">
                    <label for="answer-{{ $question->id }}" class="text-sm font-semibold">উত্তর *</label>
                    <textarea id="answer-{{ $question->id }}" name="answer" rows="3" required maxlength="5000" class="w-full rounded-md border border-line px-3 py-2">{{ (string) old('question_id') === (string) $question->id ? old('answer') : $question->answer }}</textarea>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="speaker_consent" value="1" @checked((string) old('question_id') === (string) $question->id ? old('speaker_consent') : $question->speaker_consent)> এই উত্তর প্রকাশের অনুমতি দিচ্ছি</label>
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
    @endif
    @if($answeredQuestions->isNotEmpty())
    <h3 class="mt-6 font-bold text-emerald-950">উত্তর দেওয়া হয়েছে (মোট {{ $answeredQuestionsTotal }}টি)</h3>
    @if($answeredQuestionsTotal > $answeredQuestions->count())<p class="mt-1 text-sm text-stone-600">সর্বশেষ {{ $answeredQuestions->count() }}টি দেখানো হচ্ছে।</p>@endif
    <ul class="mt-3 space-y-3">
        @foreach($answeredQuestions as $question)
            <li class="rounded-lg border border-line bg-white p-4 text-sm">
                <p><strong>{{ $question->asker->name }}</strong> · {{ $question->created_at->format('d M Y') }} · অবস্থা: {{ __('ui.status.'.$question->status) }}</p>
                <p class="mt-1 break-words">প্রশ্ন: {{ $question->question }}</p>
                <form method="POST" action="{{ route('questions.answer', $question) }}" class="mt-3 space-y-2">
                    @csrf
                    <input type="hidden" name="question_id" value="{{ $question->id }}">
                    <label for="answer-{{ $question->id }}" class="text-sm font-semibold">উত্তর *</label>
                    <textarea id="answer-{{ $question->id }}" name="answer" rows="3" required maxlength="5000" class="w-full rounded-md border border-line px-3 py-2">{{ (string) old('question_id') === (string) $question->id ? old('answer') : $question->answer }}</textarea>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="speaker_consent" value="1" @checked((string) old('question_id') === (string) $question->id ? old('speaker_consent') : $question->speaker_consent)> এই উত্তর প্রকাশের অনুমতি দিচ্ছি</label>
                    <button type="submit" class="btn-primary btn-sm">উত্তর সংরক্ষণ করুন</button>
                </form>
                <form method="POST" action="{{ route('questions.consent', $question) }}" class="mt-2">
                    @csrf
                    <input type="hidden" name="speaker_consent" value="{{ $question->speaker_consent ? 0 : 1 }}">
                    <button type="submit" class="btn-outline btn-sm">{{ $question->speaker_consent ? 'প্রকাশের অনুমতি তুলে নিন' : 'প্রকাশের অনুমতি দিন' }}</button>
                </form>
            </li>
        @endforeach
    </ul>
    @endif
</section>
@endif

<section class="mt-6">
    <h2 class="text-xl font-bold text-emerald-950">অপেক্ষমাণ তালিকা</h2>
    @if($waitlist->isEmpty())
        <p class="mt-2 text-sm text-stone-600">এই মুহূর্তে কোনো তারিখের জন্য কেউ অপেক্ষমাণ তালিকায় নেই। বুকড তারিখ ফাঁকা হলে তালিকার প্রথম আয়োজককে সুযোগ দেওয়া হয়।</p>
    @else
    <p class="mt-1 text-sm text-stone-600">বুকড তারিখ ফাঁকা হলে তালিকার ক্রম অনুযায়ী আয়োজককে সুযোগ দেওয়া হয়।</p>
    <ul class="mt-3 space-y-2">
        @php $waitlistCounters = []; @endphp
        @foreach($waitlist as $entry)
            {{-- Sequential display position per date: stored
                 positions can have gaps after entries leave. --}}
            @php
                $waitlistKey = $entry->date->toDateString();
                $waitlistCounters[$waitlistKey] = ($waitlistCounters[$waitlistKey] ?? 0) + 1;
            @endphp
            <li class="rounded-lg border border-line bg-white p-3 text-sm">
                <strong>{{ $entry->date->format('d M Y') }}</strong> · আয়োজক: {{ $entry->organiser->name }}@if($waitlistDistricts[$entry->date->toDateString()] ?? null) · জেলা: {{ $waitlistDistricts[$entry->date->toDateString()] }}@endif · তালিকায় অবস্থান: {{ $waitlistCounters[$waitlistKey] }} · অবস্থা: {{ __('ui.status.'.$entry->status) }}@if($entry->status === 'offered' && $entry->offered_expires_at) · সুযোগের মেয়াদ: {{ $entry->offered_expires_at->format('d M Y, h:i A') }} পর্যন্ত @endif
            </li>
        @endforeach
    </ul>
    @endif
</section>
@if(($importedSlots ?? collect())->isNotEmpty())
<section class="mt-6">
    <h2 class="text-xl font-bold text-emerald-950">তুলে আনা বুকড তারিখ (মোট {{ $importedSlotsTotal }}টি)</h2>
    <p class="mt-1 text-sm text-stone-600">ভুল করে তোলা তারিখ এখান থেকে সরানো যায়।@if($importedSlotsTotal > $importedSlots->count()) সবচেয়ে কাছের {{ $importedSlots->count() }}টি দেখানো হচ্ছে — বাকিগুলো ক্যালেন্ডারে মাস বদলে দেখুন।@endif</p>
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
<section @if($pendingQuestions->isEmpty() && $answeredQuestions->isEmpty()) id="questions" @endif class="mt-6 scroll-mt-24">
    <h2 class="text-xl font-bold text-emerald-950">প্রকাশিত প্রশ্নোত্তর (মোট {{ $publishedQuestionsTotal }}টি)</h2>
    <p class="mt-1 text-sm text-stone-600">প্রকাশের অনুমতি তুলে নিলে উত্তরটি সঙ্গে সঙ্গে পাবলিক প্রোফাইল থেকে নেমে যাবে।@if($publishedQuestionsTotal > $publishedQuestions->count()) সর্বশেষ {{ $publishedQuestions->count() }}টি দেখানো হচ্ছে।@endif</p>
    <ul class="mt-3 space-y-3">
        @foreach($publishedQuestions as $question)
            <li class="rounded-lg border border-line bg-white p-4 text-sm">
                <p class="break-words">প্রশ্ন: {{ $question->question }}</p>
                <p class="mt-1 break-words">উত্তর: {{ $question->answer }}</p>
                <form method="POST" action="{{ route('questions.answer', $question) }}" class="mt-3 space-y-2">
                    @csrf
                    <input type="hidden" name="question_id" value="{{ $question->id }}">
                    <label for="published-answer-{{ $question->id }}" class="text-sm font-semibold">উত্তর সম্পাদনা করুন *</label>
                    <textarea id="published-answer-{{ $question->id }}" name="answer" rows="3" required maxlength="5000" class="w-full rounded-md border border-line px-3 py-2">{{ (string) old('question_id') === (string) $question->id ? old('answer') : $question->answer }}</textarea>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="speaker_consent" value="1" @checked((string) old('question_id') === (string) $question->id ? old('speaker_consent') : true)> এই উত্তর প্রকাশের অনুমতি দিচ্ছি</label>
                    <button type="submit" class="btn-primary btn-sm">উত্তর হালনাগাদ করুন</button>
                </form>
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

{{-- Calendar day click -> fill the block/unblock form below.
     Booked/pending days are plain links and need no JS. No-ops
     when the calendar or form is absent. --}}
<script>
(function () {
    var form = document.getElementById('block-form');
    var dateInput = document.getElementById('block-date');
    var dateToInput = document.getElementById('block-date-to');
    var stateSelect = document.getElementById('blocked');
    var days = document.querySelectorAll('button[data-calendar-day]');
    if (!form || !dateInput || !stateSelect || days.length === 0) return;

    var selectedClasses = ['ring-2', 'ring-emerald-700', 'ring-offset-1'];

    days.forEach(function (day) {
        day.addEventListener('click', function () {
            dateInput.value = day.getAttribute('data-date');
            if (dateToInput) dateToInput.value = '';
            stateSelect.value = day.getAttribute('data-action') === 'unblock' ? '0' : '1';
            dateInput.dispatchEvent(new Event('change', { bubbles: true }));
            stateSelect.dispatchEvent(new Event('change', { bubbles: true }));

            days.forEach(function (other) {
                other.classList.remove.apply(other.classList, selectedClasses);
                other.setAttribute('aria-pressed', 'false');
            });
            day.classList.add.apply(day.classList, selectedClasses);
            day.setAttribute('aria-pressed', 'true');

            form.scrollIntoView({ behavior: 'smooth', block: 'center' });
            dateInput.focus({ preventScroll: true });
        });
    });
})();
</script>
@endsection
