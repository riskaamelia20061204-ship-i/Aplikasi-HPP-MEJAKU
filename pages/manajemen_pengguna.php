<?php
require_once __DIR__ . '/../config/config.php';
require_login();

$pdo = get_db();
$me = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'delete') {
        $id = (int) (isset($_POST['id']) ? $_POST['id'] : 0);
        if ($id === (int) $me['id']) {
            set_flash('error', 'Anda tidak dapat menghapus akun yang sedang digunakan untuk login.');
            redirect('pages/manajemen_pengguna.php');
        }
        if ($id > 0) {
            $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
            $stmt->execute([$id]);
            set_flash('success', 'Akun pengguna berhasil dihapus.');
        }
        redirect('pages/manajemen_pengguna.php');
    }

    if ($action === 'create' || $action === 'update') {
        $id          = (int) (isset($_POST['id']) ? $_POST['id'] : 0);
        $namaLengkap = trim(isset($_POST['nama_lengkap']) ? $_POST['nama_lengkap'] : '');
        $username    = trim(isset($_POST['username']) ? $_POST['username'] : '');
        $email       = trim(isset($_POST['email']) ? $_POST['email'] : '');
        $role        = isset($_POST['role']) && $_POST['role'] === 'admin' ? 'admin' : 'user';
        $password    = isset($_POST['password']) ? (string) $_POST['password'] : '';

        if ($namaLengkap === '' || $username === '') {
            set_flash('error', 'Nama lengkap dan username wajib diisi.');
            redirect('pages/manajemen_pengguna.php' . ($action === 'update' ? '?edit=' . $id : ''));
        }
        if (!preg_match('/^[a-zA-Z0-9_.-]{3,40}$/', $username)) {
            set_flash('error', 'Username harus 3–40 karakter (huruf, angka, titik, garis bawah, atau strip).');
            redirect('pages/manajemen_pengguna.php' . ($action === 'update' ? '?edit=' . $id : ''));
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_flash('error', 'Format email tidak valid.');
            redirect('pages/manajemen_pengguna.php' . ($action === 'update' ? '?edit=' . $id : ''));
        }

        if ($action === 'create') {
            if (strlen($password) < 6) {
                set_flash('error', 'Password pengguna baru minimal 6 karakter.');
                redirect('pages/manajemen_pengguna.php');
            }
            $chk = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
            $chk->execute([$username]);
            if ($chk->fetch()) {
                set_flash('error', 'Username "' . $username . '" sudah digunakan.');
                redirect('pages/manajemen_pengguna.php');
            }
            $stmt = $pdo->prepare('INSERT INTO users (nama_lengkap, username, email, password, role) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$namaLengkap, $username, $email !== '' ? $email : null, password_hash($password, PASSWORD_DEFAULT), $role]);
            set_flash('success', 'Pengguna "' . $namaLengkap . '" berhasil ditambahkan.');
        } else {
            $chk = $pdo->prepare('SELECT id FROM users WHERE username = ? AND id <> ? LIMIT 1');
            $chk->execute([$username, $id]);
            if ($chk->fetch()) {
                set_flash('error', 'Username "' . $username . '" sudah dipakai pengguna lain.');
                redirect('pages/manajemen_pengguna.php?edit=' . $id);
            }
            if ($password !== '') {
                if (strlen($password) < 6) {
                    set_flash('error', 'Password baru minimal 6 karakter.');
                    redirect('pages/manajemen_pengguna.php?edit=' . $id);
                }
                $stmt = $pdo->prepare('UPDATE users SET nama_lengkap = ?, username = ?, email = ?, role = ?, password = ? WHERE id = ?');
                $stmt->execute([$namaLengkap, $username, $email !== '' ? $email : null, $role, password_hash($password, PASSWORD_DEFAULT), $id]);
            } else {
                $stmt = $pdo->prepare('UPDATE users SET nama_lengkap = ?, username = ?, email = ?, role = ? WHERE id = ?');
                $stmt->execute([$namaLengkap, $username, $email !== '' ? $email : null, $role, $id]);
            }

            // Sinkronisasi session jika user mengedit profilnya sendiri
            if ($id === (int) $me['id']) {
                $_SESSION['user']['nama_lengkap'] = $namaLengkap;
                $_SESSION['user']['username']     = $username;
                $_SESSION['user']['email']        = $email;
                $_SESSION['user']['role']         = $role;
            }
            set_flash('success', 'Data pengguna "' . $namaLengkap . '" berhasil diperbarui.');
        }
        redirect('pages/manajemen_pengguna.php');
    }
}

$editData = null;
$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT id, nama_lengkap, username, email, role FROM users WHERE id = ?');
    $stmt->execute([$editId]);
    $editData = $stmt->fetch() ?: null;
}

$users = $pdo->query('SELECT id, nama_lengkap, username, email, role, created_at FROM users ORDER BY id ASC')->fetchAll();

