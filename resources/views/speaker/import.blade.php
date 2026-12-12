@extends('layouts.dashboard')

@section('title', 'পুরোনো শিডিউল তুলুন | আলোচক')
@section('page_title', 'তারিখ আমদানি')
@section('dashboard_area', 'speaker')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">পুরোনো শিডিউল তুলুন</h1>
@include('speaker.partials.profile-selector')
<p class="mt-2 max-w-2xl leading-relaxed text-stone-600">আপনার ডায়েরিতে লেখা আগামী ২ বছরের বুকড তারিখগুলো এখানে বসিয়ে দিন — প্রতিটি লাইনে একটি তারিখ (YYYY-MM-DD) অথবা কমা দিয়ে আলাদা করুন। বাংলা সংখ্যায় লিখলেও চলবে (যেমন ২০২৬-১২-২০)। ভুল বা অবাস্তব তারিখ (যেমন 2026-02-30) বাদ যাবে এবং কোন লাইন কেন বাদ গেল তা জানিয়ে দেওয়া হবে। প্রথম দিন থেকেই ক্যালেন্ডার সত্যিকারের কাজের হবে।</p>
@if(session('import_report'))
    @php $report = session('import_report'); @endphp
    <div class="mt-4 max-w-xl rounded-lg border border-amber-200 bg-amber-100 p-4 text-sm text-amber-900" role="status">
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
<form method="POST" action="{{ route('speaker.import.store') }}" class="mt-5 max-w-xl rounded-lg border border-line bg-white p-6">
    @csrf
    <div>
        <label for="district" class="text-sm font-semibold">জেলা (যদি সব অনুষ্ঠান এক জেলায় হয়)</label>
        <input id="district" type="text" name="district" value="{{ old('district') }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
    </div>
    <div class="mt-3">
        <label for="dates" class="text-sm font-semibold">তারিখের তালিকা *</label>
        <textarea id="dates" name="dates" rows="8" required placeholder="2026-12-20&#10;2026-12-25&#10;2027-01-05" class="mt-1 w-full rounded-md border border-line px-3 py-2 font-mono text-sm">{{ old('dates') }}</textarea>
    </div>
    <button type="submit" class="btn-primary mt-4">ক্যালেন্ডারে তুলুন</button>
    <a href="{{ route('speaker.dashboard') }}" class="btn-outline mt-4 inline-block">ফিরুন</a>
</form>
@endsection
