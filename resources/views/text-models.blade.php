@extends('layouts.app')
@section('content')
  @include('partials.banner', ['banner' => $page['banner']])
  @if(filled($page['content']))
    <section class="section"><div class="container block__narrow prose" data-reveal="up">{!! rich($page['content']) !!}</div></section>
  @endif
  {{-- text on one side and the picture on the other; the sides swap with every entry --}}
  <section class="section txm-page">
    <div class="container">
      @forelse($models as $i => $m)
        <article class="txm{{ $i % 2 ? ' txm--flip' : '' }}{{ $m['image_url'] ? '' : ' txm--text' }}" data-reveal="up">
          <div class="txm__text">
            @if($m['title'])<h2 class="txm__title">{{ $m['title'] }}</h2>@endif
            <div class="txm__body">{!! paragraphs($m['body']) !!}</div>
          </div>
          @if($m['image_url'])
            <div class="txm__media"><img src="{{ img_url($m['image_url'], 1280) }}" alt="{{ $m['image_alt'] ?: ($m['title'] ?: 'Text model') }}" loading="lazy" decoding="async" /></div>
          @endif
        </article>
      @empty
        <p class="center section-lead">Coming soon.</p>
      @endforelse
    </div>
  </section>
  @include('partials.blocks', ['sections' => $page['sections'] ?? []])
@endsection
