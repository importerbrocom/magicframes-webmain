@extends('layouts.app')
@section('content')
  @include('partials.banner', ['banner' => $page['banner']])
  @if(filled($page['content']))<section class="section"><div class="container block__narrow prose" data-reveal="up">{!! rich($page['content']) !!}</div></section>@endif
  <section class="section pf-photos">
    <div class="container">
    @if($images)
      {{-- Horizontal, swipeable gallery: each page is a 4 x 4 grid (16 photos); further pages load as the visitor swipes --}}
      <div class="swipe" data-swipe data-endpoint="/api/v1/gallery/images" @if($featured) data-featured="1" @endif
           data-last="{{ $meta['last_page'] }}" data-per-page="{{ \App\Http\Controllers\Web\GalleryController::PORTFOLIO_PER_PAGE }}">
        <div class="swipe__track" data-gallery data-swipe-track tabindex="0" aria-label="Portfolio photos, swipe or use the arrow keys to see more">
          <div class="swipe__page" data-swipe-page="1">
            @foreach($images as $img)@include('partials.portfolio-tile')@endforeach
          </div>
        </div>
        @if($meta['last_page'] > 1)
        <div class="swipe__nav">
          <button type="button" class="swipe__arrow" data-swipe-prev aria-label="Previous photos" disabled><i class="fa-solid fa-arrow-left-long" aria-hidden="true"></i></button>
          <div class="swipe__status">
            <span class="swipe__count"><b data-swipe-current>01</b> / <span>{{ str_pad($meta['last_page'], 2, '0', STR_PAD_LEFT) }}</span></span>
            <span class="swipe__bar" aria-hidden="true"><i data-swipe-bar style="width:{{ round(100 / $meta['last_page'], 2) }}%"></i></span>
          </div>
          <button type="button" class="swipe__arrow" data-swipe-next aria-label="Next photos"><i class="fa-solid fa-arrow-right-long" aria-hidden="true"></i></button>
        </div>
        <p class="swipe__hint" aria-hidden="true"><i class="fa-regular fa-hand-pointer"></i> Swipe to see more</p>
        <noscript><p class="center">More photographs are available with JavaScript enabled.</p></noscript>
        @endif
      </div>
    @else
      <p class="center section-lead">Our photographs will appear here soon.</p>
    @endif
    </div>
  </section>
  @include('partials.blocks', ['sections' => $page['sections'] ?? []])
@endsection
@push('scripts')<script src="{{ asset('js/media.js') }}?v={{ filemtime(public_path('js/media.js')) }}" defer></script>@endpush
