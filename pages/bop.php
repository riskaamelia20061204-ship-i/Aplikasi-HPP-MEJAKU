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
            $stmt = $pdo->prepare('DELETE FROM bop WHERE id = ?');
            $stmt->execute([$id]);
            set_flash('success', 'Data Biaya Overhead Pabrik (BOP) berhasil dihapus.');
        }
        redirect('pages/bop.php' . ($filterProdukId > 0 ? '?produk_id=' . $filterProdukId : ''));
    }

    if ($action === 'create' || $action === 'update') {
        $id             = (int) (isset($_POST['id']) ? $_POST['id'] : 0);
        $produkId       = (int) (isset($_POST['produk_id']) ? $_POST['produk_id'] : 0);
        $listrik        = max(0, parse_number(isset($_POST['biaya_listrik']) ? $_POST['biaya_listrik'] : 0));
        $mesinPotong    = max(0, parse_number(isset($_POST['biaya_mesin_potong']) ? $_POST['biaya_mesin_potong'] : 0));
        $mesinKetam     = max(0, parse_number(isset($_POST['biaya_mesin_ketam']) ? $_POST['biaya_mesin_ketam'] : 0));
        $peralatanLain  = max(0, parse_number(isset($_POST['biaya_peralatan_lain']) ? $_POST['biaya_peralatan_lain'] : 0));
        $penyusutan     = max(0, parse_number(isset($_POST['biaya_penyusutan_mesin']) ? $_POST['biaya_penyusutan_mesin'] : 0));
        $keterangan     = trim(isset($_POST['keterangan']) ? $_POST['keterangan'] : '');

        $totalBop = round($listrik + $mesinPotong + $mesinKetam + $peralatanLain + $penyusutan, 2);

        if ($produkId <= 0) {
            set_flash('error', 'Silakan pilih produk meja terlebih dahulu.');
            redirect('pages/bop.php' . ($action === 'update' ? '?edit=' . $id : ''));
        }

        if ($action === 'create') {
            $stmt = $pdo->prepare('INSERT INTO bop (produk_id, biaya_listrik, biaya_mesin_potong, biaya_mesin_ketam, biaya_peralatan_lain, biaya_penyusutan_mesin, total_bop, keterangan) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$produkId, $listrik, $mesinPotong, $mesinKetam, $peralatanLain, $penyusutan, $totalBop, $keterangan !== '' ? $keterangan : null]);
            set_flash('success', 'Data BOP berhasil ditambahkan (Total: ' . format_rupiah($totalBop) . ').');
        } else {
            $stmt = $pdo->prepare('UPDATE bop SET produk_id = ?, biaya_listrik = ?, biaya_mesin_potong = ?, biaya_mesin_ketam = ?, biaya_peralatan_lain = ?, biaya_penyusutan_mesin = ?, total_bop = ?, keterangan = ? WHERE id = ?');
            $stmt->execute([$produkId, $listrik, $mesinPotong, $mesinKetam, $peralatanLain, $penyusutan, $totalBop, $keterangan !== '' ? $keterangan : null, $id]);
            set_flash('success', 'Data BOP berhasil diperbarui (Total: ' . format_rupiah($totalBop) . ').');
        }
        redirect('pages/bop.php' . ($filterProdukId > 0 ? '?produk_id=' . $filterProdukId : ''));
    }
}

$editData = null;
$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM bop WHERE id = ?');
    $stmt->execute([$editId]);
    $editData = $stmt->fetch() ?: null;
}

$sql = 'SELECT b.*, p.nama_produk
        FROM bop b
        JOIN produk p ON p.id = b.produk_id';
$params = [];
if ($filterProdukId > 0) {
    $sql .= ' WHERE b.produk_id = ?';
    $params[] = $filterProdukId;
}
$sql .= ' ORDER BY p.tanggal_produksi DESC, b.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$grandTotal = 0.0;
foreach ($rows as $r) {
    $grandTotal += (float) $r['total_bop'];
}

