<?php
require_once 'koneksi.php';
require_once 'auth.php';
wajib_login();

$pesan = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_karyawan = (int) ($_POST['id_karyawan'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';
    $jam_sekarang = date('H:i:s');

    $stmt = mysqli_prepare($conn, "SELECT nama FROM karyawan WHERE id_karyawan = ? AND aktif = 1");
    mysqli_stmt_bind_param($stmt, "i", $id_karyawan);
    mysqli_stmt_execute($stmt);
    $karyawan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$karyawan) {
        $error = 'Pilih karyawan dulu ya.';
    } elseif ($aksi === 'masuk') {
        $stmt = mysqli_prepare($conn,
            "INSERT INTO absensi (id_karyawan, tanggal, jam_masuk) VALUES (?, CURDATE(), ?)
             ON DUPLICATE KEY UPDATE jam_masuk = IF(jam_masuk IS NULL, VALUES(jam_masuk), jam_masuk)");
        mysqli_stmt_bind_param($stmt, "is", $id_karyawan, $jam_sekarang);
        mysqli_stmt_execute($stmt);
        $pesan = $karyawan['nama'] . ' clock in jam ' . date('H:i') . '. Selamat kerja!';
    } elseif ($aksi === 'pulang') {
        $stmt = mysqli_prepare($conn,
            "UPDATE absensi SET jam_pulang = ?
             WHERE id_karyawan = ? AND tanggal = CURDATE() AND jam_masuk IS NOT NULL AND jam_pulang IS NULL");
        mysqli_stmt_bind_param($stmt, "si", $jam_sekarang, $id_karyawan);
        mysqli_stmt_execute($stmt);
        if (mysqli_stmt_affected_rows($stmt) > 0) {
            $pesan = $karyawan['nama'] . ' clock out jam ' . date('H:i') . '. Hati-hati di jalan!';
        } else {
            $error = $karyawan['nama'] . ' belum clock in hari ini, atau sudah clock out.';
        }
    }
}

$bulan = $_GET['bulan'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $bulan)) {
    $bulan = date('Y-m');
}
list($tahun, $bulan_angka) = explode('-', $bulan);

$daftar_karyawan = mysqli_query($conn,
    "SELECT id_karyawan, nama, jabatan FROM karyawan WHERE aktif = 1 ORDER BY nama ASC");

$hari_ini = mysqli_query($conn,
    "SELECT k.nama, k.jabatan, a.jam_masuk, a.jam_pulang
     FROM karyawan k
     LEFT JOIN absensi a ON a.id_karyawan = k.id_karyawan AND a.tanggal = CURDATE()
     WHERE k.aktif = 1
     ORDER BY k.nama ASC");

$stmt = mysqli_prepare($conn,
    "SELECT k.nama, k.jabatan,
            COUNT(a.id_absensi) AS total_hadir,
            SUM(CASE WHEN a.jam_pulang IS NOT NULL THEN 1 ELSE 0 END) AS selesai_shift
     FROM karyawan k
     LEFT JOIN absensi a ON a.id_karyawan = k.id_karyawan
        AND YEAR(a.tanggal) = ? AND MONTH(a.tanggal) = ? AND a.jam_masuk IS NOT NULL
     WHERE k.aktif = 1
     GROUP BY k.id_karyawan
     ORDER BY k.nama ASC");
mysqli_stmt_bind_param($stmt, "ii", $tahun, $bulan_angka);
mysqli_stmt_execute($stmt);
$rekap = mysqli_stmt_get_result($stmt);

$stmt = mysqli_prepare($conn,
    "SELECT a.tanggal, k.nama, a.jam_masuk, a.jam_pulang
     FROM absensi a
     JOIN karyawan k ON k.id_karyawan = a.id_karyawan
     WHERE YEAR(a.tanggal) = ? AND MONTH(a.tanggal) = ?
     ORDER BY a.tanggal DESC, a.jam_masuk ASC");
mysqli_stmt_bind_param($stmt, "ii", $tahun, $bulan_angka);
mysqli_stmt_execute($stmt);
$rincian = mysqli_stmt_get_result($stmt);

$halaman = 'absensi';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absensi - Kopi Senja POS</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<main class="container py-4">
    <h3 class="fw-bold mb-4">Absensi Karyawan</h3>

    <?php if ($pesan !== '') { ?>
    <div class="alert alert-success rounded-3"><?= e($pesan) ?></div>
    <?php } ?>
    <?php if ($error !== '') { ?>
    <div class="alert alert-danger rounded-3"><?= e($error) ?></div>
    <?php } ?>

    <div class="row g-4">
        <div class="col-lg-4">
            <form method="POST" class="kartu p-4">
                <h5 class="fw-bold mb-1">🕐 Clock In / Out</h5>
                <p class="text-muted small mb-3">Sekarang jam <strong><?= date('H:i') ?></strong> WIB</p>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nama karyawan</label>
                    <select name="id_karyawan" class="form-select" required>
                        <option value="">Pilih nama...</option>
                        <?php while ($k = mysqli_fetch_assoc($daftar_karyawan)) { ?>
                        <option value="<?= (int) $k['id_karyawan'] ?>"><?= e($k['nama']) ?> · <?= e($k['jabatan']) ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" name="aksi" value="masuk" class="btn btn-sage flex-fill fw-bold">▶ Clock In</button>
                    <button type="submit" name="aksi" value="pulang" class="btn btn-kopi flex-fill fw-bold">⏹ Clock Out</button>
                </div>
            </form>

            <div class="kartu p-4 mt-4">
                <h5 class="fw-bold mb-3">Hadir Hari Ini</h5>
                <?php while ($h = mysqli_fetch_assoc($hari_ini)) { ?>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span><?= e($h['nama']) ?> <span class="text-muted small">· <?= e($h['jabatan']) ?></span></span>
                    <span class="small">
                        <?php if ($h['jam_masuk']) { ?>
                        <?= substr($h['jam_masuk'], 0, 5) ?> - <?= $h['jam_pulang'] ? substr($h['jam_pulang'], 0, 5) : '...' ?>
                        <?php } else { ?>
                        <span class="text-muted">belum masuk</span>
                        <?php } ?>
                    </span>
                </div>
                <?php } ?>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="kartu p-4 mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h5 class="fw-bold mb-0">Rekap Bulan <?= date('F Y', strtotime($bulan . '-01')) ?></h5>
                    <div class="d-flex gap-2">
                        <form method="GET" class="d-flex gap-2">
                            <input type="month" name="bulan" class="form-control" value="<?= e($bulan) ?>">
                            <button type="submit" class="btn btn-sage">Lihat</button>
                        </form>
                        <a href="export.php?jenis=absensi&bulan=<?= e($bulan) ?>" class="btn btn-kopi">⬇ Export CSV</a>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-senja align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Karyawan</th>
                                <th>Jabatan</th>
                                <th class="text-center">Total Hadir</th>
                                <th class="text-center">Shift Selesai</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($r = mysqli_fetch_assoc($rekap)) { ?>
                            <tr>
                                <td class="fw-semibold"><?= e($r['nama']) ?></td>
                                <td><span class="badge badge-sage"><?= e($r['jabatan']) ?></span></td>
                                <td class="text-center"><strong><?= (int) $r['total_hadir'] ?> hari</strong></td>
                                <td class="text-center"><?= (int) $r['selesai_shift'] ?> shift</td>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="kartu p-4">
                <h5 class="fw-bold mb-3">Rincian Kehadiran</h5>
                <div class="table-responsive">
                    <table class="table table-senja align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Karyawan</th>
                                <th>Jam Masuk</th>
                                <th>Jam Pulang</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($rincian) === 0) { ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">Belum ada data absensi bulan ini.</td></tr>
                            <?php } ?>
                            <?php while ($a = mysqli_fetch_assoc($rincian)) { ?>
                            <tr>
                                <td><?= date('d/m/Y', strtotime($a['tanggal'])) ?></td>
                                <td class="fw-semibold"><?= e($a['nama']) ?></td>
                                <td><?= $a['jam_masuk'] ? substr($a['jam_masuk'], 0, 5) : '-' ?></td>
                                <td><?= $a['jam_pulang'] ? substr($a['jam_pulang'], 0, 5) : '<span class="text-muted">belum pulang</span>' ?></td>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>
