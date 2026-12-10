@extends('layouts.app')
@section('content')
  @include('partials.banner', ['banner' => $page['banner']])
  @if(filled($page['content']))<section class="section"><div class="container block__narrow prose" data-reveal="up">{!! rich($page['content']) !!}</div></section>@endif
  <section class="section pf-photos">
    <div class="container">
    @if($images)
      {{-- Horizontal, swipeable gallery: each swipe shows the next 4 photos (one row). Photos are fetched 16 at a time as the visitor swipes. --}}
      @php
        $perSlide = \App\Http\Controllers\Web\GalleryController::PORTFOLIO_PER_SLIDE;
        $slides = (int) ceil($meta['total'] / $perSlide);
      @endphp
      <div class="swipe" data-swipe data-endpoint="/api/v1/gallery/images" @if($featured) data-featured="1" @endif
           data-total="{{ $meta['total'] }}" data-last="{{ $meta['last_page'] }}"
           data-per-page="{{ \App\Http\Controllers\Web\GalleryController::PORTFOLIO_PER_PAGE }}" data-per-slide="{{ $perSlide }}">
        <div class="swipe__track" data-gallery data-swipe-track tabindex="0" aria-label="Portfolio photos, swipe or use the arrow keys to see more">
          @foreach(array_chunk($images, $perSlide) as $chunk)
          <div class="swipe__page" data-swipe-page>
            @foreach($chunk as $img)@include('partials.portfolio-tile')@endforeach
          </div>
          @endforeach
        </div>
        @if($slides > 1)
        <div class="swipe__nav">
          <button type="button" class="swipe__arrow" data-swipe-prev aria-label="Previous photos" disabled><i class="fa-solid fa-arrow-left-long" aria-hidden="true"></i></button>
          <div class="swipe__status">
            <span class="swipe__count"><b data-swipe-current>01</b> / <span>{{ str_pad($slides, 2, '0', STR_PAD_LEFT) }}</span></span>
            <span class="swipe__bar" aria-hidden="true"><i data-swipe-bar style="width:{{ round(100 / $slides, 2) }}%"></i></span>
          </div>
          <button type="button" class="swipe__arrow" data-swipe-next aria-label="Next photos"><i class="fa-solid fa-arrow-right-long" aria-hidden="true"></i></button>
        </div>
        <p class="swipe__hint" aria-hidden="true"><span class="swipe__hint--touch"><i class="fa-regular fa-hand-pointer"></i> Swipe left or right to see more</span><span class="swipe__hint--mouse"><i class="fa-solid fa-arrows-left-right"></i> Drag, scroll sideways or use the arrows to see more</span></p>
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
