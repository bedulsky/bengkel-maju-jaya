<?php
/**
 * admin/dashboard.php — Ringkasan operasional bengkel:
 * widget statistik + tabel antrean servis terbaru + daftar stok menipis.
 */
 $pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';
 $pdo = db();

/* ================= WIDGET STATISTIK ================= */

// Total pendapatan = servis selesai + pembelian sparepart selesai
 $pendapatanServis = (float)$pdo->query(
    "SELECT COALESCE(SUM(total_biaya),0) FROM transaksi_servis WHERE status = 'selesai'")->fetchColumn();
 $pendapatanSparepart = (float)$pdo->query(
    "SELECT COALESCE(SUM(total),0) FROM transaksi_pembelian_sparepart WHERE status = 'selesai'")->fetchColumn();
 $totalPendapatan = $pendapatanServis + $pendapatanSparepart;

 $servisAktif     = (int)$pdo->query(
    "SELECT COUNT(*) FROM transaksi_servis WHERE status = 'proses'")->fetchColumn();
 $bookingMenunggu = (int)$pdo->query(
    "SELECT COUNT(*) FROM transaksi_servis WHERE status = 'booking'")->fetchColumn();
 $stokMenipis     = (int)$pdo->query(
    "SELECT COUNT(*) FROM sparepart WHERE stok <= stok_minimal")->fetchColumn();

// Daftar sparepart stok menipis (5 terburuk)
 $daftarStokMenipis = $pdo->query(
    "SELECT * FROM sparepart WHERE stok <= stok_minimal ORDER BY stok ASC LIMIT 5")->fetchAll();

// Antrean servis terbaru (booking dulu, lalu proses)
 $antrean = $pdo->query(
    "SELECT ts.*, u.nama AS pelanggan, k.plat_nomor, k.merek, m.nama AS mekanik
     FROM transaksi_servis ts
     JOIN users u      ON u.id = ts.user_id
     JOIN kendaraan k  ON k.id = ts.kendaraan_id
     LEFT JOIN users m ON m.id = ts.mekanik_id
     ORDER BY FIELD(ts.status,'booking','proses','selesai','batal'), ts.tanggal_booking ASC, ts.jam_booking ASC
     LIMIT 8")->fetchAll();
?>

<!-- ===== WIDGET STATISTIK ===== -->
<div class="row g-3 mb-4">
  <div class="col-md-6 col-xl-3">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="rounded-3 bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width:56px;height:56px;">
          <i class="bi bi-cash-coin fs-3"></i>
        </div>
        <div>
          <div class="text-secondary small">Total Pendapatan</div>
          <div class="fs-4 fw-bold"><?= formatRupiah($totalPendapatan) ?></div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="rounded-3 bg-info-subtle text-info d-flex align-items-center justify-content-center" style="width:56px;height:56px;">
          <i class="bi bi-gear-wide-connected fs-3"></i>
        </div>
        <div>
          <div class="text-secondary small">Servis Aktif</div>
          <div class="fs-4 fw-bold"><?= $servisAktif ?> unit</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="rounded-3 bg-warning-subtle text-warning d-flex align-items-center justify-content-center" style="width:56px;height:56px;">
          <i class="bi bi-clock-history fs-3"></i>
        </div>
        <div>
          <div class="text-secondary small">Booking Menunggu</div>
          <div class="fs-4 fw-bold"><?= $bookingMenunggu ?> unit</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="rounded-3 bg-danger-subtle text-danger d-flex align-items-center justify-content-center" style="width:56px;height:56px;">
          <i class="bi bi-exclamation-triangle fs-3"></i>
        </div>
        <div>
          <div class="text-secondary small">Stok Menipis</div>
          <div class="fs-4 fw-bold"><?= $stokMenipis ?> item</div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row g-3">
  <!-- ===== TABEL ANTREAN TERBARU ===== -->
  <div class="col-lg-8">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white d-flex justify-content-between align-items-center fw-semibold">
        <span><i class="bi bi-list-check text-primary me-2"></i>Antrean Servis Terbaru</span>
        <a href="transaksi.php" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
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
              <th class="pe-3 text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$antrean): ?>
              <tr><td colspan="6" class="text-center text-secondary py-4">Belum ada transaksi servis.</td></tr>
            <?php endif; ?>
            <?php foreach ($antrean as $t): ?>
            <tr>
              <td class="ps-3 font-monospace small fw-semibold"><?= e($t['kode_transaksi']) ?></td>
              <td class="small">
                <?= formatTanggalIndo($t['tanggal_booking']) ?><br>
                <span class="text-secondary"><?= substr($t['jam_booking'], 0, 5) ?></span>
              </td>
              <td class="small">
                <?= e($t['merek']) ?><br>
                <span class="badge bg-dark"><?= e($t['plat_nomor']) ?></span>
              </td>
              <td class="small"><?= $t['mekanik'] ? e($t['mekanik']) : '<span class="text-secondary">-</span>' ?></td>
              <td><?= badgeStatusServis($t['status']) ?></td>
              <td class="pe-3 text-end">
                <a href="transaksi.php?view=detail&id=<?= (int)$t['id'] ?>" class="btn btn-sm btn-primary">
                  <i class="bi bi-pencil-square"></i> Kelola
                </a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- ===== STOK MENIPIS ===== -->
  <div class="col-lg-4">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white d-flex justify-content-between align-items-center fw-semibold">
        <span><i class="bi bi-exclamation-triangle text-danger me-2"></i>Stok Menipis</span>
        <a href="sparepart.php" class="btn btn-sm btn-outline-danger">Kelola</a>
      </div>
      <div class="list-group list-group-flush">
        <?php if (!$daftarStokMenipis): ?>
          <div class="list-group-item text-secondary">Semua stok aman. 👍</div>
        <?php endif; ?>
        <?php foreach ($daftarStokMenipis as $sp): ?>
          <div class="list-group-item d-flex justify-content-between align-items-center">
            <div>
              <div class="small fw-semibold"><?= e($sp['nama']) ?></div>
              <small class="text-secondary">Minimal: <?= (int)$sp['stok_minimal'] ?> <?= e($sp['satuan']) ?></small>
            </div>
            <span class="badge bg-danger">Sisa <?= (int)$sp['stok'] ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>