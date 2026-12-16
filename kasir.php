<?php
require_once 'koneksi.php';
require_once 'auth.php';
wajib_login();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $items = json_decode($_POST['items'] ?? '[]', true);
    $nama_pelanggan = trim($_POST['nama_pelanggan'] ?? '') ?: 'Pelanggan';
    $metode = ($_POST['metode_bayar'] ?? 'tunai') === 'qris' ? 'qris' : 'tunai';
    $bayar = (int) ($_POST['bayar'] ?? 0);

    if (!is_array($items) || count($items) === 0) {
        $error = 'Keranjang masih kosong, pilih menu dulu ya.';
    } else {
        mysqli_begin_transaction($conn);
        try {
            $total = 0;
            $rincian = [];

            foreach ($items as $item) {
                $id_menu = (int) ($item['id_menu'] ?? 0);
                $jumlah = (int) ($item['jumlah'] ?? 0);
                if ($id_menu <= 0 || $jumlah <= 0) {
                    throw new Exception('Data keranjang tidak valid.');
                }

                $stmt = mysqli_prepare($conn, "SELECT nama_menu, harga, stok FROM menu WHERE id_menu = ? AND aktif = 1 FOR UPDATE");
                mysqli_stmt_bind_param($stmt, "i", $id_menu);
                mysqli_stmt_execute($stmt);
                $menu = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

                if (!$menu) {
                    throw new Exception('Menu tidak ditemukan.');
                }
                if ((int) $menu['stok'] < $jumlah) {
                    throw new Exception('Stok ' . $menu['nama_menu'] . ' tinggal ' . $menu['stok'] . ', tidak cukup buat ' . $jumlah . ' pesanan.');
                }

                $subtotal = (int) $menu['harga'] * $jumlah;
                $total += $subtotal;
                $rincian[] = [
                    'id_menu' => $id_menu,
                    'nama_menu' => $menu['nama_menu'],
                    'harga' => (int) $menu['harga'],
                    'jumlah' => $jumlah,
                    'subtotal' => $subtotal,
                    'stok_baru' => (int) $menu['stok'] - $jumlah,
                ];
            }

            if ($metode === 'qris') {
                $bayar = $total;
            }
            if ($bayar < $total) {
                throw new Exception('Uang bayar kurang dari total ' . rupiah($total) . '.');
            }
            $kembalian = $bayar - $total;

            $kode = 'KS-' . date('ymd') . '-' . strtoupper(substr(uniqid(), -4));
            $id_user = (int) $_SESSION['id_user'];

            $stmt = mysqli_prepare($conn,
                "INSERT INTO transaksi (kode_transaksi, id_user, nama_pelanggan, metode_bayar, total, bayar, kembalian)
                 VALUES (?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "sissiii", $kode, $id_user, $nama_pelanggan, $metode, $total, $bayar, $kembalian);
            mysqli_stmt_execute($stmt);
            $id_transaksi = mysqli_insert_id($conn);

            foreach ($rincian as $r) {
                $stmt = mysqli_prepare($conn,
                    "INSERT INTO detail_transaksi (id_transaksi, id_menu, nama_menu, harga, jumlah, subtotal)
                     VALUES (?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "iisiii", $id_transaksi, $r['id_menu'], $r['nama_menu'], $r['harga'], $r['jumlah'], $r['subtotal']);
                mysqli_stmt_execute($stmt);

                $stmt = mysqli_prepare($conn, "UPDATE menu SET stok = stok - ? WHERE id_menu = ?");
                mysqli_stmt_bind_param($stmt, "ii", $r['jumlah'], $r['id_menu']);
                mysqli_stmt_execute($stmt);

                $keterangan = 'Terjual ' . $kode;
                $perubahan = -$r['jumlah'];
                $stmt = mysqli_prepare($conn,
                    "INSERT INTO stok_log (id_menu, perubahan, stok_akhir, keterangan) VALUES (?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "iiis", $r['id_menu'], $perubahan, $r['stok_baru'], $keterangan);
                mysqli_stmt_execute($stmt);
            }

            mysqli_commit($conn);
            header('Location: struk.php?id=' . $id_transaksi);
            exit;
        } catch (Exception $ex) {
            mysqli_rollback($conn);
            $error = $ex->getMessage();
        }
    }
}

$daftar_menu = mysqli_query($conn,
    "SELECT id_menu, nama_menu, kategori, harga, stok FROM menu WHERE aktif = 1 ORDER BY kategori, nama_menu");

$halaman = 'kasir';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kasir - Kopi Senja POS</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<main class="container py-4">
    <h3 class="fw-bold mb-4">Kasir</h3>

    <?php if ($error !== '') { ?>
    <div class="alert alert-danger rounded-3"><?= e($error) ?></div>
    <?php } ?>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="row g-3">
                <?php while ($m = mysqli_fetch_assoc($daftar_menu)) { ?>
                <div class="col-md-4 col-6">
                    <div class="kartu menu-item p-3 h-100 <?= (int) $m['stok'] <= 0 ? 'habis' : '' ?>"
                         onclick="tambahKeKeranjang(<?= (int) $m['id_menu'] ?>, '<?= e(addslashes($m['nama_menu'])) ?>', <?= (int) $m['harga'] ?>, <?= (int) $m['stok'] ?>)">
                        <span class="badge badge-sage mb-2"><?= e($m['kategori']) ?></span>
                        <div class="fw-bold"><?= e($m['nama_menu']) ?></div>
                        <div class="text-muted small">Stok: <?= (int) $m['stok'] ?></div>
                        <div class="fw-bold mt-1" style="color: var(--kopi);"><?= rupiah($m['harga']) ?></div>
                    </div>
                </div>
                <?php } ?>
            </div>
        </div>

        <div class="col-lg-5">
            <form method="POST" class="kartu p-4" id="formKasir">
                <h5 class="fw-bold mb-3">🧺 Keranjang</h5>
                <div id="isiKeranjang">
                    <p class="text-muted small">Belum ada menu dipilih. Klik menu di sebelah kiri.</p>
                </div>
                <hr>
                <div class="d-flex justify-content-between fw-bold fs-5 mb-3">
                    <span>Total</span>
                    <span id="totalBelanja">Rp 0</span>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Nama pelanggan</label>
                    <input type="text" name="nama_pelanggan" class="form-control" placeholder="Pelanggan">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Metode bayar</label>
                    <div class="d-flex gap-2">
                        <input type="radio" class="btn-check" name="metode_bayar" id="bayarTunai" value="tunai" checked onchange="gantiMetode()">
                        <label class="btn btn-outline-secondary rounded-pill flex-fill" for="bayarTunai">💵 Tunai</label>
                        <input type="radio" class="btn-check" name="metode_bayar" id="bayarQris" value="qris" onchange="gantiMetode()">
                        <label class="btn btn-outline-secondary rounded-pill flex-fill" for="bayarQris">📱 QRIS</label>
                    </div>
                </div>
                <div class="mb-3" id="kotakBayar">
                    <label class="form-label fw-semibold">Uang diterima</label>
                    <input type="number" name="bayar" id="inputBayar" class="form-control" min="0" step="500" placeholder="0" oninput="hitungKembalian()">
                    <div class="small text-muted mt-1">Kembalian: <strong id="teksKembalian">Rp 0</strong></div>
                </div>
                <div class="alert alert-light border rounded-3 small d-none" id="kotakQris">
                    Tampilkan QRIS cafe ke pelanggan, pastikan pembayaran masuk sebelum klik bayar.
                </div>

                <input type="hidden" name="items" id="inputItems" value="[]">
                <button type="submit" class="btn btn-kopi w-100 py-2 fw-bold" id="tombolBayar" disabled>Bayar &amp; Cetak Struk</button>
            </form>
        </div>
    </div>
</main>

<footer class="text-center text-muted small py-4 tanpa-cetak">
    Kopi Senja POS · sistem kasir, stok &amp; absensi buat cafe dan UMKM
</footer>
<script src="js/bootstrap.bundle.min.js"></script>
<script>
var keranjang = {};

function formatRupiah(angka) {
    return 'Rp ' + angka.toLocaleString('id-ID');
}

function tambahKeKeranjang(id, nama, harga, stok) {
    if (stok <= 0) return;
    if (!keranjang[id]) {
        keranjang[id] = { id_menu: id, nama: nama, harga: harga, jumlah: 0, stok: stok };
    }
    if (keranjang[id].jumlah >= stok) {
        alert('Stok ' + nama + ' tinggal ' + stok + '.');
        return;
    }
    keranjang[id].jumlah++;
    gambarKeranjang();
}

function ubahJumlah(id, selisih) {
    keranjang[id].jumlah += selisih;
    if (keranjang[id].jumlah <= 0) {
        delete keranjang[id];
    } else if (keranjang[id].jumlah > keranjang[id].stok) {
        keranjang[id].jumlah = keranjang[id].stok;
        alert('Stok ' + keranjang[id].nama + ' tinggal ' + keranjang[id].stok + '.');
    }
    gambarKeranjang();
}

function totalKeranjang() {
    var total = 0;
    for (var id in keranjang) {
        total += keranjang[id].harga * keranjang[id].jumlah;
    }
    return total;
}

function gambarKeranjang() {
    var wadah = document.getElementById('isiKeranjang');
    var daftar = Object.values(keranjang);
    if (daftar.length === 0) {
        wadah.innerHTML = '<p class="text-muted small">Belum ada menu dipilih. Klik menu di sebelah kiri.</p>';
    } else {
        var html = '';
        daftar.forEach(function (item) {
            html += '<div class="d-flex justify-content-between align-items-center py-2 border-bottom">'
                + '<div><div class="fw-semibold">' + item.nama + '</div>'
                + '<div class="small text-muted">' + formatRupiah(item.harga) + ' x ' + item.jumlah + '</div></div>'
                + '<div class="d-flex align-items-center gap-2">'
                + '<button type="button" class="btn btn-sm btn-outline-secondary rounded-circle" onclick="ubahJumlah(' + item.id_menu + ', -1)">−</button>'
                + '<strong>' + item.jumlah + '</strong>'
                + '<button type="button" class="btn btn-sm btn-outline-secondary rounded-circle" onclick="ubahJumlah(' + item.id_menu + ', 1)">+</button>'
                + '<span class="fw-bold" style="min-width: 90px; text-align: right;">' + formatRupiah(item.harga * item.jumlah) + '</span>'
                + '</div></div>';
        });
        wadah.innerHTML = html;
    }
    document.getElementById('totalBelanja').textContent = formatRupiah(totalKeranjang());
    document.getElementById('inputItems').value = JSON.stringify(daftar.map(function (item) {
        return { id_menu: item.id_menu, jumlah: item.jumlah };
    }));
    document.getElementById('tombolBayar').disabled = daftar.length === 0;
    hitungKembalian();
}

function hitungKembalian() {
    var bayar = parseInt(document.getElementById('inputBayar').value || '0', 10);
    var kembali = bayar - totalKeranjang();
    document.getElementById('teksKembalian').textContent = formatRupiah(Math.max(kembali, 0));
}

function gantiMetode() {
    var qris = document.getElementById('bayarQris').checked;
    document.getElementById('kotakBayar').classList.toggle('d-none', qris);
    document.getElementById('kotakQris').classList.toggle('d-none', !qris);
}
</script>
</body>
</html>
