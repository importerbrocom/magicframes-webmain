@extends('layouts.app')
@section('content')
  {{-- Portfolio story, reference layout (client): a centred title and text, then the photos in one column,
       each with its caption, then a row of thumbnails and the other stories. Photos keep their own shape. --}}
  <article class="sref">
    <header class="sref-head">
      @if($event->category)<span class="sref-head__label">{{ str_replace('-', ' ', $event->category->name) }}</span>@endif
      <h1 class="sref-head__title">{{ $event->title }}</h1>
      @php($meta = collect([$event->event_date?->format('d M Y'), $event->location])->filter()->implode('  ·  '))
      @if($meta)<p class="sref-head__meta">{{ $meta }}</p>@endif
      @if($event->couple && ! str_contains($event->title, $event->couple))<p class="sref-head__meta">{{ $event->couple }}</p>@endif
    </header>

    {{-- the large picture under the heading: the story cover, or its first photo when there is no cover --}}
    @php($heroUrl = $cover ? img_url($cover, 2560) : (($photos[0]['large_url'] ?? null) ?: null))
    @if($heroUrl)
      <figure class="sref-hero" data-reveal="up">
        <img src="{{ $heroUrl }}" alt="{{ $event->title }}" fetchpriority="high" decoding="async" />
      </figure>
    @endif

    @if(filled($event->intro))<div class="sref-intro prose">{!! rich($event->intro) !!}</div>@endif

    <div class="sref-col" id="story-photos" data-gallery>
      @foreach($photos as $ph)
        <figure class="sref-item" data-reveal="up">
          <a href="{{ $ph['large_url'] }}" data-lightbox data-full="{{ $ph['large_url'] }}" data-title="{{ $ph['title'] }}" data-caption="{{ $ph['caption'] }}">
            <img src="{{ $ph['large_url'] }}" @if($ph['srcset']) srcset="{{ $ph['srcset'] }}" sizes="(max-width: 760px) 92vw, 640px" @endif
                 alt="{{ $ph['alt'] ?: ($ph['title'] ?: 'Photograph') }}" loading="lazy" decoding="async" @if($ph['width']) width="{{ $ph['width'] }}" height="{{ $ph['height'] }}" @endif />
          </a>
          @if(filled($ph['caption']) || filled($ph['title']))
            <figcaption class="sref-cap">{{ $ph['caption'] ?: $ph['title'] }}</figcaption>
          @endif
        </figure>
      @endforeach
    </div>

    @if(count($photos) > 1)
      <div class="sref-thumbs" aria-label="All photographs">
        @foreach(collect($photos)->take(12) as $ph)
          <a href="{{ $ph['large_url'] }}" data-lightbox data-full="{{ $ph['large_url'] }}" data-title="{{ $ph['title'] }}" data-caption="{{ $ph['caption'] }}"><img src="{{ $ph['thumb_url'] }}" alt="" loading="lazy" decoding="async" /></a>
        @endforeach
      </div>
    @endif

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
