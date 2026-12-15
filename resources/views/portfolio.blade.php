@extends('layouts.app')
@section('content')
  {{-- Portfolio: photo slideshow on the left (stays in view), every story on the right as a portrait photo, two per row --}}
  <h1 class="sr-only">{{ $page['banner']['title'] ?? 'Portfolio' }}</h1>
  @if($stories)
  <section class="pf-split" data-pf-split>
    <div class="pf-split__side">
      <div class="pf-split__show" aria-roledescription="carousel" aria-label="Portfolio photos">
        @foreach($slides as $i => $s)
          <a class="pf-slide {{ $i === 0 ? 'is-active' : '' }}" href="{{ $s['url'] }}" data-index="{{ $s['index'] }}" @if($i) aria-hidden="true" tabindex="-1" @endif>
            <img src="{{ img_url($s['src'], 1920) }}" alt="{{ $s['title'] }}" @if($i > 1) loading="lazy" @endif decoding="async" />
            <span class="pf-slide__cap"><span class="pf-slide__title">{{ $s['title'] }}</span></span>
          </a>
        @endforeach
        @if(count($slides) > 1)
          <div class="pf-split__dots" aria-hidden="true">@foreach($slides as $i => $s)<span class="{{ $i === 0 ? 'is-active' : '' }}"></span>@endforeach</div>
        @endif
      </div>
    </div>

    {{-- stories: two columns of the same width, photos of different heights (staggered masonry), date / category and title under each photo --}}
    @php
      $ratios = ['4/5', '3/4', '2/3', '5/6', '3/4', '4/5', '5/7', '2/3'];   // height pattern, so no two neighbours line up
      $cols = [[], []];
      foreach ($stories as $i => $st) { $cols[$i % 2][] = $i; }
    @endphp
    <div class="pf-masonry">
      @foreach($cols as $c => $idxs)
        <ul class="pf-masonry__col">
          @foreach($idxs as $i)
            @php $st = $stories[$i]; @endphp
            <li class="pf-cat" data-index="{{ $i }}">
              <a class="pf-entry" href="{{ $st['url'] }}">
                <span class="pf-entry__media" style="aspect-ratio:{{ $ratios[($i + $c) % count($ratios)] }}">@if($st['cover'])<img src="{{ img_url($st['cover'], 1280) }}" alt="{{ $st['title'] }}" loading="{{ $i < 4 ? 'eager' : 'lazy' }}" decoding="async" />@endif</span>
                {{-- "Date / Place / Event type" on one line (client) --}}
                @if($st['date'] || $st['place'] || $st['category'])<span class="pf-entry__meta">{{ collect([$st['date'], $st['place'], $st['category']])->filter()->implode(' / ') }}</span>@endif
                <span class="pf-entry__title">{{ $st['title'] }}</span>
              </a>
            </li>
          @endforeach
        </ul>
      @endforeach
    </div>
  </section>
  @else
    <section class="section" style="padding-top:calc(90px + 4rem)"><p class="center section-lead">Our stories will appear here soon.</p></section>
  @endif
  @include('partials.blocks', ['sections' => $page['sections'] ?? []])
@endsection
@push('scripts')<script src="{{ asset('js/portfolio-split.js') }}?v={{ filemtime(public_path('js/portfolio-split.js')) }}" defer></script>@endpush
