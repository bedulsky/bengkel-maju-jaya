<?php
/**
 * admin/includes/auth.php — Penjaga sesi admin.
 * Semua fungsi bantu sudah tersedia lewat functions.php.
 */
require_once __DIR__ . '/../../includes/functions.php'; // naik 2 level ke root project

// Belum login sebagai admin? Paksa kembali ke halaman login.
if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}