<?php
require_once __DIR__ . '/../includes/functions.php';

if (empty($_SESSION['pelanggan_id'])) {
  header('Location: login.php');
  exit;
}

/**
 * client/index.php — Landing page pelanggan:
 * Hero Section, CTA (Booking & Beli Sparepart), keunggulan bengkel, layanan populer.
 */
 $pageTitle = 'Bengkel Maju Jaya — Servis & Sparepart Terpercaya';
require_once __DIR__ . '/includes/header.php';

// Ambil layanan populer dari database untuk ditampilkan di landing page
 $layananPopuler = db()->query("SELECT * FROM layanan ORDER BY harga DESC LIMIT 6")->fetchAll();
?>

<!-- ===== HERO SECTION ===== -->
<section class="hero text-white rounded-4 p-5 mb-5">
  <div class="row align-items-center g-4">
    <div class="col-lg-7">
      <span class="badge bg-warning text-dark mb-3 px-3 py-2">Bengkel &amp; Terpercaya Sejak 2012</span>
      <h1 class="display-5 fw-bold mb-3">
        Servis Kendaraan &amp; <span class="text-warning">Sparepart</span> dalam Satu Tempat
      </h1>
      <p class="lead text-white-50 mb-4">
        Booking servis tanpa antre, beli sparepart asli berkualitas,
        dan pantau progres kendaraan Anda secara real-time.
      </p>
      <!-- Call to Action utama -->
      <div class="d-flex flex-wrap gap-2">
        <a href="booking.php" class="btn btn-warning btn-lg px-4 fw-semibold">
          <i class="bi bi-calendar2-check me-2"></i>Booking Servis Sekarang
        </a>
        <a href="sparepart.php" class="btn btn-outline-light btn-lg px-4">
          <i class="bi bi-cart3 me-2"></i>Beli Sparepart
        </a>
      </div>
    </div>
    <div class="col-lg-5">
      <div class="row g-3 text-center">
        <div class="col-4">
          <div class="bg-white bg-opacity-10 rounded-3 p-3">
            <div class="fs-4 fw-bold text-warning">12+</div>
            <small>Tahun Berpengalaman</small>
          </div>
        </div>
        <div class="col-4">
          <div class="bg-white bg-opacity-10 rounded-3 p-3">
            <div class="fs-4 fw-bold text-warning">80rb+</div>
            <small>Pelanggan Setia</small>
          </div>
        </div>
        <div class="col-4">
          <div class="bg-white bg-opacity-10 rounded-3 p-3">
            <div class="fs-4 fw-bold text-warning">15</div>
            <small>Mekanik Tersertifikasi</small>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ===== KEUNGGULAN BENGKEL ===== -->
<section class="mb-5">
  <h2 class="fw-bold text-center mb-2">Kenapa Memilih Bengkel Maju?</h2>
  <p class="text-center text-secondary mb-4">Komitmen kami untuk menjamin performa kendaraan anda tetap prima dan nyaman saat digunakan.</p>
  <div class="row g-3">
    <?php
    // Daftar keunggulan bengkel (statis, bisa dipindah ke DB bila perlu)
    $keunggulan = [
        ['bi-people-fill',        'Mekanik Tersertifikasi', 'Dikerjakan mekanik berpengalaman dengan sertifikasi resmi pabrikan.'],
        ['bi-box-seam',           'Sparepart 100% Asli',    'Suku cadang bergaransi resmi dan bergaransi toko.'],
        ['bi-cash-coin',          'Harga Transparan',       'Estimasi biaya jelas sebelum pengerjaan, tanpa biaya tersembunyi.'],
        ['bi-shield-check',       'Garansi Pengerjaan',     'Servis dan penggantian part bergaransi toko hingga 30 hari.'],
    ];
    foreach ($keunggulan as $k): ?>
    <div class="col-md-6 col-lg-3">
      <div class="card h-100 border-0 shadow-sm">
        <div class="card-body text-center p-4">
          <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-warning-subtle text-warning p-3 mb-3" style="width:64px;height:64px;">
            <i class="bi <?= $k[0] ?> fs-3"></i>
          </div>
          <h5 class="card-title fw-semibold"><?= e($k[1]) ?></h5>
          <p class="card-text small text-secondary mb-0"><?= e($k[2]) ?></p>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- ===== LAYANAN POPULER (dinamis dari DB) ===== -->
<section class="mb-5">
  <div class="d-flex align-items-end justify-content-between mb-3">
    <div>
      <h2 class="fw-bold mb-1">Layanan Populer</h2>
      <p class="text-secondary mb-0">Jasa perawatan dan perbaikan unggulan kami.</p>
    </div>
    <a href="booking.php" class="btn btn-outline-dark btn-sm">Lihat semua <i class="bi bi-arrow-right"></i></a>
  </div>
  <div class="row g-3">
    <?php foreach ($layananPopuler as $l): ?>
    <div class="col-md-6 col-lg-4">
      <div class="card h-100 border-0 shadow-sm">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-start">
            <h5 class="card-title fw-semibold mb-2"><?= e($l['nama']) ?></h5>
            <i class="bi bi-gear fs-3 text-warning"></i>
          </div>
          <p class="card-text small text-secondary"><?= e($l['deskripsi']) ?></p>
          <div class="d-flex justify-content-between align-items-center">
            <span class="fw-bold text-primary fs-5"><?= formatRupiah($l['harga']) ?></span>
            <a href="booking.php" class="btn btn-sm btn-warning">Booking</a>
          </div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- ===== CTA BAND ===== -->
<section class="bg-warning text-dark rounded-4 p-4 p-lg-5 mb-2">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div>
      <h4 class="fw-bold mb-1">Kendaraan Anda Bermasalah?</h4>
      <p class="mb-0">Booking sekarang dan dapatkan slot servis tanpa harus mengantre di bengkel.</p>
    </div>
    <a href="booking.php" class="btn btn-dark btn-lg px-4 fw-semibold">
      <i class="bi bi-calendar2-check me-2"></i>Booking Sekarang
    </a>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>