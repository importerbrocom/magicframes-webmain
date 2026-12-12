@php $collection = !empty($related) && !empty($img['category']['slug']) ? '/gallery/'.$img['category']['slug'].'?photo='.$img['id'] : null; @endphp
<a class="gallery__item{{ !empty($isSelected) ? ' is-selected' : '' }}" href="{{ $collection ?: $img['large_url'] }}"@if($collection) data-collection="{{ $collection }}"@endif data-lightbox data-full="{{ $img['large_url'] }}"
   data-title="{{ $img['title'] }}" data-caption="{{ $img['caption'] }}">
  <img src="{{ $img['thumb_url'] }}" @if($img['srcset']) srcset="{{ $img['srcset'] }}" sizes="(max-width:700px) 50vw, 34vw" @endif
       alt="{{ $img['alt'] ?: ($img['category']['name'] ?? 'Photograph') }}" loading="lazy" decoding="async" />
  <span class="gallery__plus"><i class="fa-solid fa-plus"></i></span>
</a>
