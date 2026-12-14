@extends('layouts.app')
@section('content')
  @php $name = str_replace('-', ' ', $category->name); @endphp
  {{-- category page (Wedding, Engagement…): cover and text on the left (stays in view), every story on the right as a photo with its title --}}
  <article class="ev-split fn-split" data-pf-split>
    <aside class="ev-split__side">
      <div class="ev-split__sticky">
        {{-- photos slide one by one (same slideshow as the Portfolio page) --}}
        <div class="pf-split__show fn-split__show" aria-roledescription="carousel" aria-label="{{ $name }} photos">
          @foreach($slides as $i => $src)
            <div class="pf-slide {{ $i === 0 ? 'is-active' : '' }}" @if($i) aria-hidden="true" @endif>
              <img src="{{ img_url($src, 1920) }}" alt="{{ $name }}" @if($i > 1) loading="lazy" @endif decoding="async" />
            </div>
          @endforeach
          <div class="ev-split__cap fn-split__cap">
            <span class="ev-split__label">Portfolio</span>
            <h1 class="ev-split__title">{{ $name }}</h1>
            <span class="ev-split__meta">{{ count($events) }} {{ \Illuminate\Support\Str::plural('story', count($events)) }}</span>
          </div>
          @if(count($slides) > 1)
            <div class="pf-split__dots" aria-hidden="true">@foreach($slides as $i => $src)<span class="{{ $i === 0 ? 'is-active' : '' }}"></span>@endforeach</div>
          @endif
        </div>
        @if(filled($category->description))<div class="prose ev-split__intro"><h3><em>{{ $name }} Stories by {{ $site['name'] }}</em></h3>{!! paragraphs($category->description) !!}</div>@endif
        <a class="ev-split__back" href="/portfolio">← All portfolio</a>
      </div>
    </aside>

    <div class="fn-split__list">
      @foreach($events as $e)
        <a class="fn-story" href="{{ $e['url'] }}">
          <span class="fn-story__media">@if($e['cover'])<img src="{{ img_url($e['cover'], 1280) }}" alt="{{ $e['title'] }}" loading="{{ $loop->index < 4 ? 'eager' : 'lazy' }}" decoding="async" />@endif</span>
          <span class="fn-story__title">{{ $e['title'] }}</span>
          @if($e['location'] || $e['date'])<span class="fn-story__meta">{{ collect([$e['location'], $e['date']])->filter()->implode(' · ') }}</span>@endif
        </a>
      @endforeach
    </div>
  </article>
@endsection
@push('scripts')<script src="{{ asset('js/portfolio-split.js') }}?v={{ filemtime(public_path('js/portfolio-split.js')) }}" defer></script>@endpush
