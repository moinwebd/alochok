    {{-- Shared verified-badge explanation. One instance for the whole
         page, opened by any [data-verified-info] button beside a
         verified badge; fixed positioning so card containers can
         never clip it. Bottom sheet on mobile, centred card above. --}}
    <div id="verified-info-popover" class="verified-popover" hidden role="dialog" aria-modal="true" aria-labelledby="verified-info-title">
        <div class="verified-popover-backdrop" data-verified-close></div>
        <div class="verified-popover-card">
            <div class="flex items-start gap-3">
                <span class="verified-popover-icon" aria-hidden="true">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/></svg>
                </span>
                <h2 id="verified-info-title" class="min-w-0 flex-1 pt-1 text-lg font-bold leading-snug text-emerald-950">যাচাইকৃত বক্তা বলতে কী বোঝায়?</h2>
                <button type="button" class="verified-popover-close" data-verified-close aria-label="বন্ধ করুন">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </button>
            </div>
            <p class="mt-3 leading-relaxed text-stone-600">এই বক্তার পরিচয় ও জমা দেওয়া প্রাসঙ্গিক তথ্য আলোচকের নির্ধারিত যাচাই প্রক্রিয়ার মাধ্যমে পর্যালোচনা করা হয়েছে।</p>
            <ul class="mt-3 space-y-2 text-[15px] leading-relaxed text-stone-700">
                <li class="flex gap-2.5"><svg class="mt-1 h-4 w-4 shrink-0 text-emerald-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg><span>পরিচয়সংক্রান্ত তথ্য যাচাই করা হয়েছে।</span></li>
                <li class="flex gap-2.5"><svg class="mt-1 h-4 w-4 shrink-0 text-emerald-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg><span>জমা দেওয়া প্রয়োজনীয় নথি পর্যালোচনা করা হয়েছে।</span></li>
                <li class="flex gap-2.5"><svg class="mt-1 h-4 w-4 shrink-0 text-emerald-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg><span>প্রাসঙ্গিক প্রতিষ্ঠান, রেফারেন্স বা অফিসিয়াল প্রোফাইল যাচাই করা হয়েছে।</span></li>
            </ul>
            <p class="mt-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm leading-relaxed text-emerald-900 ring-1 ring-emerald-800/10">যাচাইকৃত ব্যাজ বক্তার পরিচয় ও যাচাই করা তথ্যের নির্দেশক। এটি বক্তার প্রতিটি বক্তব্য, মতামত, আচরণ বা সেবার মানের নিশ্চয়তা নয়।</p>
            <a href="{{ route('how_verification_works') }}" class="btn-outline btn-sm mt-4">যাচাই কীভাবে হয় — বিস্তারিত দেখুন</a>
        </div>
    </div>
