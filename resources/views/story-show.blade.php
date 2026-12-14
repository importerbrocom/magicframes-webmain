@extends('layouts.app')
@section('content')
  {{-- one wedding / event: cover with its name on the left (stays in view), all of its photos in two columns on the right. Photos only, no videos. --}}
  <article class="ev-split">
    <aside class="ev-split__side">
      <div class="ev-split__sticky">
        <figure class="ev-split__cover">
          <img src="{{ img_url($cover, 1920) }}" alt="{{ $event->title }}" />
          <figcaption class="ev-split__cap">
            <span class="ev-split__label">{{ str_replace('-', ' ', $category->name) }}</span>
            <h1 class="ev-split__title">{{ $event->title }}</h1>
            @if($event->location || $event->event_date)<span class="ev-split__meta">{{ collect([$event->location, $event->event_date?->format('d M Y')])->filter()->implode(' · ') }}</span>@endif
          </figcaption>
        </figure>
        @if(filled($event->intro))<div class="prose ev-split__intro">{!! rich($event->intro) !!}</div>@endif
        <a class="ev-split__back" href="/portfolio/{{ $category->slug }}">← All {{ str_replace('-', ' ', $category->name) }} stories</a>
      </div>
    </aside>

    <div class="ev-split__photos" id="gallery" data-gallery data-page="1" data-last="1">
      @foreach($photos as $img)
        <a class="ev-photo" href="{{ $img['large_url'] }}" data-lightbox data-full="{{ $img['large_url'] }}" data-title="{{ $img['title'] }}" data-caption="{{ $img['caption'] }}"
           @if($img['width'] && $img['height']) style="aspect-ratio:{{ $img['width'] }}/{{ $img['height'] }}" @endif>
          <img src="{{ $img['thumb_url'] }}" @if($img['srcset']) srcset="{{ $img['srcset'] }}" sizes="(max-width:760px) 50vw, 25vw" @endif
               alt="{{ $img['alt'] ?: ($img['title'] ?: 'Photograph') }}" loading="lazy" decoding="async" @if($img['width']) width="{{ $img['width'] }}" height="{{ $img['height'] }}" @endif />
        </a>
      @endforeach
    </div>
  </article>
@endsection
@push('scripts')<script src="{{ asset('js/media.js') }}?v={{ filemtime(public_path('js/media.js')) }}" defer></script>@endpush
