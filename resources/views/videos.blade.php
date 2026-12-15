@extends('layouts.app')
@section('content')
  @if($videos || $categories)
    {{-- Films page (client reference, "Vidflow" style): a full-screen dark stage. The film under the pointer (first film at the start)
         fills the background with its title and a Play button; all films sit in one row of rounded cards along the bottom, with arrows. --}}
    @php $f = $videos[0] ?? null; @endphp
    <section class="films-stage" data-films-stage>
      <h1 class="sr-only">{{ $page['banner']['title'] ?? 'Films' }}</h1>
      <div class="films-stage__bg" aria-hidden="true">
        @if($f && !empty($f['thumbnail_url']))
          <img class="films-stage__img" src="{{ img_url($f['thumbnail_url'], 2560) }}" alt="" />
        @elseif($f && !empty($f['file_url']))
          <video class="films-stage__vid" src="{{ $f['file_url'] }}#t=0.5" muted playsinline preload="metadata" tabindex="-1"></video>
        @endif
      </div>
      <div class="films-stage__shade" aria-hidden="true"></div>

      <div class="films-stage__info">
        <span class="films-stage__cat">{{ $f['category']['name'] ?? '' }}</span>
        <p class="films-stage__title">{{ $f['title'] ?? '' }}</p>
        <button type="button" class="films-stage__play" @if(!$f) hidden @endif><i class="fa-solid fa-circle-play"></i> Play Film</button>
        @if($categories)
          <div class="filters films-stage__filters" role="group" aria-label="Filter by category">
            <a href="/videos" class="filter {{ $active ? '' : 'active' }}" data-filter="">All</a>
            @foreach($categories as $c)<a href="/videos?category={{ $c['slug'] }}" class="filter {{ $active === $c['slug'] ? 'active' : '' }}" data-filter="{{ $c['slug'] }}">{{ $c['name'] }}</a>@endforeach
          </div>
        @endif
      </div>

      <div class="films-stage__rail">
        <button type="button" class="films-stage__arrow films-stage__arrow--prev" aria-label="Previous films" hidden><i class="fa-solid fa-chevron-left"></i></button>
        <div class="films-row" id="videos" data-videos data-per-page="60" data-endpoint="/api/v1/videos" data-seed="{{ \App\Support\Shuffle::seed() }}" data-category="{{ $active }}" data-page="{{ $meta['current_page'] }}" data-last="{{ $meta['last_page'] }}" data-play="{{ $play }}">
          @foreach($videos as $v)@include('partials.video-card')@endforeach
        </div>
        <button type="button" class="films-stage__arrow films-stage__arrow--next" aria-label="More films"><i class="fa-solid fa-chevron-right"></i></button>
        <p class="g-empty films-stage__empty" @if($videos) hidden @endif>No films in this category yet.</p>
        <button type="button" class="g-more films-stage__more" @if($meta['current_page'] >= $meta['last_page']) hidden @endif>Load more</button>
      </div>
    </section>
    @if(filled($page['content']))
      <section class="section"><div class="container"><div class="block__narrow prose" style="margin:0 auto">{!! rich($page['content']) !!}</div></div></section>
    @endif
  @else
    @include('partials.banner', ['banner' => $page['banner']])
    <section class="section"><div class="container"><p class="center section-lead">Our films will appear here soon.</p></div></section>
  @endif
  @include('partials.blocks', ['sections' => $page['sections'] ?? []])
@endsection
@push('scripts')<script src="{{ asset('js/media.js') }}?v={{ filemtime(public_path('js/media.js')) }}" defer></script>@endpush
@push('scripts')<script src="{{ asset('js/video-preview.js') }}?v={{ filemtime(public_path('js/video-preview.js')) }}" defer></script>@endpush
@push('scripts')<script src="{{ asset('js/films-stage.js') }}?v={{ filemtime(public_path('js/films-stage.js')) }}" defer></script>@endpush
