<?php
/**
 * client/cek-status.php — Cari status transaksi berdasarkan
 * Plat Nomor ATAU Kode Transaksi (servis maupun pembelian sparepart).
 */
 $pageTitle = 'Cek Status Transaksi';
require_once __DIR__ . '/includes/header.php';

 $pdo        = db();
 $keyword    = trim($_GET['q'] ?? '');
 $hasilServis = [];
 $hasilBeli   = [];
 $detailBeli  = [];

if ($keyword !== '') {
    // Normalisasi: hilangkan spasi & kapitalkan agar "b1234abc" cocok dengan "B 1234 ABC"
    $kw = strtoupper(preg_replace('/\s+/', '', $keyword));

    /* --- Cari transaksi SERVIS berdasarkan kode transaksi / plat nomor --- */
    $stmt = $pdo->prepare(
        "SELECT ts.*, u.nama AS pelanggan, u.no_hp, k.plat_nomor, k.merek, k.tipe, m.nama AS mekanik
         FROM transaksi_servis ts
         JOIN users u      ON u.id = ts.user_id
         JOIN kendaraan k  ON k.id = ts.kendaraan_id
         LEFT JOIN users m ON m.id = ts.mekanik_id
        WHERE REPLACE(UPPER(ts.kode_transaksi), ' ', '') = :kw_kode
          OR REPLACE(UPPER(k.plat_nomor),    ' ', '') = :kw_plat
         ORDER BY ts.created_at DESC LIMIT 10"
    );
     $stmt->execute(['kw_kode' => $kw, 'kw_plat' => $kw]);
    $hasilServis = $stmt->fetchAll();

    /* --- Cari transaksi PEMBELIAN SPAREPART berdasarkan kode transaksi --- */
    $stmt = $pdo->prepare(
        "SELECT * FROM transaksi_pembelian_sparepart
         WHERE REPLACE(UPPER(kode_transaksi), ' ', '') = :kw
         ORDER BY created_at DESC LIMIT 10"
    );
    $stmt->execute(['kw' => $kw]);
    $hasilBeli = $stmt->fetchAll();

    // Ambil rincian item untuk tiap nota pembelian (ditampilkan via <details>)
    $stmtDetail = $pdo->prepare(
        "SELECT sp.nama, d.qty, d.subtotal
         FROM detail_pembelian_sparepart d
         JOIN sparepart sp ON sp.id = d.sparepart_id
         WHERE d.transaksi_pembelian_id = ? ORDER BY d.id"
    );
    foreach ($hasilBeli as $b) {
        $stmtDetail->execute([$b['id']]);
        $detailBeli[$b['id']] = $stmtDetail->fetchAll();
    }
}
?>

