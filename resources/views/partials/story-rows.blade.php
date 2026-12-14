{{-- photo rows: a landscape photo stands alone; portrait photos sit side by side, 2 then 3 per row. Click opens the lightbox. --}}
<div class="story-gallery" id="gallery" data-gallery data-page="1" data-last="1">
  @php
    $rows = []; $buf = []; $want = 2;
    foreach ($photos as $p) {
      if (($p['width'] ?? 0) > ($p['height'] ?? 0)) { $rows[] = collect([$p]); continue; }
      $buf[] = $p;
      if (count($buf) === $want) { $rows[] = collect($buf); $buf = []; $want = $want === 2 ? 3 : 2; }
    }
    if ($buf) { $rows[] = collect($buf); }
  @endphp
  @foreach($rows as $row)
    <div class="story-gallery__row {{ $row->count() > 1 ? 'story-gallery__row--pair' : '' }}">
      @foreach($row as $img)@include('partials.story-photo', ['img' => $img, 'wide' => $row->count() === 1])@endforeach
    </div>
  @endforeach
</div>
