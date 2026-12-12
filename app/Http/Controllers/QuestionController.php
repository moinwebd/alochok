<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Question;
use App\Models\Speaker;
use App\Notifications\QuestionActivityNotification;
use Illuminate\Http\Request;

/**
 * Visitor questions to a speaker. Asking needs a logged-in account
 * (no anonymous questions). Publishing needs an answer AND the
 * speaker's consent — the admin can never publish without consent.
 * A published answer can be turned into a blog post by the admin.
 */
class QuestionController extends Controller
{
    /** Ask a speaker a question (from the public profile page). */
    public function store(Request $request, Speaker $speaker)
    {
        abort_unless($speaker->status === 'published' && $speaker->verified, 404);
        $user = $request->user();
        abort_unless($user, 403);
        abort_if($user->managesSpeaker($speaker), 403, 'নিজের প্রোফাইলে প্রশ্ন করা যায় না।');

        $data = $request->validate([
            'question' => 'required|string|max:2000',
        ]);

        $question = Question::create([
            'speaker_id' => $speaker->id,
            'asker_id' => $user->id,
            'question' => $data['question'],
            'status' => 'pending',
        ]);

        // Tell the speaker (and assistant) a question is waiting.
        \App\Support\SafeNotify::send($speaker->user, new QuestionActivityNotification($question, 'asked'));
        \App\Support\SafeNotify::send($speaker->assistant, new QuestionActivityNotification($question, 'asked'));

        return back()->with('status', 'প্রশ্ন পাঠানো হয়েছে। বক্তা উত্তর দিলে বিজ্ঞপ্তি পাবেন, আর আয়োজক ড্যাশবোর্ডে উত্তর দেখতে পাবেন।');
    }

    /** Speaker / assistant answers a question (and may consent to publish). */
    public function answer(Request $request, Question $question)
    {
        abort_unless($request->user()->managesSpeaker($question->speaker), 403);

        if ($question->status === 'rejected') {
            return back()->withErrors(['answer' => 'বাতিল করা প্রশ্নে আর উত্তর দেওয়া যায় না।']);
        }

        $data = $request->validate([
            'answer' => 'required|string|max:5000',
            'speaker_consent' => 'nullable|boolean',
        ]);
        $consent = $request->boolean('speaker_consent');
        $wasPublished = $question->status === 'published';
        // Only the FIRST answer notifies the asker — editing an
        // existing answer must not re-notify on every save.
        $isFirstAnswer = $question->status === 'pending'
            || ! $question->answer
            || trim((string) $question->answer) === '';

        // Editing a published answer must not silently unpublish
        // it: with consent it stays published; without consent it
        // comes down explicitly and consistently.
        $question->update([
            'answer' => $data['answer'],
            'answered_by' => $request->user()->id,
            'answered_at' => now(),
            'speaker_consent' => $consent,
            'status' => $wasPublished && $consent ? 'published' : 'answered',
            'published_at' => $wasPublished && $consent ? $question->published_at : null,
        ]);

        ActivityLog::record($request->user(), 'question.answered', $question, [
            'speaker' => $question->speaker->name,
            'consent' => $question->speaker_consent,
        ]);
        if ($isFirstAnswer) {
            \App\Support\SafeNotify::send($question->asker, new QuestionActivityNotification($question, 'answered'));
        }

        return back()->with('status', $wasPublished
            ? ($consent
                ? 'উত্তর হালনাগাদ হয়েছে — প্রশ্নোত্তরটি প্রকাশিতই আছে।'
                : 'উত্তর হালনাগাদ হয়েছে এবং প্রকাশের অনুমতি না থাকায় প্রশ্নোত্তরটি প্রকাশ থেকে সরানো হয়েছে।')
            : 'উত্তর সংরক্ষিত হয়েছে।');
    }

