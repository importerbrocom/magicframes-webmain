@php
  $ig = app(\App\Services\InstagramFeed::class);
  $igPosts = array_slice($ig->posts(), 0, \App\Services\InstagramFeed::SHOWN);   // 4 rows of 3
  $igName = $ig->username();
  $igUrl = $site['social']['instagram'] ?? ($igName ? 'https://www.instagram.com/'.$igName.'/' : null);
@endphp
@if($igUrl || $igPosts)
{{-- Instagram: account name, the 12 latest posts (4 rows of 3), "Follow On Instagram" --}}
<section class="section ig-feed" id="instagram">
  <div class="container">
    <div class="ig-feed__head">
      <a class="ig-feed__avatar" @if($igUrl) href="{{ $igUrl }}" target="_blank" rel="noopener noreferrer" @endif aria-label="Instagram"><i class="fa-brands fa-instagram" aria-hidden="true"></i></a>
      @if($igName)<a class="ig-feed__name" @if($igUrl) href="{{ $igUrl }}" target="_blank" rel="noopener noreferrer" @endif>{{ $igName }}</a>
      @else<span class="ig-feed__name">{{ $s['title'] ?: 'On Instagram' }}</span>@endif
    </div>
  </div>
    @if($igPosts)
      <div class="ig-feed__grid">
        @foreach($igPosts as $i => $post)
          <a class="ig-feed__tile" href="{{ $post['permalink'] }}" target="_blank" rel="noopener noreferrer"
             aria-label="{{ $post['caption'] ?: 'View this post on Instagram' }}">
            <img src="{{ \App\Services\InstagramFeed::url($post['image']) }}" alt="{{ $post['caption'] ?: 'Instagram post' }}" loading="lazy" decoding="async" width="320" height="320" />
            @if(!empty($post['album']))<span class="ig-feed__badge" aria-hidden="true"><i class="fa-regular fa-clone"></i></span>
            @elseif($post['video'])<span class="ig-feed__badge" aria-hidden="true"><i class="fa-solid fa-play"></i></span>@endif
            <span class="ig-feed__over" aria-hidden="true"><i class="fa-brands fa-instagram"></i></span>
          </a>
        @endforeach
      </div>
    @endif
  <div class="container">
    <div class="ig-feed__actions">
      @if($igUrl)<a class="ig-feed__btn" href="{{ $igUrl }}" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-instagram" aria-hidden="true"></i> {{ $s['button_label'] ?: 'Follow On Instagram' }}</a>@endif
    </div>
  </div>
</section>
@endif
