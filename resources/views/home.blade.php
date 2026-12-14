@extends('layouts.app')
@section('content')
  @foreach($home['sections'] as $section)
    @include('home.sections.'.$section['key'], ['s' => $section])
    {{-- the gallery-name band shows only while the Services list block is switched off --}}
    @if($section['key'] === 'hero' && $site['effects'] && count($home['marquee']) >= 2 && ! collect($home['sections'])->contains('key', 'service_list'))
      @include('partials.marquee', ['names' => $home['marquee']])
    @endif
  @endforeach
@endsection
