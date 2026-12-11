@php $c = $site['contact']; @endphp
@if(!empty($c['map_embed_url']))
<div class="map-embed map-embed--small" data-reveal="up">
  <iframe title="{{ $site['name'] }} location" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen src="{{ $c['map_embed_url'] }}"></iframe>
</div>
@if(!empty($c['maps_link']))<p class="map-open"><a href="{{ $c['maps_link'] }}" target="_blank" rel="noopener"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> Open the studio location in Google Maps</a></p>@endif
@endif
