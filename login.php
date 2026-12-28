<?php
require_once __DIR__ . '/config/config.php';

if (is_logged_in()) {
    redirect('pages/dashboard.php');
}

// Pastikan koneksi database & akun default siap
$pdo = get_db();

$error = '';
$usernameVal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Token keamanan formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
    } else {
        $usernameVal = trim(isset($_POST['username']) ? $_POST['username'] : '');
        $password    = isset($_POST['password']) ? (string) $_POST['password'] : '';

        if ($usernameVal === '' || $password === '') {
            $error = 'Username dan password wajib diisi.';
        } else {
            $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
            $stmt->execute([$usernameVal]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                login_user($user);
                set_flash('success', 'Selamat datang kembali, ' . $user['nama_lengkap'] . '!');
                redirect('pages/dashboard.php');
            } else {
                $error = 'Username atau password salah. Silakan periksa kembali.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — <?= e(APP_NAME) ?></title>
  <link rel="stylesheet" href="<?= e(app_url('assets/css/style.css')) ?>">
</head>
<body class="auth-page">
  <div class="auth-shell">
    <!-- BAGIAN KIRI: GAMBAR MEJA KAYU -->
    <div class="auth-visual">
      <img src="<?= e(app_url('assets/images/mejaku-login.jpg')) ?>" alt="Pengrajin mengerjakan meja kayu di bengkel mebel">
      <div class="auth-visual-overlay">
        <div class="auth-visual-badge">
          <?= svg_icon('produk', 'icon-sm') ?>
          <span>Usaha Mebel Meja Kayu</span>
        </div>
        <div class="auth-visual-content">
          <h2>Kelola Biaya Produksi &amp; Keuntungan Lebih Rapi.</h2>
          <p>Hitung Harga Pokok Produksi (HPP) meja kayu secara otomatis dari bahan baku, bahan pendukung, tenaga kerja, hingga BOP.</p>
          <div class="auth-feature-pills">
            <span>BTKL &amp; Non-BTKL</span>
            <span>HPP Otomatis</span>
            <span>Laporan Laba/Rugi</span>
            <span>Unduh PDF</span>
          </div>
        </div>
      </div>
    </div>

    <!-- BAGIAN KANAN: FORM LOGIN -->
    <div class="auth-panel">
      <div class="auth-brand">
        <div class="brand-mark">HM</div>
        <div class="brand-text">
          <strong><?= e(APP_NAME) ?></strong>
          <small><?= e(APP_FULL_NAME) ?></small>
        </div>
      </div>

      <div class="auth-heading">
        <h1>Masuk ke Akun</h1>
        <p>Masukkan username dan password Anda untuk mulai mengelola perhitungan HPP.</p>
      </div>

      <?= render_flashes() ?>

      <?php if ($error !== ''): ?>
        <div class="alert alert-error" role="alert">
          <span class="alert-icon"><?= svg_icon('alert', 'icon-sm') ?></span>
          <span class="alert-text"><?= e($error) ?></span>
        </div>
      <?php endif; ?>

      <form method="post" action="" autocomplete="on">
        <?= csrf_field() ?>

        <div class="form-group">
          <label for="username">Username <span class="required">*</span></label>
          <input type="text" id="username" name="username" value="<?= e($usernameVal) ?>" placeholder="Masukkan username" required autofocus>
        </div>

        <div class="form-group">
          <label for="password">Password <span class="required">*</span></label>
          <input type="password" id="password" name="password" placeholder="Masukkan password" required>
        </div>

        <button type="submit" class="btn btn-primary btn-block" style="padding:12px 18px; margin-top:6px;">
          Masuk ke Aplikasi
        </button>
      </form>

      <div class="auth-divider">
        Belum punya akun? <a href="<?= e(app_url('register.php')) ?>">Daftar Akun Baru</a>
      </div>

      <div class="auth-demo-box">
        <strong>Akun Demo Bawaan:</strong><br>
        Admin: <code>admin</code> / <code>admin123</code> &nbsp;•&nbsp; Staff: <code>staff</code> / <code>staff123</code>
      </div>
    </div>
  </div>
</body>
</html>
