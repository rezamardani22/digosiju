<?php
require '../config/database.php';
require '../config/helpers.php';
require_login();
$o = get_order($conn, (int)($_GET['id'] ?? 0));
if (!$o) { flash('Pesanan tidak ditemukan.', 'bad'); redirect('orders.php'); }
$delivery = is_delivery($o);
$code = order_code($o);
$head = '<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">';
shop_head('Lacak ' . $code, '../', $head);
?>
<a class="back-link" href="order.php?id=<?= $o['id'] ?>">← Detail pesanan</a>
<h1 class="page-title">Lacak Pesanan <?= e($code) ?></h1>
<div class="cart-layout">
  <section class="panel map-panel"><div id="map" aria-label="Peta lokasi kurir"></div>
    <div class="map-legend"><span>🏪 Dapur Digosiju</span><span>🛵 Kurir</span><span>📍 Tujuan</span></div></section>
  <aside class="panel summary">
    <h3>Status Pengiriman</h3>
    <div class="track-status" id="tStatus"><span class="badge st-<?= e($o['status']) ?>" id="tBadge"><?= e(status_label($o['status'], $delivery)) ?></span></div>
    <div id="tCourier" class="muted">Memuat posisi kurir…</div>
    <div class="track-stats" id="tStats" hidden>
      <div><small>Jarak ke tujuan</small><b id="tKm">–</b></div><div><small>Perkiraan tiba</small><b id="tEta">–</b></div>
    </div>
    <div class="muted small" id="tAgo"></div>
    <div class="btn-row" id="tBtns"></div>
    <p class="muted small">Posisi diperbarui otomatis tiap beberapa detik selama kurir membagikan lokasinya. Perkiraan waktu hanya estimasi kasar.</p>
  </aside>
</div>
<?php
$cfg = json_encode(['id' => (int)$o['id'], 'store' => [STORE_LAT, STORE_LNG], 'dest' => $o['dest_lat'] !== null ? [(float)$o['dest_lat'], (float)$o['dest_lng']] : null, 'delivery' => $delivery, 'status' => $o['status']]);
$js = '<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script><script>
(function(){
  var C=' . $cfg . ';
  if(typeof L==="undefined"){document.getElementById("map").innerHTML="<div class=\"map-fail\">Peta gagal dimuat. Periksa koneksi internet.</div>";}
  var map,mC,mD,mS,fitted=false;
  function icon(e){return L.divIcon({html:"<div class=\"pin\">"+e+"</div>",className:"",iconSize:[38,38],iconAnchor:[19,34]});}
  if(typeof L!=="undefined"){
    map=L.map("map").setView(C.dest||C.store,14);
    L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png",{maxZoom:19,attribution:"© OpenStreetMap"}).addTo(map);
    mS=L.marker(C.store,{icon:icon("🏪")}).addTo(map).bindPopup("Dapur Digosiju");
    if(C.dest) mD=L.marker(C.dest,{icon:icon("📍")}).addTo(map).bindPopup("Alamat tujuan");
  }
  var done=false;
  function render(d){
    document.getElementById("tBadge").textContent=d.status_label;
    document.getElementById("tBadge").className="badge st-"+d.status;
    var c=d.courier,el=document.getElementById("tCourier"),st=document.getElementById("tStats"),ago=document.getElementById("tAgo"),bt=document.getElementById("tBtns");
    if(d.status==="completed"){el.innerHTML="<b>Pesanan sudah sampai 🎉</b>";st.hidden=true;ago.textContent="";done=true;}
    else if(d.status==="cancelled"){el.textContent="Pesanan dibatalkan.";done=true;}
    else if(!c){el.textContent="Kurir belum ditugaskan. Pesananmu masih disiapkan.";}
    else{
      el.innerHTML="🛵 <b>"+c.name.replace(/</g,"&lt;")+"</b>";
      bt.innerHTML=c.phone?"<a class=\"btn secondary\" href=\"tel:"+c.phone.replace(/[^0-9+]/g,"")+"\">📞 Telepon Kurir</a>":"";
      if(c.lat===null){ago.textContent="Kurir belum membagikan lokasi. Lokasi akan muncul saat pengantaran dimulai.";st.hidden=true;}
      else{
        if(map){var p=[c.lat,c.lng];if(!mC)mC=L.marker(p,{icon:icon("🛵")}).addTo(map).bindPopup("Kurir");else mC.setLatLng(p);
          if(!fitted){var pts=[p,C.store];if(C.dest)pts.push(C.dest);map.fitBounds(L.latLngBounds(pts),{padding:[40,40],maxZoom:16});fitted=true;}}
        ago.textContent=c.ago<15?"Lokasi diperbarui baru saja":"Lokasi terakhir "+(c.ago<90?c.ago+" detik":Math.round(c.ago/60)+" menit")+" lalu";
        if(c.km!==null){st.hidden=false;document.getElementById("tKm").textContent=c.km<1?Math.round(c.km*1000)+" m":c.km.toFixed(1)+" km";document.getElementById("tEta").textContent="± "+c.eta+" menit";}
        else st.hidden=true;
      }
    }
  }
  function poll(){
    fetch("track_api.php?id="+C.id,{cache:"no-store",credentials:"same-origin"}).then(function(r){return r.json()}).then(function(d){if(d.ok)render(d);}).catch(function(){})
      .then(function(){if(!done)setTimeout(poll,7000);});
  }
  poll();
})();
</script>';
shop_foot('../', $js);
