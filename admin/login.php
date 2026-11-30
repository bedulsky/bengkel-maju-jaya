<?php
/**
 * admin/login.php — Login administrator.
 */
require_once __DIR__ . '/../includes/functions.php';

// Pastikan session sudah aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Sudah login? langsung ke dashboard
if (!empty($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username !== '' && $password !== '') {
        try {
            // Cari user admin berdasarkan username ATAU no_hp
            $stmt = db()->prepare("SELECT * FROM users WHERE role = 'admin' AND (username = ? OR no_hp = ?) LIMIT 1");
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch();

            if ($user) {
                $cocok = password_verify($password, $user['password']);
                
                // Upgrade otomatis: password seed plaintext -> langsung di-hash
                if (!$cocok && $user['password'] === $password) {
                    $cocok = true;
                    $updateStmt = db()->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $updateStmt->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
                }

                if ($cocok) {
                    // Regenerasi ID sesi untuk cegah session fixation
                    session_regenerate_id(true);
                    $_SESSION['admin_id']   = (int)$user['id'];
                    $_SESSION['admin_nama'] = $user['nama'] ?? 'Admin';
                    
                    header('Location: dashboard.php');
                    exit;
                }
            }
            $error = 'Username atau password salah.';
        } catch (Exception $e) {
            $error = 'Terjadi kesalahan pada database: ' . $e->getMessage();
        }
    } else {
        $error = 'Username dan password wajib diisi.';
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login Admin — Bengkel Maju Jaya</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-dark d-flex align-items-center" style="min-height:100vh">
  <div class="container" style="max-width:420px">
    <div class="card shadow-lg border-0">
      <div class="card-body p-4">
        <div class="text-center mb-4">
          <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-warning p-3 mb-2" style="width:64px;height:64px;">
            <i class="bi bi-tools fs-3 text-dark"></i>
          </div>
          <h4 class="fw-bold mb-0 mt-2">Panel Admin</h4>
          <small class="text-secondary">Bengkel Maju Jaya</small>
        </div>

        <?php if (!empty($error)): ?>
          <div class="alert alert-danger py-2"><i class="bi bi-x-circle me-2"></i><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="post">
          <div class="mb-3">
            <label class="form-label">Username</label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-person"></i></span>
              <input type="text" name="username" class="form-control" required autofocus>
            </div>
          </div>
          <div class="mb-4">
            <label class="form-label">Password</label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-lock"></i></span>
              <input type="password" name="password" class="form-control" required>
            </div>
          </div>
          <button type="submit" class="btn btn-warning w-100 fw-semibold py-2">Masuk</button>
        </form>
      </div>
    </div>
    <p class="text-center text-white-50 small mt-3">
      <a href="../client/index.php" class="text-warning text-decoration-none">&larr; Kembali ke halaman pelanggan</a>
    </p>
  </div>
</body>
</html>