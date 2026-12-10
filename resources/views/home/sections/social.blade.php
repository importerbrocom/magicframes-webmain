@php $igPosts = app(\App\Services\InstagramFeed::class)->posts(); @endphp
@if(!empty($site['social']['instagram']) || $igPosts)
<section class="section social-band">
  <div class="container center">
    <div class="section-head center">
      @if($s['label'])<span class="section-label">{{ $s['label'] }}</span>@endif
      <h2 class="section-title">{{ $s['title'] ?: 'On Instagram' }}</h2>
      @if($s['body'])<p class="section-lead">{{ $s['body'] }}</p>@endif
    </div>
    @if($igPosts)
      @php $igSlides = array_chunk($igPosts, 4); @endphp
      <div class="swipe ig-swipe" data-carousel>
        <div class="swipe__track" data-carousel-track tabindex="0" aria-label="Instagram posts, swipe or use the arrow keys to see more">
        @foreach($igSlides as $slide)
        <div class="swipe__page">
        @foreach($slide as $i => $post)
          <a class="ig-tile" href="{{ $post['permalink'] }}" target="_blank" rel="noopener noreferrer" data-reveal="up" style="--d:{{ $i * 0.08 }}s"
             aria-label="{{ $post['caption'] ?: 'View this post on Instagram' }}">
            <img src="{{ \App\Services\InstagramFeed::url($post['image']) }}" alt="{{ $post['caption'] ?: 'Instagram post' }}" loading="lazy" width="320" height="320" />
            <span class="ig-tile__over"><i class="fa-brands fa-instagram"></i></span>
            @if($post['video'])<span class="ig-tile__badge" aria-hidden="true"><i class="fa-solid fa-play"></i></span>@endif
          </a>
        @endforeach
        </div>
        @endforeach
        </div>
        @if(count($igSlides) > 1)
        <div class="swipe__nav">
          <button type="button" class="swipe__arrow" data-carousel-prev aria-label="Previous posts" disabled><i class="fa-solid fa-arrow-left-long" aria-hidden="true"></i></button>
          <div class="swipe__status">
            <span class="swipe__count"><b data-carousel-current>01</b> / <span>{{ str_pad(count($igSlides), 2, '0', STR_PAD_LEFT) }}</span></span>
            <span class="swipe__bar" aria-hidden="true"><i data-carousel-bar style="width:{{ round(100 / count($igSlides), 2) }}%"></i></span>
          </div>
          <button type="button" class="swipe__arrow" data-carousel-next aria-label="Next posts"><i class="fa-solid fa-arrow-right-long" aria-hidden="true"></i></button>
        </div>
        <p class="swipe__hint" aria-hidden="true"><span class="swipe__hint--touch"><i class="fa-regular fa-hand-pointer"></i> Swipe left or right to see more</span><span class="swipe__hint--mouse"><i class="fa-solid fa-arrows-left-right"></i> Drag, scroll sideways or use the arrows to see more</span></p>
        @endif
      </div>
    @endif
    @if(!empty($site['social']['instagram']))
      <a href="{{ $site['social']['instagram'] }}" class="btn btn--outline ig-follow" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-instagram"></i>&nbsp; {{ $s['button_label'] ?: 'Follow us' }}</a>
    @endif
  </div>
</section>
@endif
