<?php
/**
 * admin/sparepart.php — CRUD data sparepart:
 * tambah, edit, hapus, pencarian, dan badge merah saat stok <= stok_minimal.
 */
 $pageTitle = 'Data Sparepart';
require_once __DIR__ . '/includes/header.php';

 $pdo = db();

/* ================= HANDLER AKSI (PRG pattern) ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    try {
        if ($aksi === 'simpan') {
            // ---- Simpan (tambah bila id kosong, update bila id terisi) ----
            $id          = (int)($_POST['id'] ?? 0);
            $kode        = strtoupper(trim($_POST['kode'] ?? ''));
            $nama        = trim($_POST['nama'] ?? '');
            $kategori    = trim($_POST['kategori'] ?? '');
            $harga       = (float)($_POST['harga'] ?? 0);
            $stok        = max(0, (int)($_POST['stok'] ?? 0));
            $stokMinimal = max(0, (int)($_POST['stok_minimal'] ?? 0));
            $satuan      = trim($_POST['satuan'] ?? 'pcs');

            // Validasi dasar
            if ($nama === '')  throw new Exception('Nama sparepart wajib diisi.');
            if ($kode === '')  throw new Exception('Kode sparepart wajib diisi.');
            if ($harga < 0)    throw new Exception('Harga tidak boleh negatif.');

            if ($id > 0) {
                $pdo->prepare(
                    "UPDATE sparepart SET kode=?, nama=?, kategori=?, harga=?, stok=?, stok_minimal=?, satuan=?
                     WHERE id=?"
                )->execute([$kode, $nama, $kategori, $harga, $stok, $stokMinimal, $satuan, $id]);
                setFlash('success', 'Data sparepart berhasil diperbarui.');
            } else {
                $pdo->prepare(
                    "INSERT INTO sparepart (kode, nama, kategori, harga, stok, stok_minimal, satuan)
                     VALUES (?,?,?,?,?,?,?)"
                )->execute([$kode, $nama, $kategori, $harga, $stok, $stokMinimal, $satuan]);
                setFlash('success', 'Sparepart baru berhasil ditambahkan.');
            }
        }

        if ($aksi === 'hapus') {
            // ---- Hapus: gagal bila sparepart sudah tercatat di transaksi ----
            $id = (int)($_POST['id'] ?? 0);
            $pdo->prepare("DELETE FROM sparepart WHERE id = ?")->execute([$id]);
            setFlash('success', 'Sparepart berhasil dihapus.');
        }
    } catch (PDOException $ex) {
        // Kode MySQL 1062 = duplikat unique, 1451 = FK restrict (dipakai transaksi)
        $kodeErr = (int)($ex->errorInfo[1] ?? 0);
        if ($kodeErr === 1062)      setFlash('danger', 'Kode sparepart sudah digunakan.');
        elseif ($kodeErr === 1451)  setFlash('danger', 'Sparepart tidak dapat dihapus karena sudah tercatat dalam transaksi.');
        else                        setFlash('danger', 'Terjadi kesalahan: ' . $ex->getMessage());
    } catch (Exception $ex) {
        setFlash('danger', $ex->getMessage());
    }
    header('Location: sparepart.php');
    exit;
}

/* ================= DATA FORM & DAFTAR ================= */
 $aksiForm = in_array($_GET['aksi'] ?? 'list', ['tambah', 'edit'], true) ? $_GET['aksi'] : 'list';
 $editData = null;
if ($aksiForm === 'edit') {
    $stmt = $pdo->prepare("SELECT * FROM sparepart WHERE id = ?");
    $stmt->execute([(int)($_GET['id'] ?? 0)]);
    $editData = $stmt->fetch();
    if (!$editData) { header('Location: sparepart.php'); exit; }
}

 $keyword = trim($_GET['q'] ?? '');
 $sql = "SELECT * FROM sparepart";
 $params = [];
if ($keyword !== '') {
    $sql .= " WHERE nama LIKE :nama_kw OR kode LIKE :kode_kw OR kategori LIKE :kategori_kw";
    $params = [
      'nama_kw' => "%{$keyword}%",
      'kode_kw' => "%{$keyword}%",
      'kategori_kw' => "%{$keyword}%",
    ];
}
 $sql .= " ORDER BY nama";
 $stmt = $pdo->prepare($sql);
 $stmt->execute($params);
 $daftarSparepart = $stmt->fetchAll();
?>

