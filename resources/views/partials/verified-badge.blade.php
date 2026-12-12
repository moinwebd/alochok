{{-- Badge + info icon come from the shared component; the sample
     marker stays beside it so sample profiles are never mistaken
     for real verified speakers. --}}
<x-verified-badge :speaker="$speaker" />
@if($speaker->is_sample)
    <span class="badge-soft">নমুনা তথ্য — আসল বক্তা নন</span>
@endif
