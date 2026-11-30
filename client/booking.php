<?php
/**
 * client/booking.php — Buat booking servis dan simpan pilihan jasa.
 */
$pageTitle = 'Booking Servis';
require_once __DIR__ . '/includes/header.php';

$pdo = db();
$errors = [];
$successCode = trim($_GET['kode'] ?? '');
$values = [
    'nama' => trim($_POST['nama'] ?? ''),
    'email' => strtolower(trim($_POST['email'] ?? '')),
    'no_hp' => trim($_POST['no_hp'] ?? ''),
    'plat_nomor' => preg_replace('/\s+/', ' ', strtoupper(trim($_POST['plat_nomor'] ?? ''))),
    'merek' => trim($_POST['merek'] ?? ''),
    'tipe' => trim($_POST['tipe'] ?? ''),
    'tanggal_booking' => trim($_POST['tanggal_booking'] ?? ''),
    'jam_booking' => trim($_POST['jam_booking'] ?? ''),
    'keluhan' => trim($_POST['keluhan'] ?? ''),
];
$platNomorNormal = strtoupper(str_replace(' ', '', $values['plat_nomor']));
$selectedLayanan = array_values(array_unique(array_filter(
    array_map('intval', (array)($_POST['layanan_id'] ?? [])),
    static fn(int $id): bool => $id > 0
)));

$daftarLayanan = $pdo->query("SELECT id, nama, deskripsi, harga FROM layanan ORDER BY nama")->fetchAll();

