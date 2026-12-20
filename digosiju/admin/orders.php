<?php
require '../config/database.php';
require __DIR__ . '/_layout.php';
require_admin();

$ALLOWED = ['pending', 'confirmed', 'processing', 'ready', 'shipped', 'completed', 'cancelled'];
function courier_link(string $tok): string {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $dir = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');
    return $scheme . '://' . $_SERVER['HTTP_HOST'] . $dir . '/courier/share.php?t=' . $tok;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int)($_POST['id'] ?? 0);
    $o = get_order($conn, $id);
    if ($o) {
        $act = $_POST['act'] ?? 'status';
        $cancelled = $o['status'] === 'cancelled';
        $code = order_code($o);

        if ($act === 'status') {
            $st = $_POST['status'] ?? '';
            if ($cancelled) {
                flash($code . ' sudah dibatalkan (stok sudah dikembalikan), statusnya tidak bisa diubah lagi.', 'bad');
            } elseif (in_array($st, $ALLOWED, true) && $st !== $o['status']) {
                if ($st === 'cancelled') {
                    if (cancel_order($conn, $id, 'Dibatalkan oleh admin')) flash($code . ' dibatalkan dan stok dikembalikan.', 'ok');
                    else flash('Pesanan yang sudah selesai tidak bisa dibatalkan.', 'bad');
                } else {
                    $s = $conn->prepare('UPDATE orders SET status=? WHERE id=?'); $s->bind_param('si', $st, $id); $s->execute();
                    order_log($conn, $id, $st, 'Status diubah admin: ' . status_label($st, is_delivery($o)));
                    if ($st === 'completed' && is_cod($o) && $o['payment_status'] !== 'paid') mark_paid($conn, $id, 'Pembayaran tunai diterima');
                    flash('Status ' . $code . ' diperbarui.', 'ok');
                }
            }
        } elseif ($act === 'confirm_pay') {
            if ($cancelled || $o['payment_status'] === 'paid') {
                flash('Pesanan ini tidak bisa dikonfirmasi pembayarannya.', 'bad');
            } else {
                mark_paid($conn, $id, 'Pembayaran diverifikasi admin');
                if ($o['status'] === 'pending') {
                    $s = $conn->prepare("UPDATE orders SET status='confirmed' WHERE id=?"); $s->bind_param('i', $id); $s->execute();
                    order_log($conn, $id, 'confirmed', 'Pesanan dikonfirmasi');
                }
                flash('Pembayaran ' . $code . ' dikonfirmasi.', 'ok');
            }
        } elseif ($act === 'reject_proof') {
            if (!has_proof($o) || $cancelled || $o['payment_status'] === 'paid') {
                flash('Tidak ada bukti yang bisa ditolak untuk pesanan ini.', 'bad');
            } else {
                $f = __DIR__ . '/../uploads/proofs/' . basename($o['payment_proof']); if (is_file($f)) @unlink($f);
                $s = $conn->prepare('UPDATE orders SET payment_proof=NULL, payment_proof_at=NULL WHERE id=?'); $s->bind_param('i', $id); $s->execute();
                order_log($conn, $id, 'proof_rejected', 'Bukti pembayaran ditolak admin, mohon unggah ulang');
                flash('Bukti ditolak. Pelanggan diminta mengunggah ulang.', 'info');
            }
        } elseif ($act === 'courier') {
            $name = mb_substr(trim($_POST['courier_name'] ?? ''), 0, 80); $phone = mb_substr(trim($_POST['courier_phone'] ?? ''), 0, 30);
            if ($cancelled || !is_delivery($o)) flash('Pesanan ini tidak memerlukan kurir.', 'bad');
            elseif ($name === '') flash('Nama kurir wajib diisi.', 'bad');
            else {
                $tok = $o['courier_token'] ?: bin2hex(random_bytes(16));
                $s = $conn->prepare('UPDATE orders SET courier_name=?, courier_phone=?, courier_token=? WHERE id=?');
                $s->bind_param('sssi', $name, $phone, $tok, $id); $s->execute();
                order_log($conn, $id, 'courier', 'Kurir ditugaskan: ' . $name);
                flash('Kurir ditugaskan. Salin tautan kurir di bawah dan kirim ke kurir.', 'ok');
            }
        }
    }
    redirect('orders.php#o' . $id);
}

