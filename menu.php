<?php
require_once 'koneksi.php';
require_once 'auth.php';
wajib_owner();

$pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah' || $aksi === 'edit') {
        $nama_menu = trim($_POST['nama_menu']);
        $kategori = trim($_POST['kategori']);
        $harga = (int) $_POST['harga'];
        $stok = (int) $_POST['stok'];

        if ($nama_menu !== '' && $harga > 0 && $stok >= 0) {
            if ($aksi === 'tambah') {
                $stmt = mysqli_prepare($conn,
                    "INSERT INTO menu (nama_menu, kategori, harga, stok) VALUES (?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "ssii", $nama_menu, $kategori, $harga, $stok);
                mysqli_stmt_execute($stmt);
                $id_baru = mysqli_insert_id($conn);

                $keterangan = 'Menu baru ditambahkan';
                $stmt = mysqli_prepare($conn,
                    "INSERT INTO stok_log (id_menu, perubahan, stok_akhir, keterangan) VALUES (?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "iiis", $id_baru, $stok, $stok, $keterangan);
                mysqli_stmt_execute($stmt);
                $pesan = 'Menu ' . $nama_menu . ' berhasil ditambahkan.';
            } else {
                $id_menu = (int) $_POST['id_menu'];
                $stmt = mysqli_prepare($conn, "SELECT stok FROM menu WHERE id_menu = ?");
                mysqli_stmt_bind_param($stmt, "i", $id_menu);
                mysqli_stmt_execute($stmt);
                $lama = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

                $stmt = mysqli_prepare($conn,
                    "UPDATE menu SET nama_menu = ?, kategori = ?, harga = ?, stok = ? WHERE id_menu = ?");
                mysqli_stmt_bind_param($stmt, "ssiii", $nama_menu, $kategori, $harga, $stok, $id_menu);
                mysqli_stmt_execute($stmt);

                if ($lama && (int) $lama['stok'] !== $stok) {
                    $perubahan = $stok - (int) $lama['stok'];
                    $keterangan = 'Penyesuaian stok manual';
                    $stmt = mysqli_prepare($conn,
                        "INSERT INTO stok_log (id_menu, perubahan, stok_akhir, keterangan) VALUES (?, ?, ?, ?)");
                    mysqli_stmt_bind_param($stmt, "iiis", $id_menu, $perubahan, $stok, $keterangan);
                    mysqli_stmt_execute($stmt);
                }
                $pesan = 'Menu ' . $nama_menu . ' berhasil diperbarui.';
            }
        }
    }

    if ($aksi === 'nonaktif' || $aksi === 'aktif') {
        $id_menu = (int) $_POST['id_menu'];
        $aktif = $aksi === 'aktif' ? 1 : 0;
        $stmt = mysqli_prepare($conn, "UPDATE menu SET aktif = ? WHERE id_menu = ?");
        mysqli_stmt_bind_param($stmt, "ii", $aktif, $id_menu);
        mysqli_stmt_execute($stmt);
        $pesan = $aktif ? 'Menu diaktifkan lagi.' : 'Menu dinonaktifkan, tidak tampil di kasir.';
    }
}

$daftar_menu = mysqli_query($conn,
    "SELECT id_menu, nama_menu, kategori, harga, stok, aktif FROM menu ORDER BY aktif DESC, kategori, nama_menu");

