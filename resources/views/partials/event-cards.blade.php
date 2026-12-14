<div class="st-list">
  @foreach($events as $i => $e)
    <a class="st-card" href="{{ $e['url'] }}" data-reveal="up" style="--d:{{ ($i % 2) * 0.1 }}s">
      <span class="st-card__media">@if($e['cover'])<img src="{{ img_url($e['cover'], 1280) }}" alt="{{ $e['title'] }}" loading="lazy" decoding="async" />@endif</span>
      <span class="st-card__title">{{ $e['title'] }}</span>
      <span class="st-card__meta">{{ collect([$e['location'], $e['date'], $e['count'].' '.\Illuminate\Support\Str::plural('photo', $e['count'])])->filter()->implode(' · ') }}</span>
    </a>
  @endforeach
</div>
