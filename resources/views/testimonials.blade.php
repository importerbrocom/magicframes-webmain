@extends('layouts.app')
@section('content')
  @include('partials.banner', ['banner' => $page['banner']])
  @if(filled($page['content']))
    <section class="section"><div class="container block__narrow prose" data-reveal="up">{!! rich($page['content']) !!}</div></section>
  @endif
  <section class="section tm-page">
    <div class="container">
      @forelse($testimonials as $t)
        @php($photo = $t['feature_photo_url'] ?: $t['photo_url'])
        <article class="tm-item{{ $photo ? '' : ' tm-item--text' }}" data-reveal="up">
          <div class="tm-item__text">
            <i class="fa-solid fa-quote-left tm-item__mark" aria-hidden="true"></i>
            <div class="tm-item__body">{!! paragraphs($t['body']) !!}</div>
            <p class="tm-item__name">{{ $t['client_name'] }}</p>
            @if($t['client_role'])<p class="tm-item__role">{{ $t['client_role'] }}</p>@endif
            @if(($t['source'] ?? '') === 'google')
              <a class="tm-item__google" href="{{ $t['review_url'] ?: $t['author_url'] }}" target="_blank" rel="noopener">@include('partials.google-g') Review on Google</a>
            @endif
          </div>
          @if($photo)
            <div class="tm-item__media"><img src="{{ img_url($photo, 1280) }}" alt="{{ $t['client_name'] }}" loading="lazy" decoding="async" /></div>
          @endif
        </article>
      @empty
        <p class="center section-lead">Kind words from our couples will appear here soon.</p>
      @endforelse
    </div>
  </section>
  @include('partials.blocks', ['sections' => $page['sections'] ?? []])
@endsection
