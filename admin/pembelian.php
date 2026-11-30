<?php
/**
 * admin/pembelian.php — Riwayat transaksi pembelian sparepart.
 */
$pageTitle = 'Transaksi Sparepart';
require_once __DIR__ . '/includes/header.php';

$pdo = db();
$keyword = trim($_GET['q'] ?? '');
$filter = in_array($_GET['status'] ?? '', ['menunggu', 'diproses', 'dikirim', 'selesai', 'batal'], true)
    ? $_GET['status'] : '';

$sql = "SELECT t.*, d.id AS detail_id, d.qty, d.harga_satuan, d.subtotal,
               sp.kode AS sparepart_kode, sp.nama AS sparepart_nama, sp.satuan
        FROM transaksi_pembelian_sparepart t
        LEFT JOIN detail_pembelian_sparepart d ON d.transaksi_pembelian_id = t.id
        LEFT JOIN sparepart sp ON sp.id = d.sparepart_id";
$conditions = [];
$params = [];
if ($keyword !== '') {
    $conditions[] = "(t.kode_transaksi LIKE :kode_kw OR t.nama_pemesan LIKE :nama_kw OR t.no_hp LIKE :hp_kw)";
    $like = "%{$keyword}%";
    $params += ['kode_kw' => $like, 'nama_kw' => $like, 'hp_kw' => $like];
}
if ($filter !== '') {
    $conditions[] = "t.status = :status";
    $params['status'] = $filter;
}
if ($conditions) $sql .= ' WHERE ' . implode(' AND ', $conditions);
$sql .= " ORDER BY t.created_at DESC, t.id DESC, d.id";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$transaksi = [];
foreach ($stmt->fetchAll() as $row) {
    $transactionId = (int)$row['id'];
    if (!isset($transaksi[$transactionId])) {
        $transaksi[$transactionId] = ['data' => $row, 'items' => []];
    }
    if ($row['detail_id'] !== null) {
        $transaksi[$transactionId]['items'][] = $row;
    }
}

$statusLabel = [
    '' => 'Semua status',
    'menunggu' => 'Menunggu',
    'diproses' => 'Diproses',
    'dikirim' => 'Dikirim',
    'selesai' => 'Selesai',
    'batal' => 'Batal',
];
?>

<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
  <form method="get" class="row g-2">
    <div class="col-auto">
      <input type="search" name="q" class="form-control" value="<?= e($keyword) ?>" placeholder="Kode, nama, atau nomor HP">
    </div>
    <div class="col-auto">
      <select name="status" class="form-select" aria-label="Filter status">
        <?php foreach ($statusLabel as $value => $label): ?>
          <option value="<?= e($value) ?>" <?= $filter === $value ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-auto"><button class="btn btn-outline-dark"><i class="bi bi-search me-1"></i>Cari</button></div>
  </form>
  <span class="small text-secondary"><?= count($transaksi) ?> transaksi</span>
</div>

<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th class="ps-3">Kode / Tanggal</th><th>Pemesan</th><th>Pengambilan</th>
          <th>Pembayaran</th><th>Status</th><th class="text-end">Total</th><th>Rincian</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$transaksi): ?>
          <tr><td colspan="7" class="text-center text-secondary py-4">Tidak ada transaksi pembelian sparepart.</td></tr>
        <?php endif; ?>
        <?php foreach ($transaksi as $entry): ?>
          <?php $t = $entry['data']; ?>
          <tr>
            <td class="ps-3">
              <div class="font-monospace fw-semibold"><?= e($t['kode_transaksi']) ?></div>
              <small class="text-secondary"><?= formatTanggalIndo($t['created_at']) ?></small>
            </td>
            <td><?= e($t['nama_pemesan']) ?><br><small class="text-secondary"><?= e($t['no_hp']) ?></small></td>
            <td>
              <?= $t['metode'] === 'dikirim' ? 'Dikirim' : 'Ambil di bengkel' ?>
              <?php if ($t['alamat']): ?><br><small class="text-secondary"><?= e($t['alamat']) ?></small><?php endif; ?>
            </td>
            <td class="text-uppercase small"><?= e($t['metode_pembayaran']) ?></td>
            <td><?= badgeStatusPembelian($t['status']) ?></td>
            <td class="text-end fw-semibold"><?= formatRupiah($t['total']) ?></td>
            <td>
              <?php if ($entry['items']): ?>
              <details>
                <summary class="small text-primary" style="cursor:pointer">Lihat <?= count($entry['items']) ?> item</summary>
                <ul class="small text-secondary mb-0 ps-3">
                  <?php foreach ($entry['items'] as $item): ?>
                    <li><?= e($item['sparepart_nama'] ?? 'Sparepart dihapus') ?>
                      (<?= e($item['sparepart_kode'] ?? '-') ?>) ×<?= (int)$item['qty'] ?>
                      · <?= formatRupiah($item['subtotal']) ?></li>
                  <?php endforeach; ?>
                </ul>
              </details>
              <?php else: ?><span class="small text-secondary">Tidak ada item</span><?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>