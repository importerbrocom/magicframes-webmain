<section class="home-slides" id="slides" aria-label="{{ $s['title'] ?: 'Slides' }}">
  @include('partials.slides', ['slides' => $s['items']])
</section>
