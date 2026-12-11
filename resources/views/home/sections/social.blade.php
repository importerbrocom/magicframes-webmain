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
      {{-- One row of posts: 4 visible on computers, 3 on phones. ← moves one row left, → one row right. --}}
      <div class="ig-swipe" data-carousel>
        <button type="button" class="swipe__arrow ig-swipe__arrow" data-carousel-prev aria-label="Previous posts" disabled><i class="fa-solid fa-arrow-left-long" aria-hidden="true"></i></button>
        <div class="swipe__track ig-swipe__track" data-carousel-track tabindex="0" aria-label="Instagram posts, swipe or use the arrows to see more">
        @foreach($igPosts as $i => $post)
          <a class="ig-tile" href="{{ $post['permalink'] }}" target="_blank" rel="noopener noreferrer"
             aria-label="{{ $post['caption'] ?: 'View this post on Instagram' }}">
            <img src="{{ \App\Services\InstagramFeed::url($post['image']) }}" alt="{{ $post['caption'] ?: 'Instagram post' }}" loading="lazy" width="320" height="320" />
            <span class="ig-tile__over"><i class="fa-brands fa-instagram"></i></span>
            @if($post['video'])<span class="ig-tile__badge" aria-hidden="true"><i class="fa-solid fa-play"></i></span>@endif
          </a>
        @endforeach
        </div>
        <button type="button" class="swipe__arrow ig-swipe__arrow" data-carousel-next aria-label="Next posts"><i class="fa-solid fa-arrow-right-long" aria-hidden="true"></i></button>
      </div>
    @endif
    @if(!empty($site['social']['instagram']))
      <a href="{{ $site['social']['instagram'] }}" class="btn btn--outline ig-follow" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-instagram"></i>&nbsp; {{ $s['button_label'] ?: 'Follow us' }}</a>
    @endif
  </div>
</section>
@endif
