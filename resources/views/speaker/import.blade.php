@extends('layouts.dashboard')

@section('title', 'পুরোনো শিডিউল তুলুন | আলোচক')
@section('page_title', 'তারিখ আমদানি')
@section('dashboard_area', 'speaker')
@section('content')
<x-speaker.page-header
    title="পুরোনো শিডিউল তুলুন"
    subtitle="ডায়েরির বুকড তারিখগুলো একবারে বুকিং ক্যালেন্ডারে তুলুন।" />

@include('speaker.partials.profile-selector', ['selectorAction' => route('speaker.import')])
<p class="mt-4 max-w-2xl leading-relaxed text-stone-600">আপনার ডায়েরিতে লেখা আগামী ২ বছরের বুকড তারিখগুলো এখানে বসিয়ে দিন — প্রতিটি লাইনে একটি তারিখ (YYYY-MM-DD) অথবা কমা দিয়ে আলাদা করুন। বাংলা সংখ্যায় লিখলেও চলবে (যেমন ২০২৬-১২-২০)। ভুল বা অবাস্তব তারিখ (যেমন 2026-02-30) বাদ যাবে এবং কোন লাইন কেন বাদ গেল তা জানিয়ে দেওয়া হবে। প্রথম দিন থেকেই ক্যালেন্ডার সত্যিকারের কাজের হবে।</p>
@if(session('import_report'))
    @php $report = session('import_report'); @endphp
    <div class="speaker-alert mt-4 max-w-xl text-sm" role="status">
        <p class="font-semibold">বাদ যাওয়া তারিখের বিবরণ</p>
        @foreach(['invalid' => 'ভুল ফরম্যাট বা অবাস্তব তারিখ', 'past' => 'অতীতের তারিখ', 'out_of_range' => 'আগামী ২৪ মাসের বাইরে', 'duplicate' => 'তালিকায় দ্বৈত'] as $key => $label)
            @if(! empty($report[$key]))
                <p class="mt-2 font-semibold">{{ $label }} ({{ count($report[$key]) }}টি):</p>
                <ul class="list-disc pl-5">
                    @foreach($report[$key] as $line)<li>{{ $line }}</li>@endforeach
                </ul>
            @endif
        @endforeach
        @if(! empty($report['conflict_count']))
            <p class="mt-2 font-semibold">আগে থেকেই বুকিং/অনুরোধ/বন্ধ থাকায় বাদ ({{ $report['conflict_count'] }}টি):</p>
            @if(! empty($report['conflict']))
                <ul class="list-disc pl-5">
                    @foreach($report['conflict'] as $conflictDate)<li>{{ $conflictDate }}</li>@endforeach
                </ul>
            @endif
        @endif
    </div>
@endif
<form method="POST" action="{{ route('speaker.import.store') }}" class="speaker-section mt-6 max-w-xl">
    @csrf
    <div>
        <label for="district" class="speaker-label">জেলা (যদি সব অনুষ্ঠান এক জেলায় হয়)</label>
        <input id="district" type="text" name="district" value="{{ old('district') }}" class="speaker-input">
    </div>
    <div class="mt-3">
        <label for="dates" class="speaker-label">তারিখের তালিকা *</label>
        <textarea id="dates" name="dates" rows="8" required placeholder="2026-12-20&#10;2026-12-25&#10;2027-01-05" class="speaker-input font-mono text-sm">{{ old('dates') }}</textarea>
    </div>
    <div class="mt-5 flex flex-wrap gap-2">
        <button type="submit" class="btn-primary">ক্যালেন্ডারে তুলুন</button>
        <a href="{{ route('speaker.calendar') }}" class="btn-outline">বুকিং ক্যালেন্ডার দেখুন</a>
    </div>
</form>
@endsection
