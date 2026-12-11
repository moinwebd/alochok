<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url><loc>{{ route('home') }}</loc><changefreq>daily</changefreq><priority>1.0</priority></url>
    <url><loc>{{ route('speakers.index') }}</loc><changefreq>daily</changefreq><priority>0.9</priority></url>
    <url><loc>{{ route('speakers.free_on_date') }}</loc><changefreq>daily</changefreq><priority>0.7</priority></url>
    <url><loc>{{ route('how_verification_works') }}</loc><changefreq>monthly</changefreq><priority>0.6</priority></url>
    <url><loc>{{ route('about') }}</loc><changefreq>monthly</changefreq><priority>0.6</priority></url>
    <url><loc>{{ route('privacy.show') }}</loc><changefreq>monthly</changefreq><priority>0.4</priority></url>
    <url><loc>{{ route('terms.show') }}</loc><changefreq>monthly</changefreq><priority>0.4</priority></url>
    <url><loc>{{ route('blog.index') }}</loc><changefreq>weekly</changefreq><priority>0.7</priority></url>
    @foreach($speakers as $speaker)
    <url><loc>{{ route('speakers.show', $speaker->slug) }}</loc><lastmod>{{ $speaker->updated_at->toDateString() }}</lastmod><changefreq>weekly</changefreq><priority>0.8</priority></url>
    @endforeach
    @foreach($posts as $post)
    <url><loc>{{ route('blog.show', $post->slug) }}</loc><lastmod>{{ $post->updated_at->toDateString() }}</lastmod><changefreq>monthly</changefreq><priority>0.6</priority></url>
    @endforeach
</urlset>
