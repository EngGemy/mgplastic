@php $n = $c['network']; @endphp
<section class="net" id="network" data-sec="network" data-t="{{ $n['title_short'] }}" data-light>
  <div class="wrap">
    <span class="kick" data-rv>{{ $n['kicker'] }}</span>
    <h2 data-rv style="--d:.08s;margin-top:12px;max-width:16ch">{{ $n['title'] }}</h2>
    <p class="lead" data-rv style="--d:.16s">{{ $n['lead'] }}</p>
    <div class="chain" id="chain">
      <svg class="track" viewBox="0 0 100 6" preserveAspectRatio="none"><line x1="0" y1="3" x2="100" y2="3" stroke="#D5DDEA" stroke-width="3" vector-effect="non-scaling-stroke" stroke-linecap="round"/><line id="chainFill" x1="100" y1="3" x2="100" y2="3" stroke="#1FA853" stroke-width="3" vector-effect="non-scaling-stroke" stroke-linecap="round"/></svg>
      <span class="coin" id="coin">{{ $n['coin'] }}</span>
      @foreach (array_slice($n['nodes'], 0, 4) as $node)
      <div class="node"><div class="n"><svg viewBox="0 0 24 24"><x-home.icon set="node" :name="$node['icon'] ?? 'factory'" /></svg></div><b>{{ $node['title'] ?? '' }}</b><span>{{ $node['sub'] ?? '' }}</span></div>
      @endforeach
    </div>
    <div class="deal">
      <div class="pts" data-rv>
        <h3>{{ $n['points_title'] }}</h3>
        <div class="big">{{ $n['points_value'] }} <span style="font-size:.4em">{{ $n['points_unit'] }}</span></div>
        <p>{{ $n['points_text'] }}</p>
        <table>
          @foreach ($n['points_rows'] as $row)
          <tr><td>{{ $t($row['label'] ?? '') }}</td><td class="ltr">{{ $row['value'] ?? '' }}</td></tr>
          @endforeach
        </table>
      </div>
      <div class="portals">
        @foreach ($n['portals'] as $i => $portal)
        <a class="portal" href="{{ filled($portal['url'] ?? null) ? $portal['url'] : ([$loginUrls['distributor'], $loginUrls['trader'], $loginUrls['plumber']][$i] ?? $portalUrl) }}" target="_blank" rel="noopener" data-rv style="--d:{{ ($i + 1) * .06 }}s"><i><svg viewBox="0 0 24 24"><x-home.icon set="portal" :name="$portal['icon'] ?? 'user'" /></svg></i><span><b>{{ $portal['title'] ?? '' }}</b><span>{{ $portal['text'] ?? '' }}</span></span><span class="go">‹</span></a>
        @endforeach
      </div>
    </div>
  </div>
</section>