<?php
require_once 'koneksi.php';
require_once 'auth.php';
wajib_login();

if ($_SESSION['role'] !== 'owner') {
    header('Location: kasir.php');
    exit;
}

$hari_ini = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) AS jumlah, COALESCE(SUM(total), 0) AS omzet
     FROM transaksi WHERE DATE(tanggal) = CURDATE()"));

$minggu_ini = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) AS jumlah, COALESCE(SUM(total), 0) AS omzet
     FROM transaksi WHERE tanggal >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)"));

$terlaris = mysqli_query($conn,
    "SELECT nama_menu, SUM(jumlah) AS total_terjual, SUM(subtotal) AS pendapatan
     FROM detail_transaksi
     GROUP BY nama_menu
     ORDER BY total_terjual DESC
     LIMIT 5");

$stok_menipis = mysqli_query($conn,
    "SELECT nama_menu, stok FROM menu WHERE aktif = 1 AND stok <= 10 ORDER BY stok ASC");

$hadir_hari_ini = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) AS jumlah FROM absensi WHERE tanggal = CURDATE() AND jam_masuk IS NOT NULL"));

$penjualan_7hari = mysqli_query($conn,
    "SELECT DATE(tanggal) AS tgl, SUM(total) AS omzet
     FROM transaksi
     WHERE tanggal >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
     GROUP BY DATE(tanggal)
     ORDER BY tgl ASC");

$omzet_tertinggi = 1;
$baris_harian = [];
while ($b = mysqli_fetch_assoc($penjualan_7hari)) {
    $baris_harian[] = $b;
    if ((int) $b['omzet'] > $omzet_tertinggi) {
        $omzet_tertinggi = (int) $b['omzet'];
    }
}

$halaman = 'dashboard';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Kopi Senja POS</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<main class="container py-4">
    <h3 class="fw-bold mb-1">Halo, <?= e($_SESSION['nama']) ?> 👋</h3>
    <p class="text-muted mb-4">Ringkasan Kopi Senja hari ini, <?= date('d M Y') ?>.</p>

    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="kartu p-3 h-100">
                <div class="text-muted small fw-semibold">PENJUALAN HARI INI</div>
                <div class="angka-besar"><?= rupiah($hari_ini['omzet']) ?></div>
                <div class="small text-muted"><?= (int) $hari_ini['jumlah'] ?> transaksi</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="kartu p-3 h-100">
                <div class="text-muted small fw-semibold">7 HARI TERAKHIR</div>
                <div class="angka-besar"><?= rupiah($minggu_ini['omzet']) ?></div>
                <div class="small text-muted"><?= (int) $minggu_ini['jumlah'] ?> transaksi</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="kartu p-3 h-100">
                <div class="text-muted small fw-semibold">KARYAWAN HADIR</div>
                <div class="angka-besar"><?= (int) $hadir_hari_ini['jumlah'] ?> orang</div>
                <div class="small text-muted">sudah clock in hari ini</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="kartu p-3 h-100">
                <div class="text-muted small fw-semibold">AKSES CEPAT</div>
                <a href="kasir.php" class="btn btn-kopi btn-sm mt-2 me-1">Buka Kasir</a>
                <a href="export.php?jenis=penjualan" class="btn btn-sage btn-sm mt-2">Export Penjualan</a>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="kartu p-4 h-100">
                <h5 class="fw-bold mb-3">🏆 Menu Terlaris</h5>
                <?php $peringkat = 1; while ($m = mysqli_fetch_assoc($terlaris)) { ?>
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                    <span><span class="badge badge-kopi me-2"><?= $peringkat++ ?></span><?= e($m['nama_menu']) ?></span>
                    <span class="text-end">
                        <strong><?= (int) $m['total_terjual'] ?> terjual</strong>
                        <span class="d-block small text-muted"><?= rupiah($m['pendapatan']) ?></span>
                    </span>
                </div>
                <?php } ?>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="kartu p-4 h-100">
                <h5 class="fw-bold mb-3">📈 Penjualan 7 Hari</h5>
                <?php foreach ($baris_harian as $b) { ?>
                <div class="mb-2">
                    <div class="d-flex justify-content-between small fw-semibold">
                        <span><?= date('D, d M', strtotime($b['tgl'])) ?></span>
                        <span><?= rupiah($b['omzet']) ?></span>
                    </div>
                    <div class="progress" style="height: 10px; border-radius: 99px;">
                        <div class="progress-bar" role="progressbar"
                             style="width: <?= round(((int) $b['omzet'] / $omzet_tertinggi) * 100) ?>%; background-color: var(--sage); border-radius: 99px;"></div>
                    </div>
                </div>
                <?php } ?>
            </div>
        </div>
        <div class="col-lg-3">
            <div class="kartu p-4 h-100">
                <h5 class="fw-bold mb-3">⚠️ Stok Menipis</h5>
                <?php if (mysqli_num_rows($stok_menipis) === 0) { ?>
                <p class="text-muted small mb-0">Semua stok aman.</p>
                <?php } ?>
                <?php while ($s = mysqli_fetch_assoc($stok_menipis)) { ?>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span><?= e($s['nama_menu']) ?></span>
                    <span class="badge bg-danger rounded-pill"><?= (int) $s['stok'] ?> sisa</span>
                </div>
                <?php } ?>
                <a href="menu.php" class="btn btn-outline-secondary btn-sm rounded-pill mt-3">Kelola stok</a>
            </div>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>
