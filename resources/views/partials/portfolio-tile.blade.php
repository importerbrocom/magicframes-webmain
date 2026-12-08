<a class="gallery__item" href="{{ $img['large_url'] }}" data-lightbox data-full="{{ $img['large_url'] }}"
   data-title="{{ $img['title'] }}" data-caption="{{ $img['caption'] }}">
  <img src="{{ $img['thumb_url'] }}" @if($img['srcset']) srcset="{{ $img['srcset'] }}" sizes="(max-width:700px) 50vw, 34vw" @endif
       alt="{{ $img['alt'] ?: ($img['category']['name'] ?? 'Photograph') }}" loading="lazy" decoding="async" />
  <span class="gallery__plus"><i class="fa-solid fa-plus"></i></span>
</a>
