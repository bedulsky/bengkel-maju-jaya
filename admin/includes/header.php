<?php
/**
 * admin/includes/header.php — Layout Sidebar Admin (Bootstrap 5 offcanvas-lg):
 * - Desktop (≥lg): sidebar tetap di kiri, konten bergeser 250px
 * - Mobile (<lg) : sidebar menjadi offcanvas (menu geser)
 */
require_once __DIR__ . '/auth.php';

 $pageTitle    = $pageTitle ?? 'Dashboard';
 $halamanAktif = basename($_SERVER['PHP_SELF']); // untuk menandai link sidebar aktif
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> — Panel Admin Bengkel Maju</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <style>
    body { background: #f4f6f9; }
    .admin-topbar {
      background: #111827;
      border-bottom: 1px solid rgba(255,255,255,.08);
    }
    .admin-nav {
      display: flex;
      flex-wrap: wrap;
      gap: .5rem;
      align-items: center;
      padding: .75rem 1rem;
      margin: 0;
      list-style: none;
    }
    .admin-nav .nav-item { display: inline-flex; }
    .admin-nav .nav-link {
      color: rgba(255,255,255,.8);
      text-decoration: none;
      border-radius: .5rem;
      padding: .7rem .9rem;
      font-weight: 600;
      transition: .2s ease;
      white-space: nowrap;
    }
    .admin-nav .nav-link:hover {
      color: #fff;
      background: rgba(255,255,255,.08);
    }
    .admin-nav .nav-link.active {
      color: #111827;
      background: var(--bs-warning);
    }
    #konten { min-height: 100vh; }
    @media (max-width: 991.98px) {
      .admin-topbar .container-fluid {
        flex-direction: column;
        align-items: stretch;
      }
      .admin-nav {
        overflow-x: auto;
        padding-bottom: .25rem;
      }
    }
  </style>
</head>
<body>

<!-- ===== TOP BAR HORIZONTAL ===== -->
<div class="admin-topbar">
  <div class="container-fluid px-3 px-lg-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 py-2">
      <div class="d-flex align-items-center gap-3 text-white me-auto">
        <a href="dashboard.php" class="text-decoration-none text-white fw-bold fs-4">
          Bengkel<span class="text-warning">Maju</span>
        </a>
        <small class="text-secondary d-none d-md-inline">Panel Administrator</small>
      </div>

      <ul class="admin-nav">
        <li class="nav-item"><a class="nav-link <?= $halamanAktif === 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
        <li class="nav-item"><a class="nav-link <?= $halamanAktif === 'transaksi.php' ? 'active' : '' ?>" href="transaksi.php"><i class="bi bi-clipboard2-check me-2"></i>Transaksi Servis</a></li>
        <li class="nav-item"><a class="nav-link <?= $halamanAktif === 'pembelian.php' ? 'active' : '' ?>" href="pembelian.php"><i class="bi bi-receipt me-2"></i>Transaksi Sparepart</a></li>
        <li class="nav-item"><a class="nav-link <?= $halamanAktif === 'test-email.php' ? 'active' : '' ?>" href="test-email.php"><i class="bi bi-envelope-check me-2"></i>Uji SMTP</a></li>
        <li class="nav-item"><a class="nav-link <?= $halamanAktif === 'layanan.php' ? 'active' : '' ?>" href="layanan.php"><i class="bi bi-wrench-adjustable me-2"></i>Data Layanan</a></li>
        <li class="nav-item"><a class="nav-link <?= $halamanAktif === 'sparepart.php' ? 'active' : '' ?>" href="sparepart.php"><i class="bi bi-box-seam me-2"></i>Data Sparepart</a></li>
        <li class="nav-item"><a class="nav-link" href="../client/index.php" target="_blank"><i class="bi bi-box-arrow-up-right me-2"></i>Halaman Pelanggan</a></li>
        <li class="nav-item"><a class="nav-link text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Keluar</a></li>
      </ul>

      <div class="dropdown ms-auto ms-lg-0">
        <button class="btn btn-light dropdown-toggle" data-bs-toggle="dropdown">
          <i class="bi bi-person-circle text-primary me-1"></i><?= e($_SESSION['admin_nama'] ?? 'Admin') ?>
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
          <li><a class="dropdown-item" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Keluar</a></li>
        </ul>
      </div>
    </div>
  </div>
</div>

<!-- ===== KONTEN UTAMA ===== -->
<div id="konten">
  <main class="p-3 p-lg-4">

  <main class="p-3 p-lg-4">
    <?php renderFlash(); ?>