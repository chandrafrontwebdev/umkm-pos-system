<?php
$halaman_aktif = isset($halaman) ? $halaman : '';
?>
<nav class="navbar navbar-expand-lg navbar-senja tanpa-cetak">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">☕ Kopi Senja POS</a>
        <button class="navbar-toggler navbar-dark" type="button" data-bs-toggle="collapse" data-bs-target="#menuUtama">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menuUtama">
            <ul class="navbar-nav me-auto">
                <?php if ($_SESSION['role'] === 'owner') { ?>
                <li class="nav-item"><a class="nav-link <?= $halaman_aktif === 'dashboard' ? 'aktif' : '' ?>" href="index.php">Dashboard</a></li>
                <?php } ?>
                <li class="nav-item"><a class="nav-link <?= $halaman_aktif === 'kasir' ? 'aktif' : '' ?>" href="kasir.php">Kasir</a></li>
                <li class="nav-item"><a class="nav-link <?= $halaman_aktif === 'transaksi' ? 'aktif' : '' ?>" href="transaksi.php">Transaksi</a></li>
                <?php if ($_SESSION['role'] === 'owner') { ?>
                <li class="nav-item"><a class="nav-link <?= $halaman_aktif === 'menu' ? 'aktif' : '' ?>" href="menu.php">Menu &amp; Stok</a></li>
                <li class="nav-item"><a class="nav-link <?= $halaman_aktif === 'karyawan' ? 'aktif' : '' ?>" href="karyawan.php">Karyawan</a></li>
                <?php } ?>
                <li class="nav-item"><a class="nav-link <?= $halaman_aktif === 'absensi' ? 'aktif' : '' ?>" href="absensi.php">Absensi</a></li>
            </ul>
            <span class="navbar-text text-light me-3 small">
                <?= e($_SESSION['nama']) ?> · <?= e(ucfirst($_SESSION['role'])) ?>
            </span>
            <a href="logout.php" class="btn btn-outline-light btn-sm rounded-pill px-3">Keluar</a>
        </div>
    </div>
</nav>
