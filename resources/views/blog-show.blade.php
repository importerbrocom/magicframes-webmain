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
  <article class="section blog-article">
    <div class="container block__narrow">
      <p class="post__date center">{{ $post['published_label'] }}@if($post['author']) · {{ $post['author'] }}@endif · {{ $post['reading_minutes'] }} min read</p>
      @php($blocks = $post['blocks'] ?? [])
      @php($leadIndex = collect($blocks)->search(fn ($b) => $b['type'] === 'image'))
      @php($lead = $leadIndex !== false ? $blocks[$leadIndex] : null)
      @php($rest = collect($blocks)->reject(fn ($b, $i) => $i === $leadIndex)->values())
      {{-- 1. the title (banner)  2. the first picture  3. the article text  4. the other blocks, in the order set in the admin --}}
      @if($lead)
        <figure class="post-lead" data-reveal="up">
          <img src="{{ $lead['url'] }}" alt="{{ $lead['description'] ?: $post['title'] }}" fetchpriority="high" decoding="async" />
          @if($lead['description'])<figcaption class="post-entry__text">{{ $lead['description'] }}</figcaption>@endif
        </figure>
      @endif
      <div class="prose post-content">{!! rich($post['content']) !!}</div>
      @if($rest->isNotEmpty())
      <div class="post-entries">
        @php($n = 0)
        @foreach($rest as $b)
          @if($b['type'] === 'text')
            <div class="post-text" data-reveal="up">{!! paragraphs($b['text']) !!}</div>
          @else
            <figure class="post-entry{{ $n++ % 2 ? ' post-entry--flip' : '' }}" data-reveal="up">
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
