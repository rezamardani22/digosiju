<?php
require '../config/database.php';
require __DIR__ . '/_layout.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int)($_POST['id'] ?? 0);

    if (($_POST['act'] ?? 'save') === 'delete') {
        // Produk yang pernah dipesan tidak boleh dihapus (riwayat pesanan) — cukup disembunyikan.
        $s = $conn->prepare('SELECT COUNT(*) FROM order_items WHERE product_id=?'); $s->bind_param('i', $id); $s->execute();
        if ((int)$s->get_result()->fetch_row()[0] > 0) {
            $s = $conn->prepare('UPDATE products SET active=0 WHERE id=?'); $s->bind_param('i', $id); $s->execute();
            flash('Produk sudah pernah dipesan, jadi tidak dihapus — hanya disembunyikan dari toko.', 'info');
        } else {
            $s = $conn->prepare('DELETE FROM products WHERE id=?'); $s->bind_param('i', $id); $s->execute();
            flash('Produk dihapus.', 'ok');
        }
        redirect('products.php');
    }

    $name   = mb_substr(trim($_POST['name'] ?? ''), 0, 120);
    $desc   = trim($_POST['description'] ?? '');
    $image  = basename(trim($_POST['image'] ?? ''));
    $price  = (float)($_POST['price'] ?? 0);
    $stock  = (int)($_POST['stock'] ?? 0);
    $min    = (int)($_POST['min_stock'] ?? 5);
    $cat    = (int)($_POST['category_id'] ?? 0);
    $catVal = $cat > 0 ? $cat : null;
    $active = isset($_POST['active']) ? 1 : 0;

    if ($name === '' || $price < 0 || $stock < 0 || $min < 0) { flash('Nama wajib diisi; harga dan stok tidak boleh negatif.', 'bad'); redirect('products.php' . ($id ? '?edit=' . $id : '')); }
    if ($image !== '' && !is_file(__DIR__ . '/../uploads/' . $image)) { flash('File gambar "' . $image . '" tidak ada di folder uploads/.', 'bad'); redirect('products.php' . ($id ? '?edit=' . $id : '')); }

    if ($id) {
        $old = $conn->prepare('SELECT stock FROM products WHERE id=?'); $old->bind_param('i', $id); $old->execute();
        $oldStock = $old->get_result()->fetch_row()[0] ?? null;
        $s = $conn->prepare('UPDATE products SET name=?,description=?,price=?,stock=?,min_stock=?,category_id=?,image=?,active=? WHERE id=?');
        $s->bind_param('ssdiiisii', $name, $desc, $price, $stock, $min, $catVal, $image, $active, $id); $s->execute();
        if ($oldStock !== null && (int)$oldStock !== $stock) {
            $diff = $stock - (int)$oldStock; $note = 'Penyesuaian dari form produk';
            $l = $conn->prepare("INSERT INTO stock_logs(product_id,type,qty,note) VALUES(?,'adjustment',?,?)");
            $l->bind_param('iis', $id, $diff, $note); $l->execute();
        }
        flash('Produk diperbarui.', 'ok');
    } else {
        $s = $conn->prepare('INSERT INTO products(name,description,price,stock,min_stock,category_id,image,active) VALUES(?,?,?,?,?,?,?,?)');
        $s->bind_param('ssdiiisi', $name, $desc, $price, $stock, $min, $catVal, $image, $active); $s->execute();
        if ($stock > 0) {
            $pid = $conn->insert_id; $note = 'Stok awal';
            $l = $conn->prepare("INSERT INTO stock_logs(product_id,type,qty,note) VALUES(?,'in',?,?)");
            $l->bind_param('iis', $pid, $stock, $note); $l->execute();
        }
        flash('Produk ditambahkan.', 'ok');
    }
    redirect('products.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $q = $conn->prepare('SELECT * FROM products WHERE id=?'); $eid = (int)$_GET['edit'];
    $q->bind_param('i', $eid); $q->execute();
    $edit = $q->get_result()->fetch_assoc();
}
$cats = $conn->query('SELECT * FROM categories ORDER BY name')->fetch_all(MYSQLI_ASSOC);
$rows = $conn->query('SELECT p.*, c.name category FROM products p LEFT JOIN categories c ON c.id=p.category_id ORDER BY p.id DESC');

admin_head('Manajemen Produk', 'products');
?>
<form class="form" method="post"><?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= $edit ? (int)$edit['id'] : 0 ?>">
  <input name="name" placeholder="Nama produk" maxlength="120" required value="<?= $edit ? e($edit['name']) : '' ?>">
  <textarea name="description" placeholder="Deskripsi"><?= $edit ? e($edit['description']) : '' ?></textarea>
  <input name="image" placeholder="Nama file gambar, contoh: dimsum-keju.jpeg" value="<?= $edit ? e($edit['image'] ?? '') : '' ?>">
  <small>Foto harus berada di folder uploads/. Contoh: dimsum-ayam.jpeg</small>
  <input type="number" name="price" placeholder="Harga" min="0" step="any" required value="<?= $edit ? (float)$edit['price'] : '' ?>">
  <input type="number" name="stock" placeholder="Stok" min="0" required value="<?= $edit ? (int)$edit['stock'] : '' ?>">
  <input type="number" name="min_stock" placeholder="Minimum stok" min="0" value="<?= $edit ? (int)$edit['min_stock'] : 5 ?>">
  <select name="category_id">
    <option value="0">-- Tanpa kategori --</option>
    <?php foreach ($cats as $c): ?>
    <option value="<?= (int)$c['id'] ?>" <?= $edit && (int)$edit['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
    <?php endforeach; ?>
  </select>
  <label class="check"><input type="checkbox" name="active" value="1" <?= (!$edit || $edit['active']) ? 'checked' : '' ?>> Tampil di toko</label>
  <button class="btn"><?= $edit ? 'Simpan Perubahan' : 'Tambah Produk' ?></button>
  <?php if ($edit): ?><a class="btn secondary" href="products.php">Batal</a><?php endif; ?>
</form>
<br>
<div class="table-wrap"><table class="table">
  <tr><th>Produk</th><th>Foto</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Status</th><th>Aksi</th></tr>
  <?php foreach ($rows as $p): ?>
  <tr>
    <td><?= e($p['name']) ?></td>
    <td><?php if (!empty($p['image'])): ?><img src="../uploads/<?= e($p['image']) ?>" alt="" style="width:64px;height:64px;object-fit:cover;border-radius:8px"><?php else: ?>-<?php endif; ?></td>
    <td><?= e($p['category'] ?? '-') ?></td>
    <td><?= rupiah($p['price']) ?></td>
    <td><?= (int)$p['stock'] ?><?= $p['stock'] <= $p['min_stock'] ? ' ⚠️' : '' ?></td>
    <td><span class="tag <?= $p['active'] ? 'ok' : 'off' ?>"><?= $p['active'] ? 'Tampil' : 'Disembunyikan' ?></span></td>
    <td><div class="row-actions"><a href="?edit=<?= (int)$p['id'] ?>">Edit</a>
      <?= admin_post_button('delete', (int)$p['id'], 'Hapus', 'Hapus produk ini? (Jika sudah pernah dipesan, produk hanya disembunyikan.)') ?></div></td>
  </tr>
  <?php endforeach; ?>
</table></div>
<?php admin_foot();
