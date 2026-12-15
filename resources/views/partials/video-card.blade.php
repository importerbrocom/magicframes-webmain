<a class="vcard" href="/videos?play={{ $v['slug'] }}" data-video data-slug="{{ $v['slug'] }}"
   data-title="{{ $v['title'] }}" data-desc="{{ $v['description'] }}" data-embed="{{ $v['embed_url'] }}" data-file="{{ $v['file_url'] }}" data-poster="{{ $v['thumbnail_url'] }}" data-cat="{{ $v['category']['name'] ?? '' }}">
  @include('partials.video-media')
  <span class="vcard__title">{{ $v['title'] }}</span>
  @if(!empty($v['category']))<span class="vcard__cat">{{ $v['category']['name'] }}</span>@endif
  @if($v['description'])<span class="vcard__desc">{{ \Illuminate\Support\Str::limit($v['description'], 110) }}</span>@endif
  <span class="vcard__go"><i class="fa-solid fa-play"></i> Play</span>
</a>
