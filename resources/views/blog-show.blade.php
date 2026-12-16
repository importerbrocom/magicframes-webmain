@extends('layouts.app')
@push('head')
<script type="application/ld+json">{!! json_encode(array_filter([
  "\x40context" => 'https://schema.org', '@type' => 'BlogPosting', 'headline' => $post['title'],
  'datePublished' => $post['published_at'], 'image' => $post['cover_url'] ?: null,
  'author' => $post['author'] ? ['@type' => 'Person', 'name' => $post['author']] : null,
  'publisher' => ['@type' => 'Organization', 'name' => $site['name']],
  'mainEntityOfPage' => url('/blog/'.$post['slug']),
]), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush
@section('content')
  @include('partials.banner', [
    'banner' => ['label' => $post['category'] ?: 'Journal', 'title' => $post['title'], 'image_url' => $post['cover_url'], 'crumb' => \Illuminate\Support\Str::limit($post['title'], 40)],
    'crumbs' => [['Blog', '/blog']],
  ])
  <article class="section">
    <div class="container block__narrow">
      <p class="post__date center">{{ $post['published_label'] }}@if($post['author']) · {{ $post['author'] }}@endif · {{ $post['reading_minutes'] }} min read</p>
      <div class="prose post-content">{!! rich($post['content']) !!}</div>
      @if(!empty($post['videos']))
      <div class="post-videos">
        @foreach($post['videos'] as $v)
          <figure class="post-video" data-reveal="up">
            @if($v['title'])<h3 class="post-video__title">{{ $v['title'] }}</h3>@endif
            <div class="post-video__frame">
              @if($v['file'])
                <video controls playsinline preload="metadata" @if($v['poster']) poster="{{ $v['poster'] }}" @endif>
                  <source src="{{ $v['file'] }}" />
                  <a href="{{ $v['file'] }}">Download the video</a>
                </video>
              @else
                <iframe src="{{ $v['embed'] }}" title="{{ $v['title'] ?: 'Video' }}" loading="lazy" allow="autoplay; fullscreen; picture-in-picture; encrypted-media" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
              @endif
            </div>
            @if($v['caption'])<figcaption class="post-video__cap">{{ $v['caption'] }}</figcaption>@endif
          </figure>
        @endforeach
      </div>
      @endif
      <div class="gnav"><a class="gnav__prev" href="/blog"><span class="gnav__dir"><i class="fa-solid fa-arrow-left"></i> Back</span><span class="gnav__name">All articles</span></a><a class="gnav__next" href="/contact"><span class="gnav__dir">Plan your day <i class="fa-solid fa-arrow-right"></i></span><span class="gnav__name">Get in touch</span></a></div>
    </div>
  </article>
@endsection
