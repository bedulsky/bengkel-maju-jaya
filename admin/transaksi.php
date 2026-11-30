<?php
/**
 * admin/transaksi.php — Pengelolaan transaksi servis:
 * - Daftar antrean + filter status + aksi cepat
 * - Detail: set mekanik, ubah status (booking→proses→selesai),
 *   tambah/hapus rincian sparepart & jasa layanan (stok terkelola otomatis)
 */
 $pageTitle = 'Transaksi Servis';
require_once __DIR__ . '/includes/header.php';

 $pdo  = db();
 $view = ($_GET['view'] ?? 'list') === 'detail' ? 'detail' : 'list';
 $id   = (int)($_GET['id'] ?? 0);

/* ============================================================
 * HANDLER AKSI POST (dipakai oleh form list maupun detail)
 * ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi   = $_POST['aksi'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);
    $back   = ($_POST['back'] ?? 'list') === 'detail' ? 'detail' : 'list';

    try {
        switch ($aksi) {

        /* ---------- SET MEKANIK ---------- */
        case 'set_mekanik':
            $mekanikId = (int)($_POST['mekanik_id'] ?? 0);
            if ($mekanikId > 0) {
                // Pastikan user yang dipilih benar-benar ber-role mekanik
                $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'mekanik'");
                $stmt->execute([$mekanikId]);
                if (!$stmt->fetchColumn()) throw new Exception('Mekanik tidak valid.');
            } else {
                $mekanikId = null; // 0 = lepas penugasan
            }
            $pdo->prepare("UPDATE transaksi_servis SET mekanik_id = ? WHERE id = ?")
                ->execute([$mekanikId, $id]);
            setFlash('success', 'Penugasan mekanik berhasil diperbarui.');
            break;

        /* ---------- UBAH STATUS ---------- */
        case 'ubah_status':
            $statusBaru = $_POST['status_baru'] ?? '';
            $stmt = $pdo->prepare("SELECT status FROM transaksi_servis WHERE id = ?");
            $stmt->execute([$id]);
            $statusSaatIni = $stmt->fetchColumn();
            if ($statusSaatIni === false) throw new Exception('Transaksi tidak ditemukan.');

            // Transisi status yang diizinkan: booking→proses→selesai (atau →batal)
            $transisi = ['booking' => ['proses','batal'],
                         'proses'  => ['selesai','batal'],
                         'selesai' => [],
                         'batal'   => []];
            if (!in_array($statusBaru, $transisi[$statusSaatIni] ?? [], true)) {
                throw new Exception("Perubahan status '{$statusSaatIni}' → '{$statusBaru}' tidak diizinkan.");
            }

            $pdo->beginTransaction();
            if ($statusBaru === 'batal') {
                // Batalkan transaksi → kembalikan seluruh stok sparepart yang terpakai
                $pdo->prepare(
                    "UPDATE sparepart sp
                     JOIN detail_servis_sparepart d ON d.sparepart_id = sp.id
                     SET sp.stok = sp.stok + d.qty
                     WHERE d.transaksi_servis_id = ?"
                )->execute([$id]);
            }
            $pdo->prepare("UPDATE transaksi_servis SET status = ? WHERE id = ?")
                ->execute([$statusBaru, $id]);
            if ($statusBaru === 'selesai') {
                hitungUlangTotalServis($id); // finalisasi total saat selesai
            }
            $pdo->commit();
            if ($statusBaru === 'selesai') {
              $stmt = $pdo->prepare(
                "SELECT u.email, u.nama, ts.kode_transaksi, ts.total_biaya
                 FROM transaksi_servis ts JOIN users u ON u.id = ts.user_id WHERE ts.id = ?"
              );
              $stmt->execute([$id]);
              $invoice = $stmt->fetch();
              $terkirim = $invoice && kirimEmailInvoice(
                (string)$invoice['email'], $invoice['nama'], $invoice['kode_transaksi'], 'Servis', (float)$invoice['total_biaya']
              );
              setFlash($terkirim ? 'success' : 'warning', $terkirim
                ? 'Status selesai dan invoice telah dikirim ke email pelanggan serta haickalrps@gmail.com.'
                : 'Status transaksi selesai. Email invoice belum terkirim; pelanggan tetap dapat mencetak invoice dari Cek Status.');
            } else {
              setFlash('success', "Status transaksi diperbarui menjadi '{$statusBaru}'.");
            }
            break;

        /* ---------- TAMBAH RINCIAN SPAREPART ---------- */
        case 'tambah_sparepart':
            $sparepartId = (int)($_POST['sparepart_id'] ?? 0);
            $qty         = max(1, (int)($_POST['qty'] ?? 1));
            $pdo->beginTransaction();
            // Kunci baris sparepart agar stok tidak berubah di tengah proses
            $stmt = $pdo->prepare("SELECT nama, harga, stok FROM sparepart WHERE id = ? FOR UPDATE");
            $stmt->execute([$sparepartId]);
            $sp = $stmt->fetch();
            if (!$sp) throw new Exception('Sparepart tidak ditemukan.');
            if ((int)$sp['stok'] < $qty) {
                throw new Exception("Stok '{$sp['nama']}' tidak mencukupi (sisa {$sp['stok']}).");
            }
            // Kurangi stok secara atomik (WHERE stok >= qty)
            $stmt = $pdo->prepare("UPDATE sparepart SET stok = stok - ? WHERE id = ? AND stok >= ?");
            $stmt->execute([$qty, $sparepartId, $qty]);
            if ($stmt->rowCount() === 0) throw new Exception('Stok berubah, silakan ulangi.');
            // Simpan rincian dengan harga snapshot
            $pdo->prepare(
                "INSERT INTO detail_servis_sparepart
                 (transaksi_servis_id, sparepart_id, qty, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?)"
            )->execute([$id, $sparepartId, $qty, $sp['harga'], $qty * (float)$sp['harga']]);
            hitungUlangTotalServis($id);
            $pdo->commit();
            setFlash('success', "Sparepart '{$sp['nama']}' ditambahkan ke rincian servis.");
            break;

        /* ---------- TAMBAH RINCIAN LAYANAN ---------- */
        case 'tambah_layanan':
            $layananId = (int)($_POST['layanan_id'] ?? 0);
            $qty       = max(1, (int)($_POST['qty'] ?? 1));
            $stmt = $pdo->prepare("SELECT nama, harga FROM layanan WHERE id = ?");
            $stmt->execute([$layananId]);
            $ly = $stmt->fetch();
            if (!$ly) throw new Exception('Layanan tidak ditemukan.');
            $pdo->prepare(
                "INSERT INTO detail_servis_layanan
                 (transaksi_servis_id, layanan_id, qty, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?)"
            )->execute([$id, $layananId, $qty, $ly['harga'], $qty * (float)$ly['harga']]);
            hitungUlangTotalServis($id);
            setFlash('success', "Jasa layanan '{$ly['nama']}' ditambahkan ke rincian servis.");
            break;

        /* ---------- HAPUS ITEM RINCIAN ---------- */
        case 'hapus_item':
            $tipe     = $_POST['tipe'] ?? '';            // 'sparepart' | 'layanan'
            $detailId = (int)($_POST['detail_id'] ?? 0);
            if (!in_array($tipe, ['sparepart', 'layanan'], true)) {
                throw new Exception('Tipe rincian tidak valid.');
            }
            $pdo->beginTransaction();
            if ($tipe === 'sparepart') {
                // Sebelum dihapus, kembalikan dulu stoknya
                $stmt = $pdo->prepare(
                    "SELECT sparepart_id, qty FROM detail_servis_sparepart
                     WHERE id = ? AND transaksi_servis_id = ?");
                $stmt->execute([$detailId, $id]);
                if ($row = $stmt->fetch()) {
                    $pdo->prepare("UPDATE sparepart SET stok = stok + ? WHERE id = ?")
                        ->execute([(int)$row['qty'], (int)$row['sparepart_id']]);
                }
                $pdo->prepare("DELETE FROM detail_servis_sparepart WHERE id = ? AND transaksi_servis_id = ?")
                    ->execute([$detailId, $id]);
            } else {
                $pdo->prepare("DELETE FROM detail_servis_layanan WHERE id = ? AND transaksi_servis_id = ?")
                    ->execute([$detailId, $id]);
            }
            hitungUlangTotalServis($id);
            $pdo->commit();
            setFlash('success', 'Item rincian dihapus (stok sparepart dikembalikan bila ada).');
            break;
        }
    } catch (Exception $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack(); // batalkan sebagian perubahan
        setFlash('danger', $ex->getMessage());
    }

    // Redirect sesuai asal form (PRG: cegah double-submit saat refresh)
    $lokasi = ($back === 'detail')
        ? "transaksi.php?view=detail&id={$id}"
        : 'transaksi.php';
    header('Location: ' . $lokasi);
    exit;
}

