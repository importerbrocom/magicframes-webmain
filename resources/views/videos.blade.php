@extends('layouts.app')
@section('content')
  {{-- Films page banner = video only (uploaded file or YouTube link); no banner image (client) --}}
  @include('partials.banner', ['banner' => array_merge($page['banner'], ['image_url' => null]), 'bannerClass' => 'page-banner--films'])
  {{-- Films (client reference): short banner, then a near edge-to-edge mosaic of films, rows of 3 then 2 (narrow + wide),
       thin gaps, "▶ title" + category over each film. No category buttons (?category= links still filter on the server). --}}
  <section class="section films-page">
    @if(filled($page['content']))
      <div class="container"><div class="block__narrow prose" style="margin:0 auto 3rem">{!! rich($page['content']) !!}</div></div>
    @endif
    @if($videos || $categories)
      <div class="vgrid vgrid--films" id="videos" data-videos data-per-page="60" data-endpoint="/api/v1/videos" data-seed="{{ \App\Support\Shuffle::seed() }}" data-category="{{ $active }}" data-page="{{ $meta['current_page'] }}" data-last="{{ $meta['last_page'] }}" data-play="{{ $play }}">
        @foreach($videos as $v)@include('partials.video-card')@endforeach
      </div>
      <div class="container">
        <p class="g-empty center section-lead" @if($videos) hidden @endif>No films in this category yet.</p>
        <div class="center"><button type="button" class="btn btn--outline g-more" @if($meta['current_page'] >= $meta['last_page']) hidden @endif>Load more</button></div>
      </div>
    @else
      <div class="container"><p class="center section-lead">Our films will appear here soon.</p></div>
    @endif
  </section>
  @include('partials.blocks', ['sections' => $page['sections'] ?? []])
@endsection
@push('scripts')<script src="{{ asset('js/media.js') }}?v={{ filemtime(public_path('js/media.js')) }}" defer></script>@endpush
@push('scripts')<script src="{{ asset('js/video-preview.js') }}?v={{ filemtime(public_path('js/video-preview.js')) }}" defer></script>@endpush
