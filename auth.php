<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function sudah_login() {
    return isset($_SESSION['id_user']);
}

function wajib_login() {
    if (!sudah_login()) {
        header('Location: login.php');
        exit;
    }
}

function wajib_owner() {
    wajib_login();
    if ($_SESSION['role'] !== 'owner') {
        header('Location: kasir.php');
        exit;
    }
}

function rupiah($angka) {
    return 'Rp ' . number_format((int) $angka, 0, ',', '.');
}

function e($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}
