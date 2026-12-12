{{-- Which profile this page acts on + selector when the account
     manages more than one. The choice is stored in the session by
     the dashboard (speaker_id), so switching goes through it. --}}
<p class="mt-1 text-sm text-stone-600">প্রোফাইল: <strong class="text-emerald-950">{{ $speaker->name }}</strong>{{ $speaker->user_id === auth()->id() ? ' (নিজের প্রোফাইল)' : ' (সহকারী হিসেবে চালাচ্ছেন)' }}</p>
@if(($managedSpeakers ?? collect())->count() > 1)
    <form method="GET" action="{{ route('speaker.dashboard') }}" class="mt-3 flex flex-wrap items-center gap-2 text-sm">
        <label for="speaker_id" class="font-semibold">কোন প্রোফাইল চালাবেন:</label>
        <select id="speaker_id" name="speaker_id" class="min-h-11 rounded-xl border border-line bg-white px-3 py-2">
            @foreach($managedSpeakers as $managed)
                <option value="{{ $managed->id }}" @selected($managed->id === $speaker->id)>{{ $managed->name }}{{ $managed->user_id === auth()->id() ? ' (নিজের)' : ' (সহকারী)' }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-outline btn-sm">বদলান</button>
    </form>
@endif
