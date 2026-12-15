@php $c = $site['contact']; @endphp
@if(!empty($c['map_embed_url']))
{{-- About page: the studio's Google Maps place, large and clear, with the address and an "open in Google Maps" button --}}
<div class="map-embed map-embed--small" data-reveal="up">
  <iframe title="{{ $site['name'] }} location on Google Maps" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen src="{{ $c['map_embed_url'] }}"></iframe>
</div>
@if(!empty($c['address']))<p class="map-address"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> {{ preg_replace('/\s*\n\s*/', ', ', trim($c['address'])) }}</p>@endif
@if(!empty($c['maps_link']))<p class="map-open"><a href="{{ $c['maps_link'] }}" target="_blank" rel="noopener" class="btn btn--outline"><i class="fa-solid fa-diamond-turn-right" aria-hidden="true"></i> Get Directions</a></p>@endif
@endif
