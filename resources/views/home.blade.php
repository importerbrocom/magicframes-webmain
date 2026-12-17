@extends('layouts.app')
{{-- the first hero picture starts downloading with the page (a smaller one on phones) --}}
@php($firstHero = $home['hero'][0] ?? null)
@if($firstHero && !empty($firstHero['image_url']) && empty($firstHero['video_url']))
  @push('head')
    <link rel="preload" as="image" href="{{ img_url($firstHero['image_url'], 2560) }}" media="(min-width: 901px)" fetchpriority="high" />
    <link rel="preload" as="image" href="{{ img_url($firstHero['image_url'], 1280) }}" media="(max-width: 900px)" fetchpriority="high" />
  @endpush
@endif
@section('content')
  @foreach($home['sections'] as $section)
    @include('home.sections.'.$section['key'], ['s' => $section])
    {{-- the gallery-name band shows only while the Services list block is switched off --}}
    @if($section['key'] === 'hero' && $site['effects'] && count($home['marquee']) >= 2 && ! collect($home['sections'])->contains('key', 'service_list'))
      @include('partials.marquee', ['names' => $home['marquee']])
    @endif
  @endforeach
@endsection
