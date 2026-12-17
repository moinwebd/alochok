@extends('layouts.dashboard')

@section('title', 'যোগাযোগ বার্তা — অ্যাডমিন')
@section('page_title', 'যোগাযোগ বার্তা')
@section('dashboard_area', 'admin')
@section('content')
<x-admin.page-header title="যোগাযোগ বার্তা" subtitle="ওয়েবসাইটের যোগাযোগ ফরম থেকে আসা বার্তা। ইমেইল ব্যর্থ হলেও বার্তা এখানে থাকে।" />

<div class="mt-6 flex flex-wrap gap-2">
    <a href="{{ route('admin.contact.index') }}" class="admin-chip {{ ($filter ?? null) ? '' : 'admin-chip-active' }}">সব বার্তা</a>
    <a href="{{ route('admin.contact.index', ['filter' => 'unread']) }}" class="admin-chip {{ ($filter ?? null) === 'unread' ? 'admin-chip-active' : '' }}">শুধু অপঠিত</a>
</div>

<div class="mt-5 space-y-3">
    @forelse($messages as $message)
        <article class="admin-card-row @if($message->read_at) opacity-70 @endif">
            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
                <p class="flex flex-wrap items-center gap-x-2 gap-y-1">
                    <strong>{{ $message->name }}</strong>
                    <span aria-hidden="true">·</span>
                    <a href="mailto:{{ $message->email }}" class="break-all text-emerald-800 underline">{{ $message->email }}</a>
                    @if($message->subjectLabel())<span class="badge-pending">{{ $message->subjectLabel() }}</span>@endif
                    @unless($message->read_at)<span class="badge-pending">অপঠিত</span>@endunless
                </p>
                <p class="admin-meta">{{ $message->created_at->format('d M Y H:i') }} · ইমেইল: {{ $message->email_sent ? 'পাঠানো হয়েছে' : 'পাঠানো হয়নি/নিশ্চিত নয়' }}</p>
            </div>
            <p class="mt-3 whitespace-pre-line leading-relaxed">{{ $message->message }}</p>
            @if($message->reply_body)
                <div class="mt-3 rounded-xl border border-emerald-100 bg-emerald-50 px-3 py-2">
                    <p class="admin-meta">আপনার উত্তর{{ $message->replied_at ? ' — পাঠানো হয়েছে '.$message->replied_at->format('d M Y H:i') : ' — রেকর্ড আছে, ইমেইল পাঠানো হয়নি (SMTP সেটআপ বাকি)' }}</p>
                    <p class="mt-1 whitespace-pre-line leading-relaxed">{{ $message->reply_body }}</p>
                </div>
            @endif
            <form method="POST" action="{{ route('admin.contact.reply', $message) }}" class="mt-3 flex flex-wrap gap-2">
                @csrf
                <textarea name="reply_body" required rows="2" placeholder="ইমেইলে উত্তর লিখুন…" class="admin-input mt-0 min-w-0 flex-1"></textarea>
                <button type="submit" class="btn-primary btn-sm self-start">উত্তর পাঠান</button>
            </form>
            <div class="mt-3 flex flex-wrap gap-2">
                @unless($message->read_at)
                    <form method="POST" action="{{ route('admin.contact.read', $message) }}">
                        @csrf<button type="submit" class="btn-outline btn-sm">পড়া হয়েছে চিহ্নিত করুন</button>
                    </form>
                @endunless
                <form method="POST" action="{{ route('admin.contact.destroy', $message) }}" data-confirm="বার্তাটি মুছে ফেলা হবে। নিশ্চিত?">
                    @csrf<button type="submit" class="btn-outline-danger btn-sm">মুছুন</button>
                </form>
            </div>
        </article>
    @empty
        <p class="admin-empty-state">কোনো বার্তা নেই।</p>
    @endforelse
</div>
<div class="mt-5">{{ $messages->links() }}</div>
@endsection
