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
      <div class="prose post-content">{!! rich($post['content']) !!}</div>
      {{-- Pictures, then films. Each has its own description; the side swaps with every entry (picture left and text right, then text left and picture right). --}}
      @php($entries = collect($post['images'] ?? [])->map(fn ($i) => ['kind' => 'image'] + $i)->merge(collect($post['videos'] ?? [])->map(fn ($v) => ['kind' => 'video'] + $v))->values())
      @if($entries->isNotEmpty())
      <div class="post-entries">
        @foreach($entries as $n => $e)
          <figure class="post-entry{{ $n % 2 ? ' post-entry--flip' : '' }}" data-reveal="up">
            <div class="post-entry__media">
              @if($e['kind'] === 'image')
                <img src="{{ $e['url'] }}" alt="{{ $e['description'] ?: $post['title'] }}" loading="lazy" decoding="async" />
              @else
                @if($e['title'])<h3 class="post-video__title">{{ $e['title'] }}</h3>@endif
                <div class="post-video__frame">
                  @if($e['file'])
                    <video controls playsinline preload="metadata" @if($e['poster']) poster="{{ $e['poster'] }}" @endif>
                      <source src="{{ $e['file'] }}" />
                      <a href="{{ $e['file'] }}">Download the video</a>
                    </video>
                  @else
                    <iframe src="{{ $e['embed'] }}" title="{{ $e['title'] ?: 'Video' }}" loading="lazy" allow="autoplay; fullscreen; picture-in-picture; encrypted-media" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
                  @endif
                </div>
              @endif
            </div>
            @if($e['description'])<figcaption class="post-entry__text">{{ $e['description'] }}</figcaption>@endif
          </figure>
        @endforeach
      </div>
      @endif
      <div class="gnav"><a class="gnav__prev" href="/blog"><span class="gnav__dir"><i class="fa-solid fa-arrow-left"></i> Back</span><span class="gnav__name">All articles</span></a><a class="gnav__next" href="/contact"><span class="gnav__dir">Plan your day <i class="fa-solid fa-arrow-right"></i></span><span class="gnav__name">Get in touch</span></a></div>
    </div>
  </article>
@endsection
