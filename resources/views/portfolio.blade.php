@extends('layouts.app')
@section('content')
  {{-- Portfolio = Stories only: every story as its cover image and title, edge to edge --}}
  <section class="stories">
    <div class="stories__head">
      <span class="stories__label">{{ $page['banner']['label'] ?? 'Our Work' }}</span>
      <h1 class="stories__title">{{ $page['banner']['title'] ?? 'Portfolio' }}</h1>
    </div>
    @if($stories)
      <div class="stories__grid">
        @foreach($stories as $i => $st)
          <a class="story-card" href="{{ $st['url'] }}">
            <span class="story-card__media">@if($st['cover'])<img src="{{ img_url($st['cover'], 1600) }}" alt="{{ $st['title'] }}" loading="{{ $i < 3 ? 'eager' : 'lazy' }}" decoding="async" />@endif</span>
            <span class="story-card__text">
              @if($st['date'])<span class="story-card__date">{{ $st['date'] }}</span>@endif
              <span class="story-card__title">{{ $st['title'] }}</span>
            </span>
          </a>
        @endforeach
      </div>
    @else
      <p class="center section-lead" style="padding:3rem 1rem 5rem">Our stories will appear here soon.</p>
    @endif
  </section>
  @include('partials.blocks', ['sections' => $page['sections'] ?? []])
@endsection
