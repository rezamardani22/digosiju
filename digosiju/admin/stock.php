<?php
require '../config/database.php';
require __DIR__ . '/_layout.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int)($_POST['id'] ?? 0); $qty = (int)($_POST['qty'] ?? 0);
    if ($qty < 1) {
        flash('Jumlah tambahan stok minimal 1.', 'bad');
    } else {
        $conn->begin_transaction();
        try {
            $s = $conn->prepare('UPDATE products SET stock=stock+? WHERE id=?'); $s->bind_param('ii', $qty, $id); $s->execute();
            if ($s->affected_rows < 1) throw new Exception('Produk tidak ditemukan.');
            $note = 'Penambahan stok manual';
            $l = $conn->prepare("INSERT INTO stock_logs(product_id,type,qty,note) VALUES(?,'in',?,?)");
            $l->bind_param('iis', $id, $qty, $note); $l->execute();
            $conn->commit();
            flash('Stok ditambah ' . $qty . '.', 'ok');
        } catch (Throwable $e) {
            $conn->rollback();
            flash($e->getMessage(), 'bad');
        }
    }
    redirect('stock.php');   // cegah penambahan ganda saat halaman di-refresh
}
$rows = $conn->query('SELECT * FROM products ORDER BY stock ASC');

admin_head('Inventory / Stok', 'stock');
?>
<div class="table-wrap"><table class="table">
  <tr><th>Produk</th><th>Stok</th><th>Minimum</th><th>Tambah</th></tr>
  <?php foreach ($rows as $p): ?>
  <tr>
    <td><?= e($p['name']) ?></td>
    <td><?= (int)$p['stock'] ?><?= $p['stock'] <= $p['min_stock'] ? ' ⚠️ Stok rendah' : '' ?></td>
    <td><?= (int)$p['min_stock'] ?></td>
    <td><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
      <input type="number" name="qty" min="1" value="1"><button class="btn">Tambah</button></form></td>
  </tr>
  <?php endforeach; ?>
</table></div>
<?php admin_foot();
