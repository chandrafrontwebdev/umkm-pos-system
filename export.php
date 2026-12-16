<?php
require_once 'koneksi.php';
require_once 'auth.php';
wajib_login();

$jenis = $_GET['jenis'] ?? 'penjualan';

if ($jenis === 'absensi') {
    $bulan = $_GET['bulan'] ?? date('Y-m');
    if (!preg_match('/^\d{4}-\d{2}$/', $bulan)) {
        $bulan = date('Y-m');
    }
    list($tahun, $bulan_angka) = explode('-', $bulan);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="absensi-' . $bulan . '.csv"');

    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Tanggal', 'Nama Karyawan', 'Jabatan', 'Jam Masuk', 'Jam Pulang'], ';');

    $stmt = mysqli_prepare($conn,
        "SELECT a.tanggal, k.nama, k.jabatan, a.jam_masuk, a.jam_pulang
         FROM absensi a
         JOIN karyawan k ON k.id_karyawan = a.id_karyawan
         WHERE YEAR(a.tanggal) = ? AND MONTH(a.tanggal) = ?
         ORDER BY a.tanggal ASC, k.nama ASC");
    mysqli_stmt_bind_param($stmt, "ii", $tahun, $bulan_angka);
    mysqli_stmt_execute($stmt);
    $hasil = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($hasil)) {
        fputcsv($out, [
            date('d/m/Y', strtotime($row['tanggal'])),
            $row['nama'],
            $row['jabatan'],
            $row['jam_masuk'] ? substr($row['jam_masuk'], 0, 5) : '',
            $row['jam_pulang'] ? substr($row['jam_pulang'], 0, 5) : '',
        ], ';');
    }
    fclose($out);
    exit;
}

$tanggal = $_GET['tanggal'] ?? '';
if ($tanggal !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
    $tanggal = '';
}
$nama_file = $tanggal !== '' ? 'penjualan-' . $tanggal . '.csv' : 'penjualan-semua.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $nama_file . '"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, ['Kode Transaksi', 'Tanggal', 'Jam', 'Pelanggan', 'Kasir', 'Menu', 'Jumlah', 'Harga Satuan', 'Subtotal', 'Metode Bayar', 'Total Transaksi'], ';');

$query =
    "SELECT t.kode_transaksi, t.tanggal, t.nama_pelanggan, u.nama AS nama_kasir,
            d.nama_menu, d.jumlah, d.harga, d.subtotal, t.metode_bayar, t.total
     FROM transaksi t
     JOIN users u ON u.id_user = t.id_user
     JOIN detail_transaksi d ON d.id_transaksi = t.id_transaksi";

if ($tanggal !== '') {
    $stmt = mysqli_prepare($conn, $query . " WHERE DATE(t.tanggal) = ? ORDER BY t.tanggal ASC");
    mysqli_stmt_bind_param($stmt, "s", $tanggal);
    mysqli_stmt_execute($stmt);
    $hasil = mysqli_stmt_get_result($stmt);
} else {
    $hasil = mysqli_query($conn, $query . " ORDER BY t.tanggal ASC");
}

while ($row = mysqli_fetch_assoc($hasil)) {
    fputcsv($out, [
        $row['kode_transaksi'],
        date('d/m/Y', strtotime($row['tanggal'])),
        date('H:i', strtotime($row['tanggal'])),
        $row['nama_pelanggan'],
        $row['nama_kasir'],
        $row['nama_menu'],
        $row['jumlah'],
        $row['harga'],
        $row['subtotal'],
        strtoupper($row['metode_bayar']),
        $row['total'],
    ], ';');
}
fclose($out);
