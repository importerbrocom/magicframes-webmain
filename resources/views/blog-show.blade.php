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
    </div>
    {{-- images, then films: each with its own description; picture left / text right, then text left / picture right, and so on --}}
    @php
      $entries = collect($post['images'] ?? [])->map(fn ($i) => ['type' => 'image'] + $i)
        ->concat(collect($post['videos'] ?? [])->map(fn ($v) => ['type' => 'video'] + $v))->values();
    @endphp
    @if($entries->isNotEmpty())
    <div class="container post-entries">
      @foreach($entries as $i => $e)
        @php $text = $e['description'] ?? null; @endphp
        <section class="post-entry{{ $i % 2 ? ' post-entry--flip' : '' }}{{ filled($text) || ($e['type'] === 'video' && filled($e['title'] ?? null)) ? '' : ' post-entry--solo' }}" data-reveal="up">
          <div class="post-entry__media">
            @if($e['type'] === 'image')
              <img src="{{ img_url($e['url'], 1280) }}" alt="{{ $e['alt'] ?: ($post['title'].' – picture '.($i + 1)) }}" loading="lazy" decoding="async" />
            @else
              <div class="post-video__frame">
                @if($e['file'])
                  <video controls playsinline preload="metadata" @if($e['poster']) poster="{{ $e['poster'] }}" @endif>
                    <source src="{{ $e['file'] }}" />
                    <a href="{{ $e['file'] }}">Download the film</a>
                  </video>
                @else
                  <iframe src="{{ $e['embed'] }}" title="{{ $e['title'] ?: 'Film' }}" loading="lazy" allow="autoplay; fullscreen; picture-in-picture; encrypted-media" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
                @endif
              </div>
            @endif
          </div>
          @if(filled($text) || ($e['type'] === 'video' && filled($e['title'] ?? null)))
          <div class="post-entry__text">
            @if($e['type'] === 'video' && filled($e['title'] ?? null))<h3 class="post-entry__title">{{ $e['title'] }}</h3>@endif
            @if(filled($text))<div class="post-entry__desc">{!! paragraphs($text) !!}</div>@endif
          </div>
          @endif
        </section>
      @endforeach
    </div>
    @endif
    <div class="container block__narrow">
      <div class="gnav"><a class="gnav__prev" href="/blog"><span class="gnav__dir"><i class="fa-solid fa-arrow-left"></i> Back</span><span class="gnav__name">All articles</span></a><a class="gnav__next" href="/contact"><span class="gnav__dir">Plan your day <i class="fa-solid fa-arrow-right"></i></span><span class="gnav__name">Get in touch</span></a></div>
    </div>
  </article>
@endsection
