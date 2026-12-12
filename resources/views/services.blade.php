@extends('layouts.app')
@section('content')
  @include('partials.banner', ['banner' => $page['banner']])
  {{-- First thing on the page: all photos (shuffled) and all videos --}}
  <section class="section svc__top">
    <div class="container center">
      <div class="svc__cta-btns">
        <a href="/gallery" class="btn btn--outline"><i class="fa-regular fa-images" aria-hidden="true"></i>&nbsp; Open Gallery</a>
        <a href="/videos" class="btn btn--outline"><i class="fa-solid fa-film" aria-hidden="true"></i>&nbsp; Open Videos</a>
        <a href="/contact" class="btn">Enquire now</a>
      </div>
    </div>
  </section>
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
@endsection
