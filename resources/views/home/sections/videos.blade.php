{{-- "Featured Films": edge-to-edge 3-column grid of square films with a thin gap (same tiles as "Discover Our Stories"); title + category sit over the bottom of each film --}}
<section class="section home-videos" id="films">
  <div class="container">
    <div class="section-head center">
      @if($s['label'])<span class="section-label">{{ $s['label'] }}</span>@endif
      <h2 class="section-title">{{ $s['title'] ?: 'Featured Films' }}</h2>
    </div>
  </div>
  @include('partials.video-cards', ['videos' => $s['items']])
  <div class="container">
    <div class="center" style="margin-top:2.5rem">
      <a href="{{ $s['button_url'] ?: '/videos' }}" class="btn btn--outline">{{ $s['button_label'] ?: 'Watch All Films' }}</a>
    </div>
  </div>
</section>
@push('scripts')<script src="{{ asset('js/video-preview.js') }}?v={{ filemtime(public_path('js/video-preview.js')) }}" defer></script>@endpush
