{{-- Upcoming confirmed bookings (whole row opens detail). --}}
<section class="speaker-section" aria-labelledby="upcoming-title">
    <h2 id="upcoming-title" class="speaker-section-title">আসন্ন নিশ্চিত বুকিং @if($upcoming->isNotEmpty())(মোট {{ $upcomingTotal }}টি)@endif</h2>
    @if($upcomingTotal > $upcoming->count())<p class="speaker-section-note">সবচেয়ে কাছের {{ $upcoming->count() }}টি দেখানো হচ্ছে — বাকিগুলো ক্যালেন্ডারে মাস বদলে দেখুন।</p>@endif
    @if($upcoming->isEmpty())
        <p class="speaker-empty mt-3">আসন্ন নিশ্চিত বুকিং নেই। বুকিং অনুরোধ নিশ্চিত করলে তা এখানে ও ক্যালেন্ডারে দেখা যাবে।</p>
    @else
    <ul class="mt-3 space-y-2">
        @foreach($upcoming as $booking)
            <li class="speaker-row relative hover:border-emerald-700">
                <a href="{{ route('bookings.show', $booking) }}" class="absolute inset-0 rounded-xl" aria-label="{{ $booking->date->format('d M Y') }} তারিখের বুকিংয়ের বিস্তারিত দেখুন" title="ক্লিক করলে বুকিংয়ের বিস্তারিত খুলবে"></a>
                <strong>{{ $booking->date->format('d M Y') }}</strong> · {{ $booking->district ?? '—' }} · {{ $booking->venue ?? '' }} · {{ $booking->event_type ?? '' }}
                <a href="{{ route('bookings.show', $booking) }}" class="relative z-10 ml-2 text-emerald-800 underline">বিস্তারিত</a>
            </li>
        @endforeach
    </ul>
    @endif
</section>
