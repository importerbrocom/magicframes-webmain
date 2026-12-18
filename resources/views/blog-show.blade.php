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
  {{-- article header (client reference): category in script, the title, then the date and the names; on the cream background --}}
  <header class="bart">
    @if($post['category'])<span class="bart__label">{{ $post['category'] }}</span>@endif
    <h1 class="bart__title">{{ $post['title'] }}</h1>
    @if($post['published_label'])<p class="bart__meta">{{ $post['published_label'] }}</p>@endif
    @if($post['author'])<p class="bart__meta bart__author">{{ $post['author'] }}</p>@endif
  </header>
  <article class="section blog-article">
    <div class="container block__narrow">
      <p class="post__date center">{{ $post['published_label'] }}@if($post['author']) · {{ $post['author'] }}@endif · {{ $post['reading_minutes'] }} min read</p>
      {{-- 1. the title (banner)  2. one large featured picture  3. the introduction  4. the article text
            5. the blocks (pictures, films and text) in exactly the order the admin set, each picture or film beside its description --}}
      @if($post['cover_url'])
        <figure class="post-cover" data-reveal="up">
          <img src="{{ img_url($post['cover_url'], 2560) }}" alt="{{ $post['cover_alt'] ?: $post['title'] }}" fetchpriority="high" decoding="async" />
        </figure>
      @endif
      @if(filled($post['intro']))<p class="post-intro">{{ $post['intro'] }}</p>@endif
      <div class="prose post-content">{!! rich($post['content']) !!}</div>
      @if(!empty($post['blocks']))
      <div class="post-entries">
        @foreach($post['blocks'] as $b)
          @if($b['type'] === 'text')
            <div class="post-text" data-reveal="up">{!! paragraphs($b['text']) !!}</div>
          @else
            <figure class="post-entry{{ ($b['side'] ?? 'left') === 'right' ? ' post-entry--flip' : '' }}" data-reveal="up">
              <div class="post-entry__media">
                @if($b['type'] === 'image')
                  <img src="{{ $b['url'] }}" alt="{{ $b['description'] ?: $post['title'] }}" loading="lazy" decoding="async" />
                @else
                  @if($b['title'])<h3 class="post-video__title">{{ $b['title'] }}</h3>@endif
                  <div class="post-video__frame">
                    @if($b['file'])
                      <video controls playsinline preload="metadata" @if($b['poster']) poster="{{ $b['poster'] }}" @endif>
                        <source src="{{ $b['file'] }}" />
                        <a href="{{ $b['file'] }}">Download the video</a>
                      </video>
                    @else
                      <iframe src="{{ $b['embed'] }}" title="{{ $b['title'] ?: 'Video' }}" loading="lazy" allow="autoplay; fullscreen; picture-in-picture; encrypted-media" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
                    @endif
                  </div>
                @endif
              </div>
              @if($b['description'])<figcaption class="post-entry__text">{{ $b['description'] }}</figcaption>@endif
            </figure>
          @endif
        @endforeach
      </div>
      @endif
      <div class="gnav"><a class="gnav__prev" href="/blog"><span class="gnav__dir"><i class="fa-solid fa-arrow-left"></i> Back</span><span class="gnav__name">All articles</span></a><a class="gnav__next" href="/contact"><span class="gnav__dir">Plan your day <i class="fa-solid fa-arrow-right"></i></span><span class="gnav__name">Get in touch</span></a></div>
    </div>
  </article>
@endsection