if ($successCode !== '') {
    $stmt = $pdo->prepare("SELECT kode_transaksi FROM transaksi_servis WHERE kode_transaksi = ?");
    $stmt->execute([$successCode]);
    if (!$stmt->fetchColumn()) $successCode = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (strlen($values['nama']) < 3) $errors[] = 'Nama wajib diisi minimal 3 karakter.';
  if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 100) $errors[] = 'Alamat email tidak valid.';
    if (!preg_match('/^[0-9+\-\s]{9,16}$/', $values['no_hp'])) $errors[] = 'Nomor HP tidak valid.';
    if ($values['plat_nomor'] === '' || strlen($values['plat_nomor']) > 20) $errors[] = 'Plat nomor wajib diisi (maksimal 20 karakter).';
    if ($values['merek'] === '') $errors[] = 'Merek kendaraan wajib diisi.';
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $values['tanggal_booking'])
        || $values['tanggal_booking'] < date('Y-m-d')
        || !checkdate((int)substr($values['tanggal_booking'], 5, 2), (int)substr($values['tanggal_booking'], 8, 2), (int)substr($values['tanggal_booking'], 0, 4))) {
        $errors[] = 'Tanggal booking tidak valid atau sudah lewat.';
    }
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $values['jam_booking'])) $errors[] = 'Jam booking tidak valid.';
    if (!$selectedLayanan) $errors[] = 'Pilih minimal satu layanan servis.';

    $layananTerpilih = [];
    if ($selectedLayanan) {
        $placeholders = implode(',', array_fill(0, count($selectedLayanan), '?'));
        $stmt = $pdo->prepare("SELECT id, nama, harga FROM layanan WHERE id IN ($placeholders)");
        $stmt->execute($selectedLayanan);
        $layananTerpilih = $stmt->fetchAll();
        if (count($layananTerpilih) !== count($selectedLayanan)) {
            $errors[] = 'Ada layanan yang sudah tidak tersedia. Muat ulang halaman dan pilih kembali.';
        }
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("SELECT id, role FROM users WHERE no_hp = ? FOR UPDATE");
            $stmt->execute([$values['no_hp']]);
            $user = $stmt->fetch();
            if ($user && $user['role'] !== 'pelanggan') {
                throw new Exception('Nomor HP tersebut sudah digunakan akun non-pelanggan.');
            }
            if ($user) {
                $userId = (int)$user['id'];
                $pdo->prepare("UPDATE users SET nama = ?, email = ? WHERE id = ?")
                  ->execute([$values['nama'], $values['email'], $userId]);
            } else {
                $pdo->prepare("INSERT INTO users (nama, email, no_hp, role) VALUES (?, ?, ?, 'pelanggan')")
                  ->execute([$values['nama'], $values['email'], $values['no_hp']]);
                $userId = (int)$pdo->lastInsertId();
            }

            $stmt = $pdo->prepare(
                "SELECT id, user_id FROM kendaraan WHERE REPLACE(UPPER(plat_nomor), ' ', '') = ? FOR UPDATE"
            );
            $stmt->execute([$platNomorNormal]);
            $kendaraan = $stmt->fetch();
            if ($kendaraan && (int)$kendaraan['user_id'] !== $userId) {
                throw new Exception('Plat nomor tersebut sudah terdaftar pada pelanggan lain.');
            }
            if ($kendaraan) {
                $kendaraanId = (int)$kendaraan['id'];
                $pdo->prepare("UPDATE kendaraan SET merek = ?, tipe = ? WHERE id = ?")
                    ->execute([$values['merek'], $values['tipe'] ?: null, $kendaraanId]);
            } else {
                $pdo->prepare("INSERT INTO kendaraan (user_id, plat_nomor, merek, tipe) VALUES (?, ?, ?, ?)")
                    ->execute([$userId, $values['plat_nomor'], $values['merek'], $values['tipe'] ?: null]);
                $kendaraanId = (int)$pdo->lastInsertId();
            }

            $total = array_sum(array_map(static fn(array $layanan): float => (float)$layanan['harga'], $layananTerpilih));
            $kode = generateKodeTransaksi('SRV', 'transaksi_servis');
            $pdo->prepare(
                "INSERT INTO transaksi_servis
                 (kode_transaksi, user_id, kendaraan_id, tanggal_booking, jam_booking, keluhan, total_biaya)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            )->execute([
                $kode, $userId, $kendaraanId, $values['tanggal_booking'],
                $values['jam_booking'], $values['keluhan'] ?: null, $total,
            ]);
            $transaksiId = (int)$pdo->lastInsertId();

            $stmtDetail = $pdo->prepare(
                "INSERT INTO detail_servis_layanan
                 (transaksi_servis_id, layanan_id, qty, harga_satuan, subtotal) VALUES (?, ?, 1, ?, ?)"
            );
            foreach ($layananTerpilih as $layanan) {
                $stmtDetail->execute([$transaksiId, (int)$layanan['id'], $layanan['harga'], $layanan['harga']]);
            }

            $pdo->commit();
            header('Location: booking.php?kode=' . urlencode($kode));
            exit;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = $ex instanceof PDOException
                ? 'Booking gagal disimpan. Periksa kembali data pelanggan dan kendaraan.'
                : $ex->getMessage();
        }
    }
}
?>

<?php if ($successCode !== ''): ?>
<div class="row justify-content-center">
  <div class="col-lg-7">
    <div class="card border-0 shadow-sm">
      <div class="card-body p-4 p-lg-5 text-center">
        <i class="bi bi-calendar2-check text-success display-4"></i>
        <h2 class="h3 fw-bold mt-3">Booking servis berhasil</h2>
        <p class="text-secondary">Simpan kode transaksi ini untuk memantau status servis.</p>
        <div class="bg-dark text-warning rounded p-3 fs-3 fw-bold font-monospace mb-4"><?= e($successCode) ?></div>
        <a href="cek-status.php?q=<?= urlencode($successCode) ?>" class="btn btn-warning">
          <i class="bi bi-search me-1"></i>Cek Status Booking
        </a>
        <a href="booking.php" class="btn btn-outline-secondary">Booking Lagi</a>
      </div>
    </div>
  </div>
