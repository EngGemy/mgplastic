@if (! empty($distributors))
@php
    $dc = $c['distributors'];
    $total = count($distributors);
    $showcase = array_slice($distributors, 0, 6);
    $reps = max(1, (int) ceil(12 / $total));
    $strip = array_merge(...array_fill(0, $reps, $distributors));
    $rows = [$strip, array_reverse($strip)];
@endphp
<section class="dn" id="distributors" data-sec="distributors" data-t="{{ $dc['title_short'] }}" data-light>
  <div class="wrap">
    <div class="dn-head">
      <div>
        <span class="kick" data-rv>{{ $dc['kicker'] }}</span>
        <h2 data-rv style="--d:.08s;margin-top:12px;max-width:16ch">{{ $dc['title'] }}</h2>
        <p class="lead" data-rv style="--d:.16s">{{ $dc['lead'] }}</p>
      </div>
      <div class="dn-stats" data-rv style="--d:.2s">
        <div class="dn-stat"><b class="ltr" data-dcount="{{ $total }}">{{ $total }}</b><span>{{ $dc['stat_distributors'] }}</span></div>
        @if (count($distributorCities))
        <div class="dn-stat"><b class="ltr" data-dcount="{{ count($distributorCities) }}">{{ count($distributorCities) }}</b><span>{{ $dc['stat_cities'] }}</span></div>
        @endif
      </div>
    </div>
  </div>

  <div class="mq" role="group" aria-label="{{ $dc['marquee_label'] }}">
    @foreach ($rows as $r => $row)
    <div class="mq-row{{ $r ? ' rev' : '' }}">
      @foreach ([0, 1] as $copy)
      <div class="mq-track"{!! $copy ? ' aria-hidden="true"' : '' !!}>
        @foreach ($row as $d)
        <a class="mq-chip" href="{{ route('distributors', array_filter(['city' => $d['city']])) }}"{!! $copy ? ' tabindex="-1"' : '' !!}>
          <span class="dc-logo sm"><b aria-hidden="true">{{ $d['initial'] }}</b>@if ($d['logo'])<img src="{{ $d['logo'] }}" alt="" decoding="async" onerror="this.remove()">@endif</span>
          <span class="mq-t"><b>{{ $d['name'] }}</b>@if ($d['city'])<small>{{ $d['city'] }}</small>@endif</span>
        </a>
        @endforeach
      </div>
      @endforeach
    </div>
    @endforeach
  </div>

  <div class="wrap">
    <div class="dgrid">
      @foreach ($showcase as $i => $d)
        @include('website.distributors._card', ['d' => $d, 'dc' => $dc, 'i' => $i])
      @endforeach
    </div>
    <div class="dn-foot" data-rv>
      @if (count($distributorCities))
      <div class="dn-cities" aria-label="{{ $dc['stat_cities'] }}">
        @foreach (array_slice($distributorCities, 0, 8) as $city)
        <a href="{{ route('distributors', ['city' => $city['name']]) }}">{{ $city['name'] }}<em class="ltr">{{ $city['count'] }}</em></a>
        @endforeach
      </div>
      @endif
      <a class="btn b-blue" href="{{ route('distributors') }}">{{ $dc['cta'] }}<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M11 6l-6 6 6 6"/></svg></a>
    </div>
  </div>
</section>
@endif
