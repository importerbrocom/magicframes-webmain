{{-- Slideshow of admin pictures (Website > Slides): pictures slide sideways one after another, with a margin on both sides. --}}
@if(count($slides))
<div class="slides" data-slides data-interval="2500" aria-roledescription="carousel">
  <div class="slides__viewport">
    <div class="slides__track">
      @foreach($slides as $i => $sl)
        <figure class="slides__item" aria-hidden="{{ $i === 0 ? 'false' : 'true' }}">
          <img src="{{ img_url($sl['url'], 1920) }}" alt="{{ $sl['alt'] }}" width="1920" height="823"
               @if($i === 0) fetchpriority="high" @else loading="lazy" @endif decoding="async" />
        </figure>
      @endforeach
    </div>
  </div>
</div>
@push('scripts')<script src="{{ asset('js/slides.js') }}?v={{ filemtime(public_path('js/slides.js')) }}" defer></script>@endpush
@endif
