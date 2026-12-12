@extends('layouts.dashboard')

@section('title', 'ব্লগ — অ্যাডমিন')
@section('page_title', 'ব্লগ')
@section('dashboard_area', 'admin')
@section('content')
<div class="flex flex-wrap items-center justify-between gap-2">
    <h1 class="text-3xl font-bold text-emerald-950">ব্লগ</h1>
    <a href="{{ route('admin.blog.create') }}" class="btn-primary btn-sm">নতুন লেখা</a>
</div>

<div id="proshnottor" class="scroll-mt-24"></div>
@if($pendingQuestions->isNotEmpty())
<section class="mt-6 rounded-lg border border-line bg-white p-5">
    <h2 class="font-semibold text-emerald-900">প্রশ্নোত্তর — মডারেশন</h2>
    <ul class="mt-3 space-y-3 text-sm">
        @foreach($pendingQuestions as $q)
            <li class="rounded-md border border-line p-3">
                <p><strong>{{ $q->speaker->name }}</strong> · {{ $q->asker->name }} · {{ $q->created_at->format('d M Y') }}</p>
                <p class="mt-1 text-stone-700">প্রশ্ন: {{ $q->question }}</p>
                @if($q->answer)<p class="mt-1 text-stone-700">উত্তর: {{ $q->answer }}</p>@endif
                <p class="mt-1 text-xs text-stone-500">অবস্থা: {{ __('ui.status.'.$q->status) }} · বক্তার সম্মতি: {{ $q->speaker_consent ? 'হ্যাঁ' : 'না' }}</p>
                <div class="mt-2 flex flex-wrap gap-2">
                    @if($q->canBePublished())
                        <form method="POST" action="{{ route('admin.questions.publish', $q) }}">@csrf<button type="submit" class="btn-primary btn-sm">প্রকাশ করুন</button></form>
                    @else
                        <span class="text-xs text-stone-500">প্রকাশের জন্য উত্তর ও বক্তার সম্মতি দুটোই লাগবে।</span>
                    @endif
                    <form method="POST" action="{{ route('admin.questions.reject', $q) }}" class="flex gap-1">@csrf<input type="text" name="rejection_reason" required placeholder="বাতিলের কারণ *" class="rounded-md border border-line px-2 py-1 text-sm"><button type="submit" class="btn-outline-danger btn-sm">বাতিল</button></form>
                </div>
            </li>
        @endforeach
    </ul>
    <div class="mt-4">{{ $pendingQuestions->links() }}</div>
</section>
@endif

@if(($publishedQuestions ?? collect())->isNotEmpty())
<section class="mt-6 rounded-lg border border-line bg-white p-5">
    <h2 class="font-semibold text-emerald-900">প্রকাশিত প্রশ্নোত্তর</h2>
    <ul class="mt-3 space-y-3 text-sm">
        @foreach($publishedQuestions as $q)
            <li class="rounded-md border border-line p-3">
                <p><strong>{{ $q->speaker->name }}</strong> · {{ $q->published_at?->format('d M Y') }}</p>
                <p class="mt-1 text-stone-700">প্রশ্ন: {{ $q->question }}</p>
                <p class="mt-1 text-stone-700">উত্তর: {{ $q->answer }}</p>
                <form method="POST" action="{{ route('admin.questions.to_blog', $q) }}" class="mt-2">@csrf<button type="submit" class="btn-outline btn-sm">ব্লগে নিন</button></form>
            </li>
        @endforeach
    </ul>
    <div class="mt-4">{{ $publishedQuestions->links() }}</div>
</section>
@endif

<section class="mt-6 rounded-lg border border-line bg-white p-5">
    <h2 class="font-semibold text-emerald-900">ব্লগ ক্যাটাগরি</h2>
    <ul class="mt-2 flex flex-wrap gap-2 text-sm">
        @foreach($categories ?? [] as $category)
            <li class="rounded-full border border-line px-3 py-1">{{ $category->label() }} ({{ $category->posts_count }})</li>
        @endforeach
    </ul>
    <form method="POST" action="{{ route('admin.blog.category.store') }}" class="mt-3 flex flex-wrap gap-2">
        @csrf
        <input type="text" name="name" required placeholder="নতুন ক্যাটাগরির নাম *" class="rounded-md border border-line px-3 py-2">
        <input type="text" name="name_en" placeholder="English name" class="rounded-md border border-line px-3 py-2">
        <button type="submit" class="btn-primary btn-sm">ক্যাটাগরি যোগ করুন</button>
    </form>
</section>

<section class="mt-6 rounded-lg border border-line bg-white p-5">
    <h2 class="font-semibold text-emerald-900">সব লেখা</h2>
    @if($status ?? null)
        <p class="mt-1 text-sm text-stone-600">ছাঁকনি: {{ $status === 'draft' ? 'শুধু খসড়া' : 'শুধু প্রকাশিত' }} · <a href="{{ route('admin.blog.index') }}" class="text-emerald-800 underline">ছাঁকনি সরান</a></p>
    @endif
    <ul class="mt-3 space-y-2 text-sm">
        @forelse($posts as $post)
            <li class="flex flex-wrap items-center justify-between gap-2 border-b border-line pb-2">
                <span><strong>{{ $post->title }}</strong> · {{ $post->status === 'published' ? 'প্রকাশিত' : 'খসড়া' }} @if($post->is_sample)· নমুনা লেখা @endif · {{ $post->published_at?->format('d M Y') ?? '—' }}</span>
                <span class="flex gap-2">
                    @if($post->isPublished())<a href="{{ route('blog.show', $post->slug) }}" target="_blank" rel="noopener" class="text-emerald-800 underline">দেখুন</a>@endif
                    <a href="{{ route('admin.blog.edit', $post) }}" class="text-emerald-800 underline">সম্পাদনা</a>
                    <form method="POST" action="{{ route('admin.blog.destroy', $post) }}" data-confirm="লেখাটি মুছে ফেলতে চান?">@csrf<button type="submit" class="text-red-700 underline">মুছুন</button></form>
                </span>
            </li>
        @empty
            <li class="text-stone-500">কোনো লেখা নেই।</li>
        @endforelse
    </ul>
    <div class="mt-4">{{ $posts->links() }}</div>
</section>
@endsection
