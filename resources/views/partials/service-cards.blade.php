<div class="services__grid">
  @foreach($services as $i => $svc)
    @php($photo = $svc['background_url'] ? img_url($svc['background_url'], 800) : ($svc['image_url'] ? img_url($svc['image_url'], 800) : null))
    <a class="service service--photo{{ $photo ? '' : ' service--tone' }}" href="/services/{{ $svc['slug'] }}" data-reveal="up" style="--d:{{ ($i % 4) * 0.12 }}s">
      @if($photo)<img class="service__bg" src="{{ $photo }}" alt="" loading="lazy" decoding="async" style="object-position:{{ $svc['background_url'] ? (int) ($svc['background_x'] ?? 50) : 50 }}% {{ $svc['background_url'] ? (int) ($svc['background_y'] ?? 50) : 50 }}%" />@endif
      @unless($photo)<span class="service__icon"><i class="{{ $svc['icon'] ?: 'fa-solid fa-wand-magic-sparkles' }}"></i></span>@endunless
      <span class="service__panel">
        <h3>{{ $svc['title'] }}</h3>
        @if($svc['short_description'])<p>{{ $svc['short_description'] }}</p>@endif
        <span class="service__more">Learn more <i class="fa-solid fa-arrow-right"></i></span>
      </span>
    </a>
  @endforeach
</div>
