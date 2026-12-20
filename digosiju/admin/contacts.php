<?php
require '../config/database.php';
require __DIR__ . '/_layout.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int)($_POST['id'] ?? 0);
    $s = $conn->prepare('DELETE FROM contacts WHERE id=?'); $s->bind_param('i', $id); $s->execute();
    flash('Pesan dihapus.', 'info');
    redirect('contacts.php');
}
$rows = $conn->query('SELECT * FROM contacts ORDER BY id DESC')->fetch_all(MYSQLI_ASSOC);

admin_head('Pesan Masuk', 'contacts');
?>
<div class="table-wrap"><table class="table">
  <tr><th>Tanggal</th><th>Pengirim</th><th>Pesan</th><th>Aksi</th></tr>
  <?php foreach ($rows as $r): ?>
  <tr>
    <td><?= date('d M Y H:i', strtotime($r['created_at'])) ?></td>
    <td><b><?= e($r['name']) ?></b><br><a href="mailto:<?= e($r['email']) ?>?subject=<?= rawurlencode('Balasan dari Digosiju') ?>"><?= e($r['email']) ?></a></td>
    <td style="max-width:420px;overflow-wrap:anywhere"><?= nl2br(e($r['message'])) ?></td>
    <td><?= admin_post_button('delete', (int)$r['id'], 'Hapus', 'Hapus pesan ini?', 'btn secondary') ?></td>
  </tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="4" class="muted">Belum ada pesan masuk.</td></tr><?php endif; ?>
</table></div>
<?php admin_foot();
