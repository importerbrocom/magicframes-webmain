{{-- "Discover Our Stories": the Portfolio photos in a gapless 3-column grid; a photo opens its own collection --}}
<section class="section recent recent--photos" id="recent" style="background:var(--cream-2)">
  <div class="container">
    <div class="section-head center">
      @if($s['label'])<span class="section-label">{{ $s['label'] }}</span>@endif
      <h2 class="section-title">{{ $s['title'] ?: 'Recent Projects' }}</h2>
    </div>
  </div>
  <div class="gallery__grid">
    @foreach($s['items'] as $i => $img)
      @php $slug = $img['category']['slug'] ?? null; $href = $slug ? '/gallery/'.$slug.(!empty($img['id']) ? '?photo='.$img['id'] : '') : '/portfolio'; @endphp
      <a class="gallery__item" data-reveal="up" style="--d:{{ ($i % 3) * 0.08 }}s" href="{{ $href }}" aria-label="{{ $img['title'] ?: ($img['category']['name'] ?? 'Photograph') }}">
        <img src="{{ $img['thumb_url'] }}" @if(!empty($img['srcset'])) srcset="{{ $img['srcset'] }}" sizes="(max-width:700px) 50vw, 33vw" @endif alt="{{ $img['alt'] ?: ($img['category']['name'] ?? 'Photograph') }}" loading="lazy" decoding="async" />
        <span class="gallery__plus"><i class="fa-solid fa-plus"></i></span>
      </a>
    @endforeach
  </div>
  {{-- link to the full Gallery right under the photos (client); label / address can be changed in Home sections --}}
  <div class="container recent__more">
    <a href="{{ $s['button_url'] ?: '/gallery' }}" class="btn btn--outline">{{ $s['button_label'] ?: 'View Our Gallery' }}</a>
  </div>
</section>
