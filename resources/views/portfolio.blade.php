@extends('layouts.app')
@section('content')
  @include('partials.banner', ['banner' => $page['banner']])
  @if(filled($page['content']))<section class="section"><div class="container block__narrow prose" data-reveal="up">{!! rich($page['content']) !!}</div></section>@endif
  <section class="section">
    <div class="container">
      @forelse($functions as $f)
        {{-- one function (Wedding, Engagement, Birthday…) and its weddings / events; each opens its own photo page --}}
        <div class="pf-function">
          <div class="pf-function__head" data-reveal="up">
            <h2 class="pf-function__title">{{ $f['name'] }}</h2>
            @if(count($f['events']) > 1 || !str_starts_with($f['events'][0]['url'], '/gallery/'))<a class="pf-function__all" href="{{ $f['url'] }}">View all</a>@endif
          </div>
          @include('partials.event-cards', ['events' => $f['events']])
        </div>
      @empty
        <p class="center section-lead">Our photographs will appear here soon.</p>
      @endforelse
    </div>
  </section>
  @include('partials.blocks', ['sections' => $page['sections'] ?? []])
@endsection
