<?php
require_once __DIR__ . '/includes/auth.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$emailTujuan = trim($_POST['email'] ?? ($_ENV['SMTP_USERNAME'] ?? 'haickalrps@gmail.com'));
$pesanStatus = '';
$tipeStatus = 'danger';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $pesanStatus = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } else {
        $detailError = null;
        $terkirim = kirimEmailSMTP(
            $emailTujuan,
            'Tes SMTP - Bengkel Maju Jaya',
            "Email tes SMTP berhasil dikirim.\n\nPengiriman invoice Bengkel Maju Jaya sudah siap digunakan.",
            false,
            $detailError
        );
        $tipeStatus = $terkirim ? 'success' : 'danger';
        $pesanStatus = $terkirim
            ? 'Email tes berhasil dikirim. Periksa inbox dan folder spam penerima.'
            : 'Email tes gagal: ' . ($detailError ?: 'SMTP tidak dapat mengirim email.');
    }
}

$pageTitle = 'Uji Email SMTP';
require_once __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-lg-7">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white fw-semibold"><i class="bi bi-envelope-check me-2"></i>Uji Pengiriman SMTP</div>
      <div class="card-body p-4">
        <?php if ($pesanStatus !== ''): ?>
          <div class="alert alert-<?= e($tipeStatus) ?>" role="alert"><?= e($pesanStatus) ?></div>
        <?php endif; ?>
        <p class="text-secondary">Kirim email percobaan untuk memastikan konfigurasi Gmail SMTP berfungsi. Kredensial tidak ditampilkan di halaman ini.</p>
        <form method="post">
          <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
          <label for="email" class="form-label">Alamat email penerima tes</label>
          <input id="email" name="email" type="email" class="form-control mb-3" value="<?= e($emailTujuan) ?>" required>
          <button type="submit" class="btn btn-warning"><i class="bi bi-send me-1"></i>Kirim Email Tes</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>