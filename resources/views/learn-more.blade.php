@extends('layouts.app')
@section('content')
  @include('partials.banner', ['banner' => $page['banner']])
  @if(filled($page['content']))
    <section class="section"><div class="container block__narrow prose" data-reveal="up">{!! rich($page['content']) !!}</div></section>
  @endif
  @if(!empty($page['sections']))
    <div class="lm-bands">@include('partials.blocks', ['sections' => $page['sections']])</div>
  @else
    <section class="section"><div class="container center"><p class="section-lead">This page is being prepared. Please check back soon.</p></div></section>
  @endif
@endsection
