<?php
/**
 * client/checkout.php — Proses checkout pembelian sparepart.
 * Menggunakan PDO Transaction:
 * 1) validasi data penerima & pengiriman
 * 2) simpan header transaksi ke `transaksi_pembelian_sparepart` (kode BYS-XXXXXXXX)
 * 3) simpan rincian item & KURANGI STOK secara atomik
 * 4) kosongkan keranjang
 */
 $pageTitle = 'Checkout Sparepart';
require_once __DIR__ . '/includes/header.php';

 $pdo    = db();
 $sid    = keranjangSessionId();
 $errors = [];
 $emailDefault = '';
if (!empty($_SESSION['pelanggan_id'])) {
  $stmtEmail = $pdo->prepare('SELECT email FROM users WHERE id = ?');
  $stmtEmail->execute([(int)$_SESSION['pelanggan_id']]);
  $emailDefault = (string)($stmtEmail->fetchColumn() ?: '');
}

// Ambil isi keranjang
 $stmt = $pdo->prepare(
    "SELECT ks.id AS id_keranjang, sp.id AS sparepart_id, sp.nama, sp.harga, sp.stok, sp.satuan, ks.qty
     FROM keranjang_sparepart ks
     JOIN sparepart sp ON sp.id = ks.sparepart_id
     WHERE ks.session_id = ? ORDER BY ks.id"
);
 $stmt->execute([$sid]);
 $items = $stmt->fetchAll();

// Keranjang kosong tidak boleh checkout
if (!$items) {
    header('Location: keranjang.php');
    exit;
}

// Total dihitung ulang di server agar tidak bisa dimanipulasi
 $totalBelanja = 0;
foreach ($items as $it) $totalBelanja += (float)$it['harga'] * (int)$it['qty'];

 $suksesKode  = null; // kode transaksi bila checkout sukses
 $suksesTotal = 0;

