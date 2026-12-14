@extends('layouts.app')
@section('content')
  <article class="story-page">
    <div class="container story-page__wrap">
      <nav class="story-page__crumbs" aria-label="Breadcrumb"><a href="/portfolio">Portfolio</a><span>/</span><a href="/portfolio/{{ $category->slug }}">{{ $category->name }}</a></nav>
      <span class="story-page__label">{{ $category->name }}</span>
      <h1 class="story-page__title">{{ $event->title }}</h1>
      @if($event->location || $event->event_date)<p class="story-page__meta">{{ collect([$event->location, $event->event_date?->format('d M Y')])->filter()->implode(' · ') }}</p>@endif
      @if($cover)<figure class="story-page__cover"><img src="{{ img_url($cover, 2560) }}" alt="{{ $event->title }}" /></figure>@endif
      @if(filled($event->intro))<div class="prose story-page__intro">{!! rich($event->intro) !!}</div>@endif

      {{-- only this event's photos, shown whole (not cropped): one large, then two side by side, and so on; click to open large --}}
      <div class="story-gallery" id="gallery" data-gallery data-page="1" data-last="1">
        @foreach(collect($photos)->chunk(3) as $group)
          @php $group = $group->values(); @endphp
          <div class="story-gallery__row">@include('partials.story-photo', ['img' => $group[0], 'wide' => true])</div>
          @if($group->count() > 1)
            <div class="story-gallery__row story-gallery__row--pair">
              @foreach($group->slice(1) as $img)@include('partials.story-photo', ['img' => $img, 'wide' => false])@endforeach
            </div>
          @endif
        @endforeach
      </div>
    </div>

    @if($more)
    <section class="section story-more">
      <div class="container">
        <h2 class="story-more__title">Read More</h2>
        <div class="st-list st-list--three">
          @foreach($more as $e)
            <a class="st-card" href="{{ $e['url'] }}">
              <span class="st-card__media">@if($e['cover'])<img src="{{ img_url($e['cover'], 1280) }}" alt="{{ $e['title'] }}" loading="lazy" decoding="async" />@endif</span>
              <span class="st-card__title">{{ $e['title'] }}</span>
              <span class="st-card__more">View story</span>
            </a>
          @endforeach
        </div>
      </div>
    </section>
    @endif
  </article>
@endsection
@push('scripts')<script src="{{ asset('js/media.js') }}?v={{ filemtime(public_path('js/media.js')) }}" defer></script>@endpush
