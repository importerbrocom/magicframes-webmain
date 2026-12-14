@extends('layouts.app')
@section('content')
  {{-- function page (Wedding, Engagement…): editorial layout — label, big title, large photo, text, photo rows, then every wedding / event as a card --}}
  <article class="story-page fn-page">
    <div class="container story-page__wrap">
      <nav class="story-page__crumbs" aria-label="Breadcrumb"><a href="/portfolio">Portfolio</a><span>/</span><span>{{ $category->name }}</span></nav>
      <span class="story-page__label">Portfolio</span>
      <h1 class="story-page__title">{{ str_replace('-', ' ', $category->name) }}</h1>
      @if($cover)<figure class="story-page__cover"><img src="{{ img_url($cover, 2560) }}" alt="{{ $category->name }}" /></figure>@endif
      @if(filled($category->description))
        <h2 class="fn-page__lead">{{ str_replace('-', ' ', $category->name) }} Stories by {{ $site['name'] }}</h2>
        <div class="prose story-page__intro fn-page__text">{!! nl2br(e($category->description)) !!}</div>
      @endif

      @if($photos)
      <div class="story-gallery" id="gallery" data-gallery data-page="1" data-last="1">
        @php
          // landscape photos stand alone in a wide row; portrait photos sit side by side, 2 then 3 per row
          $rows = []; $buf = []; $want = 2;
          foreach ($photos as $p) {
            if (($p['width'] ?? 0) > ($p['height'] ?? 0)) { $rows[] = collect([$p]); continue; }
            $buf[] = $p;
            if (count($buf) === $want) { $rows[] = collect($buf); $buf = []; $want = $want === 2 ? 3 : 2; }
          }
          if ($buf) { $rows[] = collect($buf); }
        @endphp
        @foreach($rows as $row)
          <div class="story-gallery__row {{ $row->count() > 1 ? 'story-gallery__row--pair' : '' }}">
            @foreach($row as $img)@include('partials.story-photo', ['img' => $img, 'wide' => $row->count() === 1])@endforeach
          </div>
        @endforeach
      </div>
      @endif

      <p class="fn-page__explore">Explore Our {{ str_replace('-', ' ', $category->name) }} Stories</p>
    </div>

    <section class="section story-more">
      <div class="container">
        <h2 class="story-more__title">Read More</h2>
        <div class="st-list st-list--three">
          @foreach($events as $e)
            <a class="st-card st-card--box" href="{{ $e['url'] }}">
              <span class="st-card__media">@if($e['cover'])<img src="{{ img_url($e['cover'], 1280) }}" alt="{{ $e['title'] }}" loading="lazy" decoding="async" />@endif</span>
              <span class="st-card__title">{{ $e['title'] }}</span>
              @if($e['location'] || $e['date'])<span class="st-card__meta">{{ collect([$e['location'], $e['date']])->filter()->implode(' · ') }}</span>@endif
              <span class="st-card__btn">Read More</span>
            </a>
          @endforeach
        </div>
      </div>
    </section>
  </article>
@endsection
@push('scripts')<script src="{{ asset('js/media.js') }}?v={{ filemtime(public_path('js/media.js')) }}" defer></script>@endpush
