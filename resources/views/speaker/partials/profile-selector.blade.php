{{-- Which profile this page acts on + selector when the account
     manages more than one. The selector submits to the current
     page ($selectorAction) so switching profiles stays in place;
     the chosen profile is stored in the session. --}}
@if($speaker)<p class="mt-2 text-sm text-stone-600">প্রোফাইল: <strong class="text-emerald-950">{{ $speaker->name }}</strong>{{ $speaker->user_id === auth()->id() ? ' (নিজের প্রোফাইল)' : ' (সহকারী হিসেবে চালাচ্ছেন)' }}</p>@endif
@if(($managedSpeakers ?? collect())->count() > 1)
    <form method="GET" action="{{ $selectorAction ?? route('speaker.dashboard') }}" class="mt-3 flex flex-wrap items-center gap-2 text-sm">
        <label for="speaker_id" class="speaker-label">কোন প্রোফাইল চালাবেন:</label>
        <select id="speaker_id" name="speaker_id" class="speaker-input mt-0 w-auto min-w-52">
            @foreach($managedSpeakers as $managed)
                <option value="{{ $managed->id }}" @selected($managed->id === $speaker->id)>{{ $managed->name }}{{ $managed->user_id === auth()->id() ? ' (নিজের)' : ' (সহকারী)' }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-outline btn-sm">বদলান</button>
    </form>
@endif
