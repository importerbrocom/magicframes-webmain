@extends('layouts.app')
@section('content')
  @include('partials.banner', ['banner' => $page['banner']])
  {{-- the About page uses the full screen width with a small margin (client) --}}
  <div class="{{ ($page['slug'] ?? '') === 'about' ? 'page-wide' : '' }}">
  @if(filled($page['content']))
    <section class="section"><div class="container block__narrow prose" data-reveal="up">{!! rich($page['content']) !!}</div></section>
  @endif
  @include('partials.blocks', ['sections' => $page['sections'] ?? []])
  @if(blank($page['content']) && empty($page['sections']))
    <section class="section"><div class="container center"><p class="section-lead">This page is being prepared. Please check back soon.</p><a class="btn btn--outline" href="/contact">Contact us</a></div></section>
  @endif
  @if(($page['slug'] ?? null) === 'about' && !empty($site['contact']['map_embed_url']))
    <section class="section about-map"><div class="container">
      <div class="section-head center"><span class="section-label">Visit us</span><h2 class="section-title">Studio Location</h2></div>
      @include('partials.map')
    </div></section>
  @endif
  </div>
@endsection