$pageTitle    = 'Manajemen Pengguna';
$pageSubtitle = 'Tambah, edit, hapus akun pengguna serta atur peran akses aplikasi HPP MEJAKU';
$activeMenu   = 'manajemen_pengguna';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="grid-sidebar-form">
  <div class="card">
    <div class="card-header">
      <div>
        <h3><?= $editData ? 'Edit Pengguna' : 'Tambah Pengguna Baru' ?></h3>
        <p><?= $editData ? 'Kosongkan password jika tidak ingin mengubahnya' : 'Buat akun baru untuk operator atau admin mebel' ?></p>
      </div>
    </div>
    <div class="card-body">
      <form method="post" action="">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $editData ? 'update' : 'create' ?>">
        <?php if ($editData): ?>
          <input type="hidden" name="id" value="<?= (int) $editData['id'] ?>">
        <?php endif; ?>

        <div class="form-group">
          <label for="nama_lengkap">Nama Lengkap <span class="required">*</span></label>
          <input type="text" id="nama_lengkap" name="nama_lengkap"
                 value="<?= e($editData ? $editData['nama_lengkap'] : '') ?>" placeholder="Contoh: Hendra Wijaya" required>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="username">Username <span class="required">*</span></label>
            <input type="text" id="username" name="username"
                   value="<?= e($editData ? $editData['username'] : '') ?>" placeholder="hendra" required>
          </div>
          <div class="form-group">
            <label for="role">Peran (Role) <span class="required">*</span></label>
            <select id="role" name="role">
              <option value="user" <?= ($editData && $editData['role'] === 'user') ? 'selected' : '' ?>>Pengguna / Staff</option>
              <option value="admin" <?= ($editData && $editData['role'] === 'admin') ? 'selected' : '' ?>>Administrator</option>
            </select>
          </div>
        </div>

        <div class="form-group">
          <label for="email">Email (opsional)</label>
          <input type="email" id="email" name="email"
                 value="<?= e($editData ? $editData['email'] : '') ?>" placeholder="nama@email.com">
        </div>

        <div class="form-group">
          <label for="password">
            Password <?= $editData ? '<small class="text-muted">(opsional)</small>' : '<span class="required">*</span>' ?>
          </label>
          <input type="password" id="password" name="password"
                 placeholder="<?= $editData ? 'Biarkan kosong jika tetap' : 'Minimal 6 karakter' ?>"
                 <?= $editData ? '' : 'required minlength="6"' ?>>
        </div>

        <div class="btn-group">
          <button type="submit" class="btn btn-primary" style="flex:1;">
            <?= svg_icon('check', 'icon-sm') ?> <?= $editData ? 'Simpan Perubahan' : 'Tambah Pengguna' ?>
          </button>
          <?php if ($editData): ?>
            <a href="<?= e(app_url('pages/manajemen_pengguna.php')) ?>" class="btn btn-cream">Batal</a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div>
        <h3>Daftar Pengguna Terdaftar (<?= count($users) ?>)</h3>
        <p>Semua password tersimpan aman menggunakan enkripsi bcrypt</p>
      </div>
    </div>
    <div class="card-body" style="padding-top:10px;">
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>No</th>
              <th>Nama Lengkap</th>
              <th>Username</th>
              <th>Email</th>
              <th class="text-center">Role</th>
              <th>Terdaftar</th>
              <th class="text-center">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($users as $i => $u): ?>
              <tr>
                <td><?= $i + 1 ?></td>
                <td>
                  <strong><?= e($u['nama_lengkap']) ?></strong>
                  <?php if ((int) $u['id'] === (int) $me['id']): ?>
                    <span class="badge badge-brown" style="margin-left:4px;">Akun Anda</span>
                  <?php endif; ?>
                </td>
                <td><code><?= e($u['username']) ?></code></td>
                <td class="text-muted"><?= e($u['email'] ?: '-') ?></td>
                <td class="text-center">
                  <?php if ($u['role'] === 'admin'): ?>
                    <span class="badge badge-dark">Admin</span>
                  <?php else: ?>
                    <span class="badge badge-neutral">Pengguna</span>
                  <?php endif; ?>
                </td>
                <td class="nowrap"><?= e(format_tanggal($u['created_at'])) ?></td>
                <td class="text-center nowrap">
                  <div class="table-actions">
                    <a href="<?= e(app_url('pages/manajemen_pengguna.php?edit=' . $u['id'])) ?>" class="btn btn-edit btn-sm btn-icon" title="Edit"><?= svg_icon('edit', 'icon-sm') ?></a>
                    <?php if ((int) $u['id'] !== (int) $me['id']): ?>
                      <form method="post" action="" style="display:inline;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm btn-icon" title="Hapus" data-confirm="Hapus akun pengguna '<?= e($u['nama_lengkap']) ?>'?">
                          <?= svg_icon('trash', 'icon-sm') ?>
                        </button>
                      </form>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
