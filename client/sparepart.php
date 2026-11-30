<?php
/**
 * client/sparepart.php — Katalog sparepart dari database:
 * pencarian, info harga & stok, tombol "Tambah ke Keranjang".
 */
 $pageTitle = 'Katalog Sparepart';
require_once __DIR__ . '/includes/header.php';

 $pdo     = db();
 $keyword = trim($_GET['q'] ?? '');

/* ================= PROSES: TAMBAH KE KERANJANG ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'tambah') {
    $sparepartId = (int)($_POST['sparepart_id'] ?? 0);
    $qty         = max(1, (int)($_POST['qty'] ?? 1));
    $sid         = keranjangSessionId();

    // Ambil data sparepart
    $stmt = $pdo->prepare("SELECT nama, stok FROM sparepart WHERE id = ?");
    $stmt->execute([$sparepartId]);
    if ($sp = $stmt->fetch()) {
        // Sisa stok = stok toko - qty yang sudah ada di keranjang sesi ini
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(qty),0) FROM keranjang_sparepart WHERE session_id = ? AND sparepart_id = ?");
        $stmt->execute([$sid, $sparepartId]);
        $sisa = (int)$sp['stok'] - (int)$stmt->fetchColumn();

        if ($sisa >= $qty) {
            // Jika item sudah ada di keranjang, tambah qty; jika belum, insert baru
            $stmt = $pdo->prepare("SELECT id FROM keranjang_sparepart WHERE session_id = ? AND sparepart_id = ?");
            $stmt->execute([$sid, $sparepartId]);
            if ($cartId = $stmt->fetchColumn()) {
                $pdo->prepare("UPDATE keranjang_sparepart SET qty = qty + ? WHERE id = ?")->execute([$qty, $cartId]);
            } else {
                $pdo->prepare("INSERT INTO keranjang_sparepart (session_id, sparepart_id, qty) VALUES (?, ?, ?)")
                    ->execute([$sid, $sparepartId, $qty]);
            }
            setFlash('success', "'{$sp['nama']}' ({$qty}) berhasil ditambahkan ke keranjang.");
        } else {
            setFlash('danger', "Stok '{$sp['nama']}' tidak mencukupi (tersedia {$sisa}).");
        }
    }
    // Redirect (PRG) agar refresh halaman tidak mengulang POST
    header('Location: sparepart.php' . ($keyword !== '' ? '?q=' . urlencode($keyword) : ''));
    exit;
}

/* ================= QUERY KATALOG + PENCARIAN ================= */
 $sql    = "SELECT * FROM sparepart";
 $params = [];
if ($keyword !== '') {
    // Pencarian aman dengan parameter binding (anti SQL Injection)
    $sql .= " WHERE nama LIKE :nama_kw OR kode LIKE :kode_kw OR kategori LIKE :kategori_kw";
    $like = "%{$keyword}%";
    $params = ['nama_kw' => $like, 'kode_kw' => $like, 'kategori_kw' => $like];
}
 $sql .= " ORDER BY nama ASC";
 $stmt = $pdo->prepare($sql);
 $stmt->execute($params);
 $daftarSparepart = $stmt->fetchAll();
?>

<div class="d-flex align-items-end justify-content-between mb-4">
  <div>
    <h2 class="fw-bold mb-1">Katalog Sparepart</h2>
    <p class="text-secondary mb-0">Sparepart asli bergaransi, stok terupdate real-time.</p>
  </div>
  <a href="keranjang.php" class="btn btn-warning">
    <i class="bi bi-cart3 me-1"></i>Keranjang (<?= hitungItemKeranjang() ?>)
  </a>
</div>

<!-- ===== FORM PENCARIAN ===== -->
<form method="get" class="mb-4">
  <div class="input-group input-group-lg shadow-sm">
    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search"></i></span>
    <input type="text" name="q" class="form-control border-start-0" value="<?= e($keyword) ?>"
           placeholder="Cari nama, kode, atau kategori sparepart..." autofocus>
    <button class="btn btn-dark" type="submit">Cari</button>
    <?php if ($keyword !== ''): ?>
      <a href="sparepart.php" class="btn btn-outline-secondary">Reset</a>
    <?php endif; ?>
  </div>
</form>

<!-- ===== GRID KATALOG ===== -->
<?php if (!$daftarSparepart): ?>
  <div class="alert alert-info">
    <i class="bi bi-info-circle me-2"></i>Tidak ada sparepart yang cocok dengan pencarian "<?= e($keyword) ?>".
  </div>
<?php else: ?>
<div class="row g-3">
  <?php foreach ($daftarSparepart as $sp): ?>
  <div class="col-6 col-md-4 col-lg-3">
    <div class="card h-100 card-produk border-0 shadow-sm">
      <div class="card-body d-flex flex-column p-3">
        <!-- Ikon produk (tanpa gambar eksternal, tetap rapi) -->
        <div class="bg-warning-subtle text-warning rounded-3 d-flex align-items-center justify-content-center mb-3" style="height:120px;">
          <i class="bi bi-box-seam" style="font-size:3.5rem;"></i>
        </div>
        <span class="badge bg-light text-dark border align-self-start mb-2"><?= e($sp['kategori'] ?? 'Umum') ?></span>
        <h6 class="card-title fw-semibold mb-1"><?= e($sp['nama']) ?></h6>
        <small class="text-secondary d-block mb-2">Kode: <?= e($sp['kode']) ?></small>
        <div class="fw-bold text-primary fs-5 mb-1"><?= formatRupiah($sp['harga']) ?></div>
        <?php if ((int)$sp['stok'] > 0): ?>
          <small class="text-success mb-3"><i class="bi bi-check-circle me-1"></i>Stok tersedia: <?= (int)$sp['stok'] ?> <?= e($sp['satuan']) ?></small>
        <?php else: ?>
          <small class="text-danger mb-3"><i class="bi bi-x-circle me-1"></i>Stok habis</small>
        <?php endif; ?>
        <!-- Form tambah ke keranjang -->
        <form method="post" class="mt-auto d-flex gap-2">
          <input type="hidden" name="aksi" value="tambah">
          <input type="hidden" name="sparepart_id" value="<?= (int)$sp['id'] ?>">
          <input type="number" name="qty" class="form-control" style="max-width:70px"
                 value="1" min="1" max="<?= (int)$sp['stok'] ?>" <?= (int)$sp['stok'] <= 0 ? 'disabled' : '' ?>>
          <button type="submit" class="btn btn-warning flex-grow-1" <?= (int)$sp['stok'] <= 0 ? 'disabled' : '' ?>>
            <i class="bi bi-cart-plus"></i> Tambah
          </button>
        </form>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>