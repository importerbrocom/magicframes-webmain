@extends('layouts.app')
@section('content')
  @include('partials.banner', ['banner' => $page['banner']])
  @if(filled($page['content']))
    <section class="section"><div class="container block__narrow prose" data-reveal="up">{!! rich($page['content']) !!}</div></section>
  @endif
  <section class="services section">
    <div class="container">
      @if($services)
        @include('partials.service-cards', ['services' => $services])
      @else
        <p class="center section-lead">Our services will be listed here shortly.</p>
      @endif
    </div>
  </section>
  @include('partials.blocks', ['sections' => $page['sections'] ?? []])
  {{-- Last section, right above the footer: all photos (shuffled) and all videos --}}
  <section class="section svc__bottom">
    <div class="container center">
      <div class="section-head center"><span class="section-label">See our work</span><h2 class="section-title">Gallery &amp; Films</h2></div>
      <div class="svc__cta-btns">
        <a href="/gallery" class="btn btn--outline"><i class="fa-regular fa-images" aria-hidden="true"></i>&nbsp; Open Gallery</a>
        <a href="/videos" class="btn btn--outline"><i class="fa-solid fa-film" aria-hidden="true"></i>&nbsp; Open Films</a>
      </div>
    </div>
  </section>
  {{-- Slides at the very bottom, under every service (managed in Website > Slides) --}}
  @php($placeSlides = \App\Models\Slide::forPlacement(\App\Models\Slide::PLACE_SERVICES)->get()->map(fn ($sl) => ['url' => $sl->image_url, 'alt' => $sl->alt ?: 'Magic Frames'])->all())
  @if($placeSlides)
    <section class="section slides-section">@include('partials.slides', ['slides' => $placeSlides])</section>
  @endif
@endsection
