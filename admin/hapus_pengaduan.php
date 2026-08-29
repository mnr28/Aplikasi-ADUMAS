<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] != 'admin') {
    echo "<script>
        alert('Anda tidak memiliki akses ke halaman ini!');
        location.href='../login.php';
    </script>";
    exit;
}

if (isset($_GET['id'])) {
    $id_pengaduan = intval($_GET['id']);

    mysqli_query($conn, "DELETE FROM tanggapan WHERE id_pengaduan = $id_pengaduan");

    $query = "DELETE FROM pengaduan WHERE id_pengaduan = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $id_pengaduan);

    if (mysqli_stmt_execute($stmt)) {
        echo "<script>alert('Pengaduan berhasil dihapus!'); location.href='verifikasi.php';</script>";
    } else {
        echo "<script>alert('Gagal menghapus pengaduan!'); location.href='verifikasi.php';</script>";
    }

    mysqli_stmt_close($stmt);
} else {
    echo "<script>alert('ID pengaduan tidak ditemukan!'); location.href='verifikasi.php';</script>";
}

mysqli_close($conn);
?>
