<?php
/**
 * client/includes/header.php
 * Kerangka atas semua halaman pelanggan: navbar + pembuka konten.
 * CATATAN: semua fungsi bantu (db, e, formatRupiah, dll.) ADA DI includes/functions.php.
 * File ini TIDAK mendefinisikan fungsi apa pun.
 */
require_once __DIR__ . '/../../includes/functions.php'; // naik 2 level ke root project

 $pageTitle = $pageTitle ?? 'Bengkel Maju Jaya — Servis & Sparepart Terpercaya';
 $jmlTroli  = hitungItemKeranjang(); // badge jumlah item keranjang (fungsi dari functions.php)
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <style>
    .hero { background: linear-gradient(135deg,#0f172a 0%,#1e3a8a 60%,#0f172a 100%); }
    .card-produk { transition: transform .15s ease, box-shadow .15s ease; }
    .card-produk:hover { transform: translateY(-4px); box-shadow: 0 .5rem 1rem rgba(0,0,0,.12); }
  </style>
</head>
<body class="d-flex flex-column min-vh-100 bg-light">

<!-- ===== NAVBAR PELANGGAN ===== -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top shadow-sm">
  <div class="container">
    <a class="navbar-brand fw-bold" href="index.php">
      <i class="bi bi-tools text-warning"></i> Bengkel<span class="text-warning">Maju</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu"
            aria-controls="navMenu" aria-expanded="false" aria-label="Buka menu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navMenu">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link" href="index.php">Beranda</a></li>
        <li class="nav-item"><a class="nav-link" href="booking.php">Booking Servis</a></li>
        <li class="nav-item"><a class="nav-link" href="sparepart.php">Sparepart</a></li>
        <li class="nav-item"><a class="nav-link" href="cek-status.php">Cek Status</a></li>
      </ul>
      <div class="d-flex align-items-center gap-2">
        <?php if (!empty($_SESSION['pelanggan_id'])): ?>
          <span class="navbar-text text-white small d-none d-md-inline">Halo, <?= e($_SESSION['pelanggan_nama'] ?? 'Pelanggan') ?></span>
          <a href="logout.php" class="btn btn-outline-light btn-sm"><i class="bi bi-box-arrow-right me-1"></i>Keluar</a>
        <?php else: ?>
          <a href="login.php" class="btn btn-outline-light btn-sm"><i class="bi bi-person me-1"></i>Masuk</a>
        <?php endif; ?>
        <a href="keranjang.php" class="btn btn-warning btn-sm position-relative">
          <i class="bi bi-cart3"></i> Keranjang
          <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?= $jmlTroli ?></span>
        </a>
      </div>
    </div>
  </div>
</nav>

<!-- Pembuka konten utama (ditutup di footer.php) -->
<main class="flex-grow-1">
  <div class="container py-4">
    <?php renderFlash(); ?>