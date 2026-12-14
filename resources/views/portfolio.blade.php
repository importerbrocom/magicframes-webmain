@extends('layouts.app')
@section('content')
  {{-- Portfolio: photos of every function slide one by one on the left (stays in view), function titles one below another on the right --}}
  @if($functions)
  <section class="pf-split" data-pf-split>
    <div class="pf-split__side">
      <div class="pf-split__show" aria-roledescription="carousel" aria-label="Portfolio photos">
        @foreach($slides as $i => $s)
          <a class="pf-slide {{ $i === 0 ? 'is-active' : '' }}" href="{{ $s['url'] }}" data-index="{{ $s['index'] }}" @if($i) aria-hidden="true" tabindex="-1" @endif>
            <img src="{{ img_url($s['src'], 1920) }}" alt="{{ $s['caption'] ?: $s['category'] }}" @if($i > 1) loading="lazy" @endif decoding="async" />
            <span class="pf-slide__cap">
              <span class="pf-slide__cat">{{ $s['category'] }}</span>
              @if($s['caption'])<span class="pf-slide__title">{{ $s['caption'] }}</span>@endif
            </span>
          </a>
        @endforeach
        @if(count($slides) > 1)
          <div class="pf-split__dots" aria-hidden="true">@foreach($slides as $i => $s)<span class="{{ $i === 0 ? 'is-active' : '' }}"></span>@endforeach</div>
        @endif
      </div>
    </div>

    {{-- right: one card per category — photo, title, number of stories --}}
    <div class="pf-split__list pf-split__list--cards">
      <h1 class="sr-only">{{ $page['banner']['title'] ?? 'Portfolio' }}</h1>
      <ul class="pf-cats pf-cats--cards">
        @foreach($functions as $f)
          <li class="pf-cat" data-index="{{ $f['index'] }}">
            <a class="fn-story" href="{{ $f['url'] }}">
              <span class="fn-story__media">@if($f['cover'])<img src="{{ img_url($f['cover'], 1280) }}" alt="{{ $f['name'] }}" loading="{{ $loop->index < 4 ? 'eager' : 'lazy' }}" decoding="async" />@endif</span>
              <span class="fn-story__title">{{ $f['name'] }}</span>
              <span class="fn-story__meta">@if($f['count']){{ $f['count'] }} {{ \Illuminate\Support\Str::plural('Story', $f['count']) }}@else{{ $f['photos'] }} {{ \Illuminate\Support\Str::plural('Photo', $f['photos']) }}@endif</span>
            </a>
          </li>
        @endforeach
      </ul>
    </div>
  </section>
  @else
    @include('partials.banner', ['banner' => $page['banner']])
    <section class="section"><p class="center section-lead">Our photographs will appear here soon.</p></section>
  @endif
  @include('partials.blocks', ['sections' => $page['sections'] ?? []])
@endsection
@push('scripts')<script src="{{ asset('js/portfolio-split.js') }}?v={{ filemtime(public_path('js/portfolio-split.js')) }}" defer></script>@endpush
