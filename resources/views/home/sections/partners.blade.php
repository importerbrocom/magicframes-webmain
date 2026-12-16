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
    {{-- the logos fill the width equally: as many columns as logos (up to 6 on desktop, 4 on tablets, 3 on phones), last row centred --}}
    @php $n = max(1, count($s['items'])); @endphp
    <ul class="partners__grid" style="--pc-d:{{ min($n, 6) }};--pc-t:{{ min($n, 4) }};--pc-m:{{ min($n, 3) }}">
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
