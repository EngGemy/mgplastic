@extends('layouts.home')

@php
    $dc = $c['distributors'];
    $total = count($distributors);
    $featuredCount = collect($distributors)->where('featured', true)->count();
    $orbit = array_slice(array_values(array_filter($distributors, fn ($d) => $d['logo'])) ?: $distributors, 0, 6);
    $wa = 'https://wa.me/'.$whatsapp;
    $home = route('landing');
    $joinUrl = filled($dc['join_url']) ? $dc['join_url'] : $home.'#contact';
    $ver = static fn (string $file) => @filemtime(public_path($file)) ?: (@filemtime(__FILE__) ?: 1);
@endphp

@section('title', $dc['page_title'])
@section('description', $dc['page_description'])
@section('canonical', route('distributors'))

@push('head')
<link rel="stylesheet" href="{{ asset('css/distributors.css') }}?v={{ $ver('css/distributors.css') }}">
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'ItemList',
    'name' => $dc['page_heading'],
    'numberOfItems' => $total,
    'itemListElement' => collect($distributors)->take(50)->values()->map(fn ($d, $i) => array_filter([
        '@type' => 'ListItem',
        'position' => $i + 1,
        'item' => array_filter([
            '@type' => 'LocalBusiness',
            'name' => $d['name'],
            'image' => $d['logo'],
            'telephone' => $d['phone'],
            'address' => $d['city'] ? ['@type' => 'PostalAddress', 'addressLocality' => $d['city'], 'addressCountry' => 'LY'] : null,
        ]),
    ]))->all(),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
@include('website.home.header', ['navBase' => $home, 'mTitle' => $dc['title_short'], 'activeNav' => 'distributors'])

<main class="dpage">
  <section class="dh dark">
    <div class="wrap dh-grid">
      <div class="dh-txt">
        <a class="crumb" href="{{ $home }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>{{ $dc['back'] }}</a>
        <span class="kick" data-rv>{{ $dc['kicker'] }}</span>
        <h1 data-rv style="--d:.08s">{{ $dc['page_heading'] }}</h1>
        <p class="lead" data-rv style="--d:.16s">{{ $dc['page_lead'] }}</p>
        @if ($total)
        <div class="dn-stats on-dark" data-rv style="--d:.24s">
          <div class="dn-stat"><b class="ltr" data-dcount="{{ $total }}">{{ $total }}</b><span>{{ $dc['stat_distributors'] }}</span></div>
          @if (count($distributorCities))
          <div class="dn-stat"><b class="ltr" data-dcount="{{ count($distributorCities) }}">{{ count($distributorCities) }}</b><span>{{ $dc['stat_cities'] }}</span></div>
          @endif
        </div>
        @endif
      </div>
      <div class="dh-orb" aria-hidden="true">
        <i class="r r1"></i><i class="r r2"></i><i class="r r3"></i>
        <div class="orb-spin">
          @foreach ($orbit as $k => $d)
          <span class="ob" style="--a:{{ round($k / max(1, count($orbit)) * 360) }}deg"><span class="dc-logo"><b>{{ $d['initial'] }}</b>@if ($d['logo'])<img src="{{ $d['logo'] }}" alt="" loading="lazy" decoding="async" onerror="this.remove()">@endif</span></span>
          @endforeach
        </div>
        <span class="core"><img src="{{ $logoUrl }}" alt=""></span>
      </div>
    </div>
  </section>

  <section class="dl" id="list">
    @if ($total)
    <div class="dbar" id="dbar">
      <div class="wrap dbar-in">
        <div class="dbar-row">
          <label class="dsearch">
            <span class="sr">{{ $dc['search_label'] }}</span>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
            <input id="dq" type="search" placeholder="{{ $dc['search_placeholder'] }}" autocomplete="off" enterkeyhint="search" dir="rtl">
            <button type="button" id="dqx" hidden aria-label="×"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
          </label>
          @if ($featuredCount)
          <button type="button" class="dtog" id="dft" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/></svg>{{ $dc['only_featured'] }}</button>
          @endif
          <p class="dcount" id="dcount" role="status" aria-live="polite"><b class="ltr" id="dn">{{ $total }}</b> {{ $dc['count_text'] }}</p>
        </div>
        @if (count($distributorCities))
        <div class="dchips" id="dchips" role="group" aria-label="{{ $dc['stat_cities'] }}">
          <button type="button" class="on" data-city="" aria-pressed="true">{{ $dc['all_cities'] }}<em class="ltr">{{ $total }}</em></button>
          @foreach ($distributorCities as $city)
          <button type="button" data-city="{{ $city['name'] }}" aria-pressed="false">{{ $city['name'] }}<em class="ltr">{{ $city['count'] }}</em></button>
          @endforeach
        </div>
        @endif
      </div>
    </div>

    <div class="wrap">
      <div class="dgrid" id="dgrid">
        @foreach ($distributors as $i => $d)
          @include('website.distributors._card', ['d' => $d, 'dc' => $dc, 'i' => $i])
        @endforeach
      </div>
      <div class="dempty" id="dempty" hidden>
        <i><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5M8.5 11h5"/></svg></i>
        <h3>{{ $dc['empty_title'] }}</h3>
        <p>{{ $dc['empty_text'] }}</p>
        <button type="button" class="btn b-blue" id="dreset">{{ $dc['empty_reset'] }}</button>
      </div>
    </div>
    @else
    <div class="wrap">
      <div class="dempty">
        <i><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9l2-5h14l2 5M3 9v11h18V9M3 9h18M9 20v-6h6v6"/></svg></i>
        <h3>{{ $dc['none_title'] }}</h3>
        <p>{{ $dc['none_text'] }}</p>
        <a class="btn b-main" href="{{ $wa }}" target="_blank" rel="noopener">{{ $dc['whatsapp'] }}</a>
      </div>
    </div>
    @endif
  </section>

  <section class="djoin dark">
    <div class="wrap djoin-in">
      <div>
        <h2 data-rv>{{ $dc['join_title'] }}</h2>
        <p class="lead" data-rv style="--d:.1s">{{ $dc['join_text'] }}</p>
      </div>
      <a class="btn b-main" data-rv style="--d:.2s" href="{{ $joinUrl }}">{{ $dc['join_button'] }}</a>
    </div>
  </section>
</main>

@include('website.home.footer')
@endsection

@push('scripts')
<script>
(function(){var t=document.getElementById('top');function f(){t.classList.toggle('solid',scrollY>30)}f();addEventListener('scroll',f,{passive:true});})();
(function(){var m=document.getElementById('lgMenu');if(!m)return;var b=m.querySelector('.lg-btn');
b.addEventListener('click',function(e){e.stopPropagation();var o=m.classList.toggle('open');b.setAttribute('aria-expanded',o)});
document.addEventListener('click',function(e){if(!m.contains(e.target)){m.classList.remove('open');b.setAttribute('aria-expanded','false')}});
document.addEventListener('keydown',function(e){if(e.key==='Escape'){m.classList.remove('open');b.setAttribute('aria-expanded','false')}});})();
</script>
<script src="{{ asset('js/distributors.js') }}?v={{ $ver('js/distributors.js') }}"></script>
@endpush
