<?php
/* Halaman untuk kurir: buka lewat HP, tekan "Mulai Antar", lokasi GPS dibagikan ke pelanggan. */
require '../config/database.php';
require '../config/helpers.php';
$tok = (string)($_GET['t'] ?? '');
$s = $conn->prepare('SELECT o.*, u.name cust, u.phone cphone FROM orders o JOIN users u ON u.id=o.user_id WHERE o.courier_token=? AND o.courier_token<>\'\'');
$s->bind_param('s', $tok); $s->execute();
$o = $s->get_result()->fetch_assoc();
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Kurir Digosiju</title><link rel="stylesheet" href="../assets/css/style.css?v=<?= asset_v() ?>"></head><body class="courier-page">
<main class="courier-box">
<?php if (!$o): ?>
  <h1>Tautan tidak valid</h1><p class="muted">Minta admin Digosiju mengirim ulang tautan pengantaran.</p>
<?php elseif (in_array($o['status'], ['completed', 'cancelled'], true)): ?>
  <h1>Pesanan <?= $o['status'] === 'completed' ? 'selesai ✅' : 'dibatalkan' ?></h1><p class="muted"><?= e(order_code($o)) ?></p>
<?php else: ?>
  <p class="eyebrow">KURIR DIGOSIJU</p>
  <h1><?= e(order_code($o)) ?></h1>
  <div class="courier-info">
    <div><small>Pelanggan</small><b><?= e($o['cust']) ?></b><?php if ($o['cphone']): ?><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $o['cphone'])) ?>">📞 <?= e($o['cphone']) ?></a><?php endif; ?></div>
    <div><small>Alamat tujuan</small><b><?= nl2br(e($o['address'])) ?></b>
      <?php if ($o['dest_lat'] !== null): ?><a href="https://www.google.com/maps/dir/?api=1&destination=<?= e($o['dest_lat']) ?>,<?= e($o['dest_lng']) ?>" target="_blank" rel="noopener">🧭 Buka rute di Google Maps</a><?php endif; ?></div>
    <div><small>Tagihan</small><b><?= is_cod($o) && $o['payment_status'] !== 'paid' ? 'TAGIH TUNAI ' . rupiah($o['total']) : 'Sudah lunas / tidak ada tagihan' ?></b></div>
    <?php if ($o['note']): ?><div><small>Catatan</small><b><?= e($o['note']) ?></b></div><?php endif; ?>
  </div>
  <div class="gps-state" id="gps">Lokasi belum dibagikan</div>
  <button class="btn block" id="startBtn">🛵 Mulai Antar & Bagikan Lokasi</button>
  <button class="btn secondary block" id="stopBtn" hidden>Berhenti Bagikan</button>
  <button class="btn block done-btn" id="doneBtn" hidden>✅ Pesanan Sudah Diterima</button>
  <p class="muted small">Biarkan halaman ini tetap terbuka selama mengantar. Lokasi hanya dibagikan ke pelanggan pemilik pesanan ini.</p>
<?php endif; ?>
</main>
<?php if ($o && !in_array($o['status'], ['completed', 'cancelled'], true)): ?>
<script>
(function(){
  var T=<?= json_encode($tok) ?>,watch=null,last=0,gps=document.getElementById("gps");
  var sb=document.getElementById("startBtn"),xb=document.getElementById("stopBtn"),db=document.getElementById("doneBtn");
  function post(d){var f=new FormData();f.append("t",T);for(var k in d)f.append(k,d[k]);return fetch("update.php",{method:"POST",body:f}).then(function(r){return r.json()});}
  function send(p){
    var now=Date.now();if(now-last<6000)return;last=now;
    post({action:"loc",lat:p.coords.latitude,lng:p.coords.longitude}).then(function(r){
      gps.className="gps-state on";gps.textContent="📡 Membagikan lokasi • "+new Date().toLocaleTimeString("id-ID")+" (±"+Math.round(p.coords.accuracy)+" m)";
      if(r.closed){stop();gps.textContent=r.msg||"Pesanan selesai.";}
    }).catch(function(){gps.textContent="Koneksi bermasalah, mencoba lagi…";});
  }
  function stop(){if(watch!==null)navigator.geolocation.clearWatch(watch);watch=null;sb.hidden=false;xb.hidden=true;}
  sb.onclick=function(){
    if(!navigator.geolocation){alert("Perangkat tidak mendukung GPS.");return;}
    if(!window.isSecureContext&&location.hostname!=="localhost"){alert("Berbagi lokasi butuh HTTPS. Buka situs lewat https://");return;}
    post({action:"start"});
    gps.textContent="Mencari sinyal GPS…";
    watch=navigator.geolocation.watchPosition(send,function(e){gps.className="gps-state";gps.textContent="Gagal mengambil lokasi: "+(e.code===1?"izin lokasi ditolak":"sinyal GPS lemah");},{enableHighAccuracy:true,maximumAge:3000,timeout:20000});
    sb.hidden=true;xb.hidden=false;db.hidden=false;
  };
  xb.onclick=function(){stop();gps.className="gps-state";gps.textContent="Berhenti membagikan lokasi";};
  db.onclick=function(){if(!confirm("Pesanan sudah diterima pelanggan?"))return;post({action:"done"}).then(function(){stop();db.hidden=true;gps.textContent="Pesanan selesai ✅";});};
})();
</script>
<?php endif; ?></body></html>
