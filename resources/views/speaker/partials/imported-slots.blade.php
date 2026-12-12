{{-- Imported booked dates (removable). --}}
@if(($importedSlots ?? collect())->isNotEmpty())
<section class="speaker-section" aria-labelledby="imported-title">
    <h2 id="imported-title" class="speaker-section-title">তুলে আনা বুকড তারিখ (মোট {{ $importedSlotsTotal }}টি)</h2>
    <p class="speaker-section-note">ভুল করে তোলা তারিখ এখান থেকে সরানো যায়।@if($importedSlotsTotal > $importedSlots->count()) সবচেয়ে কাছের {{ $importedSlots->count() }}টি দেখানো হচ্ছে — বাকিগুলো ক্যালেন্ডারে মাস বদলে দেখুন।@endif</p>
    <ul class="mt-3 space-y-2">
        @foreach($importedSlots as $slot)
            <li class="speaker-row flex flex-wrap items-center justify-between gap-3">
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
