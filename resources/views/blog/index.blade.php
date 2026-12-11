@extends('layouts.app')

@section('title', 'ব্লগ | আলোচক')
@section('meta_description', 'মাহফিলের বক্তা বুক করার গাইড, যাচাইকৃত বক্তা চেনার উপায় আর প্রকাশিত প্রশ্নোত্তর — আলোচক ব্লগ।')
@section('canonical', route('blog.index'))
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">ব্লগ</h1>
<p class="mt-1 text-stone-600">গাইড, সাক্ষাৎকার নয় — আর বক্তাদের প্রকাশিত প্রশ্নোত্তর। কোনো লেখায় বানানো সাক্ষাৎকার বা উদ্ধৃতি নেই।</p>

<div class="mt-4 flex flex-wrap gap-2">
    <a href="{{ route('blog.index') }}" class="btn-outline btn-sm">সব লেখা</a>
    @foreach($categories as $category)
        <a href="{{ route('blog.index', ['category' => $category->slug]) }}" class="btn-outline btn-sm">{{ $category->label() }}</a>
    @endforeach
</div>

@include('partials.ad-slot', ['slot' => 'blog-list-top'])

<div class="mt-6 space-y-4">
    @forelse($posts as $post)
        <article class="rounded-lg border border-line bg-white p-5">
            <div class="flex flex-wrap items-center gap-2 text-xs text-stone-500">
                @if($post->category)<span class="badge-soft">{{ $post->category->label() }}</span>@endif
                @if($post->is_sample)<span class="badge-soft">নমুনা লেখা</span>@endif
                <span>{{ $post->published_at?->format('d M Y') }}</span>
            </div>
            <h2 class="mt-2 text-xl font-bold text-emerald-950"><a href="{{ route('blog.show', $post->slug) }}" class="hover:underline">{{ $post->displayTitle() }}</a></h2>
            @if($post->displayExcerpt())<p class="mt-1 text-stone-600">{{ $post->displayExcerpt() }}</p>@endif
            <a href="{{ route('blog.show', $post->slug) }}" class="mt-2 inline-block text-sm font-semibold text-emerald-800 underline">পুরো লেখা পড়ুন</a>
        </article>
    @empty
        <p class="text-stone-600">এখনো কোনো লেখা প্রকাশিত হয়নি।</p>
    @endforelse
</div>

<div class="mt-6">{{ $posts->links() }}</div>
@endsection