/* ================= PROSES CHECKOUT ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama       = trim($_POST['nama_pemesan'] ?? '');
    $email      = strtolower(trim($_POST['email'] ?? ''));
    $noHp       = trim($_POST['no_hp'] ?? '');
    $alamat     = trim($_POST['alamat'] ?? '');
    $metode     = ($_POST['metode'] ?? '') === 'dikirim' ? 'dikirim' : 'ambil';
    $pembayaran = in_array($_POST['metode_pembayaran'] ?? '', ['transfer','cod','qris'], true)
                  ? $_POST['metode_pembayaran'] : 'cod';

    // Validasi sisi server
    if ($nama === '' || mb_strlen($nama) < 3)                       $errors[] = 'Nama penerima wajib diisi (min. 3 karakter).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) $errors[] = 'Alamat email untuk invoice tidak valid.';
    if (!preg_match('/^[0-9+\-\s]{9,16}$/', $noHp))                 $errors[] = 'Nomor HP tidak valid.';
    if ($metode === 'dikirim' && $alamat === '')                    $errors[] = 'Alamat pengiriman wajib diisi untuk metode dikirim.';

    if (empty($errors)) {
        try {
            $pdo->beginTransaction(); // ===== MULAI TRANSAKSI =====

            // Hubungkan dengan akun pelanggan (berdasarkan no HP) bila terdaftar
            $stmt = $pdo->prepare("SELECT id, role FROM users WHERE no_hp = ? LIMIT 1");
            $stmt->execute([$noHp]);
            $user = $stmt->fetch();
            if ($user && $user['role'] !== 'pelanggan') {
              throw new Exception('Nomor HP tersebut digunakan akun non-pelanggan.');
            }
            $userId = $user ? (int)$user['id'] : 0;
            if (!$user) {
              $pdo->prepare("INSERT INTO users (nama, email, no_hp, alamat, role) VALUES (?, ?, ?, ?, 'pelanggan')")
                ->execute([$nama, $email, $noHp, $alamat !== '' ? $alamat : null]);
                $userId = (int)$pdo->lastInsertId();
            } else {
              $pdo->prepare('UPDATE users SET email = ? WHERE id = ?')->execute([$email, (int)$userId]);
            }

            // Simpan header transaksi pembelian
            $kode = generateKodeTransaksi('BYS', 'transaksi_pembelian_sparepart');
            $pdo->prepare(
                "INSERT INTO transaksi_pembelian_sparepart
                 (kode_transaksi, user_id, nama_pemesan, no_hp, alamat, metode, metode_pembayaran, total, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'menunggu')"
            )->execute([
                $kode, $userId, $nama, $noHp,
                ($metode === 'dikirim' ? $alamat : null),
                $metode, $pembayaran, $totalBelanja,
            ]);
            $beliId = (int)$pdo->lastInsertId();

            // Simpan rincian + kurangi stok secara atomik
            $stmtDetail = $pdo->prepare(
                "INSERT INTO detail_pembelian_sparepart
                 (transaksi_pembelian_id, sparepart_id, qty, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?)"
            );
            $stmtStok = $pdo->prepare("UPDATE sparepart SET stok = stok - ? WHERE id = ? AND stok >= ?");
            foreach ($items as $it) {
                // WHERE stok >= ? menjamin stok tidak minus; rowCount 0 = stok berubah → gagal
                $stmtStok->execute([(int)$it['qty'], (int)$it['sparepart_id'], (int)$it['qty']]);
                if ($stmtStok->rowCount() === 0) {
                    throw new Exception("Stok '{$it['nama']}' baru saja berubah/tidak mencukupi.");
                }
                $stmtDetail->execute([
                    $beliId, (int)$it['sparepart_id'], (int)$it['qty'],
                    $it['harga'], (int)$it['qty'] * (float)$it['harga'],
                ]);
            }

            // Kosongkan keranjang sesi ini
            $pdo->prepare("DELETE FROM keranjang_sparepart WHERE session_id = ?")->execute([$sid]);

            $pdo->commit(); // ===== COMMIT: semua data tersimpan =====
            $suksesKode  = $kode;
            $suksesTotal = $totalBelanja;
            $emailTerkirim = kirimEmailInvoice($email, $nama, $kode, 'Pembelian Sparepart', $totalBelanja);
        } catch (Exception $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack(); // ===== ROLLBACK: batalkan semua =====
            $errors[] = 'Checkout gagal: ' . $ex->getMessage();
        }
    }
}
?>

<?php if ($suksesKode): ?>
  <!-- ===== PANEL SUKSES CHECKOUT ===== -->
  <div class="row justify-content-center">
    <div class="col-lg-7">
      <div class="card border-0 shadow-sm">
        <div class="card-body p-5 text-center">
          <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success-subtle text-success p-3 mb-3" style="width:80px;height:80px;">
            <i class="bi bi-bag-check fs-1"></i>
          </div>
          <h3 class="fw-bold mb-1">Pesanan Berhasil Dibuat!</h3>
          <p class="text-secondary mb-4">Total pembayaran: <strong class="text-primary"><?= formatRupiah($suksesTotal) ?></strong></p>
          <div class="bg-dark text-warning rounded-3 p-3 fs-3 fw-bold font-monospace mb-4"><?= e($suksesKode) ?></div>
          <div class="alert alert-<?= !empty($emailTerkirim) ? 'success' : 'warning' ?> text-start small">
            <?= !empty($emailTerkirim) ? 'Invoice dikirim ke email yang Anda masukkan dan salinannya ke haickalrps@gmail.com.' : 'Pesanan tersimpan. Email invoice belum dapat dikirim oleh server; invoice tetap bisa dicetak dari halaman cek status.' ?>
          </div>
          <div class="alert alert-warning text-start small">
            <i class="bi bi-exclamation-triangle me-2"></i>
            Simpan kode transaksi di atas. Pembayaran dilakukan saat konfirmasi pesanan
            (sesuai metode pembayaran yang dipilih). Status pesanan dapat dipantau melalui menu Cek Status.
          </div>
          <div class="d-grid gap-2 d-sm-flex justify-content-sm-center">
            <a href="cek-status.php?q=<?= urlencode($suksesKode) ?>" class="btn btn-warning px-4">
              <i class="bi bi-search me-1"></i> Cek Status Pesanan
            </a>
            <a href="sparepart.php" class="btn btn-outline-secondary px-4">Belanja Lagi</a>
          </div>
        </div>
      </div>
    </div>
  </div>
<?php else: ?>
<div class="row g-4">
  <!-- ===== FORM DATA PENERIMA & PEMBAYARAN ===== -->
  <div class="col-lg-7">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-dark text-white py-3">
        <h5 class="mb-0"><i class="bi bi-truck text-warning me-2"></i>Data Penerima &amp; Pembayaran</h5>
      </div>
      <div class="card-body p-4">
        <?php if ($errors): ?>
          <div class="alert alert-danger">
            <ul class="mb-0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
          </div>
        <?php endif; ?>
        <form method="post" id="form-checkout">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Nama Penerima <span class="text-danger">*</span></label>
              <input type="text" name="nama_pemesan" class="form-control" required
                     value="<?= e($_POST['nama_pemesan'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Email untuk invoice <span class="text-danger">*</span></label>
              <input type="email" name="email" class="form-control" required maxlength="100" autocomplete="email"
                     value="<?= e($_POST['email'] ?? $emailDefault) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Nomor HP / WhatsApp <span class="text-danger">*</span></label>
              <input type="tel" name="no_hp" class="form-control" required
                     value="<?= e($_POST['no_hp'] ?? '') ?>">
            </div>

            <!-- Opsi pengambilan barang -->
            <div class="col-12">
              <label class="form-label d-block">Metode Pengambilan <span class="text-danger">*</span></label>
              <div class="row g-2">
                <div class="col-md-6">
                  <div class="border rounded-3 p-3 h-100">
                    <div class="form-check">
                      <input class="form-check-input" type="radio" name="metode" id="metode-ambil"
                             value="ambil" <?= (($_POST['metode'] ?? 'ambil') === 'ambil') ? 'checked' : '' ?>>
                      <label class="form-check-label fw-semibold" for="metode-ambil">
                        <i class="bi bi-shop me-1"></i>Ambil di Bengkel
                      </label>
                    </div>
                    <small class="text-secondary d-block mt-1 ps-4">Gratis — siap diambil setelah konfirmasi.</small>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="border rounded-3 p-3 h-100">
                    <div class="form-check">
                      <input class="form-check-input" type="radio" name="metode" id="metode-dikirim"
                             value="dikirim" <?= (($_POST['metode'] ?? '') === 'dikirim') ? 'checked' : '' ?>>
                      <label class="form-check-label fw-semibold" for="metode-dikirim">
                        <i class="bi bi-truck me-1"></i>Dikirim ke Alamat
                      </label>
                    </div>
                    <small class="text-secondary d-block mt-1 ps-4">Ongkir diinformasikan saat konfirmasi.</small>
                  </div>
                </div>
              </div>
            </div>

            <div class="col-12">
              <label class="form-label">Alamat Lengkap <span class="text-secondary small">(wajib bila dikirim)</span></label>
              <textarea name="alamat" id="alamat" rows="2" class="form-control"
                        placeholder="Jalan, nomor rumah, kelurahan, kota..."><?= e($_POST['alamat'] ?? '') ?></textarea>
            </div>

            <div class="col-md-6">
              <label class="form-label">Metode Pembayaran <span class="text-danger">*</span></label>
              <select name="metode_pembayaran" class="form-select" required>
                <?php
                $opsiBayar = ['cod' => 'COD — Bayar di Bengkel/Saat Terima',
                              'transfer' => 'Transfer Bank',
                              'qris' => 'QRIS (e-wallet / m-banking)'];
                foreach ($opsiBayar as $val => $label): ?>
                  <option value="<?= $val ?>" <?= (($_POST['metode_pembayaran'] ?? 'cod') === $val) ? 'selected' : '' ?>>
                    <?= $label ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-12">
              <button type="submit" class="btn btn-warning btn-lg px-5 fw-semibold">
                <i class="bi bi-check2-circle me-2"></i>Proses Pesanan — <?= formatRupiah($totalBelanja) ?>
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- ===== RINGKASAN PESANAN ===== -->
  <div class="col-lg-5">
    <div class="card border-0 shadow-sm sticky-lg-top" style="top:90px">
      <div class="card-header bg-light fw-semibold">Ringkasan Pesanan</div>
      <div class="card-body">
        <?php foreach ($items as $it): ?>
          <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="me-2">
              <div class="small fw-semibold text-truncate"><?= e($it['nama']) ?></div>
              <small class="text-secondary"><?= (int)$it['qty'] ?> <?= e($it['satuan']) ?> × <?= formatRupiah($it['harga']) ?></small>
            </div>
            <span class="small fw-semibold"><?= formatRupiah((int)$it['qty'] * (float)$it['harga']) ?></span>
          </div>
        <?php endforeach; ?>
        <hr>
        <div class="d-flex justify-content-between align-items-center">
          <span class="fw-semibold">Total Sementara</span>
          <span class="fs-4 fw-bold text-primary"><?= formatRupiah($totalBelanja) ?></span>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
// Toggle keaktifan field alamat sesuai metode pengambilan
function toggleAlamat() {
  var dikirim = document.getElementById('metode-dikirim').checked;
  var alamat  = document.getElementById('alamat');
  alamat.required = dikirim;   // wajib hanya saat dikirim
  alamat.disabled = !dikirim;  // nonaktif agar tidak terkirim saat ambil di bengkel
}
document.querySelectorAll('input[name="metode"]').forEach(function (el) {
  el.addEventListener('change', toggleAlamat);
});
toggleAlamat(); // sinkronkan saat halaman pertama dimuat
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>