$pageTitle    = 'Biaya Overhead Pabrik (BOP)';
$pageSubtitle = 'Catat biaya listrik, mesin potong, mesin ketam, peralatan lainnya, dan penyusutan mesin';
$activeMenu   = 'bop';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="grid-sidebar-form">
  <div class="card">
    <div class="card-header">
      <div>
        <h3><?= $editData ? 'Edit Data BOP' : 'Tambah Data BOP' ?></h3>
        <p>Total BOP dijumlahkan otomatis dari seluruh komponen</p>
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

          <div class="form-row">
            <div class="form-group">
              <label for="biaya_listrik">Biaya Listrik (Rp)</label>
              <input type="number" id="biaya_listrik" name="biaya_listrik" min="0" step="0.01" data-calc-bop
                     value="<?= e($editData ? $editData['biaya_listrik'] : '0') ?>">
            </div>
            <div class="form-group">
              <label for="biaya_mesin_potong">Biaya Mesin Potong (Rp)</label>
              <input type="number" id="biaya_mesin_potong" name="biaya_mesin_potong" min="0" step="0.01" data-calc-bop
                     value="<?= e($editData ? $editData['biaya_mesin_potong'] : '0') ?>">
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label for="biaya_mesin_ketam">Biaya Mesin Ketam (Rp)</label>
              <input type="number" id="biaya_mesin_ketam" name="biaya_mesin_ketam" min="0" step="0.01" data-calc-bop
                     value="<?= e($editData ? $editData['biaya_mesin_ketam'] : '0') ?>">
            </div>
            <div class="form-group">
              <label for="biaya_peralatan_lain">Biaya Peralatan Lainnya (Rp)</label>
              <input type="number" id="biaya_peralatan_lain" name="biaya_peralatan_lain" min="0" step="0.01" data-calc-bop
                     value="<?= e($editData ? $editData['biaya_peralatan_lain'] : '0') ?>">
            </div>
          </div>

          <div class="form-group">
            <label for="biaya_penyusutan_mesin">Biaya Penyusutan Mesin (Rp)</label>
            <input type="number" id="biaya_penyusutan_mesin" name="biaya_penyusutan_mesin" min="0" step="0.01" data-calc-bop
                   value="<?= e($editData ? $editData['biaya_penyusutan_mesin'] : '0') ?>">
          </div>

          <div class="form-group">
            <label for="keterangan">Keterangan (opsional)</label>
            <textarea id="keterangan" name="keterangan" placeholder="Catatan overhead workshop"><?= e($editData ? $editData['keterangan'] : '') ?></textarea>
          </div>

          <div class="calc-preview">
            <div>
              <div class="calc-preview-label">Total BOP Otomatis</div>
              <div class="calc-preview-formula">Penjumlahan 5 komponen overhead</div>
            </div>
            <div class="calc-preview-value" id="total_bop_preview">Rp 0</div>
          </div>

          <div class="btn-group">
            <button type="submit" class="btn btn-primary" style="flex:1;">
              <?= svg_icon('check', 'icon-sm') ?> <?= $editData ? 'Simpan Perubahan' : 'Simpan Data BOP' ?>
            </button>
            <?php if ($editData): ?>
              <a href="<?= e(app_url('pages/bop.php')) ?>" class="btn btn-cream">Batal</a>
            <?php endif; ?>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div>
        <h3>Daftar Biaya Overhead Pabrik (BOP)</h3>
        <p>Rekap seluruh biaya tidak langsung produksi meja kayu</p>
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
        <?php if ($filterProdukId > 0): ?>
          <a href="<?= e(app_url('pages/bop.php')) ?>" class="btn btn-cream">Reset</a>
        <?php endif; ?>
      </form>

      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Produk</th>
              <th class="text-right">Listrik</th>
              <th class="text-right">Mesin Potong</th>
              <th class="text-right">Mesin Ketam</th>
              <th class="text-right">Peralatan Lain</th>
              <th class="text-right">Penyusutan</th>
              <th class="text-right">Total BOP</th>
              <th class="text-center">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($rows)): ?>
              <tr data-empty="1">
                <td colspan="8"><div class="empty-state"><strong>Belum ada data BOP</strong></div></td>
              </tr>
            <?php else: ?>
              <?php foreach ($rows as $r): ?>
                <tr>
                  <td>
                    <span class="fw-bold"><?= e($r['nama_produk']) ?></span>
                    <?php if (!empty($r['keterangan'])): ?>
                      <div class="text-muted" style="font-size:11px;"><?= e($r['keterangan']) ?></div>
                    <?php endif; ?>
                  </td>
                  <td class="text-right nowrap"><?= e(format_rupiah($r['biaya_listrik'])) ?></td>
                  <td class="text-right nowrap"><?= e(format_rupiah($r['biaya_mesin_potong'])) ?></td>
                  <td class="text-right nowrap"><?= e(format_rupiah($r['biaya_mesin_ketam'])) ?></td>
                  <td class="text-right nowrap"><?= e(format_rupiah($r['biaya_peralatan_lain'])) ?></td>
                  <td class="text-right nowrap"><?= e(format_rupiah($r['biaya_penyusutan_mesin'])) ?></td>
                  <td class="text-right nowrap fw-bold"><?= e(format_rupiah($r['total_bop'])) ?></td>
                  <td class="text-center nowrap">
                    <div class="table-actions">
                      <a href="<?= e(app_url('pages/bop.php?edit=' . $r['id'] . ($filterProdukId > 0 ? '&produk_id=' . $filterProdukId : ''))) ?>" class="btn btn-edit btn-sm btn-icon" title="Edit"><?= svg_icon('edit', 'icon-sm') ?></a>
                      <form method="post" action="" style="display:inline;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm btn-icon" title="Hapus" data-confirm="Hapus data BOP ini?">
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
                <td colspan="6" class="text-right">Total Seluruh BOP:</td>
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
