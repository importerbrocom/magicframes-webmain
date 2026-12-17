<div class="services__grid">
  @foreach($services as $i => $svc)
    @php($bg = $svc['background_url'] ? img_url($svc['background_url'], 800) : null)
    <a class="service{{ $bg ? ' service--photo' : '' }}" href="/services/{{ $svc['slug'] }}" data-reveal="up" style="--d:{{ ($i % 4) * 0.12 }}s">
      @if($bg)<img class="service__bg" src="{{ $bg }}" alt="" loading="lazy" decoding="async" style="object-position:{{ (int) ($svc['background_x'] ?? 50) }}% {{ (int) ($svc['background_y'] ?? 50) }}%" />@endif
      @if(! $bg)
        @if($svc['image_url'])
          <span class="service__thumb"><img src="{{ img_url($svc['image_url'], 800) }}" alt="" loading="lazy" /></span>
        @else
          <span class="service__icon"><i class="{{ $svc['icon'] ?: 'fa-solid fa-wand-magic-sparkles' }}"></i></span>
        @endif
      @endif
      @if($bg)<span class="service__panel">@endif
      <h3>{{ $svc['title'] }}</h3>
      @if($svc['short_description'])<p>{{ $svc['short_description'] }}</p>@endif
      <span class="service__more">Learn more <i class="fa-solid fa-arrow-right"></i></span>
      @if($bg)</span>@endif
    </a>
  @endforeach
</div>
