<?php
require_once 'koneksi.php';
require_once 'auth.php';
wajib_login();

$id = (int) ($_GET['id'] ?? 0);

$stmt = mysqli_prepare($conn,
    "SELECT t.*, u.nama AS nama_kasir
     FROM transaksi t
     JOIN users u ON u.id_user = t.id_user
     WHERE t.id_transaksi = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$transaksi = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$transaksi) {
    header('Location: kasir.php');
    exit;
}

$stmt = mysqli_prepare($conn,
    "SELECT nama_menu, harga, jumlah, subtotal FROM detail_transaksi WHERE id_transaksi = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$detail = mysqli_stmt_get_result($stmt);

$halaman = 'kasir';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk <?= e($transaksi['kode_transaksi']) ?> - Kopi Senja</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<main class="container py-4">
    <div class="struk p-4">
        <div class="text-center mb-3">
            <div class="fw-bold fs-5">☕ KOPI SENJA</div>
            <div class="small">Jl. Senja Raya No. 12</div>
            <div class="small">Buka tiap hari 08.00 - 22.00</div>
        </div>
        <hr>
        <div class="small">
            <div class="d-flex justify-content-between"><span>No. Transaksi</span><span><?= e($transaksi['kode_transaksi']) ?></span></div>
            <div class="d-flex justify-content-between"><span>Tanggal</span><span><?= date('d/m/Y H:i', strtotime($transaksi['tanggal'])) ?></span></div>
            <div class="d-flex justify-content-between"><span>Kasir</span><span><?= e($transaksi['nama_kasir']) ?></span></div>
            <div class="d-flex justify-content-between"><span>Pelanggan</span><span><?= e($transaksi['nama_pelanggan']) ?></span></div>
        </div>
        <hr>
        <?php while ($d = mysqli_fetch_assoc($detail)) { ?>
        <div class="small mb-1">
            <div><?= e($d['nama_menu']) ?></div>
            <div class="d-flex justify-content-between">
                <span><?= (int) $d['jumlah'] ?> x <?= rupiah($d['harga']) ?></span>
                <span><?= rupiah($d['subtotal']) ?></span>
            </div>
        </div>
        <?php } ?>
        <hr>
        <div class="small">
            <div class="d-flex justify-content-between fw-bold"><span>TOTAL</span><span><?= rupiah($transaksi['total']) ?></span></div>
            <div class="d-flex justify-content-between"><span>Bayar (<?= e(strtoupper($transaksi['metode_bayar'])) ?>)</span><span><?= rupiah($transaksi['bayar']) ?></span></div>
            <div class="d-flex justify-content-between"><span>Kembalian</span><span><?= rupiah($transaksi['kembalian']) ?></span></div>
        </div>
        <hr>
        <p class="text-center small mb-0">Terima kasih sudah mampir,<br>ditunggu senja berikutnya 🌇</p>
    </div>

    <div class="text-center mt-4 tanpa-cetak">
        <button onclick="window.print()" class="btn btn-kopi px-4 me-2">🖨️ Cetak Struk</button>
        <a href="kasir.php" class="btn btn-sage px-4">Transaksi Baru</a>
    </div>
</main>

<?php include 'footer.php'; ?>
