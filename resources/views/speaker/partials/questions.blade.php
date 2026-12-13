{{-- Q&A: pending + answered questions (stays on the dashboard:
     questions are communication, not booking-calendar work). --}}
@if($pendingQuestions->isNotEmpty() || $answeredQuestions->isNotEmpty())
<section id="questions" class="speaker-section" aria-labelledby="questions-title">
    <h2 id="questions-title" class="speaker-section-title">প্রশ্নোত্তর — উত্তর দিন</h2>
    <p class="speaker-section-note">উত্তর প্রকাশ হবে শুধু আপনি অনুমতি দিলে। অনুমতি তুলে নিলে প্রকাশিত উত্তরও নেমে যাবে।</p>
    @if($pendingQuestions->isNotEmpty())
    <h3 class="mt-4 font-bold text-emerald-950">উত্তরের অপেক্ষায় (মোট {{ $pendingQuestionsTotal }}টি)</h3>
    @if($pendingQuestionsTotal > $pendingQuestions->count())<p class="speaker-section-note">সবচেয়ে পুরোনো {{ $pendingQuestions->count() }}টি আগে দেখানো হচ্ছে।</p>@endif
    <ul class="mt-3 space-y-3">
        @foreach($pendingQuestions as $question)
            <li class="speaker-row">
                <p><strong>{{ $question->asker->name }}</strong> · {{ $question->created_at->format('d M Y') }} · অবস্থা: {{ __('ui.status.'.$question->status) }}</p>
                <p class="mt-1 break-words">প্রশ্ন: {{ $question->question }}</p>
                <form method="POST" action="{{ route('questions.answer', $question) }}" class="mt-3 space-y-2">
                    @csrf
                    <input type="hidden" name="question_id" value="{{ $question->id }}">
                    <label for="answer-{{ $question->id }}" class="speaker-label">উত্তর *</label>
                    <textarea id="answer-{{ $question->id }}" name="answer" rows="3" required maxlength="5000" class="speaker-input">{{ (string) old('question_id') === (string) $question->id ? old('answer') : $question->answer }}</textarea>
                    @unless(auth()->user()->assistsSpeaker($speaker))<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="speaker_consent" value="1" @checked((string) old('question_id') === (string) $question->id ? old('speaker_consent') : $question->speaker_consent)> এই উত্তর প্রকাশের অনুমতি দিচ্ছি</label>@endunless
                    <button type="submit" class="btn-primary btn-sm">উত্তর সংরক্ষণ করুন</button>
                </form>
                @if($question->status === 'answered' && ! auth()->user()->assistsSpeaker($speaker))
                    <form method="POST" action="{{ route('questions.consent', $question) }}" class="mt-2">
                        @csrf
                        <input type="hidden" name="speaker_consent" value="{{ $question->speaker_consent ? 0 : 1 }}">
                        <button type="submit" class="btn-outline btn-sm">{{ $question->speaker_consent ? 'প্রকাশের অনুমতি তুলে নিন' : 'প্রকাশের অনুমতি দিন' }}</button>
                    </form>
                @endif
            </li>
        @endforeach
    </ul>
    @endif
    @if($answeredQuestions->isNotEmpty())
    <h3 class="mt-6 font-bold text-emerald-950">উত্তর দেওয়া হয়েছে (মোট {{ $answeredQuestionsTotal }}টি)</h3>
    @if($answeredQuestionsTotal > $answeredQuestions->count())<p class="speaker-section-note">সর্বশেষ {{ $answeredQuestions->count() }}টি দেখানো হচ্ছে।</p>@endif
    <ul class="mt-3 space-y-3">
        @foreach($answeredQuestions as $question)
            <li class="speaker-row">
                <p><strong>{{ $question->asker->name }}</strong> · {{ $question->created_at->format('d M Y') }} · অবস্থা: {{ __('ui.status.'.$question->status) }}</p>
                <p class="mt-1 break-words">প্রশ্ন: {{ $question->question }}</p>
                <form method="POST" action="{{ route('questions.answer', $question) }}" class="mt-3 space-y-2">
                    @csrf
                    <input type="hidden" name="question_id" value="{{ $question->id }}">
                    <label for="answer-{{ $question->id }}" class="speaker-label">উত্তর *</label>
                    <textarea id="answer-{{ $question->id }}" name="answer" rows="3" required maxlength="5000" class="speaker-input">{{ (string) old('question_id') === (string) $question->id ? old('answer') : $question->answer }}</textarea>
                    @unless(auth()->user()->assistsSpeaker($speaker))<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="speaker_consent" value="1" @checked((string) old('question_id') === (string) $question->id ? old('speaker_consent') : $question->speaker_consent)> এই উত্তর প্রকাশের অনুমতি দিচ্ছি</label>@endunless
                    <button type="submit" class="btn-primary btn-sm">উত্তর সংরক্ষণ করুন</button>
                </form>
                @unless(auth()->user()->assistsSpeaker($speaker))
                <form method="POST" action="{{ route('questions.consent', $question) }}" class="mt-2">
                    @csrf
                    <input type="hidden" name="speaker_consent" value="{{ $question->speaker_consent ? 0 : 1 }}">
                    <button type="submit" class="btn-outline btn-sm">{{ $question->speaker_consent ? 'প্রকাশের অনুমতি তুলে নিন' : 'প্রকাশের অনুমতি দিন' }}</button>
                </form>
                @endunless
            </li>
        @endforeach
    </ul>
    @endif
</section>
@endif
