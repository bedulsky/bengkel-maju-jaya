<?php
/**
 * client/keranjang.php — Kelola keranjang belanja:
 * ubah qty, hapus item, kosongkan keranjang, dan ringkasan belanja.
 */
 $pageTitle = 'Keranjang Belanja';
require_once __DIR__ . '/includes/header.php';

 $pdo = db();
 $sid = keranjangSessionId();

/* ================= PROSES AKSI KERANJANG ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    // --- Perbarui qty semua item (form massal) ---
    if ($aksi === 'update') {
        $stmtItem = $pdo->prepare(
            "SELECT ks.id, sp.stok, sp.nama
             FROM keranjang_sparepart ks
             JOIN sparepart sp ON sp.id = ks.sparepart_id
             WHERE ks.id = ? AND ks.session_id = ?"
        );
        foreach (($_POST['qty'] ?? []) as $keranjangId => $qtyBaru) {
            $keranjangId = (int)$keranjangId;
            $qtyBaru     = (int)$qtyBaru;
            $stmtItem->execute([$keranjangId, $sid]);
            if (!$item = $stmtItem->fetch()) continue; // bukan milik sesi ini: lewati

            if ($qtyBaru <= 0) {
                // Qty 0 = hapus item dari keranjang
                $pdo->prepare("DELETE FROM keranjang_sparepart WHERE id = ?")->execute([$keranjangId]);
            } else {
                // Batasi qty maksimal sesuai stok tersedia
                $qtyAman = min($qtyBaru, max(0, (int)$item['stok']));
                $pdo->prepare("UPDATE keranjang_sparepart SET qty = ? WHERE id = ?")->execute([$qtyAman, $keranjangId]);
            }
        }
        setFlash('success', 'Keranjang berhasil diperbarui.');
    }

    // --- Hapus satu item ---
    if ($aksi === 'hapus') {
        $pdo->prepare("DELETE FROM keranjang_sparepart WHERE id = ? AND session_id = ?")
            ->execute([(int)($_POST['id'] ?? 0), $sid]);
        setFlash('success', 'Item dihapus dari keranjang.');
    }

    // --- Kosongkan seluruh keranjang ---
    if ($aksi === 'kosongkan') {
        $pdo->prepare("DELETE FROM keranjang_sparepart WHERE session_id = ?")->execute([$sid]);
        setFlash('success', 'Keranjang dikosongkan.');
    }

    header('Location: keranjang.php'); // PRG pattern
    exit;
}

/* ================= AMBIL ISI KERANJANG ================= */
 $stmt = $pdo->prepare(
    "SELECT ks.id AS id_keranjang, sp.id AS sparepart_id, sp.nama, sp.kode,
            sp.kategori, sp.harga, sp.stok, sp.satuan, ks.qty
     FROM keranjang_sparepart ks
     JOIN sparepart sp ON sp.id = ks.sparepart_id
     WHERE ks.session_id = ?
     ORDER BY ks.id"
);
 $stmt->execute([$sid]);
 $items = $stmt->fetchAll();

// Hitung total belanja
 $totalBelanja = 0;
foreach ($items as $it) $totalBelanja += (float)$it['harga'] * (int)$it['qty'];
?>

<div class="d-flex align-items-end justify-content-between mb-4">
  <h2 class="fw-bold mb-0"><i class="bi bi-cart3 text-warning me-2"></i>Keranjang Belanja</h2>
  <a href="sparepart.php" class="btn btn-outline-dark"><i class="bi bi-arrow-left me-1"></i>Lanjut Belanja</a>
</div>

<?php if (!$items): ?>
  <!-- Keranjang kosong -->
  <div class="card border-0 shadow-sm text-center">
    <div class="card-body p-5">
      <i class="bi bi-cart-x display-1 text-secondary"></i>
      <h4 class="fw-semibold mt-3">Keranjang Anda Masih Kosong</h4>
      <p class="text-secondary">Yuk mulai belanja sparepart berkualitas untuk kendaraan Anda.</p>
      <a href="sparepart.php" class="btn btn-warning btn-lg px-4">Mulai Belanja</a>
    </div>
  </div>
<?php else: ?>
<div class="row g-4">
  <!-- ===== TABEL ITEM ===== -->
  <div class="col-lg-8">
    <div class="card border-0 shadow-sm">
      <div class="card-body p-0">
        <form method="post">
          <input type="hidden" name="aksi" value="update">
          <div class="table-responsive">
            <table class="table align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th class="ps-3">Produk</th>
                  <th class="text-center" style="width:140px">Qty</th>
                  <th class="text-end">Subtotal</th>
                  <th class="text-end pe-3" style="width:60px"></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($items as $it): ?>
                <tr>
                  <td class="ps-3">
                    <div class="fw-semibold"><?= e($it['nama']) ?></div>
                    <small class="text-secondary"><?= e($it['kode']) ?> • <?= formatRupiah($it['harga']) ?>/<?= e($it['satuan']) ?></small>
                  </td>
                  <td>
                    <input type="number" name="qty[<?= (int)$it['id_keranjang'] ?>]"
                           class="form-control form-control-sm text-center"
                           value="<?= (int)$it['qty'] ?>" min="0" max="<?= (int)$it['stok'] ?>">
                  </td>
                  <td class="text-end fw-semibold"><?= formatRupiah((float)$it['harga'] * (int)$it['qty']) ?></td>
                  <td class="text-end pe-3">
                    <!-- Tombol hapus item -->
                    <button type="submit" name="aksi" value="hapus" form="hapus-<?= (int)$it['id_keranjang'] ?>"
                            class="btn btn-sm btn-outline-danger" title="Hapus item">
                      <i class="bi bi-trash"></i>
                    </button>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <div class="d-flex justify-content-between p-3 border-top">
            <button type="submit" class="btn btn-dark btn-sm">
              <i class="bi bi-arrow-repeat me-1"></i>Perbarui Keranjang
            </button>
            <a href="keranjang.php" class="btn btn-outline-danger btn-sm"
               onclick="return confirm('Kosongkan seluruh keranjang?')">Kosongkan</a>
          </div>
        </form>
        <!-- Form hapus per item (terpisah agar tidak bentrok form update) -->
        <?php foreach ($items as $it): ?>
          <form id="hapus-<?= (int)$it['id_keranjang'] ?>" method="post" class="d-none">
            <input type="hidden" name="aksi" value="hapus">
            <input type="hidden" name="id" value="<?= (int)$it['id_keranjang'] ?>">
          </form>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- ===== RINGKASAN BELANJA ===== -->
  <div class="col-lg-4">
    <div class="card border-0 shadow-sm sticky-lg-top" style="top:90px">
      <div class="card-header bg-dark text-white fw-semibold">Ringkasan Belanja</div>
      <div class="card-body">
        <?php foreach ($items as $it): ?>
          <div class="d-flex justify-content-between small mb-2">
            <span class="text-secondary text-truncate me-2"><?= e($it['nama']) ?> ×<?= (int)$it['qty'] ?></span>
            <span><?= formatRupiah((float)$it['harga'] * (int)$it['qty']) ?></span>
          </div>
        <?php endforeach; ?>
        <hr>
        <div class="d-flex justify-content-between align-items-center">
          <span class="fw-semibold">Total</span>
          <span class="fs-4 fw-bold text-primary"><?= formatRupiah($totalBelanja) ?></span>
        </div>
        <a href="checkout.php" class="btn btn-warning btn-lg w-100 mt-3 fw-semibold">
          <i class="bi bi-credit-card me-2"></i>Lanjut ke Checkout
        </a>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>