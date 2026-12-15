{{-- Interactive month calendar + block/unblock form. --}}
<section id="calendar" class="speaker-section" aria-labelledby="calendar-title">
    <h2 id="calendar-title" class="speaker-section-title">আমার ক্যালেন্ডার</h2>
    <p class="speaker-section-note">আগামী ২৪ মাসের ফাঁকা, বুকড ও বন্ধ দিন এক নজরে।</p>
    <div class="mt-3" data-calendar-wrap>
        <div data-calendar-swap>@include('partials.calendar', ['month' => $month, 'slots' => $slots, 'speaker' => $speaker, 'linkBooking' => false, 'interactive' => true, 'anchor' => 'calendar', 'calendarBaseUrl' => route('speaker.calendar')])</div>
        <p class="sr-only" role="status" aria-live="polite" data-calendar-live></p>
    </div>
    <p class="speaker-help mt-3">দিনে ক্লিক করলে নিচের ফর্মে তারিখ বসবে; বুকড দিনে ক্লিক করলে বুকিংয়ের বিস্তারিত খুলবে।</p>
    <div class="mt-3 hidden rounded-xl border px-4 py-3 text-sm" role="status" aria-live="polite" data-calendar-result></div>
    <form id="block-form" data-block-form method="POST" action="{{ route('speaker.block') }}" class="mt-4 grid scroll-mt-24 gap-3 rounded-xl border border-line bg-stone-50/60 p-4 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto] lg:items-end">
        @csrf
        <div>
            <label for="block-date" class="speaker-label">তারিখ</label>
            <input id="block-date" type="date" name="date" required min="{{ today()->toDateString() }}" max="{{ today()->addMonths(24)->endOfMonth()->toDateString() }}" value="{{ old('date') }}" class="speaker-input">
        </div>
        <div>
            <label for="block-date-to" class="speaker-label">শেষ তারিখ (ঐচ্ছিক, একাধিক দিনের জন্য)</label>
            <input id="block-date-to" type="date" name="date_to" min="{{ today()->toDateString() }}" max="{{ today()->addMonths(24)->endOfMonth()->toDateString() }}" value="{{ old('date_to') }}" class="speaker-input">
        </div>
        <div>
            <label for="blocked" class="speaker-label">অবস্থা</label>
            <select id="blocked" name="blocked" class="speaker-input">
                <option value="1" @selected(old('blocked', '1') === '1')>বন্ধ করুন (ছুটি/সফর)</option>
                <option value="0" @selected(old('blocked') === '0')>আবার ফাঁকা করুন</option>
            </select>
        </div>
        <button type="submit" class="btn-primary w-full sm:w-auto">সংরক্ষণ করুন</button>
    </form>
</section>