/* ============================================================
 * VIEW: DAFTAR (LIST)
 * ============================================================ */
if ($view === 'list') {
    $filter = in_array($_GET['status'] ?? '', ['booking','proses','selesai','batal'], true)
              ? $_GET['status'] : '';

    $sql = "SELECT ts.*, u.nama AS pelanggan, u.no_hp, k.plat_nomor, k.merek, m.nama AS mekanik
            FROM transaksi_servis ts
            JOIN users u      ON u.id = ts.user_id
            JOIN kendaraan k  ON k.id = ts.kendaraan_id
            LEFT JOIN users m ON m.id = ts.mekanik_id";
    $params = [];
    if ($filter !== '') { $sql .= " WHERE ts.status = ?"; $params[] = $filter; }
    $sql .= " ORDER BY FIELD(ts.status,'booking','proses','selesai','batal'),
              ts.tanggal_booking ASC, ts.jam_booking ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $daftarTransaksi = $stmt->fetchAll();

    // Aksi cepat pada daftar: booking→proses, proses→selesai
    $aksiCepat = ['booking' => ['proses', 'Proseskan', 'outline-primary'],
                  'proses'  => ['selesai', 'Selesaikan', 'outline-success']];
    ?>

    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <span class="fw-semibold"><i class="bi bi-clipboard2-check text-primary me-2"></i>Daftar Transaksi Servis</span>
        <!-- Filter status -->
        <div class="btn-group btn-group-sm">
          <?php
          $tab = ['' => 'Semua', 'booking' => 'Booking', 'proses' => 'Proses', 'selesai' => 'Selesai', 'batal' => 'Batal'];
          foreach ($tab as $val => $label):
              $href = $val === '' ? 'transaksi.php' : 'transaksi.php?status=' . $val; ?>
            <a href="<?= $href ?>" class="btn <?= ($filter === $val) ? 'btn-dark' : 'btn-outline-dark' ?>"><?= $label ?></a>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th class="ps-3">Kode</th>
              <th>Jadwal</th>
              <th>Pelanggan</th>
              <th>Kendaraan</th>
              <th>Mekanik</th>
              <th>Status</th>
              <th class="text-end">Total</th>
              <th class="text-end pe-3">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$daftarTransaksi): ?>
              <tr><td colspan="8" class="text-center text-secondary py-4">Belum ada transaksi pada filter ini.</td></tr>
            <?php endif; ?>
            <?php foreach ($daftarTransaksi as $t): ?>
            <tr>
              <td class="ps-3 font-monospace small fw-semibold"><?= e($t['kode_transaksi']) ?></td>
              <td class="small">
                <?= formatTanggalIndo($t['tanggal_booking']) ?><br>
                <span class="text-secondary"><?= substr($t['jam_booking'], 0, 5) ?></span>
              </td>
              <td class="small">
                <?= e($t['pelanggan']) ?><br>
                <span class="text-secondary"><?= e($t['no_hp']) ?></span>
              </td>
              <td class="small">
                <?= e($t['merek']) ?><br>
                <span class="badge bg-dark"><?= e($t['plat_nomor']) ?></span>
              </td>
              <td class="small"><?= $t['mekanik'] ? e($t['mekanik']) : '<span class="text-secondary">-</span>' ?></td>
              <td><?= badgeStatusServis($t['status']) ?></td>
              <td class="text-end small fw-semibold"><?= formatRupiah($t['total_biaya']) ?></td>
              <td class="text-end pe-3">
                <a href="transaksi.php?view=detail&id=<?= (int)$t['id'] ?>" class="btn btn-sm btn-primary">
                  <i class="bi bi-pencil-square"></i> Detail
                </a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php
}

