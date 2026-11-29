@php $ct = $c['contact']; $f = $ct['form']; @endphp
<section class="contact" id="contact" data-sec="contact" data-t="{{ $ct['title_short'] }}" data-light>
  <div class="wrap">
    <span class="kick" data-rv>{{ $ct['kicker'] }}</span>
    <h2 data-rv style="--d:.08s;margin-top:12px;max-width:18ch">{{ $ct['title'] }}</h2>
    <div class="ct-grid">
      <div>
        <a class="ci" href="{{ $wa }}" target="_blank" rel="noopener" data-rv><i><svg viewBox="0 0 24 24"><path d="M21 12a8.5 8.5 0 0 1-12.6 7.4L3 21l1.6-5.2A8.5 8.5 0 1 1 21 12z"/></svg></i><span><small>{{ $ct['whatsapp_label'] }}</small><b class="ltr">{{ $ct['whatsapp_display'] }}</b></span></a>
        <a class="ci" href="tel:{{ preg_replace('/[^\d+]/', '', $ct['phone_number']) }}" data-rv style="--d:.05s"><i><svg viewBox="0 0 24 24"><path d="M22 16.9v3a2 2 0 0 1-2.2 2A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg></i><span><small>{{ $ct['phone_label'] }}</small><b class="ltr">{{ $ct['phone_display'] }}</b></span></a>
        <a class="ci" href="mailto:{{ $ct['email'] }}" data-rv style="--d:.1s"><i><svg viewBox="0 0 24 24"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="M2 7l10 7 10-7"/></svg></i><span><small>{{ $ct['email_label'] }}</small><b class="ltr">{{ $ct['email'] }}</b></span></a>
        <div class="ci" data-rv style="--d:.15s"><i><svg viewBox="0 0 24 24"><path d="M12 22s8-6.5 8-13a8 8 0 0 0-16 0c0 6.5 8 13 8 13z"/><circle cx="12" cy="9" r="3"/></svg></i><span><small>{{ $ct['address_label'] }}</small><b>{{ $ct['address'] }}</b></span></div>
        <div class="ci" data-rv style="--d:.2s"><i><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg></i><span><small>{{ $ct['hours_label'] }}</small><b>{{ $t($ct['hours']) }}</b></span></div>
      </div>
      <form class="form" id="form" data-rv style="--d:.1s">
        <h3>{{ $f['title'] }}</h3>
        <div class="r2"><label>{{ $f['label_name'] }}<input name="name" required autocomplete="name"></label><label>{{ $f['label_city'] }}<select name="city" id="citySel"></select></label></div>
        <label>{{ $f['label_role'] }}<select name="role">@foreach ($f['roles'] as $role)<option>{{ $role['text'] ?? '' }}</option>@endforeach</select></label>
        <label>{{ $f['label_msg'] }}<textarea name="msg" rows="3"></textarea></label>
        <button class="btn b-main" type="submit">{{ $f['submit'] }}</button>
        <a class="btn b-glass" id="waGo" hidden target="_blank" rel="noopener">{{ $f['ready'] }}</a>
      </form>
    </div>
  </div>
</section>