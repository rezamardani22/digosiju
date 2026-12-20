<?php
require '../config/database.php';
require '../config/helpers.php';

if (isset($_SESSION['user'])) redirect('../index.php');

$err = ''; $name = ''; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = (string)($_POST['password'] ?? '');

    if (mb_strlen($name) < 2 || mb_strlen($name) > 100)            $err = 'Nama harus 2–100 karakter.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) $err = 'Format email tidak valid.';
    elseif (strlen($pass) < 6)                                      $err = 'Password minimal 6 karakter.';
    else {
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        try {
            $s = $conn->prepare('INSERT INTO users(name,email,password) VALUES(?,?,?)');
            $s->bind_param('sss', $name, $email, $hash); $s->execute();
            flash('Akun berhasil dibuat. Silakan login.', 'ok');
            redirect('login.php');
        } catch (mysqli_sql_exception $e) {
            $err = $e->getCode() === 1062 ? 'Email sudah digunakan.' : 'Pendaftaran gagal. Coba lagi sebentar lagi.';
        }
    }
}
?><!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="icon" type="image/png" href="../uploads/logo-digosiju.png">
<link rel="stylesheet" href="../assets/css/style.css?v=<?= asset_v() ?>"><title>Daftar - Digosiju</title></head>
<body class="auth-page"><main class="auth-shell">
  <a class="auth-brand" href="../index.php"><img src="../uploads/logo-digosiju.png" alt=""> <span>Digosiju</span></a>
  <form class="form auth-card" method="post"><?= csrf_field() ?>
    <a class="auth-back" href="../index.php">← Kembali ke beranda</a>
    <p class="auth-kicker">GABUNG BERSAMA KAMI</p>
    <h2>Buat Akun</h2>
    <p class="auth-description">Daftar agar lebih mudah memesan Digosiju.</p>
    <?php if ($err): ?><div class="alert flash-bad"><?= e($err) ?></div><?php endif; ?>
    <label for="name">Nama lengkap</label>
    <input id="name" name="name" placeholder="Nama kamu" autocomplete="name" maxlength="100" value="<?= e($name) ?>" required>
    <label for="email">Email</label>
    <input id="email" type="email" name="email" placeholder="nama@email.com" autocomplete="email" maxlength="120" value="<?= e($email) ?>" required>
    <label for="password">Password</label>
    <input id="password" type="password" name="password" placeholder="Buat password (min. 6 karakter)" autocomplete="new-password" minlength="6" required>
    <button class="btn auth-submit" type="submit">Buat Akun <span>→</span></button>
    <p class="auth-switch">Sudah punya akun? <a href="login.php">Login</a></p>
  </form>
  <p class="auth-footnote">© <?= date('Y') ?> Digosiju</p>
</main></body></html>