</div>
<?php else: ?>
<div class="row justify-content-center">
  <div class="col-lg-9">
    <div class="mb-4">
      <h1 class="h2 fw-bold mb-1">Booking Servis</h1>
      <p class="text-secondary mb-0">Isi data kendaraan, pilih layanan, lalu tentukan jadwal kunjungan.</p>
    </div>
    <?php if ($errors): ?>
      <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <?php if (!$daftarLayanan): ?>
      <div class="alert alert-warning">Belum ada layanan yang tersedia untuk booking.</div>
    <?php else: ?>
    <form method="post" class="card border-0 shadow-sm">
      <div class="card-body p-4">
        <h2 class="h5 fw-semibold mb-3">Data pelanggan</h2>
        <div class="row g-3 mb-4">
          <div class="col-md-6">
            <label for="nama" class="form-label">Nama lengkap</label>
            <input id="nama" name="nama" class="form-control" value="<?= e($values['nama']) ?>" required minlength="3" maxlength="100">
          </div>
          <div class="col-md-6">
            <label for="email" class="form-label">Email untuk invoice</label>
            <input id="email" name="email" type="email" class="form-control" value="<?= e($values['email']) ?>" required maxlength="100" autocomplete="email">
          </div>
          <div class="col-md-6">
            <label for="no_hp" class="form-label">Nomor HP / WhatsApp</label>
            <input id="no_hp" name="no_hp" type="tel" class="form-control" value="<?= e($values['no_hp']) ?>" required maxlength="20">
          </div>
        </div>

        <h2 class="h5 fw-semibold mb-3">Data kendaraan</h2>
        <div class="row g-3 mb-4">
          <div class="col-md-4">
            <label for="plat_nomor" class="form-label">Plat nomor</label>
            <input id="plat_nomor" name="plat_nomor" class="form-control text-uppercase" value="<?= e($values['plat_nomor']) ?>" required maxlength="20" placeholder="B 1234 ABC">
          </div>
          <div class="col-md-4">
            <label for="merek" class="form-label">Merek / model</label>
            <input id="merek" name="merek" class="form-control" value="<?= e($values['merek']) ?>" required maxlength="50" placeholder="Honda Beat">
          </div>
          <div class="col-md-4">
            <label for="tipe" class="form-label">Tipe / tahun</label>
            <input id="tipe" name="tipe" class="form-control" value="<?= e($values['tipe']) ?>" maxlength="50" placeholder="2022">
          </div>
        </div>

        <h2 class="h5 fw-semibold mb-3">Pilih layanan</h2>
        <div class="row g-2 mb-4">
          <?php foreach ($daftarLayanan as $layanan): ?>
          <div class="col-md-6">
            <label class="form-check border rounded p-3 h-100">
              <input class="form-check-input" type="checkbox" name="layanan_id[]" value="<?= (int)$layanan['id'] ?>"
                     <?= in_array((int)$layanan['id'], $selectedLayanan, true) ? 'checked' : '' ?>>
              <span class="form-check-label fw-semibold"><?= e($layanan['nama']) ?> · <?= formatRupiah($layanan['harga']) ?></span>
              <?php if ($layanan['deskripsi']): ?><small class="d-block text-secondary mt-1"><?= e($layanan['deskripsi']) ?></small><?php endif; ?>
            </label>
          </div>
          <?php endforeach; ?>
        </div>

        <h2 class="h5 fw-semibold mb-3">Jadwal dan keluhan</h2>
        <div class="row g-3">
          <div class="col-md-6">
            <label for="tanggal_booking" class="form-label">Tanggal booking</label>
            <input id="tanggal_booking" name="tanggal_booking" type="date" class="form-control"
                   min="<?= date('Y-m-d') ?>" value="<?= e($values['tanggal_booking']) ?>" required>
          </div>
          <div class="col-md-6">
            <label for="jam_booking" class="form-label">Jam booking</label>
            <input id="jam_booking" name="jam_booking" type="time" class="form-control"
                   value="<?= e($values['jam_booking']) ?>" required>
          </div>
          <div class="col-12">
            <label for="keluhan" class="form-label">Keluhan kendaraan</label>
            <textarea id="keluhan" name="keluhan" class="form-control" rows="3" maxlength="500" placeholder="Ceritakan keluhan atau kebutuhan servis"><?= e($values['keluhan']) ?></textarea>
          </div>
        </div>
      </div>
      <div class="card-footer bg-white text-end p-3">
        <button class="btn btn-warning"><i class="bi bi-calendar2-check me-1"></i>Buat Booking</button>
      </div>
    </form>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>