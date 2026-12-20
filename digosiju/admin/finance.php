<?php
require '../config/database.php';
require __DIR__ . '/_layout.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $title  = mb_substr(trim($_POST['title'] ?? ''), 0, 150);
    $amount = (float)($_POST['amount'] ?? 0);
    $note   = trim($_POST['note'] ?? '');
    if ($title === '' || $amount <= 0) {
        flash('Judul dan nominal pengeluaran wajib diisi (nominal harus lebih dari 0).', 'bad');
    } else {
        $s = $conn->prepare('INSERT INTO expenses(title,amount,note) VALUES(?,?,?)');
        $s->bind_param('sds', $title, $amount, $note); $s->execute();
        flash('Pengeluaran dicatat.', 'ok');
    }
    redirect('finance.php');   // cegah pengeluaran tercatat ganda saat refresh
}

// Pendapatan = pesanan yang sudah lunas dan tidak dibatalkan (sama dengan dashboard).
$income  = (float)$conn->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status='paid' AND status<>'cancelled'")->fetch_row()[0];
$expense = (float)$conn->query('SELECT COALESCE(SUM(amount),0) FROM expenses')->fetch_row()[0];
$rows    = $conn->query('SELECT * FROM expenses ORDER BY id DESC');

admin_head('Laporan Keuangan', 'finance');
?>
<div class="stats">
  <div class="stat">Pendapatan<br><b><?= rupiah($income) ?></b></div>
  <div class="stat">Pengeluaran<br><b><?= rupiah($expense) ?></b></div>
  <div class="stat">Laba Sementara<br><b><?= rupiah($income - $expense) ?></b></div>
</div>
<br>
<form class="form" method="post"><?= csrf_field() ?>
  <h3>Tambah Pengeluaran</h3>
  <input name="title" placeholder="Contoh: Bahan baku" maxlength="150" required>
  <input type="number" name="amount" placeholder="Nominal" min="1" step="any" required>
  <textarea name="note" placeholder="Catatan"></textarea>
  <button class="btn">Simpan</button>
</form>
<br>
<div class="table-wrap"><table class="table">
  <tr><th>Tanggal</th><th>Pengeluaran</th><th>Nominal</th><th>Catatan</th></tr>
  <?php foreach ($rows as $x): ?>
  <tr><td><?= date('d M Y', strtotime($x['created_at'])) ?></td><td><?= e($x['title']) ?></td><td><?= rupiah($x['amount']) ?></td><td><?= e($x['note']) ?></td></tr>
  <?php endforeach; ?>
</table></div>
<?php admin_foot();
