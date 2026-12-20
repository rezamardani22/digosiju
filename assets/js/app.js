/* ---------- Toast ---------- */
function toast(msg, type){
  var w=document.getElementById('toastWrap'); if(!w) return;
  var t=document.createElement('div'); t.className='toast '+(type||'ok'); t.textContent=msg; w.appendChild(t);
  requestAnimationFrame(function(){t.classList.add('show');});
  setTimeout(function(){t.classList.remove('show'); setTimeout(function(){t.remove();},300);},2600);
}

/* ---------- Tambah ke keranjang tanpa pindah halaman ---------- */
document.addEventListener('click', function(e){
  var b=e.target.closest('.js-add'); if(!b || !window.DGS || !window.fetch) return;
  e.preventDefault();
  if(b.dataset.busy) return; b.dataset.busy='1';
  var old=b.textContent; b.textContent='Menambahkan…';
  var f=new FormData(); f.append('id',b.dataset.id); f.append('ajax','1'); f.append('csrf',DGS.csrf);
  fetch(DGS.root+'customer/add_cart.php',{method:'POST',body:f,credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest'}})
    .then(function(r){return r.json();})
    .then(function(d){
      toast(d.msg, d.ok?'ok':'bad');
      var bd=document.getElementById('cartBadge');
      if(bd && typeof d.count==='number'){bd.textContent=d.count; bd.hidden=d.count<1; bd.classList.remove('bump'); void bd.offsetWidth; bd.classList.add('bump');}
    })
    .catch(function(){location.href=b.href;})
    .then(function(){b.textContent=old; delete b.dataset.busy;});
});
