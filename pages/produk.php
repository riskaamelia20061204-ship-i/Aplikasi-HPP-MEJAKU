<?php
require_once __DIR__ . '/../config/config.php';
require_login();

$pdo = get_db();
$user = current_user();

// Proses POST (Tambah / Edit / Hapus)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'delete') {
        $id = (int) (isset($_POST['id']) ? $_POST['id'] : 0);
        if ($id > 0) {
            $stmt = $pdo->prepare('DELETE FROM produk WHERE id = ?');
            $stmt->execute([$id]);
            set_flash('success', 'Data produk beserta komponen biaya terkait berhasil dihapus.');
        }
        redirect('pages/produk.php');
    }

    if ($action === 'create' || $action === 'update') {
        $id               = (int) (isset($_POST['id']) ? $_POST['id'] : 0);
        $namaProduk       = trim(isset($_POST['nama_produk']) ? $_POST['nama_produk'] : '');
        $jenisUkuran      = trim(isset($_POST['jenis_ukuran']) ? $_POST['jenis_ukuran'] : '');
        $jumlahDiproduksi = (int) (isset($_POST['jumlah_diproduksi']) ? $_POST['jumlah_diproduksi'] : 0);
        $tanggalProduksi  = trim(isset($_POST['tanggal_produksi']) ? $_POST['tanggal_produksi'] : '');
        $keterangan       = trim(isset($_POST['keterangan']) ? $_POST['keterangan'] : '');

        if ($namaProduk === '' || $jenisUkuran === '' || $jumlahDiproduksi <= 0 || $tanggalProduksi === '') {
            set_flash('error', 'Semua kolom wajib diisi dan jumlah meja diproduksi harus lebih dari 0.');
            redirect('pages/produk.php' . ($action === 'update' ? '?edit=' . $id : ''));
        }

        if ($action === 'create') {
            $stmt = $pdo->prepare('INSERT INTO produk (nama_produk, jenis_ukuran, jumlah_diproduksi, tanggal_produksi, keterangan, user_id) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$namaProduk, $jenisUkuran, $jumlahDiproduksi, $tanggalProduksi, $keterangan !== '' ? $keterangan : null, $user['id']]);
            set_flash('success', 'Data produk "' . $namaProduk . '" berhasil ditambahkan.');
        } else {
            $stmt = $pdo->prepare('UPDATE produk SET nama_produk = ?, jenis_ukuran = ?, jumlah_diproduksi = ?, tanggal_produksi = ?, keterangan = ? WHERE id = ?');
            $stmt->execute([$namaProduk, $jenisUkuran, $jumlahDiproduksi, $tanggalProduksi, $keterangan !== '' ? $keterangan : null, $id]);
            set_flash('success', 'Data produk "' . $namaProduk . '" berhasil diperbarui.');
        }
        redirect('pages/produk.php');
    }
}

// Mode Edit
$editData = null;
$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM produk WHERE id = ?');
    $stmt->execute([$editId]);
    $editData = $stmt->fetch() ?: null;
}

$report = get_hpp_report_data($pdo);
$produkList = $report['items'];

