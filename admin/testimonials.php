<?php
require '../config/database.php';
require __DIR__ . '/_layout.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int)($_POST['id'] ?? 0); $act = $_POST['act'] ?? '';
    if ($id && $act === 'delete') {
        $s = $conn->prepare('DELETE FROM testimonials WHERE id=?'); $s->bind_param('i', $id); $s->execute();
        flash('Ulasan berhasil dihapus.', 'info');
    } elseif ($id && in_array($act, ['show', 'hide'], true)) {
        $active = $act === 'show' ? 1 : 0;
        $s = $conn->prepare('UPDATE testimonials SET active=? WHERE id=?'); $s->bind_param('ii', $active, $id); $s->execute();
        flash('Status ulasan berhasil diperbarui.', 'ok');
    }
    redirect('testimonials.php');
}
$rows = $conn->query('SELECT t.id,t.rating,t.message,t.active,t.created_at,u.name,u.email FROM testimonials t LEFT JOIN users u ON u.id=t.user_id ORDER BY t.created_at DESC')->fetch_all(MYSQLI_ASSOC);

admin_head('Ulasan Pelanggan', 'testimonials');
?>
<p>Kelola ulasan yang tampil di halaman utama Digosiju. Ulasan baru langsung tampil; admin dapat menyembunyikan atau menghapusnya.</p>
<div class="table-wrap"><table class="table">
  <thead><tr><th>Pelanggan</th><th>Rating</th><th>Ulasan</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): $rt = max(0, min(5, (int)$r['rating'])); ?>
  <tr>
    <td><?= e($r['name'] ?? 'Pelanggan') ?><br><small><?= e($r['email'] ?? '') ?></small></td>
    <td><?= str_repeat('★', $rt) ?> (<?= $rt ?>/5)</td>
    <td><?= nl2br(e($r['message'])) ?></td>
    <td><?= date('d-m-Y', strtotime($r['created_at'])) ?></td>
    <td><span class="tag <?= $r['active'] ? 'ok' : 'off' ?>"><?= $r['active'] ? 'Tampil' : 'Disembunyikan' ?></span></td>
    <td><div class="row-actions">
      <?= $r['active'] ? admin_post_button('hide', (int)$r['id'], 'Sembunyikan', '', 'btn secondary') : admin_post_button('show', (int)$r['id'], 'Tampilkan', '', 'btn') ?>
      <?= admin_post_button('delete', (int)$r['id'], 'Hapus', 'Hapus ulasan ini?', 'btn secondary') ?>
    </div></td>
  </tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="6">Belum ada ulasan pelanggan.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php admin_foot();