$halaman = 'menu';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu &amp; Stok - Kopi Senja POS</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold mb-0">Menu &amp; Stok</h3>
        <button class="btn btn-kopi" data-bs-toggle="modal" data-bs-target="#modalTambah">+ Tambah Menu</button>
    </div>

    <?php if ($pesan !== '') { ?>
    <div class="alert alert-success rounded-3"><?= e($pesan) ?></div>
    <?php } ?>

    <div class="kartu p-3">
        <div class="table-responsive">
            <table class="table table-senja align-middle mb-0">
                <thead>
                    <tr>
                        <th>Menu</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($m = mysqli_fetch_assoc($daftar_menu)) { ?>
                    <tr class="<?= (int) $m['aktif'] === 0 ? 'text-muted' : '' ?>">
                        <td class="fw-semibold"><?= e($m['nama_menu']) ?></td>
                        <td><span class="badge badge-sage"><?= e($m['kategori']) ?></span></td>
                        <td><?= rupiah($m['harga']) ?></td>
                        <td>
                            <?= (int) $m['stok'] ?>
                            <?php if ((int) $m['stok'] <= 10 && (int) $m['aktif'] === 1) { ?>
                            <span class="badge bg-danger rounded-pill ms-1">menipis</span>
                            <?php } ?>
                        </td>
                        <td><?= (int) $m['aktif'] === 1 ? 'Aktif' : 'Nonaktif' ?></td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-outline-secondary rounded-pill"
                                    data-bs-toggle="modal" data-bs-target="#modalEdit"
                                    onclick="isiFormEdit(<?= (int) $m['id_menu'] ?>, '<?= e(addslashes($m['nama_menu'])) ?>', '<?= e(addslashes($m['kategori'])) ?>', <?= (int) $m['harga'] ?>, <?= (int) $m['stok'] ?>)">
                                Edit
                            </button>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="id_menu" value="<?= (int) $m['id_menu'] ?>">
                                <?php if ((int) $m['aktif'] === 1) { ?>
                                <button type="submit" name="aksi" value="nonaktif" class="btn btn-sm btn-outline-danger rounded-pill">Nonaktifkan</button>
                                <?php } else { ?>
                                <button type="submit" name="aksi" value="aktif" class="btn btn-sm btn-outline-success rounded-pill">Aktifkan</button>
                                <?php } ?>
                            </form>
                        </td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content" style="border-radius: 16px;">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Menu</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="aksi" value="tambah">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nama menu</label>
                    <input type="text" name="nama_menu" class="form-control" placeholder="Es Kopi Susu" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Kategori</label>
                    <select name="kategori" class="form-select">
                        <option>Kopi</option>
                        <option>Non Kopi</option>
                        <option>Makanan</option>
                        <option>Camilan</option>
                    </select>
                </div>
                <div class="row">
                    <div class="col-6 mb-3">
                        <label class="form-label fw-semibold">Harga (Rp)</label>
                        <input type="number" name="harga" class="form-control" min="1000" step="500" required>
                    </div>
                    <div class="col-6 mb-3">
                        <label class="form-label fw-semibold">Stok awal</label>
                        <input type="number" name="stok" class="form-control" min="0" value="20" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary rounded-pill" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-kopi">Simpan Menu</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content" style="border-radius: 16px;">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Menu</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="aksi" value="edit">
                <input type="hidden" name="id_menu" id="editId">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nama menu</label>
                    <input type="text" name="nama_menu" id="editNama" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Kategori</label>
                    <select name="kategori" id="editKategori" class="form-select">
                        <option>Kopi</option>
                        <option>Non Kopi</option>
                        <option>Makanan</option>
                        <option>Camilan</option>
                    </select>
                </div>
                <div class="row">
                    <div class="col-6 mb-3">
                        <label class="form-label fw-semibold">Harga (Rp)</label>
                        <input type="number" name="harga" id="editHarga" class="form-control" min="1000" step="500" required>
                    </div>
                    <div class="col-6 mb-3">
                        <label class="form-label fw-semibold">Stok</label>
                        <input type="number" name="stok" id="editStok" class="form-control" min="0" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary rounded-pill" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-kopi">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<footer class="text-center text-muted small py-4 tanpa-cetak">
    Kopi Senja POS · sistem kasir, stok &amp; absensi buat cafe dan UMKM
</footer>
<script src="js/bootstrap.bundle.min.js"></script>
<script>
function isiFormEdit(id, nama, kategori, harga, stok) {
    document.getElementById('editId').value = id;
    document.getElementById('editNama').value = nama;
    document.getElementById('editKategori').value = kategori;
    document.getElementById('editHarga').value = harga;
    document.getElementById('editStok').value = stok;
}
</script>
</body>
</html>
