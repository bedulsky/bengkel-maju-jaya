
<?php
require_once __DIR__ . '/../includes/functions.php';

if (!empty($_SESSION['pelanggan_id'])) {
    header('Location: index.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$mode = ($_POST['mode'] ?? $_GET['mode'] ?? '') === 'daftar' ? 'daftar' : 'login';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        $error = 'Sesi formulir sudah kedaluwarsa. Muat ulang halaman dan coba lagi.';
    } else {
        $identifier = trim($_POST['identifier'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($mode === 'daftar') {
            $nama = trim($_POST['nama'] ?? '');
          $username = trim($_POST['username'] ?? '');
          $email = strtolower(trim($_POST['email'] ?? ''));
          $noHp = trim($_POST['no_hp'] ?? '');
            $konfirmasi = $_POST['konfirmasi_password'] ?? '';

            if (mb_strlen($nama) < 3 || mb_strlen($nama) > 100) {
                $error = 'Nama wajib diisi antara 3 sampai 100 karakter.';
          } elseif (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $username)) {
            $error = 'Username harus 3 sampai 50 karakter (huruf, angka, titik, garis bawah, atau tanda hubung).';
          } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
            $error = 'Alamat email tidak valid.';
          } elseif (!preg_match('/^[0-9+\-\s]{9,16}$/', $noHp)) {
            $error = 'Nomor HP tidak valid.';
            } elseif (strlen($password) < 8) {
                $error = 'Password minimal 8 karakter.';
            } elseif ($password !== $konfirmasi) {
                $error = 'Konfirmasi password tidak sama.';
            } else {
                try {
                    $pdo = db();
                    $stmt = $pdo->prepare('SELECT id, role, password FROM users WHERE no_hp = ? LIMIT 1');
                    $stmt->execute([$noHp]);
                    $user = $stmt->fetch();

                    if ($user && $user['role'] !== 'pelanggan') {
                        $error = 'Nomor HP sudah digunakan oleh akun non-pelanggan.';
                    } elseif ($user && !empty($user['password'])) {
                        $error = 'Akun dengan nomor HP tersebut sudah terdaftar. Silakan login.';
                    } else {
                      $excludeId = $user ? (int)$user['id'] : 0;
                      $stmt = $pdo->prepare('SELECT id FROM users WHERE (username = ? OR email = ?) AND id <> ? LIMIT 1');
                      $stmt->execute([$username, $email, $excludeId]);
                      if ($stmt->fetch()) {
                        $error = 'Username atau email sudah digunakan.';
                        } else {
                        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                        if ($user) {
                          $pdo->prepare('UPDATE users SET nama = ?, username = ?, email = ?, password = ? WHERE id = ?')
                            ->execute([$nama, $username, $email, $passwordHash, (int)$user['id']]);
                          $userId = (int)$user['id'];
                        } else {
                          $pdo->prepare("INSERT INTO users (nama, username, email, no_hp, password, role) VALUES (?, ?, ?, ?, ?, 'pelanggan')")
                            ->execute([$nama, $username, $email, $noHp, $passwordHash]);
                          $userId = (int)$pdo->lastInsertId();
                        }

                        session_regenerate_id(true);
                        $_SESSION['pelanggan_id'] = $userId;
                        $_SESSION['pelanggan_nama'] = $nama;
                        header('Location: index.php');
                        exit;
                      }
                    }
                } catch (PDOException $exception) {
                    $error = 'Pendaftaran gagal. Periksa koneksi database dan coba lagi.';
                }
            }
        } elseif ($identifier === '' || $password === '') {
          $error = 'Username, email, atau nomor HP dan password wajib diisi.';
        } else {
            try {
            $stmt = db()->prepare("SELECT id, nama, password FROM users WHERE (username = ? OR email = ? OR no_hp = ?) AND role = 'pelanggan' LIMIT 1");
            $stmt->execute([$identifier, strtolower($identifier), $identifier]);
                $user = $stmt->fetch();

                if ($user && !empty($user['password']) && password_verify($password, $user['password'])) {
                    session_regenerate_id(true);
                    $_SESSION['pelanggan_id'] = (int)$user['id'];
                    $_SESSION['pelanggan_nama'] = $user['nama'];
                    header('Location: index.php');
                    exit;
                }
                $error = 'Username, email, atau nomor HP atau password salah. Jika belum punya akun, buat akun terlebih dahulu.';
            } catch (PDOException $exception) {
                $error = 'Login gagal. Periksa koneksi database dan coba lagi.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $mode === 'daftar' ? 'Buat Akun' : 'Login Pelanggan' ?> — Bengkel Maju Jaya</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center py-5" style="min-height:100vh">
  <main class="container" style="max-width:480px">
    <div class="text-center mb-4">
      <a href="index.php" class="text-decoration-none text-dark fw-bold fs-4"><i class="bi bi-tools text-warning"></i> Bengkel<span class="text-warning">Maju</span></a>
      <p class="text-secondary mb-0 mt-2"><?= $mode === 'daftar' ? 'Buat akun pelanggan' : 'Masuk ke akun pelanggan' ?></p>
    </div>
    <section class="card border-0 shadow-sm">
      <div class="card-body p-4 p-md-5">
        <?php if ($error !== ''): ?>
          <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="login.php">
          <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
          <input type="hidden" name="mode" value="<?= e($mode) ?>">
          <?php if ($mode === 'daftar'): ?>
            <div class="mb-3">
              <label for="nama" class="form-label">Nama lengkap</label>
              <input type="text" id="nama" name="nama" class="form-control" maxlength="100" value="<?= e($_POST['nama'] ?? '') ?>" autocomplete="name" required>
            </div>
            <div class="mb-3">
              <label for="username" class="form-label">Username</label>
              <input type="text" id="username" name="username" class="form-control" maxlength="50" value="<?= e($_POST['username'] ?? '') ?>" autocomplete="username" required>
            </div>
            <div class="mb-3">
              <label for="email" class="form-label">Email</label>
              <input type="email" id="email" name="email" class="form-control" maxlength="100" value="<?= e($_POST['email'] ?? '') ?>" autocomplete="email" required>
            </div>
          <?php endif; ?>
          <div class="mb-3">
            <label for="<?= $mode === 'daftar' ? 'no_hp' : 'identifier' ?>" class="form-label"><?= $mode === 'daftar' ? 'Nomor HP' : 'Username, email, atau nomor HP' ?></label>
            <input type="<?= $mode === 'daftar' ? 'tel' : 'text' ?>" id="<?= $mode === 'daftar' ? 'no_hp' : 'identifier' ?>" name="<?= $mode === 'daftar' ? 'no_hp' : 'identifier' ?>" class="form-control" value="<?= e($_POST[$mode === 'daftar' ? 'no_hp' : 'identifier'] ?? '') ?>" autocomplete="<?= $mode === 'daftar' ? 'tel' : 'username' ?>" required>
          </div>
          <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input type="password" id="password" name="password" class="form-control" minlength="8" autocomplete="<?= $mode === 'daftar' ? 'new-password' : 'current-password' ?>" required>
          </div>
          <?php if ($mode === 'daftar'): ?>
            <div class="mb-4">
              <label for="konfirmasi_password" class="form-label">Konfirmasi password</label>
              <input type="password" id="konfirmasi_password" name="konfirmasi_password" class="form-control" minlength="8" autocomplete="new-password" required>
            </div>
          <?php else: ?>
            <div class="mb-4"></div>
          <?php endif; ?>
          <button type="submit" class="btn btn-warning w-100 fw-semibold py-2">
            <?= $mode === 'daftar' ? 'Buat Akun' : 'Masuk' ?>
          </button>
        </form>

        <p class="text-center text-secondary small mt-4 mb-0">
          <?= $mode === 'daftar' ? 'Sudah punya akun?' : 'Belum punya akun?' ?>
          <a href="login.php?mode=<?= $mode === 'daftar' ? 'login' : 'daftar' ?>" class="link-dark fw-semibold">
            <?= $mode === 'daftar' ? 'Masuk' : 'Buat akun' ?>
          </a>
        </p>
      </div>
    </section>
   </main>
</body>
</html>