$rows = $conn->query('SELECT o.*,u.name customer,u.phone cphone FROM orders o JOIN users u ON u.id=o.user_id ORDER BY o.id DESC')->fetch_all(MYSQLI_ASSOC);
admin_head('Manajemen Pesanan', 'orders');
?>
<div class="table-wrap"><table class="table"><tr><th>Pesanan</th><th>Pelanggan</th><th>Total</th><th>Pembayaran</th><th>Status</th><th>Kelola</th></tr>
<?php foreach ($rows as $o): [$pl, $pc] = pay_state($o); $del = is_delivery($o); ?>
<tr id="o<?= $o['id'] ?>">
  <td><b><?= e(order_code($o)) ?></b><br><small class="muted"><?= date('d M H:i', strtotime($o['created_at'])) ?> • <?= $del ? 'Antar' : 'Pickup' ?></small></td>
  <td><?= e($o['customer']) ?><?php if ($o['cphone']): ?><br><small class="muted"><?= e($o['cphone']) ?></small><?php endif; ?></td>
  <td><?= rupiah($o['total']) ?></td>
  <td><?= e($o['payment_method']) ?><br><span class="badge pay-<?= $pc ?>"><?= e($pl) ?></span></td>
  <td><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $o['id'] ?>"><input type="hidden" name="act" value="status">
    <select name="status" onchange="this.form.submit()" <?= $o['status'] === 'cancelled' ? 'disabled' : '' ?>><?php foreach ($ALLOWED as $opt): ?><option value="<?= $opt ?>" <?= $o['status'] === $opt ? 'selected' : '' ?>><?= e(STATUS_LABEL[$opt]) ?></option><?php endforeach; ?></select></form></td>
  <td><details class="adm-det"><summary>Buka</summary>
    <div class="adm-box">
      <b>Alamat:</b> <?= nl2br(e($o['address'])) ?><?php if ($o['note']): ?><br><b>Catatan:</b> <?= e($o['note']) ?><?php endif; ?>
      <?php if ($o['dest_lat'] !== null): ?><br><a href="https://www.google.com/maps?q=<?= e($o['dest_lat']) ?>,<?= e($o['dest_lng']) ?>" target="_blank" rel="noopener">📍 Lihat titik tujuan</a><?php endif; ?>
      <hr>
      <b>Bukti pembayaran</b><br>
      <?php if (has_proof($o)): ?>
        <a href="../customer/proof.php?id=<?= $o['id'] ?>" target="_blank">Buka bukti (<?= date('d M H:i', strtotime($o['payment_proof_at'])) ?>)</a>
        <?php if ($o['payment_status'] !== 'paid' && $o['status'] !== 'cancelled'): ?>
        <div class="adm-actions">
          <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $o['id'] ?>"><input type="hidden" name="act" value="confirm_pay"><button class="btn">✓ Konfirmasi Lunas</button></form>
          <form method="post" onsubmit="return confirm('Tolak bukti ini?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $o['id'] ?>"><input type="hidden" name="act" value="reject_proof"><button class="btn secondary">Tolak</button></form>
        </div><?php endif; ?>
      <?php else: ?><span class="muted"><?= is_cod($o) ? 'COD — tidak ada bukti.' : 'Belum ada bukti.' ?></span>
        <?php if (!is_cod($o) && $o['payment_status'] !== 'paid' && $o['status'] !== 'cancelled'): ?>
        <form method="post" style="margin-top:6px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $o['id'] ?>"><input type="hidden" name="act" value="confirm_pay"><button class="btn secondary">Tandai lunas manual</button></form><?php endif; ?>
      <?php endif; ?>
      <?php if ($del && $o['status'] !== 'cancelled'): ?>
      <hr><b>Kurir</b>
      <form method="post" class="adm-courier"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $o['id'] ?>"><input type="hidden" name="act" value="courier">
        <input name="courier_name" placeholder="Nama kurir" value="<?= e($o['courier_name']) ?>" required>
        <input name="courier_phone" placeholder="No. HP kurir" value="<?= e($o['courier_phone']) ?>">
        <button class="btn secondary"><?= $o['courier_token'] ? 'Perbarui' : 'Tugaskan' ?></button></form>
      <?php if ($o['courier_token']): $lk = courier_link($o['courier_token']); $kp = preg_replace('/\D/', '', (string)$o['courier_phone']); if (strpos($kp, '0') === 0) $kp = '62' . substr($kp, 1); ?>
        <div class="muted small">Tautan kurir (kirim ke HP kurir):</div>
        <input class="adm-link" readonly value="<?= e($lk) ?>" onclick="this.select()">
        <?php if ($kp): ?><a href="https://wa.me/<?= $kp ?>?text=<?= rawurlencode('Halo, ini tautan pengantaran pesanan ' . order_code($o) . ': ' . $lk) ?>" target="_blank" rel="noopener">💬 Kirim via WhatsApp</a><?php endif; ?>
        <?php if ($o['courier_updated_at']): ?><div class="muted small">GPS terakhir: <?= date('d M H:i:s', strtotime($o['courier_updated_at'])) ?></div><?php endif; ?>
      <?php endif; endif; ?>
    </div></details></td>
</tr>
<?php endforeach; ?></table></div>
<?php admin_foot();