/* ============================================================
 * VIEW: DETAIL TRANSAKSI
 * ============================================================ */
if ($view === 'detail') {
    // Ambil data transaksi lengkap
    $stmt = $pdo->prepare(
        "SELECT ts.*, u.nama AS pelanggan, u.no_hp, u.alamat,
                k.plat_nomor, k.merek, k.tipe, m.nama AS mekanik
         FROM transaksi_servis ts
         JOIN users u      ON u.id = ts.user_id
         JOIN kendaraan k  ON k.id = ts.kendaraan_id
         LEFT JOIN users m ON m.id = ts.mekanik_id
         WHERE ts.id = ?"
    );
    $stmt->execute([$id]);
    $t = $stmt->fetch();

    if (!$t) {
        setFlash('danger', 'Transaksi tidak ditemukan.');
        header('Location: transaksi.php');
        exit;
    }

    // Data pendukung untuk form-form di halaman detail
    $daftarMekanik  = $pdo->query("SELECT id, nama FROM users WHERE role = 'mekanik' ORDER BY nama")->fetchAll();
    $pilihanSpare   = $pdo->query("SELECT id, nama, harga, stok FROM sparepart ORDER BY nama")->fetchAll();
    $pilihanLayanan = $pdo->query("SELECT id, nama, harga FROM layanan ORDER BY nama")->fetchAll();

    $itemsSpare = $pdo->prepare(
        "SELECT d.id, d.qty, d.harga_satuan, d.subtotal, sp.nama, sp.kode, sp.satuan
         FROM detail_servis_sparepart d
         JOIN sparepart sp ON sp.id = d.sparepart_id
         WHERE d.transaksi_servis_id = ? ORDER BY d.id");
    $itemsSpare->execute([$id]);
    $itemsSpare = $itemsSpare->fetchAll();

    $itemsLayan = $pdo->prepare(
        "SELECT d.id, d.qty, d.harga_satuan, d.subtotal, l.nama
         FROM detail_servis_layanan d
         JOIN layanan l ON l.id = d.layanan_id
         WHERE d.transaksi_servis_id = ? ORDER BY d.id");
    $itemsLayan->execute([$id]);
    $itemsLayan = $itemsLayan->fetchAll();

    // Transisi status yang diizinkan untuk form ubah status
    $transisi   = ['booking' => ['proses','batal'], 'proses' => ['selesai','batal'], 'selesai' => [], 'batal' => []];
    $opsiStatus = $transisi[$t['status']] ?? [];
    $label      = [
        'booking' => 'Booking',
        'proses'  => 'Selesaikan',
        'selesai' => 'Selesai',
        'batal'   => 'Batalkan Transaksi',
    ];
    ?>

    <div class="mb-3">
      <a href="transaksi.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Kembali ke Daftar</a>
    </div>

    <div class="row g-3 mb-3">
      <!-- ===== INFO TRANSAKSI ===== -->
      <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-header bg-white fw-semibold">
            <i class="bi bi-info-circle text-primary me-2"></i>Informasi Booking
          </div>
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <span class="font-monospace fs-5 fw-bold"><?= e($t['kode_transaksi']) ?></span>
              <?= badgeStatusServis($t['status']) ?>
            </div>
            <dl class="row mb-0 small">
              <dt class="col-4 text-secondary fw-normal">Pelanggan</dt><dd class="col-8 mb-2"><?= e($t['pelanggan']) ?> (<?= e($t['no_hp']) ?>)</dd>
              <dt class="col-4 text-secondary fw-normal">Kendaraan</dt><dd class="col-8 mb-2"><?= e($t['merek']) ?> — <span class="badge bg-dark"><?= e($t['plat_nomor']) ?></span></dd>
              <dt class="col-4 text-secondary fw-normal">Jadwal</dt><dd class="col-8 mb-2"><?= formatTanggalIndo($t['tanggal_booking']) ?>, <?= substr($t['jam_booking'], 0, 5) ?> WIB</dd>
              <dt class="col-4 text-secondary fw-normal">Keluhan</dt><dd class="col-8 mb-0"><?= nl2br(e($t['keluhan'])) ?></dd>
            </dl>
          </div>
        </div>
      </div>

      <!-- ===== PENGATURAN: MEKANIK, STATUS, TOTAL ===== -->
      <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-header bg-white fw-semibold">
            <i class="bi bi-sliders text-primary me-2"></i>Pengaturan Pengerjaan
          </div>
          <div class="card-body">
            <!-- Form penugasan mekanik -->
            <label class="form-label small text-secondary mb-1">MEKANIK PELAKSANA</label>
            <form method="post" class="row g-2 mb-4">
              <input type="hidden" name="aksi" value="set_mekanik">
              <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
              <input type="hidden" name="back" value="detail">
              <div class="col">
                <select name="mekanik_id" class="form-select">
                  <option value="0">— Belum ditugaskan —</option>
                  <?php foreach ($daftarMekanik as $m): ?>
                    <option value="<?= (int)$m['id'] ?>" <?= ((int)$t['mekanik_id'] === (int)$m['id']) ? 'selected' : '' ?>>
                      <?= e($m['nama']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-auto">
                <button class="btn btn-dark"><i class="bi bi-person-check me-1"></i>Tugaskan</button>
              </div>
            </form>

            <!-- Form ubah status -->
            <label class="form-label small text-secondary mb-1">STATUS PENGERJAAN</label>
            <?php if ($opsiStatus): ?>
            <form method="post" class="row g-2 mb-4"
                  onsubmit="return confirm('Yakin ubah status transaksi ini?')">
              <input type="hidden" name="aksi" value="ubah_status">
              <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
              <input type="hidden" name="back" value="detail">
              <div class="col">
                <select name="status_baru" class="form-select">
                  <?php foreach ($opsiStatus as $s): ?>
                    <option value="<?= $s ?>"><?= $label[$s] ?? ucfirst($s) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-auto">
                <button class="btn btn-dark"><i class="bi bi-arrow-right-circle me-1"></i>Ubah Status</button>
              </div>
            </form>
            <?php else: ?>
            <p class="text-secondary small mb-4">
              <i class="bi bi-lock me-1"></i>Status sudah final — tidak dapat diubah lagi.
            </p>
            <?php endif; ?>

            <!-- Total biaya + cetak nota -->
            <div class="d-flex flex-wrap justify-content-between align-items-center border-top pt-3">
              <div>
                <div class="small text-secondary">TOTAL BIAYA SERVIS</div>
                <div class="fs-3 fw-bold text-primary"><?= formatRupiah($t['total_biaya']) ?></div>
              </div>
              <a href="cetak-nota.php?type=servis&id=<?= (int)$t['id'] ?>" target="_blank"
                 class="btn btn-success btn-lg">
                <i class="bi bi-printer me-2"></i>Cetak Nota
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="row g-3">
      <!-- ===== RINCIAN SPAREPART ===== -->
      <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-white fw-semibold">
            <i class="bi bi-box-seam text-primary me-2"></i>Rincian Sparepart Terpakai
          </div>
          <div class="card-body">
            <form method="post" class="row g-2 mb-3">
              <input type="hidden" name="aksi" value="tambah_sparepart">
              <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
              <input type="hidden" name="back" value="detail">
              <div class="col">
                <select name="sparepart_id" class="form-select form-select-sm" required>
                  <option value="">— Pilih sparepart —</option>
                  <?php foreach ($pilihanSpare as $sp): ?>
                    <option value="<?= (int)$sp['id'] ?>">
                      <?= e($sp['nama']) ?> — <?= formatRupiah($sp['harga']) ?> (stok: <?= (int)$sp['stok'] ?>)
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-auto" style="width:90px">
                <input type="number" name="qty" class="form-control form-control-sm" value="1" min="1">
              </div>
              <div class="col-auto">
                <button class="btn btn-sm btn-dark"><i class="bi bi-plus-lg"></i></button>
              </div>
            </form>
            <div class="table-responsive">
              <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                  <tr><th>Sparepart</th><th class="text-center">Qty</th><th class="text-end">Subtotal</th><th></th></tr>
                </thead>
                <tbody>
                  <?php if (!$itemsSpare): ?>
                    <tr><td colspan="4" class="text-center text-secondary small py-3">Belum ada sparepart.</td></tr>
                  <?php endif; ?>
                  <?php foreach ($itemsSpare as $d): ?>
                  <tr>
                    <td class="small"><?= e($d['nama']) ?><br>
                        <span class="text-secondary"><?= formatRupiah($d['harga_satuan']) ?>/<?= e($d['satuan']) ?></span></td>
                    <td class="text-center"><?= (int)$d['qty'] ?></td>
                    <td class="text-end small fw-semibold"><?= formatRupiah($d['subtotal']) ?></td>
                    <td>
                      <form method="post" onsubmit="return confirm('Hapus item ini? Stok akan dikembalikan.')">
                        <input type="hidden" name="aksi" value="hapus_item">
                        <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                        <input type="hidden" name="back" value="detail">
                        <input type="hidden" name="tipe" value="sparepart">
                        <input type="hidden" name="detail_id" value="<?= (int)$d['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                      </form>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- ===== RINCIAN JASA LAYANAN ===== -->
      <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-white fw-semibold">
            <i class="bi bi-gear text-primary me-2"></i>Rincian Jasa Layanan
          </div>
          <div class="card-body">
            <form method="post" class="row g-2 mb-3">
              <input type="hidden" name="aksi" value="tambah_layanan">
              <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
              <input type="hidden" name="back" value="detail">
              <div class="col">
                <select name="layanan_id" class="form-select form-select-sm" required>
                  <option value="">— Pilih layanan —</option>
                  <?php foreach ($pilihanLayanan as $ly): ?>
                    <option value="<?= (int)$ly['id'] ?>">
                      <?= e($ly['nama']) ?> — <?= formatRupiah($ly['harga']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-auto" style="width:90px">
                <input type="number" name="qty" class="form-control form-control-sm" value="1" min="1">
              </div>
              <div class="col-auto">
                <button class="btn btn-sm btn-dark"><i class="bi bi-plus-lg"></i></button>
              </div>
            </form>
            <div class="table-responsive">
              <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                  <tr><th>Layanan</th><th class="text-center">Qty</th><th class="text-end">Subtotal</th><th></th></tr>
                </thead>
                <tbody>
                  <?php if (!$itemsLayan): ?>
                    <tr><td colspan="4" class="text-center text-secondary small py-3">Belum ada jasa layanan.</td></tr>
                  <?php endif; ?>
                  <?php foreach ($itemsLayan as $d): ?>
                  <tr>
                    <td class="small"><?= e($d['nama']) ?><br>
                        <span class="text-secondary"><?= formatRupiah($d['harga_satuan']) ?>/jasa</span></td>
                    <td class="text-center"><?= (int)$d['qty'] ?></td>
                    <td class="text-end small fw-semibold"><?= formatRupiah($d['subtotal']) ?></td>
                    <td>
                      <form method="post" onsubmit="return confirm('Hapus jasa layanan ini?')">
                        <input type="hidden" name="aksi" value="hapus_item">
                        <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                        <input type="hidden" name="back" value="detail">
                        <input type="hidden" name="tipe" value="layanan">
                        <input type="hidden" name="detail_id" value="<?= (int)$d['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                      </form>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
    <?php
}
?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>