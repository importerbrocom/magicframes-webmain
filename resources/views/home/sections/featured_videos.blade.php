{{-- "Featured Films" in the Films page mosaic: the same list as the "Featured Films" block (admin tab Films > Featured Films),
     (rows of 3, then 2: narrow + wide), almost edge to edge with thin gaps --}}
<section class="section home-featured-videos" id="featured-videos">
  <div class="container">
    <div class="section-head center">
      @if($s['label'])<span class="section-label">{{ $s['label'] }}</span>@endif
      <h2 class="section-title">{{ $s['title'] ?: 'Featured Films' }}</h2>
    </div>
  </div>
  <div class="vgrid vgrid--films">
    @foreach($s['items'] as $v)@include('partials.video-card')@endforeach
  </div>
  @if($s['button_label'] || $s['button_url'])
  <div class="container">
    <div class="center" style="margin-top:2.5rem">
      <a href="{{ $s['button_url'] ?: '/videos' }}" class="btn btn--outline">{{ $s['button_label'] ?: 'Watch All Films' }}</a>
    </div>
  </div>
  @endif
</section>
@push('scripts')<script src="{{ asset('js/video-preview.js') }}?v={{ filemtime(public_path('js/video-preview.js')) }}" defer></script>@endpush
