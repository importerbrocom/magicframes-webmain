@php $ratio = ($img['width'] && $img['height']) ? $img['width'].'/'.$img['height'] : '4/3'; @endphp
@php $collection = !empty($related) && !empty($img['category']['slug']) ? '/gallery/'.$img['category']['slug'].'?photo='.$img['id'] : null; @endphp
<a class="m-item{{ !empty($isSelected) ? ' is-selected' : '' }}" href="{{ $collection ?: $img['large_url'] }}"@if($collection) data-collection="{{ $collection }}"@endif data-lightbox data-full="{{ $img['large_url'] }}"
   data-title="{{ $img['title'] }}" data-caption="{{ $img['caption'] }}" style="aspect-ratio:{{ $ratio }}">
  <img src="{{ $img['thumb_url'] }}" @if($img['srcset']) srcset="{{ $img['srcset'] }}" sizes="(max-width:1000px) 50vw, 34vw" @endif
       alt="{{ $img['alt'] ?: ($img['category']['name'] ?? 'Photograph') }}" @if($img['width']) width="{{ $img['width'] }}" height="{{ $img['height'] }}" @endif loading="lazy" decoding="async" />
  <span class="m-item__cap">@if($img['title']){{ $img['title'] }}@else<i class="fa-solid fa-magnifying-glass-plus"></i>@endif</span>
</a>
