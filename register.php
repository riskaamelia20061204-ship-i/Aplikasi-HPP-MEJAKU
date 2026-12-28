<?php
require_once __DIR__ . '/config/config.php';

if (is_logged_in()) {
    redirect('pages/dashboard.php');
}

$pdo = get_db();

$error = '';
$form = [
    'nama_lengkap' => '',
    'username'     => '',
    'email'        => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Token keamanan formulir tidak valid. Silakan coba lagi.';
    } else {
        $form['nama_lengkap'] = trim(isset($_POST['nama_lengkap']) ? $_POST['nama_lengkap'] : '');
        $form['username']     = trim(isset($_POST['username']) ? $_POST['username'] : '');
        $form['email']        = trim(isset($_POST['email']) ? $_POST['email'] : '');
        $password             = isset($_POST['password']) ? (string) $_POST['password'] : '';
        $confirm              = isset($_POST['password_confirm']) ? (string) $_POST['password_confirm'] : '';

        if ($form['nama_lengkap'] === '' || $form['username'] === '' || $password === '') {
            $error = 'Nama lengkap, username, dan password wajib diisi.';
        } elseif (!preg_match('/^[a-zA-Z0-9_.-]{3,40}$/', $form['username'])) {
            $error = 'Username harus 3–40 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau strip.';
        } elseif ($form['email'] !== '' && !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
            $error = 'Format alamat email tidak valid.';
        } elseif (strlen($password) < 6) {
            $error = 'Password minimal 6 karakter.';
        } elseif ($password !== $confirm) {
            $error = 'Konfirmasi password tidak cocok.';
        } else {
            $check = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
            $check->execute([$form['username']]);
            if ($check->fetch()) {
                $error = 'Username sudah digunakan. Silakan pilih username lain.';
            } else {
                $stmt = $pdo->prepare('INSERT INTO users (nama_lengkap, username, email, password, role) VALUES (?, ?, ?, ?, ?)');
                $stmt->execute([
                    $form['nama_lengkap'],
                    $form['username'],
                    $form['email'] !== '' ? $form['email'] : null,
                    password_hash($password, PASSWORD_DEFAULT),
                    'user',
                ]);
                set_flash('success', 'Akun berhasil didaftarkan! Silakan login menggunakan username dan password Anda.');
                redirect('login.php');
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
  <title>Daftar Akun — <?= e(APP_NAME) ?></title>
  <link rel="stylesheet" href="<?= e(app_url('assets/css/style.css')) ?>">
</head>
<body class="auth-page">
  <div class="auth-shell">
    <!-- BAGIAN KIRI: GAMBAR MEJA KAYU -->
    <div class="auth-visual">
      <img src="<?= e(app_url('assets/images/mejaku-login.jpg')) ?>" alt="Pengrajin mengerjakan meja kayu di bengkel mebel">
      <div class="auth-visual-overlay">
        <div class="auth-visual-badge">
          <?= svg_icon('users', 'icon-sm') ?>
          <span>Registrasi Pengguna Baru</span>
        </div>
        <div class="auth-visual-content">
          <h2>Mulai Catat Usaha Mebel Anda Hari Ini.</h2>
          <p>Satu akun untuk mencatat seluruh produksi meja, menghitung HPP secara akurat, dan memantau laba rugi usaha secara real-time.</p>
          <div class="auth-feature-pills">
            <span>Database Terintegrasi</span>
            <span>Mudah Digunakan</span>
            <span>Bahasa Indonesia</span>
          </div>
        </div>
      </div>
    </div>

    <!-- BAGIAN KANAN: FORM DAFTAR AKUN -->
    <div class="auth-panel">
      <div class="auth-brand">
        <div class="brand-mark">HM</div>
        <div class="brand-text">
          <strong><?= e(APP_NAME) ?></strong>
          <small>Buat Akun Pengguna Baru</small>
        </div>
      </div>

      <div class="auth-heading">
        <h1>Daftar Akun</h1>
        <p>Lengkapi data di bawah untuk membuat akun baru di <?= e(APP_NAME) ?>.</p>
      </div>

      <?php if ($error !== ''): ?>
        <div class="alert alert-error" role="alert">
          <span class="alert-icon"><?= svg_icon('alert', 'icon-sm') ?></span>
          <span class="alert-text"><?= e($error) ?></span>
        </div>
      <?php endif; ?>

      <form method="post" action="">
        <?= csrf_field() ?>

        <div class="form-group">
          <label for="nama_lengkap">Nama Lengkap <span class="required">*</span></label>
          <input type="text" id="nama_lengkap" name="nama_lengkap" value="<?= e($form['nama_lengkap']) ?>" placeholder="Contoh: Budi Santoso" required autofocus>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="username">Username <span class="required">*</span></label>
            <input type="text" id="username" name="username" value="<?= e($form['username']) ?>" placeholder="budimebel" required>
          </div>
          <div class="form-group">
            <label for="email">Email (opsional)</label>
            <input type="email" id="email" name="email" value="<?= e($form['email']) ?>" placeholder="nama@email.com">
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="password">Password <span class="required">*</span></label>
            <input type="password" id="password" name="password" placeholder="Min. 6 karakter" minlength="6" required>
          </div>
          <div class="form-group">
            <label for="password_confirm">Ulangi Password <span class="required">*</span></label>
            <input type="password" id="password_confirm" name="password_confirm" placeholder="Ulangi password" minlength="6" required>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-block" style="padding:12px 18px; margin-top:4px;">
          Daftar Akun
        </button>
      </form>

      <div class="auth-divider">
        Sudah punya akun? <a href="<?= e(app_url('login.php')) ?>">Kembali ke Login</a>
      </div>
    </div>
  </div>
</body>
</html>
