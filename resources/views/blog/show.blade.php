@extends('layouts.app')

@section('title', $post->metaTitle().' | আলোচক ব্লগ')
@section('meta_description', $post->metaDescription())
@section('canonical', route('blog.show', $post->slug))
@section('og_type', 'article')
@push('head')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'BlogPosting',
    'headline' => $post->title,
    'description' => $post->metaDescription(),
    'datePublished' => $post->published_at?->toIso8601String(),
    'author' => ['@type' => 'Organization', 'name' => 'Alochok'],
    'mainEntityOfPage' => route('blog.show', $post->slug),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
</script>
@endpush
@section('content')
<article class="mx-auto max-w-3xl">
    <p class="text-sm text-stone-500"><a href="{{ route('blog.index') }}" class="underline">ব্লগ</a> @if($post->category) · {{ $post->category->label() }} @endif · {{ $post->published_at?->format('d M Y') }}</p>
    <h1 class="mt-2 text-3xl font-bold text-emerald-950">{{ $post->displayTitle() }}</h1>
    @if($post->is_sample)
        <p class="mt-2 inline-block rounded-md border border-amber-200 bg-amber-100 px-3 py-1 text-sm text-amber-900">নমুনা লেখা — এতে কোনো নির্দিষ্ট বক্তা, অনুষ্ঠান বা উদ্ধৃতি নেই।</p>
    @endif
    @if($post->featured_image_path)
        <img src="{{ Storage::url($post->featured_image_path) }}" alt="{{ $post->displayTitle() }}" class="mt-4 w-full rounded-lg border border-line object-cover">
    @endif
    <div class="mt-5 whitespace-pre-line leading-relaxed text-stone-800">{{ $post->displayBody() }}</div>

    @include('partials.ad-slot', ['slot' => 'blog-post-bottom'])
</article>

@if($related->isNotEmpty())
<section class="mx-auto mt-10 max-w-3xl">
    <h2 class="text-xl font-bold text-emerald-950">আরও লেখা</h2>
    <ul class="mt-3 space-y-2">
        @foreach($related as $item)
            <li><a href="{{ route('blog.show', $item->slug) }}" class="text-emerald-800 underline">{{ $item->displayTitle() }}</a></li>
        @endforeach
    </ul>
</section>
@endif
@endsection
