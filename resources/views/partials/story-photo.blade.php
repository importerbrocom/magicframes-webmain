@php $ratio = ($img['width'] && $img['height']) ? $img['width'] / $img['height'] : 1.5; @endphp
<a class="story-photo" href="{{ $img['large_url'] }}" data-lightbox data-full="{{ $img['large_url'] }}" data-title="{{ $img['title'] }}" data-caption="{{ $img['caption'] }}"
   style="flex:{{ round($ratio, 4) }} 1 0;aspect-ratio:{{ $img['width'] && $img['height'] ? $img['width'].'/'.$img['height'] : '3/2' }}">
  <img src="{{ $wide ? $img['large_url'] : $img['thumb_url'] }}" @if($img['srcset']) srcset="{{ $img['srcset'] }}" sizes="{{ $wide ? '(max-width:960px) 100vw, 900px' : '(max-width:960px) 50vw, 450px' }}" @endif
       alt="{{ $img['alt'] ?: ($img['title'] ?: 'Photograph') }}" loading="lazy" decoding="async" @if($img['width']) width="{{ $img['width'] }}" height="{{ $img['height'] }}" @endif />
</a>
