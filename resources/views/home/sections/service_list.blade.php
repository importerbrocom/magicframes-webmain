{{-- Services: big service names one below another (they rise into place while scrolling), each opening its part of the Learn More page --}}
<section class="section svc-list" id="services-list">
  <div class="container center">
    @if($s['label'])<span class="section-label">{{ $s['label'] }}</span>@endif
    <h2 class="svc-list__heading" data-reveal="up">{{ $s['title'] ?: 'Services' }}</h2>
    <ul class="svc-list__items" data-fit-lines>
      @foreach($s['items'] as $i => $item)
        <li data-reveal="up" style="--d:{{ min($i, 6) * 0.08 }}s"><a class="svc-list__link {{ $i === 0 ? 'svc-list__link--lead' : '' }}" href="{{ $item['url'] }}">{{ $item['name'] }}</a></li>
      @endforeach
    </ul>
    <a class="svc-list__more" href="{{ $s['button_url'] ?: '/learn-more' }}" data-reveal="up">{{ $s['button_label'] ?: 'View More' }}</a>
  </div>
</section>
@push('scripts')<script src="{{ asset('js/fit-lines.js') }}?v={{ filemtime(public_path('js/fit-lines.js')) }}" defer></script>@endpush
