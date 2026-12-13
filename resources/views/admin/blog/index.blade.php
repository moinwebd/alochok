@extends('layouts.dashboard')

@section('title', 'ব্লগ — অ্যাডমিন')
@section('page_title', 'ব্লগ')
@section('dashboard_area', 'admin')
@section('content')
<x-admin.page-header title="ব্লগ">
    <x-slot:actions>
        <a href="{{ route('admin.blog.create') }}" class="btn-primary">নতুন লেখা</a>
    </x-slot:actions>
</x-admin.page-header>

<div id="proshnottor" class="scroll-mt-24"></div>
@if($pendingQuestions->isNotEmpty())
<section class="admin-section mt-6">
    <h2 class="admin-panel-title">প্রশ্নোত্তর — মডারেশন</h2>
    <ul class="mt-4 space-y-3">
        @foreach($pendingQuestions as $q)
            <li class="admin-card-row">
                <p class="flex flex-wrap items-center gap-x-2 gap-y-1">
                    <strong class="text-emerald-950">{{ $q->speaker->name }}</strong>
                    <span class="admin-meta">· {{ $q->asker->name }} · {{ $q->created_at->format('d M Y') }}</span>
                </p>
                <p class="mt-2 leading-relaxed text-stone-700">প্রশ্ন: {{ $q->question }}</p>
                @if($q->answer)<p class="mt-1 leading-relaxed text-stone-700">উত্তর: {{ $q->answer }}</p>@endif
                <p class="mt-2 flex flex-wrap items-center gap-2">
                    <span class="admin-meta">অবস্থা:</span>
                    <x-admin.status-badge :status="$q->status" />
                    <span class="admin-meta">· বক্তার সম্মতি: {{ $q->speaker_consent ? 'হ্যাঁ' : 'না' }}</span>
                </p>
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    @if($q->canBePublished())
                        <form method="POST" action="{{ route('admin.questions.publish', $q) }}">@csrf<button type="submit" class="btn-primary btn-sm">প্রকাশ করুন</button></form>
                    @else
                        <span class="admin-meta">প্রকাশের জন্য উত্তর ও বক্তার সম্মতি দুটোই লাগবে।</span>
                    @endif
                    <form method="POST" action="{{ route('admin.questions.reject', $q) }}" class="flex min-w-0 flex-1 flex-wrap gap-2 sm:flex-none">@csrf<input type="text" name="rejection_reason" required placeholder="বাতিলের কারণ *" class="admin-input mt-0 min-w-0 flex-1 sm:w-56 sm:flex-none"><button type="submit" class="btn-outline-danger btn-sm">বাতিল</button></form>
                </div>
            </li>
        @endforeach
    </ul>
    <div class="mt-4">{{ $pendingQuestions->links() }}</div>
</section>
@endif

@if(($publishedQuestions ?? collect())->isNotEmpty())
<section class="admin-section mt-6">
    <h2 class="admin-panel-title">প্রকাশিত প্রশ্নোত্তর</h2>
    <ul class="mt-4 space-y-3">
        @foreach($publishedQuestions as $q)
            <li class="admin-card-row">
                <p class="flex flex-wrap items-center gap-x-2 gap-y-1">
                    <strong class="text-emerald-950">{{ $q->speaker->name }}</strong>
                    <span class="admin-meta">· {{ $q->published_at?->format('d M Y') }}</span>
                </p>
                <p class="mt-2 leading-relaxed text-stone-700">প্রশ্ন: {{ $q->question }}</p>
                <p class="mt-1 leading-relaxed text-stone-700">উত্তর: {{ $q->answer }}</p>
                <form method="POST" action="{{ route('admin.questions.to_blog', $q) }}" class="mt-3">@csrf<button type="submit" class="btn-outline btn-sm">ব্লগে নিন</button></form>
            </li>
        @endforeach
    </ul>
    <div class="mt-4">{{ $publishedQuestions->links() }}</div>
</section>
@endif

<section class="admin-section mt-6">
    <h2 class="admin-panel-title">ব্লগ ক্যাটাগরি</h2>
    <ul class="mt-3 space-y-2">
        @foreach($categories ?? [] as $category)
            <li class="flex flex-wrap items-center gap-2">
                <span class="admin-chip">{{ $category->label() }} ({{ $category->posts_count }})</span>
                <form method="POST" action="{{ route('admin.blog.category.update', $category) }}" class="flex flex-wrap items-center gap-2">
                    @csrf
                    <input type="text" name="name" required value="{{ $category->name }}" aria-label="ক্যাটাগরির নাম" class="admin-input mt-0 w-48">
                    <button type="submit" class="btn-outline btn-sm">নাম বদলান</button>
                </form>
                <form method="POST" action="{{ route('admin.blog.category.destroy', $category) }}" data-confirm="ক্যাটাগরিটি মুছে ফেলা হবে। নিশ্চিত?">
                    @csrf<button type="submit" class="btn-outline-danger btn-sm">মুছুন</button>
                </form>
            </li>
        @endforeach
    </ul>
    <form method="POST" action="{{ route('admin.blog.category.store') }}" class="admin-filter-bar mt-4">
        @csrf
        <input type="text" name="name" required placeholder="নতুন ক্যাটাগরির নাম *" class="admin-input mt-0 w-full sm:w-64">
        <button type="submit" class="btn-primary btn-sm">ক্যাটাগরি যোগ করুন</button>
    </form>
</section>

<section class="admin-section mt-6">
    <h2 class="admin-panel-title">সব লেখা</h2>
    @if($status ?? null)
        <p class="admin-section-note">ছাঁকনি: {{ $status === 'draft' ? 'শুধু খসড়া' : 'শুধু প্রকাশিত' }} · <a href="{{ route('admin.blog.index') }}" class="admin-panel-link">ছাঁকনি সরান</a></p>
    @endif
    <ul class="mt-3 divide-y divide-stone-100 text-sm">
        @forelse($posts as $post)
            <li class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 py-3">
                <span class="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1">
                    <strong class="break-words text-emerald-950">{{ $post->title }}</strong>
                    @if($post->status === 'published')
                        <x-admin.status-badge status="published" />
                    @else
                        <span class="badge-pending">খসড়া</span>
                    @endif
                    @if($post->is_sample)<span class="badge-soft">নমুনা লেখা</span>@endif
                    <span class="admin-meta">{{ $post->published_at?->format('d M Y') ?? '—' }}</span>
                </span>
                <span class="flex flex-wrap items-center gap-2">
                    @if($post->isPublished())<a href="{{ route('blog.show', $post->slug) }}" target="_blank" rel="noopener" class="btn-outline btn-sm">দেখুন</a>@endif
                    <a href="{{ route('admin.blog.edit', $post) }}" class="btn-outline btn-sm">সম্পাদনা</a>
                    <form method="POST" action="{{ route('admin.blog.destroy', $post) }}" data-confirm="লেখাটি মুছে ফেলতে চান?">@csrf<button type="submit" class="btn-outline-danger btn-sm">মুছুন</button></form>
                </span>
            </li>
        @empty
            <li class="admin-empty-state mt-3">কোনো লেখা নেই।</li>
        @endforelse
    </ul>
    <div class="mt-4">{{ $posts->links() }}</div>
</section>
@endsection