<div class="row justify-content-center">
  <div class="col-lg-10">

    <div class="text-center mb-4">
      <h2 class="fw-bold mb-1">Cek Status Transaksi</h2>
      <p class="text-secondary mb-0">Lacak servis atau pembelian sparepart Anda berdasarkan plat nomor / kode transaksi.</p>
    </div>

    <!-- ===== FORM PENCARIAN ===== -->
    <form method="get" class="mb-4">
      <div class="input-group input-group-lg shadow-sm">
        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search"></i></span>
        <input type="text" name="q" class="form-control border-start-0 text-uppercase"
               value="<?= e($keyword) ?>" placeholder="cth: B 1234 ABC / SRV-XXXXXXXX / BYS-XXXXXXXX" required>
        <button class="btn btn-dark" type="submit">Cari</button>
      </div>
    </form>

    <?php if ($keyword !== '' && !$hasilServis && !$hasilBeli): ?>
      <!-- Tidak ada hasil -->
      <div class="alert alert-warning">
        <i class="bi bi-exclamation-triangle me-2"></i>
        Tidak ditemukan transaksi untuk "<strong><?= e($keyword) ?></strong>".
        Pastikan plat nomor / kode transaksi sudah benar.
      </div>
    <?php endif; ?>

    <?php if ($hasilServis): ?>
    <!-- ===== HASIL: TRANSAKSI SERVIS ===== -->
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header bg-dark text-white">
        <i class="bi bi-tools text-warning me-2"></i>Hasil Servis (<?= count($hasilServis) ?>)
      </div>
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th class="ps-3">Kode</th>
              <th>Jadwal</th>
              <th>Kendaraan</th>
              <th>Mekanik</th>
              <th>Status</th>
              <th class="text-end pe-3">Total Biaya</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($hasilServis as $t): ?>
            <tr>
              <td class="ps-3">
                <div class="fw-semibold font-monospace"><?= e($t['kode_transaksi']) ?></div>
                <small class="text-secondary"><?= e($t['pelanggan']) ?></small>
                <div><a class="small" href="invoice.php?kode=<?= urlencode($t['kode_transaksi']) ?>"><i class="bi bi-printer me-1"></i>Invoice</a></div>
              </td>
              <td>
                <?= formatTanggalIndo($t['tanggal_booking']) ?><br>
                <small class="text-secondary"><?= substr($t['jam_booking'], 0, 5) ?> WIB</small>
              </td>
              <td>
                <?= e($t['merek']) ?><br>
                <span class="badge bg-dark"><?= e($t['plat_nomor']) ?></span>
              </td>
              <td><?= $t['mekanik'] ? e($t['mekanik']) : '<span class="text-secondary">-</span>' ?></td>
              <td><?= badgeStatusServis($t['status']) ?></td>
              <td class="text-end pe-3 fw-semibold"><?= formatRupiah($t['total_biaya']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>

    <?php if ($hasilBeli): ?>
    <!-- ===== HASIL: PEMBELIAN SPAREPART ===== -->
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-dark text-white">
        <i class="bi bi-box-seam text-warning me-2"></i>Hasil Pembelian Sparepart (<?= count($hasilBeli) ?>)
      </div>
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th class="ps-3">Kode</th>
              <th>Tanggal</th>
              <th>Penerima</th>
              <th>Pengiriman</th>
              <th>Pembayaran</th>
              <th>Status</th>
              <th class="text-end pe-3">Total</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($hasilBeli as $b): ?>
            <tr>
              <td class="ps-3">
                <div class="fw-semibold font-monospace"><?= e($b['kode_transaksi']) ?></div>
                <div><a class="small" href="invoice.php?kode=<?= urlencode($b['kode_transaksi']) ?>"><i class="bi bi-printer me-1"></i>Invoice</a></div>
                <!-- Rincian item dapat dibuka-tutup tanpa JS tambahan -->
                <?php if (!empty($detailBeli[$b['id']])): ?>
                <details>
                  <summary class="small text-primary" style="cursor:pointer">Lihat item</summary>
                  <ul class="small text-secondary mb-0 ps-3">
                    <?php foreach ($detailBeli[$b['id']] as $d): ?>
                      <li><?= e($d['nama']) ?> ×<?= (int)$d['qty'] ?> (<?= formatRupiah($d['subtotal']) ?>)</li>
                    <?php endforeach; ?>
                  </ul>
                </details>
                <?php endif; ?>
              </td>
              <td><?= formatTanggalIndo($b['created_at']) ?></td>
              <td><?= e($b['nama_pemesan']) ?><br><small class="text-secondary"><?= e($b['no_hp']) ?></small></td>
              <td><?= $b['metode'] === 'dikirim' ? '<i class="bi bi-truck me-1"></i>Dikirim' : '<i class="bi bi-shop me-1"></i>Ambil di Bengkel' ?></td>
              <td class="text-uppercase small"><?= e($b['metode_pembayaran']) ?></td>
              <td><?= badgeStatusPembelian($b['status']) ?></td>
              <td class="text-end pe-3 fw-semibold"><?= formatRupiah($b['total']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>

  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>