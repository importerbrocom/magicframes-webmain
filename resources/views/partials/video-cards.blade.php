<div class="vgrid">
  @foreach($videos as $i => $v)
    <a class="vcard" data-reveal="up" style="--d:{{ ($i % 3) * 0.1 }}s" href="/videos?play={{ $v['slug'] }}" aria-label="Play {{ $v['title'] }}">
      @include('partials.video-media')
      <span class="vcard__title">{{ $v['title'] }}</span>
      @if(!empty($v['category']))<span class="vcard__cat">{{ $v['category']['name'] }}</span>@endif
    </a>
  @endforeach
</div>
