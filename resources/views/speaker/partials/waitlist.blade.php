{{-- Waitlist visibility (read-only). --}}
<section class="speaker-section" aria-labelledby="waitlist-title">
    <h2 id="waitlist-title" class="speaker-section-title">অপেক্ষমাণ তালিকা</h2>
    @if($waitlist->isEmpty())
        <p class="speaker-empty mt-3">এই মুহূর্তে কোনো তারিখের জন্য কেউ অপেক্ষমাণ তালিকায় নেই। বুকড তারিখ ফাঁকা হলে তালিকার প্রথম আয়োজককে সুযোগ দেওয়া হয়।</p>
    @else
    <p class="speaker-section-note">বুকড তারিখ ফাঁকা হলে তালিকার ক্রম অনুযায়ী আয়োজককে সুযোগ দেওয়া হয়।</p>
    <ul class="mt-3 space-y-2">
        @php $waitlistCounters = []; @endphp
        @foreach($waitlist as $entry)
            {{-- Sequential display position per date: stored
                 positions can have gaps after entries leave. --}}
            @php
                $waitlistKey = $entry->date->toDateString();
                $waitlistCounters[$waitlistKey] = ($waitlistCounters[$waitlistKey] ?? 0) + 1;
            @endphp
            <li class="speaker-row">
                <strong>{{ $entry->date->format('d M Y') }}</strong> · আয়োজক: {{ $entry->organiser->name }}@if($waitlistDistricts[$entry->date->toDateString()] ?? null) · জেলা: {{ $waitlistDistricts[$entry->date->toDateString()] }}@endif · তালিকায় অবস্থান: {{ $waitlistCounters[$waitlistKey] }} · অবস্থা: {{ __('ui.status.'.$entry->status) }}@if($entry->status === 'offered' && $entry->offered_expires_at) · সুযোগের মেয়াদ: {{ $entry->offered_expires_at->format('d M Y, h:i A') }} পর্যন্ত @endif
            </li>
        @endforeach
    </ul>
    @endif
</section>
