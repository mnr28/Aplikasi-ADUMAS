<?php
session_start();
include 'koneksi.php';

if (isset($_POST['daftar'])) {
    $nama = trim($_POST['nama']);
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $telp = trim($_POST['telp']);
    $role = 'masyarakat';
    
    $foto = '';
    if (!empty($_FILES['foto']['name'])) {
        $target_dir = "../asset/img/users/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0755, true);
        }
        
        $file_ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $new_filename = $username . '_' . time() . '.' . $file_ext;
        $target_file = $target_dir . $new_filename;
        
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (in_array($file_ext, $allowed) && $_FILES['foto']['size'] <= 2000000) {
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $target_file)) {
                $foto = $new_filename;
            }
        }
    }

    if (!empty($nama) && !empty($username) && !empty($password) && !empty($telp)) {
        $stmt_check = mysqli_prepare($conn, "SELECT * FROM users WHERE username = ?");
        mysqli_stmt_bind_param($stmt_check, "s", $username);
        mysqli_stmt_execute($stmt_check);
        $result_check = mysqli_stmt_get_result($stmt_check);

        if (mysqli_num_rows($result_check) == 0) {
            $stmt = mysqli_prepare($conn, "INSERT INTO users (nama, username, password, telp, role, foto) VALUES (?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "ssssss", $nama, $username, $password, $telp, $role, $foto);

            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['success'] = "Pendaftaran berhasil! Silakan login.";
                header("Location: ../login.php");
                exit();
            } else {
                $_SESSION['error'] = "Pendaftaran gagal: " . mysqli_error($conn);
                header("Location: ../daftar.php");
                exit();
            }

            mysqli_stmt_close($stmt);
        } else {
            $_SESSION['error'] = "Username sudah digunakan!";
            header("Location: ../daftar.php");
            exit();
        }

        mysqli_stmt_close($stmt_check);

    } else {
        $_SESSION['error'] = "Semua field harus diisi.";
        header("Location: ../daftar.php");
        exit();
    }
}
?>
