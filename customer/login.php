<?php
require '../config/database.php';
require '../config/helpers.php';

if (isset($_SESSION['user'])) redirect(is_admin() ? '../admin/index.php' : '../index.php');

$err = ''; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email = trim($_POST['email'] ?? '');
    $pass  = (string)($_POST['password'] ?? '');
    $s = $conn->prepare('SELECT id,name,email,password,role,phone,address FROM users WHERE email=?');
    $s->bind_param('s', $email); $s->execute();
    $u = $s->get_result()->fetch_assoc();
    if ($u && password_verify($pass, $u['password'])) {
        login_user($u);
        redirect($u['role'] === 'admin' ? '../admin/index.php' : '../index.php');
    }
    $err = 'Email atau password salah.';
}
$f = flash();
?><!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="icon" type="image/png" href="../uploads/logo-digosiju.png">
<link rel="stylesheet" href="../assets/css/style.css?v=<?= asset_v() ?>"><title>Login - Digosiju</title></head>
<body class="auth-page"><main class="auth-shell">
  <a class="auth-brand" href="../index.php"><img src="../uploads/logo-digosiju.png" alt=""> <span>Digosiju</span></a>
  <form class="form auth-card" method="post"><?= csrf_field() ?>
    <a class="auth-back" href="../index.php">← Kembali ke beranda</a>
    <p class="auth-kicker">SELAMAT DATANG KEMBALI</p>
    <h2>Login</h2>
    <p class="auth-description">Masuk untuk melanjutkan pesanan favoritmu.</p>
    <?php if ($f): ?><div class="alert flash-<?= e($f['t']) ?>"><?= e($f['m']) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert flash-bad"><?= e($err) ?></div><?php endif; ?>
    <label for="email">Email</label>
    <input id="email" type="email" name="email" placeholder="nama@email.com" autocomplete="email" value="<?= e($email) ?>" required>
    <label for="password">Password</label>
    <input id="password" type="password" name="password" placeholder="Masukkan password" autocomplete="current-password" required>
    <button class="btn auth-submit" type="submit">Masuk ke Akun <span>→</span></button>
    <p class="auth-switch">Belum punya akun? <a href="register.php">Daftar sekarang</a></p>
  </form>
  <p class="auth-footnote">© <?= date('Y') ?> Digosiju</p>
</main></body></html>
