@php
    // On the homepage links are in-page anchors; on other pages ($navBase = homepage URL) they point back home.
    $base = $navBase ?? '';
    $hasDistributors = ! empty($distributors ?? []);
    $activeNav = $activeNav ?? '';
@endphp
<header class="top{{ ! empty($solidHeader) ? ' solid' : '' }}" id="top">
  <div class="wrap">
    <a class="brand" href="{{ $base }}#home" aria-label="{{ $c['brand']['name'] }} — {{ $c['tabbar']['home'] }}"><i><img src="{{ $logoUrl }}" alt=""></i><span><b>{{ $c['brand']['name'] }}</b><small>{{ $c['brand']['sub'] }}</small></span></a>
    <span class="m-title" id="mTitle">{{ $mTitle ?? $c['hero']['title_short'] }}</span>
    <nav class="nav" aria-label="القائمة">
      @foreach ($c['nav'] as $id => $label)
      @php
        $href = $id === 'distributors'
            ? (($hasDistributors && $base === '') ? '#distributors' : route('distributors'))
            : $base.'#'.$id;
      @endphp
      <a href="{{ $href }}" data-n="{{ $id }}"{!! $activeNav === $id ? ' class="on" aria-current="page"' : '' !!}>{{ $label }}</a>
      @endforeach
    </nav>
    <div class="lg-menu" id="lgMenu">
      <button class="btn b-glass lg-btn" type="button" aria-haspopup="true" aria-expanded="false" aria-controls="lgPop"><svg viewBox="0 0 24 24"><x-home.icon set="portal" name="user" /></svg>{{ $c['brand']['login_text'] }}<svg class="chev" viewBox="0 0 24 24"><path d="M6 9l6 6 6-6"/></svg></button>
      <div class="lg-pop" id="lgPop" role="menu">
        @foreach ($loginItems as $item)
        <a role="menuitem" href="{{ $item['href'] }}"{!! $item['external'] ? ' target="_blank" rel="noopener"' : '' !!}><i><svg viewBox="0 0 24 24"><x-home.icon set="portal" :name="$item['icon'] ?? 'user'" /></svg></i><span><b>{{ $item['title'] ?? '' }}</b><small>{{ $item['text'] ?? '' }}</small></span></a>
        @endforeach
      </div>
    </div>
    <a class="btn b-main" href="{{ str_starts_with($c['brand']['cta_url'], '#') ? $base.$c['brand']['cta_url'] : $c['brand']['cta_url'] }}">{{ $c['brand']['cta_text'] }}</a>
    <div class="m-act">
      <a class="lg-m" href="{{ $base }}#login" aria-label="{{ $c['brand']['login_text'] }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><x-home.icon set="portal" name="user" /></svg></a>
      <a href="{{ $wa }}" target="_blank" rel="noopener" aria-label="واتساب"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a8.5 8.5 0 0 1-12.6 7.4L3 21l1.6-5.2A8.5 8.5 0 1 1 21 12z"/></svg></a>
    </div>
  </div>
</header>