$pageTitle    = 'Data Produk';
$pageSubtitle = 'Kelola daftar produk meja kayu yang diproduksi beserta jumlah dan tanggal produksi';
$activeMenu   = 'produk';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="grid-sidebar-form">
  <!-- Form Tambah / Edit Produk -->
  <div class="card">
    <div class="card-header">
      <div>
        <h3><?= $editData ? 'Edit Data Produk' : 'Tambah Data Produk' ?></h3>
        <p><?= $editData ? 'Perbarui informasi meja yang dipilih' : 'Masukkan data batch produksi meja kayu baru' ?></p>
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
          <label for="nama_produk">Nama Produk <span class="required">*</span></label>
          <input type="text" id="nama_produk" name="nama_produk"
                 value="<?= e($editData ? $editData['nama_produk'] : '') ?>"
                 placeholder="Contoh: Meja Makan Jati Minimalis" required>
        </div>

        <div class="form-group">
          <label for="jenis_ukuran">Jenis atau Ukuran Meja <span class="required">*</span></label>
          <input type="text" id="jenis_ukuran" name="jenis_ukuran"
                 value="<?= e($editData ? $editData['jenis_ukuran'] : '') ?>"
                 placeholder="Contoh: Meja Makan 180 x 90 x 75 cm" required>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="jumlah_diproduksi">Jumlah Meja Diproduksi <span class="required">*</span></label>
            <input type="number" id="jumlah_diproduksi" name="jumlah_diproduksi" min="1" step="1"
                   value="<?= e($editData ? $editData['jumlah_diproduksi'] : '1') ?>" required>
          </div>
          <div class="form-group">
            <label for="tanggal_produksi">Tanggal Produksi <span class="required">*</span></label>
            <input type="date" id="tanggal_produksi" name="tanggal_produksi"
                   value="<?= e($editData ? $editData['tanggal_produksi'] : date('Y-m-d')) ?>" required>
          </div>
        </div>

        <div class="form-group">
          <label for="keterangan">Keterangan (opsional)</label>
          <textarea id="keterangan" name="keterangan" placeholder="Catatan batch produksi atau pesanan"><?= e($editData ? $editData['keterangan'] : '') ?></textarea>
        </div>

        <div class="btn-group">
          <button type="submit" class="btn btn-primary" style="flex:1;">
            <?= svg_icon('check', 'icon-sm') ?>
            <?= $editData ? 'Simpan Perubahan' : 'Simpan Data Produk' ?>
          </button>
          <?php if ($editData): ?>
            <a href="<?= e(app_url('pages/produk.php')) ?>" class="btn btn-cream">Batal</a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>

  <!-- Tabel Daftar Produk -->
  <div class="card">
    <div class="card-header">
      <div>
        <h3>Daftar Produk Meja Kayu (<?= count($produkList) ?>)</h3>
        <p>Pilih produk untuk mengisi bahan baku, pendukung, tenaga kerja, atau melihat HPP</p>
      </div>
      <div style="min-width:210px;">
        <input type="text" placeholder="Cari produk..." data-table-search="produkTable">
      </div>
    </div>
    <div class="card-body" style="padding-top:10px;">
      <div class="table-responsive">
        <table class="data-table" id="produkTable">
          <thead>
            <tr>
              <th>No</th>
              <th>Nama Produk &amp; Ukuran</th>
              <th class="text-center">Diproduksi</th>
              <th class="text-center">Sisa Stok</th>
              <th>Tanggal</th>
              <th class="text-right">HPP / Meja</th>
              <th class="text-center">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($produkList)): ?>
              <tr data-empty="1">
                <td colspan="7">
                  <div class="empty-state">
                    <strong>Belum ada data produk</strong>
                    Gunakan formulir di sebelah kiri untuk menambahkan produk pertama Anda.
                  </div>
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($produkList as $i => $p): ?>
                <tr>
                  <td><?= $i + 1 ?></td>
                  <td>
                    <a href="<?= e(app_url('pages/perhitungan_hpp.php?produk_id=' . $p['id'])) ?>" class="fw-bold"><?= e($p['nama_produk']) ?></a>
                    <div class="text-muted" style="font-size:11.5px;"><?= e($p['jenis_ukuran']) ?></div>
                    <?php if ($p['keterangan'] !== ''): ?>
                      <div style="font-size:11px; color:var(--text-soft);"><?= e($p['keterangan']) ?></div>
                    <?php endif; ?>
                  </td>
                  <td class="text-center nowrap"><span class="badge badge-brown"><?= (int) $p['jumlah_diproduksi'] ?> unit</span></td>
                  <td class="text-center nowrap"><?= (int) $p['sisa_stok'] ?> unit</td>
                  <td class="nowrap"><?= e(format_tanggal($p['tanggal_produksi'])) ?></td>
                  <td class="text-right nowrap fw-bold"><?= e(format_rupiah($p['hpp_per_meja'])) ?></td>
                  <td class="text-center nowrap">
                    <div class="table-actions">
                      <a href="<?= e(app_url('pages/perhitungan_hpp.php?produk_id=' . $p['id'])) ?>" class="btn btn-cream btn-sm" title="Lihat HPP">HPP</a>
                      <a href="<?= e(app_url('pages/produk.php?edit=' . $p['id'])) ?>" class="btn btn-edit btn-sm btn-icon" title="Edit"><?= svg_icon('edit', 'icon-sm') ?></a>
                      <form method="post" action="" style="display:inline;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm btn-icon" title="Hapus"
                                data-confirm="Hapus produk '<?= e($p['nama_produk']) ?>'? Seluruh data bahan, tenaga kerja, BOP, dan penjualan produk ini juga akan ikut terhapus.">
                          <?= svg_icon('trash', 'icon-sm') ?>
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
