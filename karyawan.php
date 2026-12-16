<?php
require_once 'koneksi.php';
require_once 'auth.php';
wajib_owner();

$pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah') {
        $nama = trim($_POST['nama']);
        $jabatan = trim($_POST['jabatan']);
        $no_hp = trim($_POST['no_hp']);
        if ($nama !== '' && $jabatan !== '') {
            $stmt = mysqli_prepare($conn,
                "INSERT INTO karyawan (nama, jabatan, no_hp) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "sss", $nama, $jabatan, $no_hp);
            mysqli_stmt_execute($stmt);
            $pesan = $nama . ' berhasil ditambahkan sebagai ' . $jabatan . '.';
        }
    }

    if ($aksi === 'nonaktif' || $aksi === 'aktif') {
        $id_karyawan = (int) $_POST['id_karyawan'];
        $aktif = $aksi === 'aktif' ? 1 : 0;
        $stmt = mysqli_prepare($conn, "UPDATE karyawan SET aktif = ? WHERE id_karyawan = ?");
        mysqli_stmt_bind_param($stmt, "ii", $aktif, $id_karyawan);
        mysqli_stmt_execute($stmt);
        $pesan = $aktif ? 'Karyawan diaktifkan lagi.' : 'Karyawan dinonaktifkan.';
    }
}

$daftar = mysqli_query($conn,
    "SELECT k.id_karyawan, k.nama, k.jabatan, k.no_hp, k.aktif,
            COUNT(a.id_absensi) AS hadir_bulan_ini
     FROM karyawan k
     LEFT JOIN absensi a ON a.id_karyawan = k.id_karyawan
        AND YEAR(a.tanggal) = YEAR(CURDATE())
        AND MONTH(a.tanggal) = MONTH(CURDATE())
        AND a.jam_masuk IS NOT NULL
     GROUP BY k.id_karyawan
     ORDER BY k.aktif DESC, k.nama ASC");

$halaman = 'karyawan';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Karyawan - Kopi Senja POS</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold mb-0">Karyawan</h3>
        <button class="btn btn-kopi" data-bs-toggle="modal" data-bs-target="#modalTambah">+ Tambah Karyawan</button>
    </div>

    <?php if ($pesan !== '') { ?>
    <div class="alert alert-success rounded-3"><?= e($pesan) ?></div>
    <?php } ?>

    <div class="row g-3">
        <?php while ($k = mysqli_fetch_assoc($daftar)) { ?>
        <div class="col-md-4 col-sm-6">
            <div class="kartu p-4 h-100 <?= (int) $k['aktif'] === 0 ? 'opacity-50' : '' ?>">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-white"
                         style="width: 48px; height: 48px; background-color: var(--sage); font-size: 1.2rem;">
                        <?= e(strtoupper(substr($k['nama'], 0, 1))) ?>
                    </div>
                    <div>
                        <div class="fw-bold"><?= e($k['nama']) ?></div>
                        <span class="badge badge-sage"><?= e($k['jabatan']) ?></span>
                    </div>
                </div>
                <div class="small text-muted">📱 <?= e($k['no_hp']) ?></div>
                <div class="small text-muted mb-3">Hadir bulan ini: <strong><?= (int) $k['hadir_bulan_ini'] ?> hari</strong></div>
                <form method="POST">
                    <input type="hidden" name="id_karyawan" value="<?= (int) $k['id_karyawan'] ?>">
                    <?php if ((int) $k['aktif'] === 1) { ?>
                    <button type="submit" name="aksi" value="nonaktif" class="btn btn-sm btn-outline-danger rounded-pill">Nonaktifkan</button>
                    <?php } else { ?>
                    <button type="submit" name="aksi" value="aktif" class="btn btn-sm btn-outline-success rounded-pill">Aktifkan lagi</button>
                    <?php } ?>
                </form>
            </div>
        </div>
        <?php } ?>
    </div>
</main>

<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content" style="border-radius: 16px;">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Karyawan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="aksi" value="tambah">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nama lengkap</label>
                    <input type="text" name="nama" class="form-control" placeholder="Nama karyawan" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Jabatan</label>
                    <select name="jabatan" class="form-select">
                        <option>Kasir</option>
                        <option>Barista</option>
                        <option>Dapur</option>
                        <option>Pramusaji</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">No. WhatsApp</label>
                    <input type="tel" name="no_hp" class="form-control" placeholder="08xxxxxxxxxx">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary rounded-pill" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-kopi">Simpan</button>
            </div>
        </form>
    </div>
</div>

<?php include 'footer.php'; ?>
