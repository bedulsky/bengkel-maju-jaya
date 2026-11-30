<?php
require_once __DIR__ . "/config/database.php";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bengkel Maju Jaya</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 0; background: #f8fafc; color: #0f172a; display: flex; min-height: 100vh; align-items: center; justify-content: center; }
        .card { background: #fff; padding: 2.5rem; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,.08); max-width: 480px; text-align: center; }
        h1 { margin: 0 0 .5rem; }
        p { color: #475569; margin-bottom: 1.5rem; }
        .btn { display: inline-block; background: #facc15; color: #0f172a; font-weight: 600; padding: .75rem 1.5rem; border-radius: 8px; text-decoration: none; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Bengkel Maju Jaya</h1>
        <p>Layanan servis kendaraan dan penjualan sparepart terpercaya.</p>
        <a href="/admin/login.php" class="btn">Masuk Dashboard</a>
    </div>
</body>
</html>
