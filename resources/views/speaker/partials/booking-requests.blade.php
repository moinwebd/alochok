{{-- Booking requests awaiting the speaker's decision (72-hour hold). --}}
<section id="requests" class="speaker-section border border-amber-200 bg-amber-50/60" aria-labelledby="requests-title">
    <h2 id="requests-title" class="speaker-section-title">বুকিং অনুরোধ @if($requests->isNotEmpty())(মোট {{ $requestsTotal ?? $requests->count() }}টি অপেক্ষমাণ)@endif</h2>
    @if($requests->isEmpty())
        <p class="speaker-empty mt-3">এই মুহূর্তে নতুন বুকিং অনুরোধ নেই। অনুরোধ এলে এখানে দেখা যাবে এবং ৭২ ঘণ্টার মধ্যে সাড়া দিতে হবে।</p>
    @else
    <p class="speaker-section-note">৭২ ঘণ্টার মধ্যে সাড়া দিন — নইলে তারিখটি নিজে থেকে ছেড়ে দেওয়া হবে।@if(($requestsTotal ?? $requests->count()) > $requests->count()) সবচেয়ে কাছের {{ $requests->count() }}টি দেখানো হচ্ছে — মোট {{ $requestsTotal }}টি অপেক্ষমাণ আছে।@endif</p>
    <ul class="mt-3 space-y-2">
        @foreach($requests as $booking)
            <li class="speaker-row relative flex flex-wrap items-center justify-between gap-3 hover:border-amber-400">
                {{-- Stretched link: the whole row opens the booking
                     detail; inner forms/buttons sit above it (z-10)
                     and keep working. --}}
                <a href="{{ route('bookings.show', $booking) }}" class="absolute inset-0 rounded-xl" aria-label="{{ $booking->date->format('d M Y') }} তারিখের বুকিং অনুরোধের বিস্তারিত দেখুন" title="ক্লিক করলে বুকিংয়ের বিস্তারিত খুলবে"></a>
                <span class="min-w-0 break-words"><strong>{{ $booking->date->format('d M Y') }}</strong> · {{ $booking->district ?? '—' }} · {{ $booking->event_type ?? '' }} · আয়োজক: {{ $booking->organiser->name }}</span>
                <span class="relative z-10 flex flex-wrap items-center gap-2">
                    <form method="POST" action="{{ route('speaker.bookings.confirm', $booking) }}">@csrf<button type="submit" class="btn-primary btn-sm">নিশ্চিত করুন</button></form>
                    <form method="POST" action="{{ route('bookings.cancel', $booking) }}" data-confirm="এই বুকিং অনুরোধটি বাতিল করতে চান?" class="flex flex-wrap items-center gap-2">
                        @csrf
                        <label class="sr-only" for="reject-reason-{{ $booking->id }}">বাতিলের কারণ</label>
                        <input id="reject-reason-{{ $booking->id }}" type="text" name="reason" required maxlength="1000" placeholder="বাতিলের কারণ লিখুন" class="speaker-input mt-0 w-auto min-w-44 flex-1">
                        <button type="submit" class="btn-outline-danger btn-sm">অনুরোধ বাতিল করুন</button>
                    </form>
                    <a href="{{ route('bookings.show', $booking) }}" class="btn-outline btn-sm">বিস্তারিত</a>
                </span>
            </li>
        @endforeach
    </ul>
    @endif
</section>
