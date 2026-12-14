@extends('layouts.app')
@section('content')
  @php $name = str_replace('-', ' ', $category->name); @endphp
  {{-- one wedding / event (editorial layout): label, big title, large photo, text, the event's own photos in rows, Read More. Photos only, no videos. --}}
  <article class="story-page">
    <div class="container story-page__wrap">
      <nav class="story-page__crumbs" aria-label="Breadcrumb"><a href="/portfolio">Portfolio</a><span>/</span><a href="/portfolio/{{ $category->slug }}">{{ $name }}</a></nav>
      <span class="story-page__label">{{ $name }}</span>
      <h1 class="story-page__title">{{ $event->title }}</h1>
      @if($event->location || $event->event_date)<p class="story-page__meta">{{ collect([$event->location, $event->event_date?->format('d M Y')])->filter()->implode(' · ') }}</p>@endif
      @if($cover)<figure class="story-page__cover"><img src="{{ img_url($cover, 2560) }}" alt="{{ $event->title }}" /></figure>@endif
      @if(filled($event->intro))<div class="prose story-page__intro">{!! rich($event->intro) !!}</div>@endif

      @include('partials.story-rows', ['photos' => $photos])

      <p class="fn-page__explore"><a href="/portfolio/{{ $category->slug }}">Explore Our {{ $name }} Stories</a></p>
    </div>

    @if($more)
    <section class="section story-more fn-page">
      <div class="container story-page__wrap">
        <h2 class="story-more__title">Read More</h2>
        <div class="st-list st-list--three">
          @foreach($more as $e)
            <a class="st-card st-card--box" href="{{ $e['url'] }}">
              <span class="st-card__media">@if($e['cover'])<img src="{{ img_url($e['cover'], 1280) }}" alt="{{ $e['title'] }}" loading="lazy" decoding="async" />@endif</span>
              <span class="st-card__title">{{ $e['title'] }}</span>
              <span class="st-card__btn">Read More</span>
            </a>
          @endforeach
        </div>
      </div>
    </section>
    @endif
  </article>
@endsection
@push('scripts')<script src="{{ asset('js/media.js') }}?v={{ filemtime(public_path('js/media.js')) }}" defer></script>@endpush
