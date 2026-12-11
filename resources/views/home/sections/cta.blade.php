{{-- Same design as the About page "Get in Touch" block (partials/blocks.blade.php, type cta) --}}
<section class="section block block--cta" style="background:var(--cream-2)"><div class="container center" data-reveal="up">
  @if($s['label'])<span class="section-label">{{ $s['label'] }}</span>@endif
  @if($s['title'])<h2 class="section-title">{{ $s['title'] }}</h2>@endif
  @if($s['body'])<div class="prose">{!! paragraphs($s['body']) !!}</div>@endif
  <a href="{{ $s['button_url'] ?: '/contact' }}" class="btn">{{ $s['button_label'] ?: 'Get in Touch' }}</a>
</div></section>
