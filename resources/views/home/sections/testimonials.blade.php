@php
  $googleSummary = app(\App\Services\GoogleReviews::class)->summary();
  $hasGoogle = collect($s['items'])->contains(fn ($t) => ($t['source'] ?? 'manual') === 'google');
@endphp
<section class="testi" id="testimonials">
  <div class="testi__bg" data-parallax="0.15" @if($s['image_url']) style="--bg:url('{{ img_url($s['image_url'], 2560) }}');--bg-sm:url('{{ img_url($s['image_url'], 1280) }}')" @endif></div>
  <div class="testi__overlay"></div>
  <div class="container">
    <div class="section-head center light">
      @if($s['label'])<span class="section-label">{{ $s['label'] }}</span>@endif
      <h2 class="section-title">{{ $s['title'] ?: 'Google Reviews' }}</h2>
      @if($hasGoogle && $googleSummary)
        <a class="g-rating" href="{{ $googleSummary['url'] }}" target="_blank" rel="noopener noreferrer">
          @include('partials.google-g')
          <strong>{{ number_format($googleSummary['rating'], 1) }}</strong>
          <span class="g-rating__stars" aria-hidden="true">{!! str_repeat('<i class="fa-solid fa-star"></i>', (int) round($googleSummary['rating'])) !!}</span>
          @if($googleSummary['count'])<span class="g-rating__count">{{ $googleSummary['count'] }} Google reviews</span>@endif
        </a>
      @endif
    </div>
    <div class="slider" id="slider">
      <div class="slider__track" id="sliderTrack">
        @foreach($s['items'] as $t)
          @php $isGoogle = ($t['source'] ?? 'manual') === 'google'; $long = mb_strlen($t['body']) > 420; @endphp
          <figure class="slide {{ $isGoogle ? 'slide--google' : '' }}">
            @if($t['photo_url'])<img class="slide__photo" src="{{ $isGoogle ? $t['photo_url'] : img_url($t['photo_url'], 320) }}" alt="{{ $t['client_name'] }}" loading="lazy" referrerpolicy="no-referrer" />@else<i class="fa-solid fa-quote-right slide__mark"></i>@endif
            <div class="slide__stars" aria-label="{{ $t['rating'] }} out of 5 stars">{!! str_repeat('<i class="fa-solid fa-star"></i>', $t['rating']) !!}</div>
            <blockquote>{{ $long ? \Illuminate\Support\Str::limit($t['body'], 420) : $t['body'] }}@if($long && $isGoogle && $t['review_url']) <a class="slide__more" href="{{ $t['review_url'] }}" target="_blank" rel="noopener noreferrer">Read more</a>@endif</blockquote>
            <figcaption>
              @if($isGoogle && $t['author_url'])<strong><a href="{{ $t['author_url'] }}" target="_blank" rel="noopener noreferrer">{{ $t['client_name'] }}</a></strong>@else<strong>{{ $t['client_name'] }}</strong>@endif
              @if($isGoogle || ! $t['client_role'])<span class="slide__source">@if(($t['platform'] ?? 'Google') === 'Google')@include('partials.google-g') @endif{{ $t['platform'] ?: 'Google' }} review @if($t['when'])· {{ $t['when'] }}@endif</span>@else<span>{{ $t['client_role'] }}</span>@endif
            </figcaption>
          </figure>
        @endforeach
      </div>
      <div class="slider__dots" id="sliderDots"></div>
    </div>
    @if($hasGoogle && $googleSummary && $googleSummary['url'])
      <div class="center g-all"><a class="btn btn--light" href="{{ $googleSummary['url'] }}" target="_blank" rel="noopener noreferrer">Read all reviews on Google</a></div>
    @endif
  </div>
</section>
