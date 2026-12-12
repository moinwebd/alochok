@extends('layouts.dashboard')

@section('title', 'বক্তা ড্যাশবোর্ড | আলোচক')
@section('page_title', 'ড্যাশবোর্ড')
@section('dashboard_area', 'speaker')
@section('content')
<x-speaker.page-header
    title="স্বাগতম, {{ $speaker->name }}"
    subtitle="আপনার বক্তা অ্যাকাউন্টের সারসংক্ষেপ এখানে — ক্যালেন্ডার ও বুকিংয়ের কাজ আলাদা বুকিং ক্যালেন্ডার পেজে।">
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
</x-speaker.page-header>

{{-- Quick actions: calendar first (the daily work), the rest quiet. --}}
<div class="mt-5 flex flex-wrap gap-2">
    <a href="{{ route('speaker.calendar') }}" class="btn-primary btn-sm">বুকিং ক্যালেন্ডার</a>
    <a href="{{ route('speaker.profile.edit') }}" class="btn-outline btn-sm">প্রোফাইল সম্পাদনা</a>
    <a href="{{ route('speaker.premium.index') }}" class="btn-outline btn-sm">প্রিমিয়াম প্রোফাইল</a>
    <a href="{{ route('speaker.premium.report') }}" class="btn-outline btn-sm">মাসের রিপোর্ট</a>
    <a href="{{ route('speaker.import') }}" class="btn-outline btn-sm">পুরোনো শিডিউল তুলুন</a>
    <a href="{{ route('chat.index') }}" class="btn-outline btn-sm">চ্যাট</a>
    @if($speaker->status === 'published')
        <a href="{{ route('speakers.show', $speaker->slug) }}" class="btn-outline btn-sm">পাবলিক প্রোফাইল দেখুন</a>
    @endif
</div>

@include('speaker.partials.profile-selector', ['selectorAction' => route('speaker.dashboard')])

@if($speaker->verified && $speaker->status !== 'published')
    <div class="speaker-alert mt-4" role="status">
        আপনার প্রোফাইল যাচাইকৃত, কিন্তু এই মুহূর্তে প্রকাশিত নয় — তাই তালিকায় দেখা যাচ্ছে না এবং নতুন বুকিং আসবে না।
        কারণ জানতে অ্যাডমিনের সঙ্গে <a href="{{ route('contact') }}" class="font-semibold underline">যোগাযোগ করুন</a>।
    </div>
@endif

@if(($reverificationPending ?? false) || ($reverifyDue ?? false))
    <div class="speaker-alert mt-4" role="status">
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
    <div class="speaker-alert mt-4" role="status">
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
    <x-dashboard.summary-card label="মোট বুকিং" :value="$summary['total']" icon="calendar" note="সব বুকিং রেকর্ড" key="total" :href="route('speaker.calendar')" />
    <x-dashboard.summary-card label="নতুন বুকিং অনুরোধ" :value="$summary['requested']" icon="inbox" note="সিদ্ধান্তের অপেক্ষায়" key="requested" :href="route('speaker.calendar').'#requests'" />
    <x-dashboard.summary-card label="সম্পন্ন বুকিং" :value="$summary['completed']" icon="check" note="অনুষ্ঠান হয়ে গেছে" key="completed" />
    <x-dashboard.summary-card label="নিশ্চিত আসন্ন বুকিং" :value="$summary['pending']" icon="clock" note="নিশ্চিত ও আসন্ন" key="pending" :href="route('speaker.calendar')" />
</section>

<div class="mt-6 grid items-start gap-6 xl:grid-cols-2">
    <x-dashboard.profile-completion
        :percent="$completion['percent']"
        :missing="$completion['missing']"
        :status-label="$speaker->verified ? 'যাচাইকৃত' : 'যাচাই হয়নি'"
        :status-note="$completion['done'].'/'.$completion['total'].'টি তথ্য দেওয়া আছে।'"
        action-label="প্রোফাইল হালনাগাদ করুন"
        :action-url="route('speaker.profile.edit')" />
    <x-dashboard.recent-activity :activities="$activities" />
</div>

<div class="mt-6 space-y-6">
    @if($pendingQuestions->isEmpty() && $answeredQuestions->isEmpty() && $publishedQuestions->isEmpty())
        <section id="questions" class="speaker-section" aria-labelledby="questions-title">
            <h2 id="questions-title" class="speaker-section-title">প্রশ্নোত্তর</h2>
            <p class="speaker-empty mt-3">এখনো কোনো প্রশ্ন আসেনি। আয়োজক প্রশ্ন করলে এখানে উত্তর দেওয়া যাবে — উত্তর প্রকাশ হবে শুধু আপনি অনুমতি দিলে।</p>
        </section>
    @endif
    @include('speaker.partials.questions')
    @include('speaker.partials.published-questions')
</div>
@endsection
