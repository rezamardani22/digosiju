<?php
require '../config/database.php';
require '../config/helpers.php';
$user = require_login();

$f = $_GET['f'] ?? 'all'; if (!in_array($f, ['all', 'active', 'done', 'cancel'], true)) $f = 'all';
$where = ['all' => '', 'active' => " AND status NOT IN ('completed','cancelled')", 'done' => " AND status='completed'", 'cancel' => " AND status='cancelled'"][$f] ?? '';
$uid = (int)$user['id'];
$s = $conn->prepare("SELECT o.*, (SELECT COUNT(*) FROM order_items WHERE order_id=o.id) n_items,
   (SELECT GROUP_CONCAT(p.name SEPARATOR ', ') FROM order_items oi JOIN products p ON p.id=oi.product_id WHERE oi.order_id=o.id) names
   FROM orders o WHERE user_id=? $where ORDER BY id DESC");
$s->bind_param('i', $uid); $s->execute();
$rows = $s->get_result()->fetch_all(MYSQLI_ASSOC);

shop_head('Pesanan Saya');
?>
<h1 class="page-title">Pesanan Saya</h1>
<div class="chips">
  <?php foreach (['all' => 'Semua', 'active' => 'Berjalan', 'done' => 'Selesai', 'cancel' => 'Dibatalkan'] as $k => $l): ?>
    <a class="chip <?= $f === $k ? 'on' : '' ?>" href="?f=<?= $k ?>"><?= $l ?></a>
  <?php endforeach; ?>
</div>
<?php if (!$rows): ?>
  <div class="empty-state"><div class="empty-ico">🧾</div><h2>Belum ada pesanan</h2><p>Pesanan yang kamu buat akan muncul di sini.</p><a class="btn" href="../index.php#produk">Belanja Sekarang</a></div>
<?php else: foreach ($rows as $o): [$pl, $pc] = pay_state($o); $del = is_delivery($o); ?>
  <article class="order-card">
    <div class="oc-top"><div><b><?= e(order_code($o)) ?></b><div class="muted small"><?= date('d M Y, H:i', strtotime($o['created_at'])) ?></div></div>
      <div class="badges"><span class="badge st-<?= e($o['status']) ?>"><?= e(status_label($o['status'], $del)) ?></span><span class="badge pay-<?= $pc ?>"><?= e($pl) ?></span></div></div>
    <p class="oc-items"><?= e(mb_strimwidth($o['names'] ?? '', 0, 90, '…')) ?></p>
    <div class="oc-bottom"><div><span class="muted small"><?= (int)$o['n_items'] ?> jenis produk</span><div class="oc-total"><?= rupiah($o['total']) ?></div></div>
      <div class="btn-row">
        <?php if ($del && $o['status'] === 'shipped'): ?><a class="btn" href="track.php?id=<?= $o['id'] ?>">🗺 Lacak</a><?php endif; ?>
        <?php if (!has_proof($o) && !is_cod($o) && $o['status'] === 'pending'): ?><a class="btn" href="order.php?id=<?= $o['id'] ?>#bayar">Bayar</a><?php endif; ?>
        <a class="btn secondary" href="order.php?id=<?= $o['id'] ?>">Detail</a>
      </div></div>
  </article>
<?php endforeach; endif; ?>
<?php shop_foot(); ?>
