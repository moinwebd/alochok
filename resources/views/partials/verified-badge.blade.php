@if($speaker->verified)
    <span class="badge-verified" title="যাচাই করা হয়েছে @if($speaker->verified_at) — {{ $speaker->verified_at->format('d M Y') }} @endif">
        <svg class="inline h-3.5 w-3.5 align-[-2px]" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.7-9.3a1 1 0 00-1.4-1.4L9 10.6 7.7 9.3a1 1 0 00-1.4 1.4l2 2a1 1 0 001.4 0l4-4z" clip-rule="evenodd"/></svg>
        যাচাইকৃত
    </span>
@else
    <span class="badge-soft">যাচাই হয়নি</span>
@endif
@if($speaker->is_sample)
    <span class="badge-soft">নমুনা তথ্য — আসল বক্তা নন</span>
@endif
