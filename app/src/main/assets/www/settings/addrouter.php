<?php
/*
 *  Mikhmon - Ajouter un routeur (assistant moderne : scan reseau + connexion auto)
 */
session_start();
error_reporting(0);

if (!isset($_SESSION["mikhmon"])) {
  header("Location:../admin.php?id=login");
} else {
  if (empty($_SESSION['ar_token'])) {
    $_SESSION['ar_token'] = md5(uniqid(mt_rand(), true)) . md5(uniqid(mt_rand(), true));
  }
  $arToken = $_SESSION['ar_token'];
}
?>
<style>
.ar{--ar-bg:#0b1426;--ar-panel:#121f38;--ar-panel2:#182846;--ar-line:#223457;--ar-txt:#e8eefc;--ar-mut:#93a4c7;--ar-a:#3ee6c4;--ar-b:#8b7bff;--ar-red:#ff7a90;--ar-yel:#ffc857;color:var(--ar-txt);font-family:Sora,system-ui,sans-serif}
.ar *{box-sizing:border-box}
.ar-hero{position:relative;overflow:hidden;border:1px solid var(--ar-line);border-radius:22px;padding:28px 30px;margin-bottom:18px;background:radial-gradient(900px 300px at 90% -20%,rgba(139,123,255,.35),transparent 60%),radial-gradient(700px 300px at 0% 120%,rgba(62,230,196,.25),transparent 60%),var(--ar-panel)}
.ar-hero h2{margin:0 0 6px;font-size:24px;font-weight:700;letter-spacing:-.3px}
.ar-hero p{margin:0;color:var(--ar-mut);font-size:14px;max-width:680px}
.ar-steps{display:flex;gap:10px;margin-bottom:16px;flex-wrap:wrap}
.ar-step{display:flex;align-items:center;gap:8px;padding:6px 12px;border-radius:999px;background:rgba(255,255,255,.04);border:1px solid var(--ar-line);font-size:12px;color:var(--ar-mut);transition:.25s}
.ar-step b{display:inline-grid;place-items:center;width:20px;height:20px;border-radius:50%;background:var(--ar-line);color:var(--ar-txt);font-size:11px}
.ar-step.on{color:var(--ar-txt);border-color:var(--ar-a)}
.ar-step.on b{background:linear-gradient(135deg,var(--ar-a),var(--ar-b));color:#06101f}
.ar-grid{display:grid;grid-template-columns:1.15fr 1fr;gap:18px}
@media(max-width:900px){.ar-grid{grid-template-columns:1fr}.ar-hero{padding:20px}}
.ar-card{background:var(--ar-panel);border:1px solid var(--ar-line);border-radius:20px;padding:22px}
.ar-card h3{margin:0 0 4px;font-size:16px;font-weight:600}
.ar-sub{color:var(--ar-mut);font-size:13px;margin:0 0 16px}
.ar-scanbox{display:flex;align-items:center;gap:18px;flex-wrap:wrap}
.ar-radar{position:relative;width:74px;height:74px;flex:none;border-radius:50%;background:radial-gradient(circle,rgba(62,230,196,.18),rgba(62,230,196,.03) 70%);border:1px solid rgba(62,230,196,.35)}
.ar-radar:before,.ar-radar:after{content:"";position:absolute;inset:0;border-radius:50%;border:1px solid rgba(62,230,196,.5);opacity:0}
.ar-radar i{position:absolute;left:50%;top:50%;width:8px;height:8px;margin:-4px;border-radius:50%;background:var(--ar-a);box-shadow:0 0 12px var(--ar-a)}
.ar-radar.on:before{animation:arping 1.6s ease-out infinite}
.ar-radar.on:after{animation:arping 1.6s ease-out .8s infinite}
@keyframes arping{0%{transform:scale(.3);opacity:.9}100%{transform:scale(1.5);opacity:0}}
.ar-btn{appearance:none;border:0;cursor:pointer;border-radius:12px;padding:12px 20px;font:600 14px Sora,system-ui,sans-serif;color:#06101f;background:linear-gradient(135deg,var(--ar-a),var(--ar-b));transition:transform .15s,opacity .15s}
.ar-btn:hover{transform:translateY(-1px)}
.ar-btn[disabled]{opacity:.55;cursor:wait;transform:none}
.ar-btn.ghost{background:transparent;color:var(--ar-txt);border:1px solid var(--ar-line)}
.ar-range{display:flex;gap:8px;align-items:center;margin:16px 0 4px;flex-wrap:wrap}
.ar-range label{font-size:12px;color:var(--ar-mut)}
.ar input.ar-in{width:100%;background:#0e1a31;color:var(--ar-txt);border:1px solid var(--ar-line);border-radius:12px;padding:11px 13px;font:14px Sora,system-ui,sans-serif;outline:0;transition:border-color .2s}
.ar input.ar-in:focus{border-color:var(--ar-a)}
.ar-range input.ar-in{max-width:240px}
.ar-list{margin-top:14px;display:grid;gap:10px}
.ar-dev{display:flex;align-items:center;gap:14px;padding:14px;border:1px solid var(--ar-line);border-radius:16px;background:var(--ar-panel2);cursor:pointer;transition:.2s;text-align:left;color:inherit;width:100%;font-family:inherit}
.ar-dev:hover,.ar-dev.sel{border-color:var(--ar-a);transform:translateY(-2px)}
.ar-ico{flex:none;width:42px;height:42px;border-radius:12px;display:grid;place-items:center;background:rgba(62,230,196,.12);color:var(--ar-a);font-size:18px}
.ar-dev .t{font-weight:600;font-size:14px}
.ar-dev .s{font-size:12px;color:var(--ar-mut);margin-top:2px}
.ar-tags{margin-left:auto;display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end}
.ar-tag{font-size:10px;padding:3px 8px;border-radius:999px;background:rgba(139,123,255,.18);color:#c8c0ff;white-space:nowrap}
.ar-tag.ok{background:rgba(62,230,196,.16);color:var(--ar-a)}
.ar-tag.warn{background:rgba(255,200,87,.16);color:var(--ar-yel)}
.ar-msg{margin-top:14px;padding:12px 14px;border-radius:12px;font-size:13px;display:none}
.ar-msg.err{display:block;background:rgba(255,122,144,.12);border:1px solid rgba(255,122,144,.4);color:#ffc2cc}
.ar-msg.info{display:block;background:rgba(139,123,255,.12);border:1px solid rgba(139,123,255,.35);color:#d6d1ff}
.ar-link{background:none;border:0;color:var(--ar-a);cursor:pointer;font:13px Sora,system-ui,sans-serif;padding:0;margin-top:14px;text-decoration:underline}
.ar-field{margin-bottom:14px}
.ar-field label{display:block;font-size:12px;color:var(--ar-mut);margin-bottom:6px}
.ar-auto{margin:16px 0;padding:14px;border:1px dashed var(--ar-line);border-radius:14px;font-size:12px;color:var(--ar-mut);display:grid;gap:6px}
.ar-auto span b{color:var(--ar-txt);font-weight:500}
.ar-auto i{color:var(--ar-a);margin-right:6px}
.ar-done{display:none}
.ar-done.show{display:block}
.ar-done .row2{display:flex;justify-content:space-between;gap:12px;padding:9px 0;border-bottom:1px solid var(--ar-line);font-size:13px}
.ar-done .row2 span:first-child{color:var(--ar-mut)}
.ar-spin{display:inline-block;width:14px;height:14px;border:2px solid rgba(6,16,31,.35);border-top-color:#06101f;border-radius:50%;animation:arspin .7s linear infinite;vertical-align:-2px;margin-right:8px}
@keyframes arspin{to{transform:rotate(360deg)}}
</style>

<div class="row"><div class="col-12">
<div class="ar">

  <div class="ar-hero">
    <div class="ar-steps">
      <span class="ar-step on" id="arS1"><b>1</b> Scanner le réseau</span>
      <span class="ar-step" id="arS2"><b>2</b> Identifiants</span>
      <span class="ar-step" id="arS3"><b>3</b> Terminé</span>
    </div>
    <h2><i class="fa fa-plus-circle"></i> Ajouter un routeur MikroTik</h2>
    <p>Lancez le scan, choisissez votre routeur, saisissez seulement l'utilisateur et le mot de passe : Mikhmon détecte le nom du hotspot, le DNS name et l'interface. Devise CFA et Live Report activés par défaut.</p>
  </div>

  <div class="ar-grid">

    <section class="ar-card" id="arScanCard">
      <h3>Routeurs détectés sur le réseau</h3>
      <p class="ar-sub">Comme Winbox : découverte des voisins MikroTik (MNDP) + recherche du service API (port 8728).</p>

      <div class="ar-scanbox">
        <div class="ar-radar" id="arRadar"><i></i></div>
        <div>
          <button type="button" class="ar-btn" id="arScanBtn"><i class="fa fa-search"></i>&nbsp; Scanner le réseau</button>
        </div>
      </div>

      <div class="ar-range">
        <label for="arRange">Plage (optionnel)</label>
        <input class="ar-in" id="arRange" type="text" placeholder="auto — ex. 192.168.88.0/24">
      </div>

      <div class="ar-msg" id="arScanMsg"></div>
      <div class="ar-list" id="arList"></div>
      <button type="button" class="ar-link" id="arManual">Mon routeur n'apparaît pas ? Saisir l'adresse IP manuellement</button>
    </section>

    <section class="ar-card" id="arAuthCard">
      <div id="arForm">
        <h3>Connexion au routeur</h3>
        <p class="ar-sub" id="arPicked">Choisissez un routeur dans la liste ou saisissez son IP.</p>

        <div class="ar-field">
          <label for="arIp">Adresse IP</label>
          <input class="ar-in" id="arIp" type="text" placeholder="192.168.88.1" autocomplete="off">
        </div>
        <div class="ar-field">
          <label for="arUser">Nom d'utilisateur</label>
          <input class="ar-in" id="arUser" type="text" value="admin" autocomplete="off">
        </div>
        <div class="ar-field">
          <label for="arPass">Mot de passe</label>
          <input class="ar-in" id="arPass" type="password" autocomplete="new-password">
        </div>

        <div class="ar-auto">
          <span><i class="fa fa-check-circle"></i><b>Détectés automatiquement :</b> nom du hotspot, DNS name, interface, version RouterOS</span>
          <span><i class="fa fa-check-circle"></i><b>Par défaut :</b> devise CFA · Live Report activé</span>
        </div>

        <button type="button" class="ar-btn" id="arConnect" style="width:100%"><i class="fa fa-plug"></i>&nbsp; Connecter et enregistrer</button>
        <div class="ar-msg" id="arConnMsg"></div>
      </div>

      <div class="ar-done" id="arDone">
        <h3><i class="fa fa-check-circle" style="color:var(--ar-a)"></i> Routeur ajouté</h3>
        <p class="ar-sub">Ouverture du tableau de bord…</p>
        <div id="arSummary"></div>
      </div>
    </section>

  </div>
</div>
</div></div>

<script>
(function () {
  var TOKEN = <?= json_encode($arToken) ?>;
  var $ = function (id) { return document.getElementById(id); };

  function enc(o) {
    var p = [];
    for (var k in o) { if (o.hasOwnProperty(k)) p.push(encodeURIComponent(k) + '=' + encodeURIComponent(o[k])); }
    return p.join('&');
  }
  function post(data, cb) {
    data.token = TOKEN;
    var x = new XMLHttpRequest();
    x.open('POST', './settings/scan.php', true);
    x.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    x.onreadystatechange = function () {
      if (x.readyState !== 4) return;
      var j = null;
      try { j = JSON.parse(x.responseText); } catch (e) {}
      var raw = (x.responseText || '').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').replace(/^\s+|\s+$/g, '').slice(0, 300);
      cb(j || { ok: false, error: 'Réponse invalide du serveur (HTTP ' + x.status + ')' + (raw ? ' : ' + raw : ' : réponse vide.') });
    };
    x.send(enc(data));
  }
  function msg(el, cls, text) {
    el.className = 'ar-msg' + (cls ? ' ' + cls : '');
    el.textContent = text || '';
  }
  function step(n) {
    for (var i = 1; i <= 3; i++) { $('arS' + i).className = 'ar-step' + (i <= n ? ' on' : ''); }
  }
  function el(tag, cls, text) {
    var e = document.createElement(tag);
    if (cls) e.className = cls;
    if (text) e.textContent = text;
    return e;
  }

  function pick(d, btn) {
    var all = document.querySelectorAll('.ar-dev');
    for (var i = 0; i < all.length; i++) all[i].className = 'ar-dev';
    if (btn) btn.className = 'ar-dev sel';
    $('arIp').value = d.ip;
    $('arPicked').textContent = (d.identity ? d.identity + ' — ' : '') + d.ip + (d.board ? ' (' + d.board + ')' : '');
    step(2);
    $('arUser').focus();
    $('arPass').focus();
  }

  function render(devs) {
    var box = $('arList');
    box.innerHTML = '';
    for (var i = 0; i < devs.length; i++) {
      (function (d) {
        var b = el('button', 'ar-dev');
        b.type = 'button';
        var ico = el('div', 'ar-ico');
        ico.appendChild(el('i', 'fa fa-server'));
        var info = el('div');
        info.appendChild(el('div', 't', d.identity || 'MikroTik'));
        var sub = d.ip;
        if (d.board) sub += ' · ' + d.board;
        if (d.version) sub += ' · RouterOS ' + d.version.split(' ')[0];
        if (d.mac) sub += ' · ' + d.mac;
        info.appendChild(el('div', 's', sub));
        var tags = el('div', 'ar-tags');
        if (d.api) tags.appendChild(el('span', 'ar-tag ok', 'API 8728'));
        else tags.appendChild(el('span', 'ar-tag warn', 'API fermée'));
        if (d.via.indexOf('mndp') > -1) tags.appendChild(el('span', 'ar-tag', 'MNDP'));
        b.appendChild(ico); b.appendChild(info); b.appendChild(tags);
        b.onclick = function () { pick(d, b); };
        box.appendChild(b);
      })(devs[i]);
    }
  }

  $('arScanBtn').onclick = function () {
    var btn = $('arScanBtn'), radar = $('arRadar');
    btn.disabled = true;
    btn.innerHTML = '<span class="ar-spin"></span>Scan en cours…';
    radar.className = 'ar-radar on';
    $('arList').innerHTML = '';
    msg($('arScanMsg'), '', '');
    post({ action: 'scan', range: $('arRange').value }, function (r) {
      btn.disabled = false;
      btn.innerHTML = '<i class="fa fa-search"></i>&nbsp; Scanner le réseau';
      radar.className = 'ar-radar';
      if (!r.ok) { msg($('arScanMsg'), 'err', r.error); return; }
      if (!r.devices.length) {
        msg($('arScanMsg'), 'err', 'Aucun routeur trouvé sur ' + r.ranges.join(', ') + '. Vérifiez que le serveur Mikhmon est sur le même réseau que le routeur, que /ip service api est activé, ou indiquez une plage / l\'IP manuellement.');
        return;
      }
      var txt = r.devices.length + ' routeur(s) trouvé(s) sur ' + r.ranges.join(', ') + '.';
      if (!r.mndp) txt += ' (Découverte MNDP indisponible : extension PHP sockets non activée, recherche via le port API uniquement.)';
      msg($('arScanMsg'), 'info', txt);
      render(r.devices);
    });
  };

  $('arManual').onclick = function () {
    $('arPicked').textContent = 'Saisie manuelle de l\'adresse IP.';
    step(2);
    $('arIp').focus();
  };

  $('arConnect').onclick = function () {
    var btn = $('arConnect');
    var ip = $('arIp').value.replace(/\s+/g, '');
    if (!ip) { msg($('arConnMsg'), 'err', 'Saisissez l\'adresse IP du routeur.'); return; }
    btn.disabled = true;
    btn.innerHTML = '<span class="ar-spin"></span>Connexion et détection…';
    msg($('arConnMsg'), '', '');
    post({ action: 'connect', ip: ip, user: $('arUser').value, pass: $('arPass').value }, function (r) {
      btn.disabled = false;
      btn.innerHTML = '<i class="fa fa-plug"></i>&nbsp; Connecter et enregistrer';
      if (!r.ok) { msg($('arConnMsg'), 'err', r.error); return; }
      step(3);
      $('arForm').style.display = 'none';
      $('arDone').className = 'ar-done show';
      var rows = [
        ['Session', r.session], ['Adresse IP', r.ip], ['Identité', r.identity],
        ['Hotspot', r.hasHotspot ? r.hotspot : r.hotspot + ' (aucun hotspot configuré)'],
        ['DNS name', r.dns], ['Interface', r.iface || '—'],
        ['RouterOS', r.version + (r.board ? ' · ' + r.board : '')],
        ['Devise', r.currency], ['Live Report', 'activé']
      ];
      var s = $('arSummary');
      s.innerHTML = '';
      for (var i = 0; i < rows.length; i++) {
        var row = el('div', 'row2');
        row.appendChild(el('span', '', rows[i][0]));
        row.appendChild(el('span', '', rows[i][1]));
        s.appendChild(row);
      }
      setTimeout(function () {
        window.location = './admin.php?id=connect&session=' + encodeURIComponent(r.session);
      }, 1800);
    });
  };
})();
</script>
