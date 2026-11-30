<?php
/**
 * includes/functions.php
 * Fungsi bantu global yang dipakai seluruh aplikasi.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';
\Dotenv\Dotenv::createImmutable(dirname(__DIR__))->safeLoad();

/** Ambil koneksi PDO aktif */
function db(): PDO
{
    return Database::getInstance()->getConnection();
}

/** Escape output untuk mencegah XSS */
function e(?string $str): string
{
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

/** Format angka menjadi Rupiah: 150000 -> Rp 150.000 */
function formatRupiah($angka): string
{
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

/** Format tanggal Indonesia: 2025-08-17 -> 17 Agustus 2025 */
function formatTanggalIndo(?string $tanggal): string
{
    $bulan = [1=>'Januari','Februari','Maret','April','Mei','Juni',
              'Juli','Agustus','September','Oktober','November','Desember'];
    $ts = strtotime((string)$tanggal);
    if (!$ts) return '-';
    return date('j', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

/** Kirim email melalui SMTP terautentikasi. */
function kirimEmailSMTP(string $tujuan, string $subjek, string $pesan, bool $salinKeBengkel = false, ?string &$error = null): bool
{
    $alamatBengkel = 'haickalrps@gmail.com';
    $pengaturan = [
        'host' => $_ENV['SMTP_HOST'] ?? '',
        'username' => $_ENV['SMTP_USERNAME'] ?? '',
        'password' => $_ENV['SMTP_PASSWORD'] ?? '',
        'from' => $_ENV['SMTP_FROM_EMAIL'] ?? $alamatBengkel,
        'from_name' => $_ENV['SMTP_FROM_NAME'] ?? 'Bengkel Maju Jaya',
        'port' => (int)($_ENV['SMTP_PORT'] ?? 587),
    ];
    if (!filter_var($tujuan, FILTER_VALIDATE_EMAIL)) {
        $error = 'Alamat email tujuan tidak valid.';
        return false;
    }
    if ($pengaturan['host'] === '' || $pengaturan['username'] === '' || $pengaturan['password'] === '') {
        $error = 'SMTP belum dikonfigurasi. Isi SMTP_HOST, SMTP_USERNAME, dan SMTP_PASSWORD di file .env.';
        return false;
    }

    try {
        $mailer = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mailer->isSMTP();
        $mailer->Host = $pengaturan['host'];
        $mailer->SMTPAuth = true;
        $mailer->Username = $pengaturan['username'];
        $mailer->Password = $pengaturan['password'];
        $mailer->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mailer->Port = $pengaturan['port'];
        $mailer->Timeout = 15;
        $mailer->CharSet = 'UTF-8';
        $mailer->setFrom($pengaturan['from'], $pengaturan['from_name']);
        $mailer->addAddress($tujuan);
        if ($salinKeBengkel && strcasecmp($tujuan, $alamatBengkel) !== 0) {
            $mailer->addCC($alamatBengkel);
        }
        $mailer->Subject = $subjek;
        $mailer->Body = $pesan;
        $mailer->send();
        return true;
    } catch (Throwable $exception) {
        $error = isset($mailer) ? ($mailer->ErrorInfo ?: $exception->getMessage()) : $exception->getMessage();
        return false;
    }
}

/** Kirim ringkasan invoice pelanggan dan salinan ke alamat bengkel. */
function kirimEmailInvoice(string $email, string $nama, string $kode, string $jenis, float $total): bool
{
    $alamatTujuan = filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : 'haickalrps@gmail.com';
    $subjek = 'Invoice ' . $jenis . ' ' . $kode . ' - Bengkel Maju Jaya';
    $pesan = "Halo {$nama},\n\n"
        . "Invoice {$jenis} Anda telah tersedia.\n"
        . "Kode transaksi: {$kode}\n"
        . 'Total: ' . formatRupiah($total) . "\n\n"
        . "Cetak atau lihat invoice melalui menu Cek Status di website Bengkel Maju Jaya menggunakan kode transaksi tersebut.\n\n"
        . "Terima kasih telah menggunakan layanan Bengkel Maju Jaya.";

    return kirimEmailSMTP($alamatTujuan, $subjek, $pesan, true);
}

/**
 * Generate kode transaksi unik, contoh: SRV-A1B2C3D4
 * Nama tabel di-whitelist internal (bukan input user) sehingga aman.
 */
function generateKodeTransaksi(string $prefix, string $tabel): string
{
    $pdo  = db();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$tabel} WHERE kode_transaksi = ?");
    do {
        $random = strtoupper(substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 8));
        $kode   = $prefix . '-' . $random;
        $stmt->execute([$kode]);
    } while ($stmt->fetchColumn() > 0); // ulangi jika kode sudah dipakai
    return $kode;
}

/* ================== FLASH MESSAGE (notifikasi sekali tampil) ================== */

function setFlash(string $tipe, string $pesan): void
{
    $_SESSION['flash'] = compact('tipe', 'pesan');
}

function getFlash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function renderFlash(): void
{
    if ($f = getFlash()) {
        echo '<div class="alert alert-' . e($f['tipe']) . ' alert-dismissible fade show" role="alert">'
           . e($f['pesan'])
           . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>';
    }
}

/* ================== BADGE STATUS ================== */

/** Badge Bootstrap untuk status transaksi servis */
function badgeStatusServis(string $status): string
{
    $map = [
        'booking' => ['warning',  'Menunggu Jadwal'],
        'proses'  => ['info',     'Sedang Dikerjakan'],
        'selesai' => ['success',  'Selesai'],
        'batal'   => ['secondary','Dibatalkan'],
    ];
    [$warna, $label] = $map[$status] ?? ['secondary', ucfirst($status)];
    return '<span class="badge bg-' . $warna . '">' . e($label) . '</span>';
}

/** Badge Bootstrap untuk status pembelian sparepart */
function badgeStatusPembelian(string $status): string
{
    $map = [
        'menunggu' => ['warning','Menunggu Konfirmasi'],
        'diproses' => ['info',   'Sedang Diproses'],
        'dikirim'  => ['primary','Sedang Dikirim'],
        'selesai'  => ['success','Selesai'],
        'batal'    => ['danger', 'Dibatalkan'],
    ];
    [$warna, $label] = $map[$status] ?? ['secondary', ucfirst($status)];
    return '<span class="badge bg-' . $warna . '">' . e($label) . '</span>';
}

/* ================== KERANJANG BELANJA (guest) ================== */

/** ID unik keranjang per sesi browser (tanpa perlu login) */
function keranjangSessionId(): string
{
    if (empty($_SESSION['keranjang_id'])) {
        $_SESSION['keranjang_id'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['keranjang_id'];
}

/** Total qty item di keranjang (untuk badge navbar) */
function hitungItemKeranjang(): int
{
    $stmt = db()->prepare("SELECT COALESCE(SUM(qty), 0) FROM keranjang_sparepart WHERE session_id = ?");
    $stmt->execute([keranjangSessionId()]);
    return (int)$stmt->fetchColumn();
}

/* ================== LOGIKA SERVIS ================== */

/**
 * Hitung ulang total_biaya transaksi servis:
 * total = SUM(subtotal rincian sparepart) + SUM(subtotal rincian layanan)
 */
function hitungUlangTotalServis(int $transaksiId): void
{
    db()->prepare(
        "UPDATE transaksi_servis ts
         SET ts.total_biaya = (
             (SELECT COALESCE(SUM(subtotal),0) FROM detail_servis_sparepart WHERE transaksi_servis_id = ts.id)
           + (SELECT COALESCE(SUM(subtotal),0) FROM detail_servis_layanan  WHERE transaksi_servis_id = ts.id)
         )
         WHERE ts.id = ?"
    )->execute([$transaksiId]);
}