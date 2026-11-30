<?php
require_once __DIR__ . "/config/database.php";

$pdo = Database::getInstance()->getConnection();
$layananList = [];
$sparepartList = [];

// Mendukung koneksi PDO ($pdo) maupun MySQLi ($conn)
if (isset($pdo) && $pdo instanceof PDO) {
    $stmtLayanan = $pdo->query("SELECT kode, nama, deskripsi, harga FROM layanan ORDER BY id ASC");
    if ($stmtLayanan) $layananList = $stmtLayanan->fetchAll(PDO::FETCH_ASSOC);

    $stmtSparepart = $pdo->query("SELECT kode, nama, kategori, harga, stok, satuan FROM sparepart ORDER BY nama ASC");
    if ($stmtSparepart) $sparepartList = $stmtSparepart->fetchAll(PDO::FETCH_ASSOC);
} elseif (isset($conn) && $conn instanceof mysqli) {
    $resLayanan = $conn->query("SELECT kode, nama, deskripsi, harga FROM layanan ORDER BY id ASC");
    if ($resLayanan) {
        while ($row = $resLayanan->fetch_assoc()) $layananList[] = $row;
    }

    $resSparepart = $conn->query("SELECT kode, nama, kategori, harga, stok, satuan FROM sparepart ORDER BY nama ASC");
    if ($resSparepart) {
        while ($row = $resSparepart->fetch_assoc()) $sparepartList[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bengkel Maju Jaya — Servis & Sparepart Kendaraan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #0b0f19;
            --surface: #111827;
            --surface-2: #1e293b;
            --border: rgba(255, 255, 255, 0.08);
            --text: #f8fafc;
            --muted: #94a3b8;
            --accent: #facc15;
            --accent-hover: #eab308;
            --success: #22c55e;
            --danger: #ef4444;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            background-color: var(--bg);
            color: var(--text);
            line-height: 1.6;
        }
        .container { max-width: 1140px; margin: 0 auto; padding: 0 1.5rem; }

        /* Navbar */
        header {
            position: sticky; top: 0; z-index: 50;
            background: rgba(11, 15, 25, 0.85);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border);
        }
        .nav-inner {
            display: flex; align-items: center; justify-content: space-between;
            height: 72px;
        }
        .brand {
            font-weight: 800; font-size: 1.25rem; letter-spacing: -0.02em;
            display: flex; align-items: center; gap: .6rem; color: var(--text); text-decoration: none;
        }
        .brand-badge {
            background: var(--accent); color: #0f172a;
            padding: 4px 8px; border-radius: 6px; font-size: .75rem; font-weight: 800;
        }
        nav { display: flex; gap: 1.75rem; }
        nav a {
            color: var(--muted); text-decoration: none; font-size: .925rem; font-weight: 500;
            transition: color .2s;
        }
        nav a:hover { color: var(--accent); }

        /* Hero */
        .hero {
            padding: 5.5rem 0 4.5rem;
            background: radial-gradient(circle at top right, rgba(250, 204, 21, 0.12), transparent 45%);
            border-bottom: 1px solid var(--border);
        }
        .hero-tag {
            display: inline-block; padding: 6px 14px; border-radius: 999px;
            background: rgba(250, 204, 21, 0.12); color: var(--accent);
            font-size: .8rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase;
            margin-bottom: 1.25rem;
        }
        .hero h1 {
            font-size: clamp(2.25rem, 5vw, 3.5rem);
            font-weight: 800; line-height: 1.15; letter-spacing: -0.03em;
            max-width: 720px; margin-bottom: 1.25rem;
        }
        .hero h1 span { color: var(--accent); }
        .hero p {
            color: var(--muted); font-size: 1.1rem; max-width: 600px; margin-bottom: 2rem;
        }
        .hero-actions { display: flex; flex-wrap: wrap; gap: 1rem; }
        .btn-primary {
            background: var(--accent); color: #0f172a; font-weight: 700;
            padding: .875rem 1.75rem; border-radius: 10px; text-decoration: none;
            transition: background .2s, transform .15s;
        }
        .btn-primary:hover { background: var(--accent-hover); transform: translateY(-1px); }
        .btn-secondary {
            background: var(--surface-2); color: var(--text); font-weight: 600;
            padding: .875rem 1.75rem; border-radius: 10px; text-decoration: none;
            border: 1px solid var(--border); transition: border-color .2s;
        }
        .btn-secondary:hover { border-color: var(--accent); }

        /* Sections */
        section { padding: 4.5rem 0; }
        .section-head {
            display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end;
            gap: 1rem; margin-bottom: 2.5rem;
        }
        .section-head h2 { font-size: 1.85rem; font-weight: 800; letter-spacing: -0.02em; }
        .section-head p { color: var(--muted); max-width: 520px; }

        /* Grid Cards */
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
        }
        .card {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: 14px; padding: 1.75rem;
            display: flex; flex-direction: column; justify-content: space-between;
            transition: border-color .2s, transform .2s;
        }
        .card:hover { border-color: rgba(250, 204, 21, 0.4); transform: translateY(-2px); }
        .card-code {
            font-size: .75rem; font-weight: 700; color: var(--muted);
            text-transform: uppercase; letter-spacing: .05em; margin-bottom: .5rem;
        }
        .card h3 { font-size: 1.15rem; font-weight: 700; margin-bottom: .5rem; }
        .card p { color: var(--muted); font-size: .925rem; margin-bottom: 1.5rem; }
        .price { font-size: 1.25rem; font-weight: 800; color: var(--accent); }

        /* Table Sparepart */
        .search-box {
            width: 100%; max-width: 320px; padding: .7rem 1rem;
            border-radius: 10px; border: 1px solid var(--border);
            background: var(--surface); color: var(--text); font-family: inherit;
        }
        .search-box:focus { outline: none; border-color: var(--accent); }
        .table-wrap {
            overflow-x: auto; background: var(--surface);
            border: 1px solid var(--border); border-radius: 14px;
        }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th, td { padding: 1rem 1.25rem; border-bottom: 1px solid var(--border); }
        th {
            background: rgba(255, 255, 255, 0.02); color: var(--muted);
            font-size: .8rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em;
        }
        tr:last-child td { border-bottom: none; }
        .badge-stock {
            display: inline-block; padding: 4px 10px; border-radius: 999px;
            font-size: .78rem; font-weight: 700;
        }
        .in-stock { background: rgba(34, 197, 94, 0.15); color: var(--success); }
        .out-stock { background: rgba(239, 68, 68, 0.15); color: var(--danger); }

        /* Info Banner */
        .info-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.5rem; background: var(--surface); border: 1px solid var(--border);
            border-radius: 16px; padding: 2rem;
        }
        .info-item h4 { color: var(--accent); font-size: .85rem; text-transform: uppercase; margin-bottom: .35rem; }
        .info-item p { color: var(--text); font-weight: 600; }

        /* Footer */
        footer {
            border-top: 1px solid var(--border); padding: 2.5rem 0;
            color: var(--muted); font-size: .875rem;
        }
        .footer-inner {
            display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem;
        }
        .staff-link { color: #475569; text-decoration: none; font-size: .8rem; }
        .staff-link:hover { color: var(--muted); }
    </style>
</head>
<body>

<header>
    <div class="container nav-inner">
        <a href="#" class="brand">
            <span class="brand-badge">BMJ</span>
            Bengkel Maju Jaya
        </a>
        <nav>
            <a href="#layanan">Layanan Servis</a>
            <a href="#sparepart">Katalog Sparepart</a>
            <a href="#lokasi">Jam & Lokasi</a>
        </nav>
    </div>
</header>

<section class="hero">
    <div class="container">
        <span class="hero-tag">Perawatan & Perbaikan Profesional</span>
        <h1>Performa Kendaraan Prima dengan <span>Mekanik Berpengalaman</span></h1>
        <p>Melayani servis berkala, tune-up mesin, hingga penggantian suku cadang asli dengan estimasi biaya transparan tanpa antre lama.</p>
        <div class="hero-actions">
            <a href="#layanan" class="btn-primary">Lihat Daftar Layanan</a>
            <a href="#sparepart" class="btn-secondary">Cek Stok Sparepart</a>
        </div>
    </div>
</section>

<section id="layanan">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>Layanan Servis Kami</h2>
                <p>Pilihan perawatan rutin dan perbaikan berat dengan standar pengerjaan bengkel resmi.</p>
            </div>
        </div>

        <div class="grid">
            <?php if (!empty($layananList)): ?>
                <?php foreach ($layananList as $item): ?>
                    <div class="card">
                        <div>
                            <div class="card-code"><?= htmlspecialchars($item['kode']) ?></div>
                            <h3><?= htmlspecialchars($item['nama']) ?></h3>
                            <p><?= htmlspecialchars($item['deskripsi'] ?: 'Pengecekan menyeluruh dan penyetelan standar pabrikan oleh teknisi ahli.') ?></p>
                        </div>
                        <div class="price">Rp <?= number_format((float)$item['harga'], 0, ',', '.') ?></div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="card">
                    <div>
                        <div class="card-code">INFO</div>
                        <h3>Belum Ada Data Layanan</h3>
                        <p>Data layanan servis akan otomatis tampil di sini setelah ditambahkan melalui panel pengelolaan bengkel.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<section id="sparepart" style="border-top: 1px solid var(--border);">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>Katalog & Ketersediaan Sparepart</h2>
                <p>Pantau ketersediaan suku cadang asli sebelum berkunjung ke bengkel.</p>
            </div>
            <input type="text" id="searchSparepart" class="search-box" placeholder="Cari nama atau kategori sparepart...">
        </div>

        <div class="table-wrap">
            <table id="sparepartTable">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Sparepart</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Ketersediaan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($sparepartList)): ?>
                        <?php foreach ($sparepartList as $sp): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($sp['kode']) ?></strong></td>
                                <td><?= htmlspecialchars($sp['nama']) ?></td>
                                <td><?= htmlspecialchars($sp['kategori'] ?: '-') ?></td>
                                <td>Rp <?= number_format((float)$sp['harga'], 0, ',', '.') ?></td>
                                <td>
                                    <?php if ((int)$sp['stok'] > 0): ?>
                                        <span class="badge-stock in-stock">Tersedia (<?= (int)$sp['stok'] ?> <?= htmlspecialchars($sp['satuan'] ?: 'pcs') ?>)</span>
                                    <?php else: ?>
                                        <span class="badge-stock out-stock">Stok Habis</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align:center; color: var(--muted); padding: 2rem;">Belum ada data sparepart tersedia.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<section id="lokasi" style="border-top: 1px solid var(--border);">
    <div class="container">
        <div class="info-grid">
            <div class="info-item">
                <h4>Jam Operasional</h4>
                <p>Senin – Sabtu: 08.00 – 17.00 WIB</p>
            </div>
            <div class="info-item">
                <h4>Lokasi Bengkel</h4>
                <p>Jl. Raya Margonda No. 88, Depok</p>
            </div>
            <div class="info-item">
                <h4>Layanan Konsultasi</h4>
                <p>0812-3456-7890 (WhatsApp / Telepon)</p>
            </div>
        </div>
    </div>
</section>

<footer>
    <div class="container footer-inner">
        <span>&copy; <?= date('Y') ?> Bengkel Maju Jaya. Seluruh hak cipta dilindungi.</span>
        <a href="/admin/" class="staff-link">Portal Staf</a>
    </div>
</footer>

<script>
document.getElementById('searchSparepart').addEventListener('input', function () {
    const keyword = this.value.toLowerCase();
    const rows = document.querySelectorAll('#sparepartTable tbody tr');
    rows.forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(keyword) ? '' : 'none';
    });
});
</script>

</body>
</html>
