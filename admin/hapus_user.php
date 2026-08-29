<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] != 'admin') {
    echo "<script>
        alert('Akses ditolak! Halaman ini hanya untuk admin.');
        location.href='../login.php';
    </script>";
    exit;
}

if (isset($_GET['id'])) {
    $id_user = intval($_GET['id']);

    if ($id_user == $_SESSION['id_user']) {
        echo "<script>alert('Anda tidak dapat menghapus akun sendiri!'); location.href='data_pengguna.php';</script>";
        exit;
    }

    $cek = mysqli_query($conn, "SELECT * FROM users WHERE id_user = $id_user");
    if (mysqli_num_rows($cek) == 0) {
        echo "<script>alert('User tidak ditemukan!'); location.href='data_pengguna.php';</script>";
        exit;
    }

    $query = "DELETE FROM users WHERE id_user = $id_user";
    if (mysqli_query($conn, $query)) {
        echo "<script>alert('User berhasil dihapus!'); location.href='data_pengguna.php';</script>";
    } else {
        echo "<script>alert('Gagal menghapus user!'); location.href='data_pengguna.php';</script>";
    }
} else {
    echo "<script>alert('ID user tidak ditemukan!'); location.href='data_pengguna.php';</script>";
}

mysqli_close($conn);
?>
