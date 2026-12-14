@php
  $ig = app(\App\Services\InstagramFeed::class);
  $igPosts = $ig->posts();
  $igFirst = $ig->limit();
  $igName = $ig->username();
  $igUrl = $site['social']['instagram'] ?? ($igName ? 'https://www.instagram.com/'.$igName.'/' : null);
@endphp
@if($igUrl || $igPosts)
{{-- Instagram: account name, 3-column grid of the latest posts, "Load More" and "Follow On Instagram" --}}
<section class="section ig-feed" id="instagram">
  <div class="container">
    <div class="ig-feed__head">
      <a class="ig-feed__avatar" @if($igUrl) href="{{ $igUrl }}" target="_blank" rel="noopener noreferrer" @endif aria-label="Instagram"><i class="fa-brands fa-instagram" aria-hidden="true"></i></a>
      @if($igName)<a class="ig-feed__name" @if($igUrl) href="{{ $igUrl }}" target="_blank" rel="noopener noreferrer" @endif>{{ $igName }}</a>
      @else<span class="ig-feed__name">{{ $s['title'] ?: 'On Instagram' }}</span>@endif
    </div>
    @if($igPosts)
      <div class="ig-feed__grid" data-ig-grid data-step="{{ $igFirst }}">
        @foreach($igPosts as $i => $post)
          <a class="ig-feed__tile" href="{{ $post['permalink'] }}" target="_blank" rel="noopener noreferrer" @if($i >= $igFirst) hidden @endif
             aria-label="{{ $post['caption'] ?: 'View this post on Instagram' }}">
            <img src="{{ \App\Services\InstagramFeed::url($post['image']) }}" alt="{{ $post['caption'] ?: 'Instagram post' }}" loading="lazy" decoding="async" width="320" height="320" />
            @if(!empty($post['album']))<span class="ig-feed__badge" aria-hidden="true"><i class="fa-regular fa-clone"></i></span>
            @elseif($post['video'])<span class="ig-feed__badge" aria-hidden="true"><i class="fa-solid fa-play"></i></span>@endif
            <span class="ig-feed__over" aria-hidden="true"><i class="fa-brands fa-instagram"></i></span>
          </a>
        @endforeach
      </div>
    @endif
    <div class="ig-feed__actions">
      @if(count($igPosts) > $igFirst)<button type="button" class="ig-feed__btn ig-feed__btn--dark" data-ig-more>Load More</button>@endif
      @if($igUrl)<a class="ig-feed__btn" href="{{ $igUrl }}" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-instagram" aria-hidden="true"></i> {{ $s['button_label'] ?: 'Follow On Instagram' }}</a>@endif
    </div>
  </div>
</section>
@endif
