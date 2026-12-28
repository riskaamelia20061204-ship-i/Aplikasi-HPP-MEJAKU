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
            $stmt = $pdo->prepare('DELETE FROM tenaga_kerja WHERE id = ?');
            $stmt->execute([$id]);
            set_flash('success', 'Data tenaga kerja berhasil dihapus.');
        }
        redirect('pages/tenaga_kerja.php' . ($filterProdukId > 0 ? '?produk_id=' . $filterProdukId : ''));
    }

    if ($action === 'create' || $action === 'update') {
        $id         = (int) (isset($_POST['id']) ? $_POST['id'] : 0);
        $produkId   = (int) (isset($_POST['produk_id']) ? $_POST['produk_id'] : 0);
        $jenis      = isset($_POST['jenis_tenaga_kerja']) ? $_POST['jenis_tenaga_kerja'] : 'BTKL';
        $keterangan = trim(isset($_POST['keterangan']) ? $_POST['keterangan'] : '');

        if (!in_array($jenis, ['BTKL', 'Non-BTKL'], true)) {
            $jenis = 'BTKL';
        }

        if ($jenis === 'Non-BTKL') {
            $jumlahPekerja = 0;
            $upah          = 0.0;
            $totalBiaya    = 0.0;
            if ($keterangan === '') {
                $keterangan = 'Dikerjakan sendiri oleh pemilik tanpa pekerja berbayar';
            }
        } else {
            $jumlahPekerja = (int) (isset($_POST['jumlah_pekerja']) ? $_POST['jumlah_pekerja'] : 0);
            $upah          = parse_number(isset($_POST['upah']) ? $_POST['upah'] : 0);
            $totalBiaya    = round($jumlahPekerja * $upah, 2);
            if ($jumlahPekerja <= 0 || $upah < 0) {
                set_flash('error', 'Untuk pilihan BTKL, jumlah pekerja wajib lebih dari 0 dan upah tidak boleh negatif.');
                redirect('pages/tenaga_kerja.php' . ($action === 'update' ? '?edit=' . $id : ''));
            }
        }

        if ($produkId <= 0) {
            set_flash('error', 'Silakan pilih produk meja terlebih dahulu.');
            redirect('pages/tenaga_kerja.php' . ($action === 'update' ? '?edit=' . $id : ''));
        }

        if ($action === 'create') {
            $stmt = $pdo->prepare('INSERT INTO tenaga_kerja (produk_id, jenis_tenaga_kerja, jumlah_pekerja, upah, total_biaya, keterangan) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$produkId, $jenis, $jumlahPekerja, $upah, $totalBiaya, $keterangan !== '' ? $keterangan : null]);
            set_flash('success', 'Data tenaga kerja (' . $jenis . ') berhasil disimpan: ' . format_rupiah($totalBiaya) . '.');
        } else {
            $stmt = $pdo->prepare('UPDATE tenaga_kerja SET produk_id = ?, jenis_tenaga_kerja = ?, jumlah_pekerja = ?, upah = ?, total_biaya = ?, keterangan = ? WHERE id = ?');
            $stmt->execute([$produkId, $jenis, $jumlahPekerja, $upah, $totalBiaya, $keterangan !== '' ? $keterangan : null, $id]);
            set_flash('success', 'Data tenaga kerja (' . $jenis . ') berhasil diperbarui: ' . format_rupiah($totalBiaya) . '.');
        }
        redirect('pages/tenaga_kerja.php' . ($filterProdukId > 0 ? '?produk_id=' . $filterProdukId : ''));
    }
}

$editData = null;
$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM tenaga_kerja WHERE id = ?');
    $stmt->execute([$editId]);
    $editData = $stmt->fetch() ?: null;
}

$sql = 'SELECT tk.*, p.nama_produk
        FROM tenaga_kerja tk
        JOIN produk p ON p.id = tk.produk_id';
$params = [];
if ($filterProdukId > 0) {
    $sql .= ' WHERE tk.produk_id = ?';
    $params[] = $filterProdukId;
}
$sql .= ' ORDER BY p.tanggal_produksi DESC, tk.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$grandTotal = 0.0;
foreach ($rows as $r) {
    $grandTotal += (float) $r['total_biaya'];
}

$selectedJenis = $editData ? $editData['jenis_tenaga_kerja'] : 'BTKL';