    /** Speaker toggles publication consent on an answered question. */
    public function consent(Request $request, Question $question)
    {
        abort_unless($request->user()->managesSpeaker($question->speaker), 403);

        $data = $request->validate(['speaker_consent' => 'required|boolean']);

        // Consent can only be GIVEN on an answered/published
        // question — a pending or rejected question has nothing
        // publishable, and a stray consent flag would let a later
        // answer be published without a fresh decision.
        // Withdrawing consent is always allowed.
        if ($data['speaker_consent']
            && ! in_array($question->status, ['answered', 'published'], true)) {
            return back()->withErrors([
                'speaker_consent' => 'উত্তর দেওয়া হয়নি এমন প্রশ্নে প্রকাশের অনুমতি দেওয়া যায় না — আগে উত্তর দিন।',
            ]);
        }

        $question->update(['speaker_consent' => $data['speaker_consent']]);

        // Withdrawing consent unpublishes immediately.
        if (! $data['speaker_consent'] && $question->status === 'published') {
            $question->update(['status' => 'answered', 'published_at' => null]);
        }

        return back()->with('status', $data['speaker_consent']
            ? 'প্রকাশের অনুমতি দেওয়া হয়েছে — অ্যাডমিন যাচাই করে প্রকাশ করবেন।'
            : 'প্রকাশের অনুমতি তুলে নেওয়া হয়েছে।');
    }

    /** Admin publishes an answered question — only with consent. */
    public function publish(Request $request, Question $question)
    {
        if (! $question->canBePublished()) {
            return back()->withErrors(['question' => 'উত্তর নেই বা বক্তার প্রকাশের অনুমতি নেই — প্রকাশ করা যাবে না।']);
        }

        $question->update(['status' => 'published', 'published_at' => now()]);
        ActivityLog::record($request->user(), 'question.published', $question);
        \App\Support\SafeNotify::send($question->asker, new QuestionActivityNotification($question, 'published'));

        return back()->with('status', 'প্রশ্নোত্তর প্রকাশিত হয়েছে।');
    }

    /** Admin rejects a question with a reason. */
    public function reject(Request $request, Question $question)
    {
        if (! in_array($question->status, ['pending', 'answered'], true)) {
            return back()->withErrors(['question' => 'শুধু অপেক্ষমাণ বা উত্তর-দেওয়া প্রশ্ন বাতিল করা যায় — প্রকাশিত প্রশ্নোত্তর বাতিল করা যায় না।']);
        }
        $data = $request->validate(
            ['rejection_reason' => 'required|string|max:1000'],
            ['rejection_reason.required' => 'বাতিলের কারণ লিখতে হবে।'],
        );
        $question->update([
            'status' => 'rejected',
            'rejection_reason' => $data['rejection_reason'],
        ]);
        ActivityLog::record($request->user(), 'question.rejected', $question);
        \App\Support\SafeNotify::send($question->asker, new QuestionActivityNotification($question, 'rejected'));

        return back()->with('status', 'প্রশ্নটি বাতিল করা হয়েছে।');
    }

    /** Admin turns a published answer into a blog post (Q&A category). */
    public function toBlog(Request $request, Question $question)
    {
        if (! $question->isPublished()) {
            return back()->withErrors(['question' => 'শুধু প্রকাশিত প্রশ্নোত্তর ব্লগে নেওয়া যায়।']);
        }

        $existing = BlogPost::where('question_id', $question->id)->first();
        if ($existing) {
            return back()->with('status', $existing->status === 'published'
                ? 'এই প্রশ্নোত্তরটি আগেই ব্লগে প্রকাশিত হয়েছে।'
                : 'এই প্রশ্নোত্তরটি আগেই ব্লগে খসড়া হিসেবে আছে — ব্লগ তালিকা থেকে সম্পাদনা করে প্রকাশ করুন।');
        }

        // A hand-written post may already own prosno-{id}; uniquify
        // instead of crashing on the slug unique index.
        $slug = 'prosno-'.$question->id;
        $base = $slug;
        $i = 2;
        while (BlogPost::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        $category = BlogCategory::firstOrCreate(
            ['slug' => 'prosno-uttor'],
            ['name' => 'প্রশ্নোত্তর', 'name_en' => 'Q&A'],
        );

        $post = BlogPost::create([
            'category_id' => $category->id,
            'author_id' => $question->answered_by ?? $request->user()->id,
            'title' => 'প্রশ্ন: '.mb_substr($question->question, 0, 120),
            'slug' => $slug,
            'excerpt' => mb_substr($question->question, 0, 200),
            'body' => "প্রশ্ন: ".$question->question."\n\nউত্তর (".$question->speaker->name."): ".$question->answer,
            'status' => 'published',
            'published_at' => now(),
            'question_id' => $question->id,
        ]);
        ActivityLog::record($request->user(), 'question.to_blog', $question, ['post_id' => $post->id]);

        return back()->with('status', 'প্রশ্নোত্তরটি ব্লগে প্রকাশ করা হয়েছে।');
    }
}
