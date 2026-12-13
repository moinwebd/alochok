{{-- Published Q&A (edit / withdraw consent). --}}
@if(($publishedQuestions ?? collect())->isNotEmpty())
<section @if($pendingQuestions->isEmpty() && $answeredQuestions->isEmpty()) id="questions" @endif class="speaker-section" aria-labelledby="published-questions-title">
    <h2 id="published-questions-title" class="speaker-section-title">প্রকাশিত প্রশ্নোত্তর (মোট {{ $publishedQuestionsTotal }}টি)</h2>
    <p class="speaker-section-note">প্রকাশের অনুমতি তুলে নিলে উত্তরটি সঙ্গে সঙ্গে পাবলিক প্রোফাইল থেকে নেমে যাবে।@if($publishedQuestionsTotal > $publishedQuestions->count()) সর্বশেষ {{ $publishedQuestions->count() }}টি দেখানো হচ্ছে।@endif</p>
    <ul class="mt-3 space-y-3">
        @foreach($publishedQuestions as $question)
            <li class="speaker-row">
                <p class="break-words">প্রশ্ন: {{ $question->question }}</p>
                <p class="mt-1 break-words">উত্তর: {{ $question->answer }}</p>
                <form method="POST" action="{{ route('questions.answer', $question) }}" class="mt-3 space-y-2">
                    @csrf
                    <input type="hidden" name="question_id" value="{{ $question->id }}">
                    <label for="published-answer-{{ $question->id }}" class="speaker-label">উত্তর সম্পাদনা করুন *</label>
                    <textarea id="published-answer-{{ $question->id }}" name="answer" rows="3" required maxlength="5000" class="speaker-input">{{ (string) old('question_id') === (string) $question->id ? old('answer') : $question->answer }}</textarea>
                    @unless(auth()->user()->assistsSpeaker($speaker))<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="speaker_consent" value="1" @checked((string) old('question_id') === (string) $question->id ? old('speaker_consent') : true)> এই উত্তর প্রকাশের অনুমতি দিচ্ছি</label>@endunless
                    <button type="submit" class="btn-primary btn-sm">উত্তর হালনাগাদ করুন</button>
                </form>
                @unless(auth()->user()->assistsSpeaker($speaker))
                <form method="POST" action="{{ route('questions.consent', $question) }}" data-confirm="প্রকাশের অনুমতি তুলে নিতে চান? উত্তরটি প্রোফাইল থেকে নেমে যাবে।" class="mt-2">
                    @csrf
                    <input type="hidden" name="speaker_consent" value="0">
                    <button type="submit" class="btn-outline-danger btn-sm">প্রকাশের অনুমতি তুলে নিন</button>
                </form>
                @endunless
            </li>
        @endforeach
    </ul>
</section>
@endif
