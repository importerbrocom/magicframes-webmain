@extends('layouts.app')
@section('content')
  {{-- one story: the cover fills the whole screen (100vw × 100vh, edge to edge), then the text and the story's own photos. Photos only, no videos. --}}
  <article class="story-full">
    <header class="story-hero">
      @if($cover)<img class="story-hero__img" src="{{ img_url($cover, 2560) }}" alt="{{ $event->title }}" fetchpriority="high" />@endif
      <div class="story-hero__shade" aria-hidden="true"></div>
      <div class="story-hero__text">
        {{-- date, then the place in exactly the same style, then the event type (client) --}}
        @if($event->event_date)<span class="story-hero__date">{{ $event->event_date->format('d M Y') }}</span>@endif
        @if(filled($event->location))<span class="story-hero__date story-hero__place">{{ $event->location }}</span>@endif
        @if($event->category)<span class="story-hero__date story-hero__type">{{ str_replace('-', ' ', $event->category->name) }}</span>@endif
        <h1 class="story-hero__title">{{ $event->title }}</h1>
        @if($event->couple && ! str_contains($event->title, $event->couple))<p class="story-hero__names">{{ $event->couple }}</p>@endif
      </div>
      <a href="#story-start" class="story-hero__down" aria-label="Scroll down"><i class="fa-solid fa-angle-down"></i></a>
    </header>

    <div id="story-start"></div>
    <div class="story-body">
      <div class="story-body__text">
        <h2 class="story-body__title">{{ $event->title }}</h2>
        @if(filled($event->intro))<div class="prose story-full__intro">{!! rich($event->intro) !!}</div>@endif
      </div>
      <div class="story-full__photos">@include('partials.story-rows', ['photos' => $photos])</div>
    </div>

    @if($more)
    <section class="story-full__more">
      <h2 class="stories__label stories__label--more">More Stories</h2>
      <div class="stories__grid">
        @foreach($more as $st)
          <a class="story-card" href="{{ $st['url'] }}">
            <span class="story-card__media">@if($st['cover'])<img src="{{ img_url($st['cover'], 1600) }}" alt="{{ $st['title'] }}" loading="lazy" decoding="async" />@endif</span>
            <span class="story-card__text">
              @if($st['date'])<span class="story-card__date">{{ $st['date'] }}</span>@endif
              <span class="story-card__title">{{ $st['title'] }}</span>
            </span>
          </a>
        @endforeach
      </div>
    </section>
    @endif
  </article>
@endsection
@push('scripts')<script src="{{ asset('js/media.js') }}?v={{ filemtime(public_path('js/media.js')) }}" defer></script>@endpush
