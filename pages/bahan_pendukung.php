<?php
require_once __DIR__ . '/../config/config.php';
require_login();

$pdo = get_db();
$produkList = get_all_produk($pdo);
$filterProdukId = isset($_GET['produk_id']) ? (int) $_GET['produk_id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'delete') {
        $id = (int) (isset($_POST['id']) ? $_POST['id'] : 0);
        if ($id > 0) {
            $stmt = $pdo->prepare('DELETE FROM bahan_pendukung WHERE id = ?');
            $stmt->execute([$id]);
            set_flash('success', 'Data bahan pendukung berhasil dihapus.');
        }
        redirect('pages/bahan_pendukung.php' . ($filterProdukId > 0 ? '?produk_id=' . $filterProdukId : ''));
    }

    if ($action === 'create' || $action === 'update') {
        $id              = (int) (isset($_POST['id']) ? $_POST['id'] : 0);
        $produkId        = (int) (isset($_POST['produk_id']) ? $_POST['produk_id'] : 0);
        $namaBahan       = trim(isset($_POST['nama_bahan']) ? $_POST['nama_bahan'] : '');
        $satuan          = trim(isset($_POST['satuan']) ? $_POST['satuan'] : '');
        $hargaBeli       = parse_number(isset($_POST['harga_beli']) ? $_POST['harga_beli'] : 0);
        $jumlahDigunakan = parse_number(isset($_POST['jumlah_digunakan']) ? $_POST['jumlah_digunakan'] : 0);
        $totalBiaya      = round($hargaBeli * $jumlahDigunakan, 2);

        if ($produkId <= 0 || $namaBahan === '' || $satuan === '' || $hargaBeli < 0 || $jumlahDigunakan <= 0) {
            set_flash('error', 'Pastikan produk dipilih, nama & satuan diisi, harga tidak negatif, dan jumlah digunakan lebih dari 0.');
            redirect('pages/bahan_pendukung.php' . ($action === 'update' ? '?edit=' . $id : ''));
        }

        if ($action === 'create') {
            $stmt = $pdo->prepare('INSERT INTO bahan_pendukung (produk_id, nama_bahan, satuan, harga_beli, jumlah_digunakan, total_biaya) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$produkId, $namaBahan, $satuan, $hargaBeli, $jumlahDigunakan, $totalBiaya]);
            set_flash('success', 'Bahan pendukung "' . $namaBahan . '" berhasil ditambahkan (' . format_rupiah($totalBiaya) . ').');
        } else {
            $stmt = $pdo->prepare('UPDATE bahan_pendukung SET produk_id = ?, nama_bahan = ?, satuan = ?, harga_beli = ?, jumlah_digunakan = ?, total_biaya = ? WHERE id = ?');
            $stmt->execute([$produkId, $namaBahan, $satuan, $hargaBeli, $jumlahDigunakan, $totalBiaya, $id]);
            set_flash('success', 'Data bahan pendukung "' . $namaBahan . '" berhasil diperbarui (' . format_rupiah($totalBiaya) . ').');
        }
        redirect('pages/bahan_pendukung.php' . ($filterProdukId > 0 ? '?produk_id=' . $filterProdukId : ''));
    }
}

$editData = null;
$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM bahan_pendukung WHERE id = ?');
    $stmt->execute([$editId]);
    $editData = $stmt->fetch() ?: null;
}

$sql = 'SELECT bp.*, p.nama_produk
        FROM bahan_pendukung bp
        JOIN produk p ON p.id = bp.produk_id';
$params = [];
if ($filterProdukId > 0) {
    $sql .= ' WHERE bp.produk_id = ?';
    $params[] = $filterProdukId;
}
$sql .= ' ORDER BY p.tanggal_produksi DESC, bp.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$grandTotal = 0.0;
foreach ($rows as $r) {
    $grandTotal += (float) $r['total_biaya'];
}

