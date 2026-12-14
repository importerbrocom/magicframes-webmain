@extends('layouts.app')
@section('content')
  @php $name = str_replace('-', ' ', $category->name); @endphp
  {{-- category page (Wedding, Engagement…): cover and text on the left (stays in view), every story on the right as a photo with its title --}}
  <article class="ev-split fn-split">
    <aside class="ev-split__side">
      <div class="ev-split__sticky">
        <figure class="ev-split__cover">
          @if($cover)<img src="{{ img_url($cover, 1920) }}" alt="{{ $name }}" />@endif
          <figcaption class="ev-split__cap">
            <span class="ev-split__label">Portfolio</span>
            <h1 class="ev-split__title">{{ $name }}</h1>
            <span class="ev-split__meta">{{ count($events) }} {{ \Illuminate\Support\Str::plural('story', count($events)) }}</span>
          </figcaption>
        </figure>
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
