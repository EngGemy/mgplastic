@php
    $city = $d['city'] ?? null;
    $blurb = filled($d['blurb'] ?? null) ? $d['blurb'] : $dc['default_blurb'];
@endphp
<div class="dcell" style="--d:{{ min($i, 8) * .06 }}s" data-name="{{ $d['name'] }}" data-city="{{ $city }}" data-featured="{{ $d['featured'] ? 1 : 0 }}" data-q="{{ $d['search'] }} {{ $blurb }}">
  <article class="dcard{{ $d['featured'] ? ' ft' : '' }}">
    <div class="dc-top">
      <span class="dc-logo"><b aria-hidden="true">{{ $d['initial'] }}</b>@if ($d['logo'])<img src="{{ $d['logo'] }}" alt="" loading="lazy" decoding="async" onerror="this.remove()">@endif</span>
      <div class="dc-id">
        <h3>{{ $d['name'] }}</h3>
        @if ($city)<p class="dc-city"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22s8-6.5 8-13a8 8 0 0 0-16 0c0 6.5 8 13 8 13z"/><circle cx="12" cy="9" r="3"/></svg>{{ $city }}</p>@endif
      </div>
    </div>
    <div class="dc-badges">
      <span class="dc-badge ok"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l2.4 2.1 3.2-.3 1 3 2.7 1.8-1 3.1 1 3.1-2.7 1.8-1 3-3.2-.3L12 22l-2.4-2.1-3.2.3-1-3L2.7 15.4l1-3.1-1-3.1 2.7-1.8 1-3 3.2.3z"/><path d="M8.5 12.3l2.4 2.4 4.6-4.9"/></svg>{{ $dc['badge'] }}</span>
      @if ($d['featured'])<span class="dc-badge star"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/></svg>{{ $dc['featured_badge'] }}</span>@endif
    </div>
    <p class="dc-text">{{ $blurb }}</p>
    <div class="dc-act">
      @if ($d['wa'])<a class="dc-wa" href="{{ $d['wa'] }}" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12a8.5 8.5 0 0 1-12.6 7.4L3 21l1.6-5.2A8.5 8.5 0 1 1 21 12z"/></svg>{{ $dc['whatsapp'] }}</a>@endif
      @if ($d['tel'])<a class="dc-ic" href="tel:{{ $d['tel'] }}" aria-label="{{ $dc['call'] }} {{ $d['name'] }}" title="{{ $d['phone'] }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg></a>@endif
      @if ($d['map'])<a class="dc-ic" href="{{ $d['map'] }}" target="_blank" rel="noopener" aria-label="{{ $dc['location'] }} {{ $d['name'] }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6l6-3 6 3 6-3v15l-6 3-6-3-6 3z"/><path d="M9 3v15M15 6v15"/></svg></a>@endif
    </div>
  </article>
</div>
