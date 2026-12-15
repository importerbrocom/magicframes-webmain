{{-- Inner-page banner. Expects $banner = [label,title,image_url] and optional $crumbs = [[label,url],...] --}}
<section class="page-banner {{ $bannerClass ?? '' }}">
  @if(!empty($banner['image_url']))
    <div class="page-banner__bg" style="--bg:url('{{ img_url($banner['image_url'], 2560) }}');--bg-sm:url('{{ img_url($banner['image_url'], 1280) }}')"></div>
  @endif
  @if(!empty($banner['video_embed']))
    {{-- Films page: a YouTube / Vimeo link plays silently on a loop, sized to cover the banner --}}
    <div class="page-banner__embedbox" aria-hidden="true">
      <iframe class="page-banner__embed" src="{{ $banner['video_embed']['src'] }}" title="" tabindex="-1" allow="autoplay; encrypted-media; picture-in-picture" referrerpolicy="strict-origin-when-cross-origin"></iframe>
    </div>
  @elseif(!empty($banner['video_url']))
    {{-- Films page: the uploaded banner video plays by itself (muted, looping) --}}
    <video class="page-banner__video" src="{{ $banner['video_url'] }}" autoplay muted loop playsinline preload="auto" aria-hidden="true" tabindex="-1"
      @if(!empty($banner['image_url'])) poster="{{ img_url($banner['image_url'], 1920) }}" @endif></video>
  @endif
  <div class="page-banner__overlay"></div>
  <div class="page-banner__content">
    @if(!empty($banner['label']))<span class="page-banner__label">{{ $banner['label'] }}</span>@endif
    <h1 class="page-banner__title">{{ $banner['title'] }}</h1>
    <p class="page-banner__crumbs">
      <a href="/">Home</a>
      @foreach(($crumbs ?? []) as [$cl, $cu])<span>/</span><a href="{{ $cu }}">{{ $cl }}</a>@endforeach
      <span>/</span>{{ $banner['crumb'] ?? $banner['title'] }}
    </p>
  </div>
</section>
