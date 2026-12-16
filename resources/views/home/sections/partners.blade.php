{{-- Collaborators / partner logos (admin: Homepage > Collaborators), right before the "Get in Touch" band; client reference:
     a calm light band, six logos per row, all the same size box, lots of air between the rows --}}
<section class="section partners" id="collaborators" aria-label="{{ $s['title'] ?: 'Our collaborators' }}">
  <div class="container">
    @if($s['label'] || $s['title'])
    <div class="section-head center">
      @if($s['label'])<span class="section-label">{{ $s['label'] }}</span>@endif
      @if($s['title'])<h2 class="section-title">{{ $s['title'] }}</h2>@endif
    </div>
    @endif
    {{-- the number of columns follows the number of logos: 4 logos share the width equally, 5 or more fill up to 6 per row --}}
    <ul class="partners__grid" style="--pc-d:{{ min(max(1, count($s['items'])), 6) }};--pc-t:{{ min(max(1, count($s['items'])), 4) }};--pc-m:{{ min(max(1, count($s['items'])), 3) }}">
      @foreach($s['items'] as $i => $p)
        <li class="partners__item" data-reveal="up" style="--d:{{ ($i % 6) * 0.06 }}s">
          @if($p['url'])<a href="{{ $p['url'] }}" target="_blank" rel="noopener nofollow" class="partners__link">@endif
            <img src="{{ $p['logo_url'] }}" alt="{{ $p['name'] ?: 'Collaborator logo' }}" loading="lazy" decoding="async" />
          @if($p['url'])</a>@endif
        </li>
      @endforeach
    </ul>
  </div>
</section>
