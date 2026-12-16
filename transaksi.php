<?php
require_once 'koneksi.php';
require_once 'auth.php';
wajib_login();

$tanggal = $_GET['tanggal'] ?? '';
if ($tanggal !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
    $tanggal = '';
}

if ($tanggal !== '') {
    $stmt = mysqli_prepare($conn,
        "SELECT t.id_transaksi, t.kode_transaksi, t.nama_pelanggan, t.metode_bayar, t.total, t.tanggal,
                u.nama AS nama_kasir,
                GROUP_CONCAT(CONCAT(d.jumlah, 'x ', d.nama_menu) SEPARATOR ', ') AS isi
         FROM transaksi t
         JOIN users u ON u.id_user = t.id_user
         JOIN detail_transaksi d ON d.id_transaksi = t.id_transaksi
         WHERE DATE(t.tanggal) = ?
         GROUP BY t.id_transaksi
         ORDER BY t.tanggal DESC");
    mysqli_stmt_bind_param($stmt, "s", $tanggal);
    mysqli_stmt_execute($stmt);
    $daftar = mysqli_stmt_get_result($stmt);
} else {
    $daftar = mysqli_query($conn,
        "SELECT t.id_transaksi, t.kode_transaksi, t.nama_pelanggan, t.metode_bayar, t.total, t.tanggal,
                u.nama AS nama_kasir,
                GROUP_CONCAT(CONCAT(d.jumlah, 'x ', d.nama_menu) SEPARATOR ', ') AS isi
         FROM transaksi t
         JOIN users u ON u.id_user = t.id_user
         JOIN detail_transaksi d ON d.id_transaksi = t.id_transaksi
         GROUP BY t.id_transaksi
         ORDER BY t.tanggal DESC
         LIMIT 100");
}

$halaman = 'transaksi';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi - Kopi Senja POS</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<main class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h3 class="fw-bold mb-0">Riwayat Transaksi</h3>
        <div class="d-flex gap-2">
            <form method="GET" class="d-flex gap-2">
                <input type="date" name="tanggal" class="form-control" value="<?= e($tanggal) ?>">
                <button type="submit" class="btn btn-sage">Filter</button>
                <?php if ($tanggal !== '') { ?>
                <a href="transaksi.php" class="btn btn-outline-secondary rounded-pill">Reset</a>
                <?php } ?>
            </form>
            <a href="export.php?jenis=penjualan<?= $tanggal !== '' ? '&tanggal=' . e($tanggal) : '' ?>" class="btn btn-kopi">⬇ Export CSV</a>
        </div>
    </div>

    <div class="kartu p-3">
        <div class="table-responsive">
            <table class="table table-senja align-middle mb-0">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Waktu</th>
                        <th>Pelanggan</th>
                        <th>Pesanan</th>
                        <th>Kasir</th>
                        <th>Bayar</th>
                        <th class="text-end">Total</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($daftar) === 0) { ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada transaksi di tanggal ini.</td></tr>
                    <?php } ?>
                    <?php while ($t = mysqli_fetch_assoc($daftar)) { ?>
                    <tr>
                        <td class="fw-semibold"><?= e($t['kode_transaksi']) ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($t['tanggal'])) ?></td>
                        <td><?= e($t['nama_pelanggan']) ?></td>
                        <td class="small"><?= e($t['isi']) ?></td>
                        <td><?= e($t['nama_kasir']) ?></td>
                        <td><span class="badge badge-kopi"><?= e(strtoupper($t['metode_bayar'])) ?></span></td>
                        <td class="text-end fw-bold"><?= rupiah($t['total']) ?></td>
                        <td class="text-end">
                            <a href="struk.php?id=<?= (int) $t['id_transaksi'] ?>" class="btn btn-sm btn-outline-secondary rounded-pill">Struk</a>
                        </td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>
