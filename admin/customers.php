<?php
require '../config/database.php';
require __DIR__ . '/_layout.php';
require_admin();

$rows = $conn->query("SELECT u.*, COUNT(o.id) orders FROM users u LEFT JOIN orders o ON o.user_id=u.id WHERE u.role='customer' GROUP BY u.id ORDER BY u.id DESC");

admin_head('Manajemen Pelanggan', 'customers');
?>
<div class="table-wrap"><table class="table">
  <tr><th>Nama</th><th>Email</th><th>Telepon</th><th>Pesanan</th></tr>
  <?php foreach ($rows as $u): ?>
  <tr><td><?= e($u['name']) ?></td><td><?= e($u['email']) ?></td><td><?= e($u['phone']) ?></td><td><?= (int)$u['orders'] ?></td></tr>
  <?php endforeach; ?>
</table></div>
<?php admin_foot();
