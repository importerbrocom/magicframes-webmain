@extends('layouts.app')
@section('content')
  @include('partials.banner', [
    'banner' => ['label' => 'Portfolio', 'title' => $category->name, 'image_url' => $category->cover_path ? $category->cover_url : ($events[0]['cover'] ?? null), 'crumb' => $category->name],
    'crumbs' => [['Portfolio', '/portfolio']],
  ])
  <section class="section">
    <div class="container">
      @if($category->description)<p class="section-lead center" style="max-width:720px;margin:0 auto 3rem">{{ $category->description }}</p>@endif
      @include('partials.event-cards', ['events' => $events])
    </div>
  </section>
@endsection
