@if($h['visible'])
@php
    $styleClass = match ($h['background_style']) { 'cream' => 'header--cream', 'transparent_on_top' => 'header--transparent', default => '' };
    $a = fn ($m, $cls) => '<a href="'.e($m['url']).'" class="'.$cls.(nav_active($m['url']) ? ' active' : '').'"'.($m['new_tab'] ? ' target="_blank" rel="noopener"' : '').'>'.e($m['label']).'</a>';
    // a menu item with sub-items is a dropdown (hover or click to open)
    $link = fn ($m) => empty($m['children'])
        ? '<li>'.$a($m, 'nav__link').'</li>'
        : '<li class="nav__drop"><button type="button" class="nav__link nav__drop-btn'.(collect($m['children'])->contains(fn ($c) => nav_active($c['url'])) ? ' active' : '').'" aria-expanded="false" aria-haspopup="true">'.e($m['label']).' <i class="fa-solid fa-chevron-down" aria-hidden="true"></i></button>'
            .'<ul class="nav__sub">'.collect($m['children'])->map(fn ($c) => '<li>'.$a($c, 'nav__sub-link').'</li>')->implode('').'</ul></li>';
@endphp
<header class="header {{ $styleClass }} {{ $h['sticky'] ? '' : 'header--static' }}" id="header" data-style="{{ $h['background_style'] }}">
  <div class="header__inner">
    <div class="header__left">
      @if($h['cta'])<a href="{{ $h['cta']['url'] }}" class="rsvp-btn">{{ $h['cta']['label'] }}</a>@endif
      <nav class="nav" aria-label="Primary"><ul>{!! collect($site['menus']['left'])->map($link)->implode('') !!}</ul></nav>
    </div>
    <a href="/" class="logo-badge" aria-label="{{ $site['name'] }} home">
      <img class="logo-img" src="{{ img_url($h['logo_url'], 600) }}" alt="{{ $h['logo_alt'] }}" />
    </a>
    <div class="header__right">
      <nav class="nav" aria-label="Secondary"><ul>{!! collect($site['menus']['right'])->map($link)->implode('') !!}</ul></nav>
      <button class="burger" id="burger" aria-label="Open menu" aria-controls="mobileMenu" aria-expanded="false"><span></span><span></span><span></span></button>
    </div>
  </div>
</header>
@endif
