@php $lg = $c['login']; @endphp
<section class="lgn" id="login" data-sec="login" data-t="{{ $lg['title_short'] }}" data-light>
  <div class="wrap">
    <span class="kick" data-rv>{{ $lg['kicker'] }}</span>
    <h2 data-rv style="--d:.08s;margin-top:12px;max-width:18ch">{{ $lg['title'] }}</h2>
    <p class="lead" data-rv style="--d:.16s">{{ $lg['lead'] }}</p>
    <div class="lg-grid">
      @foreach ($loginItems as $i => $item)
      <a class="lg-card" href="{{ $item['href'] }}"{!! $item['external'] ? ' target="_blank" rel="noopener"' : '' !!} data-rv style="--d:{{ ($i + 1) * .07 }}s">
        <i><svg viewBox="0 0 24 24"><x-home.icon set="portal" :name="$item['icon'] ?? 'user'" /></svg></i>
        <b>{{ $item['title'] ?? '' }}</b>
        <p>{{ $item['text'] ?? '' }}</p>
        <span class="btn b-blue">{{ filled($item['button'] ?? null) ? $item['button'] : $lg['enter'] }}</span>
      </a>
      @endforeach
    </div>
  </div>
</section>