$pageTitle    = 'Data Tenaga Kerja';
$pageSubtitle = 'Pilih BTKL (tenaga kerja berbayar) atau Non-BTKL (dikerjakan sendiri oleh pemilik, biaya Rp 0)';
$activeMenu   = 'tenaga_kerja';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="grid-sidebar-form">
  <div class="card">
    <div class="card-header">
      <div>
        <h3><?= $editData ? 'Edit Data Tenaga Kerja' : 'Tambah Data Tenaga Kerja' ?></h3>
        <p>Biaya dihitung otomatis sesuai pilihan BTKL / Non-BTKL</p>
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
            <label>Pilihan Jenis Tenaga Kerja <span class="required">*</span></label>
            <div class="radio-card-grid">
              <label class="radio-card <?= $selectedJenis === 'BTKL' ? 'selected' : '' ?>">
                <input type="radio" name="jenis_tenaga_kerja" value="BTKL" <?= $selectedJenis === 'BTKL' ? 'checked' : '' ?>>
                <strong>BTKL</strong>
                <span>Menggunakan tenaga kerja berbayar (masukkan jumlah pekerja &amp; upah).</span>
              </label>
              <label class="radio-card <?= $selectedJenis === 'Non-BTKL' ? 'selected' : '' ?>">
                <input type="radio" name="jenis_tenaga_kerja" value="Non-BTKL" <?= $selectedJenis === 'Non-BTKL' ? 'checked' : '' ?>>
                <strong>Non-BTKL</strong>
                <span>Dikerjakan sendiri oleh pemilik sehingga biaya tenaga kerja <strong>Rp 0</strong>.</span>
              </label>
            </div>
          </div>

          <div id="nonBtklNote" class="non-btkl-note" style="display:none;">
            Mode <strong>Non-BTKL</strong> aktif: Pekerjaan dilakukan sendiri oleh pemilik usaha tanpa pekerja berbayar, sehingga total biaya tenaga kerja otomatis <strong>Rp 0</strong>.
          </div>

          <div id="btklFieldsWrap" class="form-row">
            <div class="form-group">
              <label for="jumlah_pekerja">Jumlah Pekerja</label>
              <input type="number" id="jumlah_pekerja" name="jumlah_pekerja" min="0" step="1"
                     value="<?= e($editData ? $editData['jumlah_pekerja'] : '1') ?>" placeholder="1">
            </div>
            <div class="form-group">
              <label for="upah">Upah per Pekerja (Rp)</label>
              <input type="number" id="upah" name="upah" min="0" step="0.01"
                     value="<?= e($editData ? $editData['upah'] : '0') ?>" placeholder="0">
            </div>
          </div>

          <div class="form-group">
            <label for="keterangan">Keterangan (opsional)</label>
            <textarea id="keterangan" name="keterangan" placeholder="Contoh: 2 tukang kayu untuk pengerjaan 1 batch"><?= e($editData ? $editData['keterangan'] : '') ?></textarea>
          </div>

          <div class="calc-preview">
            <div>
              <div class="calc-preview-label">Total Biaya Tenaga Kerja</div>
              <div class="calc-preview-formula">BTKL: Pekerja × Upah | Non-BTKL: Rp 0</div>
            </div>
            <div class="calc-preview-value" id="total_tk_preview">Rp 0</div>
          </div>

          <div class="btn-group">
            <button type="submit" class="btn btn-primary" style="flex:1;">
              <?= svg_icon('check', 'icon-sm') ?> <?= $editData ? 'Simpan Perubahan' : 'Simpan Data Tenaga Kerja' ?>
            </button>
            <?php if ($editData): ?>
              <a href="<?= e(app_url('pages/tenaga_kerja.php')) ?>" class="btn btn-cream">Batal</a>
            <?php endif; ?>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div>
        <h3>Daftar Biaya Tenaga Kerja</h3>
        <p>Ringkasan tenaga kerja BTKL maupun Non-BTKL per produk</p>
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
          <a href="<?= e(app_url('pages/tenaga_kerja.php')) ?>" class="btn btn-cream">Reset</a>
        <?php endif; ?>
      </form>

      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>No</th>
              <th>Produk</th>
              <th class="text-center">Jenis</th>
              <th class="text-center">Pekerja</th>
              <th class="text-right">Upah / Pekerja</th>
              <th class="text-right">Total Biaya</th>
              <th>Keterangan</th>
              <th class="text-center">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($rows)): ?>
              <tr data-empty="1">
                <td colspan="8"><div class="empty-state"><strong>Belum ada data tenaga kerja</strong></div></td>
              </tr>
            <?php else: ?>
              <?php foreach ($rows as $i => $r): ?>
                <tr>
                  <td><?= $i + 1 ?></td>
                  <td class="fw-bold"><?= e($r['nama_produk']) ?></td>
                  <td class="text-center">
                    <?php if ($r['jenis_tenaga_kerja'] === 'BTKL'): ?>
                      <span class="badge badge-dark">BTKL</span>
                    <?php else: ?>
                      <span class="badge badge-neutral">Non-BTKL</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-center"><?= (int) $r['jumlah_pekerja'] ?> org</td>
                  <td class="text-right nowrap"><?= e(format_rupiah($r['upah'])) ?></td>
                  <td class="text-right nowrap fw-bold"><?= e(format_rupiah($r['total_biaya'])) ?></td>
                  <td class="text-muted" style="font-size:12px;"><?= e($r['keterangan'] ?: '-') ?></td>
                  <td class="text-center nowrap">
                    <div class="table-actions">
                      <a href="<?= e(app_url('pages/tenaga_kerja.php?edit=' . $r['id'] . ($filterProdukId > 0 ? '&produk_id=' . $filterProdukId : ''))) ?>" class="btn btn-edit btn-sm btn-icon" title="Edit"><?= svg_icon('edit', 'icon-sm') ?></a>
                      <form method="post" action="" style="display:inline;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm btn-icon" title="Hapus" data-confirm="Hapus data tenaga kerja ini?">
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
                <td colspan="5" class="text-right">Total Biaya Tenaga Kerja (BTKL):</td>
                <td class="text-right nowrap"><?= e(format_rupiah($grandTotal)) ?></td>
                <td colspan="2"></td>
              </tr>
            </tfoot>
          <?php endif; ?>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
