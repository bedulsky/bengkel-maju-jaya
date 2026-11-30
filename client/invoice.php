<?php
require_once __DIR__ . '/../includes/functions.php';

$kode = strtoupper(trim($_GET['kode'] ?? ''));
$transaksi = null;
$items = [];
$jenis = '';
$isServis = str_starts_with($kode, 'SRV-');

if ($kode !== '' && $isServis) {
    $stmt = db()->prepare(
        "SELECT ts.kode_transaksi, ts.created_at, ts.status, ts.total_biaya AS total,
                u.nama, u.email, u.no_hp, k.plat_nomor, k.merek, k.tipe
         FROM transaksi_servis ts
         JOIN users u ON u.id = ts.user_id
         JOIN kendaraan k ON k.id = ts.kendaraan_id
         WHERE ts.kode_transaksi = ? LIMIT 1"
    );
    $stmt->execute([$kode]);
    $transaksi = $stmt->fetch();
    if ($transaksi) {
        $jenis = 'Servis';
        $stmt = db()->prepare(
            "SELECT 'Jasa' AS kategori, l.nama, d.qty, d.harga_satuan, d.subtotal
             FROM detail_servis_layanan d JOIN layanan l ON l.id = d.layanan_id
             JOIN transaksi_servis ts ON ts.id = d.transaksi_servis_id
             WHERE ts.kode_transaksi = ?
             UNION ALL
             SELECT 'Sparepart' AS kategori, sp.nama, d.qty, d.harga_satuan, d.subtotal
             FROM detail_servis_sparepart d JOIN sparepart sp ON sp.id = d.sparepart_id
             JOIN transaksi_servis ts ON ts.id = d.transaksi_servis_id
             WHERE ts.kode_transaksi = ?"
        );
        $stmt->execute([$kode, $kode]);
        $items = $stmt->fetchAll();
    }
} elseif ($kode !== '' && str_starts_with($kode, 'BYS-')) {
    $stmt = db()->prepare(
        "SELECT t.kode_transaksi, t.created_at, t.status, t.total, t.nama_pemesan AS nama,
                t.no_hp, t.alamat, t.metode, t.metode_pembayaran, u.email
         FROM transaksi_pembelian_sparepart t
         LEFT JOIN users u ON u.id = t.user_id
         WHERE t.kode_transaksi = ? LIMIT 1"
    );
    $stmt->execute([$kode]);
    $transaksi = $stmt->fetch();
    if ($transaksi) {
        $jenis = 'Pembelian Sparepart';
        $stmt = db()->prepare(
            "SELECT sp.nama, d.qty, d.harga_satuan, d.subtotal
             FROM detail_pembelian_sparepart d JOIN sparepart sp ON sp.id = d.sparepart_id
             JOIN transaksi_pembelian_sparepart t ON t.id = d.transaksi_pembelian_id
             WHERE t.kode_transaksi = ? ORDER BY d.id"
        );
        $stmt->execute([$kode]);
        $items = $stmt->fetchAll();
    }
}

