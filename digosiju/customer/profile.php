<?php
require '../config/database.php';
require '../config/helpers.php';
$user = require_login();
$uid = (int)$user['id'];
$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if (($_POST['action'] ?? '') === 'profile') {
        $name = trim($_POST['name'] ?? ''); $phone = trim($_POST['phone'] ?? ''); $addr = trim($_POST['address'] ?? '');
        if (mb_strlen($name) < 2) $err = 'Nama minimal 2 karakter.';
        elseif ($phone !== '' && !valid_phone($phone)) $err = 'Nomor HP tidak valid.';
        else {
            $s = $conn->prepare('UPDATE users SET name=?, phone=?, address=? WHERE id=?');
            $s->bind_param('sssi', $name, $phone, $addr, $uid); $s->execute();
            $_SESSION['user']['name'] = $name; $_SESSION['user']['phone'] = $phone; $_SESSION['user']['address'] = $addr;
            $msg = 'Profil berhasil diperbarui.';
        }
    } elseif (($_POST['action'] ?? '') === 'password') {
        $r = $conn->prepare('SELECT password FROM users WHERE id=?'); $r->bind_param('i', $uid); $r->execute();
        $hash = $r->get_result()->fetch_assoc()['password'] ?? '';
        $new = $_POST['new'] ?? '';
        if (!password_verify($_POST['old'] ?? '', $hash)) $err = 'Password lama salah.';
        elseif (strlen($new) < 6) $err = 'Password baru minimal 6 karakter.';
        elseif ($new !== ($_POST['new2'] ?? '')) $err = 'Konfirmasi password tidak sama.';
        else {
            $h = password_hash($new, PASSWORD_DEFAULT);
            $s = $conn->prepare('UPDATE users SET password=? WHERE id=?'); $s->bind_param('si', $h, $uid); $s->execute();
            $msg = 'Password berhasil diganti.';
        }
    }
}
$r = $conn->prepare('SELECT name,email,phone,address FROM users WHERE id=?'); $r->bind_param('i', $uid); $r->execute();
$u = $r->get_result()->fetch_assoc();
$st = $conn->query("SELECT COUNT(*) n, COALESCE(SUM(total),0) t FROM orders WHERE user_id=$uid AND status<>'cancelled'")->fetch_assoc();

shop_head('Profil Saya');
$initial = mb_strtoupper(mb_substr($u['name'], 0, 1));
?>
<div class="profile-wrap">
  <?php if ($msg): ?><div class="alert flash-ok"><?= e($msg) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="alert flash-bad"><?= e($err) ?></div><?php endif; ?>

  <section class="panel profile-head">
    <div class="profile-ava"><?= e($initial) ?></div>
    <div class="profile-id"><h1><?= e($u['name']) ?></h1><span class="muted"><?= e($u['email']) ?></span></div>
    <div class="profile-stats">
      <div><b><?= (int)$st['n'] ?></b><small>Pesanan</small></div>
      <div><b><?= rupiah($st['t']) ?></b><small>Total belanja</small></div>
    </div>
    <a class="btn secondary" href="orders.php">Lihat Pesanan</a>
  </section>

  <div class="profile-grid">
    <form method="post" class="panel"><?= csrf_field() ?><input type="hidden" name="action" value="profile">
      <h3>Data Diri</h3>
      <div class="field"><label for="name">Nama lengkap</label><input id="name" name="name" value="<?= e($u['name']) ?>" maxlength="100" required></div>
      <div class="field"><label for="phone">No. HP / WhatsApp</label><input id="phone" name="phone" inputmode="tel" value="<?= e($u['phone']) ?>" placeholder="08xxxxxxxxxx"></div>
      <div class="field"><label for="address">Alamat utama</label><textarea id="address" name="address" rows="3" placeholder="Otomatis terisi saat checkout"><?= e($u['address']) ?></textarea></div>
      <div class="form-actions"><button class="btn">Simpan Profil</button></div>
    </form>

    <form method="post" class="panel"><?= csrf_field() ?><input type="hidden" name="action" value="password">
      <h3>Ganti Password</h3>
      <div class="field"><label for="old">Password lama</label><input id="old" type="password" name="old" autocomplete="current-password" required></div>
      <div class="field"><label for="new">Password baru</label><input id="new" type="password" name="new" minlength="6" autocomplete="new-password" required></div>
      <div class="field"><label for="new2">Ulangi password baru</label><input id="new2" type="password" name="new2" minlength="6" autocomplete="new-password" required></div>
      <div class="form-actions"><button class="btn secondary">Ganti Password</button></div>
    </form>
  </div>
</div>
<?php shop_foot();
