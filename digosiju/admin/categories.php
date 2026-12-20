<?php
require '../config/database.php';
require __DIR__ . '/_layout.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int)($_POST['id'] ?? 0);
    if (($_POST['act'] ?? 'save') === 'delete') {
        // Produk yang memakai kategori ini otomatis menjadi "tanpa kategori" (ON DELETE SET NULL).
        $s = $conn->prepare('DELETE FROM categories WHERE id=?'); $s->bind_param('i', $id); $s->execute();
        flash('Kategori dihapus.', 'info');
    } else {
        $name = mb_substr(trim($_POST['name'] ?? ''), 0, 80);
        if ($name === '') flash('Nama kategori wajib diisi.', 'bad');
        elseif ($id) {
            $s = $conn->prepare('UPDATE categories SET name=? WHERE id=?'); $s->bind_param('si', $name, $id); $s->execute();
            flash('Kategori diperbarui.', 'ok');
        } else {
            $s = $conn->prepare('INSERT INTO categories(name) VALUES(?)'); $s->bind_param('s', $name); $s->execute();
            flash('Kategori ditambahkan.', 'ok');
        }
    }
    redirect('categories.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $s = $conn->prepare('SELECT * FROM categories WHERE id=?'); $eid = (int)$_GET['edit'];
    $s->bind_param('i', $eid); $s->execute();
    $edit = $s->get_result()->fetch_assoc();
}
$rows = $conn->query('SELECT c.*, COUNT(p.id) product_count FROM categories c LEFT JOIN products p ON p.category_id=c.id GROUP BY c.id ORDER BY c.id DESC');

admin_head('Manajemen Kategori', 'categories');
?>
<div class="card">
  <h2><?= $edit ? 'Edit Kategori' : 'Tambah Kategori' ?></h2>
  <form class="form" method="post"><?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $edit ? (int)$edit['id'] : 0 ?>">
    <input name="name" placeholder="Nama kategori" maxlength="80" required value="<?= $edit ? e($edit['name']) : '' ?>">
    <button class="btn"><?= $edit ? 'Simpan Perubahan' : 'Tambah Kategori' ?></button>
    <?php if ($edit): ?><a class="btn secondary" href="categories.php">Batal</a><?php endif; ?>
  </form>
</div>
<br>
<div class="table-wrap"><table class="table">
  <tr><th>Kategori</th><th>Jumlah Produk</th><th>Aksi</th></tr>
  <?php foreach ($rows as $c): ?>
  <tr>
    <td><?= e($c['name']) ?></td>
    <td><?= (int)$c['product_count'] ?></td>
    <td><div class="row-actions"><a href="?edit=<?= (int)$c['id'] ?>">Edit</a>
      <?= admin_post_button('delete', (int)$c['id'], 'Hapus', 'Hapus kategori ini? Produk yang memakainya akan menjadi tanpa kategori.') ?></div></td>
  </tr>
  <?php endforeach; ?>
</table></div>
<?php admin_foot();
