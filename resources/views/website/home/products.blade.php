@php $p = $c['products']; $eu = $p['systems']['eu']; $us = $p['systems']['us']; @endphp
<section class="prod" id="products" data-sec="products" data-t="{{ $p['title_short'] }}" data-light>
  <div class="wrap">
    <div class="p-head">
      <div>
        <span class="kick" data-rv>{{ $p['kicker'] }}</span>
        <h2 data-rv style="--d:.08s">{{ $p['title'] }}</h2>
      </div>
      <div class="sys" id="sys" role="tablist" data-rv style="--d:.16s">
        <span class="pill"></span>
        <button role="tab" class="on" data-s="eu"><b>{{ $eu['name'] }}</b><small>{{ $t($eu['small']) }}</small></button>
        <button role="tab" data-s="us"><b>{{ $us['name'] }}</b><small>{{ $t($us['small']) }}</small></button>
      </div>
    </div>
    <div class="sys-meta" id="sysMeta" data-rv></div>
    <div class="comb" id="comb"></div>
    <div class="cat-cta">
      <a class="btn b-blue" href="{{ $p['catalog_url'] }}" target="_blank" rel="noopener">{{ $t($p['catalog_text']) }}</a>
      <a class="btn b-light" href="{{ $p['quote_url'] }}">{{ $p['quote_text'] }}</a>
    </div>
  </div>
</section>