if (!$transaksi) {
    http_response_code(404);
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $transaksi ? 'Invoice ' . e($transaksi['kode_transaksi']) : 'Invoice tidak ditemukan' ?> — Bengkel Maju Jaya</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <style>
    body { background: #eef1f4; }
    .invoice { max-width: 850px; margin: 36px auto; background: #fff; padding: 48px; }
    @media print {
      body { background: #fff; }
      .invoice { max-width: none; margin: 0; padding: 0; }
      .no-print { display: none !important; }
    }
    @media (max-width: 576px) { .invoice { margin: 0; padding: 24px 18px; } }
  </style>
</head>
<body>
<?php if (!$transaksi): ?>
  <main class="container py-5 text-center">
    <h1 class="h3">Invoice tidak ditemukan</h1>
    <p class="text-secondary">Periksa kembali kode transaksi yang digunakan.</p>
    <a href="cek-status.php" class="btn btn-dark">Kembali ke Cek Status</a>
  </main>
<?php else: ?>
  <main class="invoice shadow-sm">
    <div class="d-flex justify-content-between align-items-start border-bottom pb-4 mb-4 gap-3">
      <div>
        <div class="text-uppercase small fw-bold text-secondary">Bengkel Maju Jaya</div>
        <h1 class="h2 fw-bold mt-2 mb-1">INVOICE</h1>
        <div class="text-secondary"><?= e($jenis) ?></div>
      </div>
      <div class="text-end">
        <div class="small text-secondary">Kode Transaksi</div>
        <div class="font-monospace fw-bold fs-5"><?= e($transaksi['kode_transaksi']) ?></div>
        <div class="small text-secondary mt-2"><?= formatTanggalIndo($transaksi['created_at']) ?></div>
      </div>
    </div>

    <div class="row g-3 mb-4">
      <div class="col-sm-6">
        <div class="small text-secondary mb-1">Ditagihkan kepada</div>
        <div class="fw-semibold"><?= e($transaksi['nama']) ?></div>
        <div><?= e($transaksi['no_hp']) ?></div>
        <?php if (!empty($transaksi['email'])): ?><div><?= e($transaksi['email']) ?></div><?php endif; ?>
      </div>
      <div class="col-sm-6 text-sm-end">
        <div class="small text-secondary mb-1">Status</div>
        <div class="fw-semibold text-uppercase"><?= e($transaksi['status']) ?></div>
        <?php if ($isServis): ?>
          <div class="small text-secondary mt-2">Kendaraan: <?= e($transaksi['merek']) ?> (<?= e($transaksi['plat_nomor']) ?>)</div>
        <?php else: ?>
          <div class="small text-secondary mt-2">Pembayaran: <?= e(strtoupper($transaksi['metode_pembayaran'])) ?></div>
          <div class="small text-secondary">Pengambilan: <?= $transaksi['metode'] === 'dikirim' ? 'Dikirim' : 'Ambil di bengkel' ?></div>
        <?php endif; ?>
      </div>
    </div>

    <div class="table-responsive">
      <table class="table align-middle">
        <thead class="table-light">
          <tr>
            <th>Deskripsi</th>
            <?php if ($isServis): ?><th>Jenis</th><?php endif; ?>
            <th class="text-end">Harga</th>
            <th class="text-end">Qty</th>
            <th class="text-end">Subtotal</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $item): ?>
          <tr>
            <td><?= e($item['nama']) ?></td>
            <?php if ($isServis): ?><td><?= e($item['kategori']) ?></td><?php endif; ?>
            <td class="text-end text-nowrap"><?= formatRupiah($item['harga_satuan']) ?></td>
            <td class="text-end"><?= (int)$item['qty'] ?></td>
            <td class="text-end text-nowrap"><?= formatRupiah($item['subtotal']) ?></td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$items): ?>
          <tr><td colspan="<?= $isServis ? 5 : 4 ?>" class="text-center text-secondary py-4">Belum ada rincian item.</td></tr>
          <?php endif; ?>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="<?= $isServis ? 4 : 3 ?>" class="text-end fs-5">Total</th>
            <th class="text-end fs-5 text-nowrap"><?= formatRupiah($transaksi['total']) ?></th>
          </tr>
        </tfoot>
      </table>
    </div>
    <div class="d-flex justify-content-between align-items-center mt-5 no-print">
      <a href="cek-status.php?q=<?= urlencode($transaksi['kode_transaksi']) ?>" class="btn btn-outline-secondary">Kembali</a>
      <button type="button" onclick="window.print()" class="btn btn-warning"><i class="bi bi-printer me-1"></i>Cetak Invoice</button>
    </div>
    <p class="small text-secondary text-center mt-5 mb-0">Invoice diterbitkan oleh Bengkel Maju Jaya.</p>
  </main>
<?php endif; ?>
</body>
</html>