$pageTitle    = 'Data Bahan Pendukung';
$pageSubtitle = 'Catat biaya bahan pendukung seperti paku, cat, amplas, lem kayu, dan vernis';
$activeMenu   = 'bahan_pendukung';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="grid-sidebar-form">
  <div class="card">
    <div class="card-header">
      <div>
        <h3><?= $editData ? 'Edit Bahan Pendukung' : 'Tambah Bahan Pendukung' ?></h3>
        <p>Total biaya dihitung otomatis dari Harga Beli × Jumlah</p>
      </div>
    </div>
    <div class="card-body">
      <?php if (empty($produkList)): ?>
        <div class="alert alert-warning">
          <span class="alert-text">Tambahkan minimal 1 <strong>Data Produk</strong> terlebih dahulu.</span>
        </div>
        <a href="<?= e(app_url('pages/produk.php')) ?>" class="btn btn-primary btn-block">Tambah Data Produk</a>
      <?php else: ?>
        <form method="post" action="">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="<?= $editData ? 'update' : 'create' ?>">
          <?php if ($editData): ?>
            <input type="hidden" name="id" value="<?= (int) $editData['id'] ?>">
          <?php endif; ?>

          <div class="form-group">
            <label for="produk_id">Produk Meja <span class="required">*</span></label>
            <select id="produk_id" name="produk_id" required>
              <option value="">-- Pilih Produk --</option>
              <?php foreach ($produkList as $p): ?>
                <?php $selectedId = $editData ? (int) $editData['produk_id'] : $filterProdukId; ?>
                <option value="<?= (int) $p['id'] ?>" <?= $selectedId === (int) $p['id'] ? 'selected' : '' ?>>
                  <?= e($p['nama_produk']) ?> (<?= (int) $p['jumlah_diproduksi'] ?> unit)
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="nama_bahan">Nama Bahan Pendukung <span class="required">*</span></label>
            <input type="text" id="nama_bahan" name="nama_bahan" list="listBahanPendukung"
                   value="<?= e($editData ? $editData['nama_bahan'] : '') ?>"
                   placeholder="Paku, Cat, Amplas, Lem..." required>
            <datalist id="listBahanPendukung">
              <option value="Paku">
              <option value="Cat">
              <option value="Amplas">
              <option value="Lem Kayu">
              <option value="Vernis / Plitur">
              <option value="Sekrup">
              <option value="Thinner">
            </datalist>
            <small class="input-help">Pilih cepat: Paku, Cat, Amplas, Lem Kayu, Vernis/Plitur.</small>
          </div>

          <div class="form-group">
            <label for="satuan">Satuan <span class="required">*</span></label>
            <input type="text" id="satuan" name="satuan" list="listSatuanBP"
                   value="<?= e($editData ? $editData['satuan'] : '') ?>"
                   placeholder="Contoh: Kg, Kaleng, Liter, Bungkus" required>
            <datalist id="listSatuanBP">
              <option value="Kg">
              <option value="Kaleng">
              <option value="Liter">
              <option value="Bungkus">
              <option value="Lembar">
              <option value="Pcs">
            </datalist>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label for="harga_beli">Harga Beli (Rp) <span class="required">*</span></label>
              <input type="number" id="harga_beli" name="harga_beli" min="0" step="0.01" data-calc="harga"
                     value="<?= e($editData ? $editData['harga_beli'] : '') ?>" placeholder="0" required>
            </div>
            <div class="form-group">
              <label for="jumlah_digunakan">Jumlah Digunakan <span class="required">*</span></label>
              <input type="number" id="jumlah_digunakan" name="jumlah_digunakan" min="0.01" step="0.01" data-calc="jumlah"
                     value="<?= e($editData ? $editData['jumlah_digunakan'] : '') ?>" placeholder="1" required>
            </div>
          </div>

          <div class="calc-preview">
            <div>
              <div class="calc-preview-label">Total Biaya Otomatis</div>
              <div class="calc-preview-formula">Harga Beli × Jumlah Digunakan</div>
            </div>
            <div class="calc-preview-value" data-calc-output="total_bahan">Rp 0</div>
          </div>

          <div class="btn-group">
            <button type="submit" class="btn btn-primary" style="flex:1;">
              <?= svg_icon('check', 'icon-sm') ?> <?= $editData ? 'Simpan Perubahan' : 'Simpan Bahan Pendukung' ?>
            </button>
            <?php if ($editData): ?>
              <a href="<?= e(app_url('pages/bahan_pendukung.php')) ?>" class="btn btn-cream">Batal</a>
            <?php endif; ?>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div>
        <h3>Daftar Biaya Bahan Pendukung</h3>
        <p>Rekap seluruh pemakaian paku, cat, dan bahan finishing</p>
      </div>
    </div>
    <div class="card-body">
      <form method="get" action="" class="filter-bar">
        <div class="form-group">
          <label for="filter_produk_id">Filter Berdasarkan Produk</label>
          <select id="filter_produk_id" name="produk_id" onchange="this.form.submit()">
            <option value="0">Semua Produk</option>
            <?php foreach ($produkList as $p): ?>
              <option value="<?= (int) $p['id'] ?>" <?= $filterProdukId === (int) $p['id'] ? 'selected' : '' ?>>
                <?= e($p['nama_produk']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="search_bp">Cari Nama Bahan</label>
          <input type="text" id="search_bp" placeholder="Cari paku, cat, dll..." data-table-search="bpTable">
        </div>
        <?php if ($filterProdukId > 0): ?>
          <a href="<?= e(app_url('pages/bahan_pendukung.php')) ?>" class="btn btn-cream">Reset</a>
        <?php endif; ?>
      </form>

      <div class="table-responsive">
        <table class="data-table" id="bpTable">
          <thead>
            <tr>
              <th>No</th>
              <th>Produk</th>
              <th>Nama Bahan</th>
              <th>Satuan</th>
              <th class="text-right">Harga Beli</th>
              <th class="text-center">Jumlah</th>
              <th class="text-right">Total Biaya</th>
              <th class="text-center">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($rows)): ?>
              <tr data-empty="1">
                <td colspan="8"><div class="empty-state"><strong>Belum ada data bahan pendukung</strong></div></td>
              </tr>
            <?php else: ?>
              <?php foreach ($rows as $i => $r): ?>
                <tr>
                  <td><?= $i + 1 ?></td>
                  <td class="fw-bold"><?= e($r['nama_produk']) ?></td>
                  <td><span class="badge badge-brown"><?= e($r['nama_bahan']) ?></span></td>
                  <td><?= e($r['satuan']) ?></td>
                  <td class="text-right nowrap"><?= e(format_rupiah($r['harga_beli'])) ?></td>
                  <td class="text-center nowrap"><?= e(format_angka($r['jumlah_digunakan'])) ?></td>
                  <td class="text-right nowrap fw-bold"><?= e(format_rupiah($r['total_biaya'])) ?></td>
                  <td class="text-center nowrap">
                    <div class="table-actions">
                      <a href="<?= e(app_url('pages/bahan_pendukung.php?edit=' . $r['id'] . ($filterProdukId > 0 ? '&produk_id=' . $filterProdukId : ''))) ?>" class="btn btn-edit btn-sm btn-icon" title="Edit"><?= svg_icon('edit', 'icon-sm') ?></a>
                      <form method="post" action="" style="display:inline;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm btn-icon" title="Hapus" data-confirm="Hapus bahan pendukung '<?= e($r['nama_bahan']) ?>'?">
                          <?= svg_icon('trash', 'icon-sm') ?>
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
          <?php if (!empty($rows)): ?>
            <tfoot>
              <tr>
                <td colspan="6" class="text-right">Total Biaya Bahan Pendukung:</td>
                <td class="text-right nowrap"><?= e(format_rupiah($grandTotal)) ?></td>
                <td></td>
              </tr>
            </tfoot>
          <?php endif; ?>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
