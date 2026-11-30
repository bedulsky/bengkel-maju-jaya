<?php
/**
 * admin/layanan.php — CRUD layanan servis.
 */
$pageTitle = 'Data Layanan';
require_once __DIR__ . '/includes/header.php';

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    try {
        if ($aksi === 'simpan') {
            $id        = (int)($_POST['id'] ?? 0);
            $kode      = strtoupper(trim($_POST['kode'] ?? ''));
            $nama      = trim($_POST['nama'] ?? '');
            $deskripsi = trim($_POST['deskripsi'] ?? '');
            $harga     = (float)($_POST['harga'] ?? 0);

            if ($kode === '') throw new Exception('Kode layanan wajib diisi.');
            if ($nama === '') throw new Exception('Nama layanan wajib diisi.');
            if ($harga < 0) throw new Exception('Harga tidak boleh negatif.');

            if ($id > 0) {
                $pdo->prepare(
                    "UPDATE layanan SET kode = ?, nama = ?, deskripsi = ?, harga = ? WHERE id = ?"
                )->execute([$kode, $nama, $deskripsi, $harga, $id]);
                setFlash('success', 'Layanan berhasil diperbarui.');
            } else {
                $pdo->prepare(
                    "INSERT INTO layanan (kode, nama, deskripsi, harga) VALUES (?, ?, ?, ?)"
                )->execute([$kode, $nama, $deskripsi, $harga]);
                setFlash('success', 'Layanan baru berhasil ditambahkan.');
            }
        } elseif ($aksi === 'hapus') {
            $id = (int)($_POST['id'] ?? 0);
            $pdo->prepare("DELETE FROM layanan WHERE id = ?")->execute([$id]);
            setFlash('success', 'Layanan berhasil dihapus.');
        }
    } catch (PDOException $ex) {
        $kodeErr = (int)($ex->errorInfo[1] ?? 0);
        if ($kodeErr === 1062) {
            setFlash('danger', 'Kode layanan sudah digunakan.');
        } elseif ($kodeErr === 1451) {
            setFlash('danger', 'Layanan tidak dapat dihapus karena sudah tercatat dalam transaksi servis.');
        } else {
            setFlash('danger', 'Terjadi kesalahan saat menyimpan layanan.');
        }
    } catch (Exception $ex) {
        setFlash('danger', $ex->getMessage());
    }
    header('Location: layanan.php');
    exit;
}

$aksiForm = in_array($_GET['aksi'] ?? 'list', ['tambah', 'edit'], true) ? $_GET['aksi'] : 'list';
$editData = null;
if ($aksiForm === 'edit') {
    $stmt = $pdo->prepare("SELECT * FROM layanan WHERE id = ?");
    $stmt->execute([(int)($_GET['id'] ?? 0)]);
    $editData = $stmt->fetch();
    if (!$editData) {
        header('Location: layanan.php');
        exit;
    }
}

$keyword = trim($_GET['q'] ?? '');
$sql = "SELECT * FROM layanan";
$params = [];
if ($keyword !== '') {
    $sql .= " WHERE nama LIKE :nama_kw OR kode LIKE :kode_kw OR deskripsi LIKE :deskripsi_kw";
    $like = "%{$keyword}%";
    $params = ['nama_kw' => $like, 'kode_kw' => $like, 'deskripsi_kw' => $like];
}
$sql .= " ORDER BY nama";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$daftarLayanan = $stmt->fetchAll();
?>

<?php if ($aksiForm !== 'list'): ?>
<div class="card border-0 shadow-sm mb-4">
  <div class="card-header bg-white fw-semibold">
    <?= $aksiForm === 'tambah' ? 'Tambah Layanan Baru' : 'Edit: ' . e($editData['nama']) ?>
  </div>
  <div class="card-body">
    <form method="post" class="row g-3">
      <input type="hidden" name="aksi" value="simpan">
      <input type="hidden" name="id" value="<?= (int)($editData['id'] ?? 0) ?>">
      <div class="col-md-3">
        <label class="form-label">Kode <span class="text-danger">*</span></label>
        <input type="text" name="kode" class="form-control text-uppercase" required
               value="<?= e($editData['kode'] ?? '') ?>" placeholder="LY-07">
      </div>
      <div class="col-md-5">
        <label class="form-label">Nama Layanan <span class="text-danger">*</span></label>
        <input type="text" name="nama" class="form-control" required
               value="<?= e($editData['nama'] ?? '') ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label">Harga (Rp) <span class="text-danger">*</span></label>
        <input type="number" name="harga" class="form-control" min="0" step="500" required
               value="<?= (int)($editData['harga'] ?? 0) ?>">
      </div>
      <div class="col-12">
        <label class="form-label">Deskripsi</label>
        <textarea name="deskripsi" class="form-control" rows="3"><?= e($editData['deskripsi'] ?? '') ?></textarea>
      </div>
      <div class="col-12 d-flex gap-2">
        <button class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan</button>
        <a href="layanan.php" class="btn btn-outline-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>
<?php else: ?>
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
  <form method="get" class="d-flex gap-2">
    <input type="text" name="q" class="form-control" value="<?= e($keyword) ?>" placeholder="Cari layanan...">
    <button class="btn btn-outline-dark" aria-label="Cari"><i class="bi bi-search"></i></button>
  </form>
  <a href="layanan.php?aksi=tambah" class="btn btn-primary">
    <i class="bi bi-plus-lg me-1"></i>Tambah Layanan
  </a>
</div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead class="table-light">
        <tr><th class="ps-3">Kode</th><th>Nama Layanan</th><th>Deskripsi</th><th class="text-end">Harga</th><th class="text-end pe-3">Aksi</th></tr>
      </thead>
      <tbody>
        <?php if (!$daftarLayanan): ?>
          <tr><td colspan="5" class="text-center text-secondary py-4">Tidak ada data layanan.</td></tr>
        <?php endif; ?>
        <?php foreach ($daftarLayanan as $layanan): ?>
        <tr>
          <td class="ps-3 font-monospace small"><?= e($layanan['kode']) ?></td>
          <td class="fw-semibold"><?= e($layanan['nama']) ?></td>
          <td class="small text-secondary"><?= e($layanan['deskripsi'] ?: '-') ?></td>
          <td class="text-end fw-semibold"><?= formatRupiah($layanan['harga']) ?></td>
          <td class="text-end pe-3">
            <a href="layanan.php?aksi=edit&id=<?= (int)$layanan['id'] ?>" class="btn btn-sm btn-outline-primary" aria-label="Edit layanan">
              <i class="bi bi-pencil"></i>
            </a>
            <form method="post" class="d-inline" onsubmit="return confirm('Hapus layanan ini?')">
              <input type="hidden" name="aksi" value="hapus">
              <input type="hidden" name="id" value="<?= (int)$layanan['id'] ?>">
              <button class="btn btn-sm btn-outline-danger" aria-label="Hapus layanan"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>