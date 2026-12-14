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

    <div class="pf-split__list">
      <span class="pf-split__label">{{ $page['banner']['label'] ?? 'Our Work' }}</span>
      <h1 class="pf-split__heading">{{ $page['banner']['title'] ?? 'Portfolio' }}</h1>
      @if(filled($page['content']))<div class="prose pf-split__intro">{!! rich($page['content']) !!}</div>@endif

      <ol class="pf-cats">
        @foreach($functions as $f)
          <li class="pf-cat" data-index="{{ $f['index'] }}" data-reveal="up">
            <a class="pf-cat__link" href="{{ $f['url'] }}">
              <span class="pf-cat__num">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
              <span class="pf-cat__name">{{ $f['name'] }}</span>
              <span class="pf-cat__count">{{ $f['count'] ? $f['count'].' '.\Illuminate\Support\Str::plural('story', $f['count']) : $f['photos'].' '.\Illuminate\Support\Str::plural('photo', $f['photos']) }}</span>
            </a>
            @if($f['events'])
              <ul class="pf-cat__entries">
                @foreach($f['events'] as $e)<li><a href="{{ $e['url'] }}">{{ $e['title'] }}</a></li>@endforeach
              </ul>
            @endif
          </li>
        @endforeach
      </ol>
    </div>
  </section>
  @else
    @include('partials.banner', ['banner' => $page['banner']])
    <section class="section"><p class="center section-lead">Our photographs will appear here soon.</p></section>
  @endif
  @include('partials.blocks', ['sections' => $page['sections'] ?? []])
@endsection
@push('scripts')<script src="{{ asset('js/portfolio-split.js') }}?v={{ filemtime(public_path('js/portfolio-split.js')) }}" defer></script>@endpush
