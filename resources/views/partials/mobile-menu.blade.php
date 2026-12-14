<div class="mobile-menu" id="mobileMenu" role="dialog" aria-label="Menu">
  <button class="mobile-menu__close" id="mobileClose" aria-label="Close menu"><i class="fa-solid fa-xmark"></i></button>
  <ul>
    {{-- Home is not in the header bar, but always first in this menu --}}
    @if(! collect($site['menus']['mobile'])->contains('url', '/'))<li><a href="/" @if(request()->is('/')) class="active" @endif>Home</a></li>@endif
    @foreach($site['menus']['mobile'] as $m)
      @if(!empty($m['children']))
        <li class="mobile-menu__group"><span class="mobile-menu__label">{{ $m['label'] }}</span>
          <ul>@foreach($m['children'] as $c)<li><a href="{{ $c['url'] }}" @if($c['new_tab']) target="_blank" rel="noopener" @endif>{{ $c['label'] }}</a></li>@endforeach</ul>
        </li>
      @else
        <li><a href="{{ $m['url'] }}" @if($m['new_tab']) target="_blank" rel="noopener" @endif>{{ $m['label'] }}</a></li>
      @endif
    @endforeach
    @if($h['cta'])<li><a href="{{ $h['cta']['url'] }}">{{ $h['cta']['label'] }}</a></li>@endif
  </ul>
  @if($h['social_in_mobile_menu'] && $site['social'])
    @include('partials.social', ['wrapClass' => 'mobile-menu__social'])
  @endif
</div>
