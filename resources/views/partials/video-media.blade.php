{{-- picture of a film card: an uploaded film shows the video itself (first frame, plays silently on hover); a YouTube/Vimeo film shows its picture --}}
<span class="vcard__media">
  @if(!empty($v['file_url']))
    <video class="vcard__video" src="{{ $v['file_url'] }}#t=0.5" muted playsinline loop preload="metadata" aria-hidden="true" tabindex="-1"></video>
  @elseif($v['thumbnail_url'])
    <img src="{{ img_url($v['thumbnail_url'], 1280) }}" alt="" loading="lazy" decoding="async" />
  @endif
  <span class="vcard__play"><i class="fa-solid fa-play"></i></span>
</span>
