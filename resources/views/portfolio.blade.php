@extends('layouts.app')
@section('content')
  @include('partials.banner', ['banner' => $page['banner']])
  @if(filled($page['content']))<section class="section"><div class="container block__narrow prose" data-reveal="up">{!! rich($page['content']) !!}</div></section>@endif
  <section class="section pf-photos">
    @if($images)
      <div class="gallery__grid" id="portfolio" data-gallery data-related data-style="tiles" @if($featured) data-featured="1" @endif data-endpoint="/api/v1/gallery/images" data-seed="{{ \App\Support\Shuffle::seed() }}" data-page="{{ $meta['current_page'] }}" data-last="{{ $meta['last_page'] }}" data-per-page="24">
        @foreach($images as $img)@include('partials.portfolio-tile', ['related' => true])@endforeach
      </div>
      <div class="center pf-photos__more"><button type="button" class="btn btn--outline g-more" @if($meta['current_page'] >= $meta['last_page']) hidden @endif>Load more</button></div>
      <noscript>@if($meta['current_page'] < $meta['last_page'])<p class="center">More photographs are available with JavaScript enabled.</p>@endif</noscript>
    @else
      <div class="container"><p class="center section-lead">Our photographs will appear here soon.</p></div>
    @endif
  </section>
  @include('partials.blocks', ['sections' => $page['sections'] ?? []])
@endsection
@push('scripts')<script src="{{ asset('js/media.js') }}?v={{ filemtime(public_path('js/media.js')) }}" defer></script>@endpush