<!-- ===== FORM TAMBAH / EDIT ===== -->
<?php if ($aksiForm !== 'list'): ?>
<div class="card border-0 shadow-sm mb-4">
  <div class="card-header bg-white fw-semibold">
    <?= $aksiForm === 'tambah' ? '<i class="bi bi-plus-circle text-primary me-2"></i>Tambah Sparepart Baru'
                                : '<i class="bi bi-pencil-square text-primary me-2"></i>Edit: ' . e($editData['nama']) ?>
  </div>
  <div class="card-body">
    <form method="post" class="row g-3">
      <input type="hidden" name="aksi" value="simpan">
      <input type="hidden" name="id" value="<?= (int)($editData['id'] ?? 0) ?>">
      <div class="col-md-3">
        <label class="form-label">Kode <span class="text-danger">*</span></label>
        <input type="text" name="kode" class="form-control text-uppercase" required
               value="<?= e($editData['kode'] ?? '') ?>" placeholder="SPR-011">
      </div>
      <div class="col-md-5">
        <label class="form-label">Nama Sparepart <span class="text-danger">*</span></label>
        <input type="text" name="nama" class="form-control" required
               value="<?= e($editData['nama'] ?? '') ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label">Kategori</label>
        <input type="text" name="kategori" class="form-control"
               value="<?= e($editData['kategori'] ?? '') ?>">
      </div>
      <div class="col-md-3 col-lg-2">
        <label class="form-label">Harga (Rp) <span class="text-danger">*</span></label>
        <input type="number" name="harga" class="form-control" min="0" step="500"
               value="<?= (int)($editData['harga'] ?? 0) ?>" required>
      </div>
      <div class="col-md-3 col-lg-2">
        <label class="form-label">Stok</label>
        <input type="number" name="stok" class="form-control" min="0"
               value="<?= (int)($editData['stok'] ?? 0) ?>">
      </div>
      <div class="col-md-3 col-lg-2">
        <label class="form-label">Stok Minimal</label>
        <input type="number" name="stok_minimal" class="form-control" min="0"
               value="<?= (int)($editData['stok_minimal'] ?? 5) ?>">
      </div>
      <div class="col-md-3 col-lg-3">
        <label class="form-label">Satuan</label>
        <input type="text" name="satuan" class="form-control"
               value="<?= e($editData['satuan'] ?? 'pcs') ?>">
      </div>
      <div class="col-12 d-flex gap-2">
        <button class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan</button>
        <a href="sparepart.php" class="btn btn-outline-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>
<?php else: ?>
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
  <form method="get" class="d-flex gap-2">
    <input type="text" name="q" class="form-control" value="<?= e($keyword) ?>"
           placeholder="Cari sparepart...">
    <button class="btn btn-outline-dark"><i class="bi bi-search"></i></button>
  </form>
  <a href="sparepart.php?aksi=tambah" class="btn btn-primary">
    <i class="bi bi-plus-lg me-1"></i>Tambah Sparepart
  </a>
</div>
<?php endif; ?>

<!-- ===== TABEL DAFTAR SPAREPART ===== -->
<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th class="ps-3">Kode</th>
          <th>Nama</th>
          <th>Kategori</th>
          <th class="text-end">Harga</th>
          <th class="text-center">Stok</th>
          <th class="text-center">Minimal</th>
          <th>Satuan</th>
          <th class="text-end pe-3">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$daftarSparepart): ?>
          <tr><td colspan="8" class="text-center text-secondary py-4">Tidak ada data sparepart.</td></tr>
        <?php endif; ?>
        <?php foreach ($daftarSparepart as $sp): ?>
          <?php $menipis = (int)$sp['stok'] <= (int)$sp['stok_minimal']; // indikator badge merah ?>
          <tr>
            <td class="ps-3 font-monospace small"><?= e($sp['kode']) ?></td>
            <td class="fw-semibold"><?= e($sp['nama']) ?></td>
            <td><span class="badge bg-light text-dark border"><?= e($sp['kategori'] ?: '-') ?></span></td>
            <td class="text-end fw-semibold"><?= formatRupiah($sp['harga']) ?></td>
            <td class="text-center">
              <?php if ((int)$sp['stok'] === 0): ?>
                <span class="badge bg-dark">Habis</span>
              <?php elseif ($menipis): ?>
                <span class="badge bg-danger">Stok: <?= (int)$sp['stok'] ?></span>
              <?php else: ?>
                <span class="badge bg-success">Stok: <?= (int)$sp['stok'] ?></span>
              <?php endif; ?>
            </td>
            <td class="text-center text-secondary small"><?= (int)$sp['stok_minimal'] ?></td>
            <td class="small"><?= e($sp['satuan']) ?></td>
            <td class="text-end pe-3">
              <a href="sparepart.php?aksi=edit&id=<?= (int)$sp['id'] ?>"
                 class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
              <form method="post" class="d-inline" onsubmit="return confirm('Hapus sparepart ini?')">
                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="id" value="<?= (int)$sp['id'] ?>">
                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>