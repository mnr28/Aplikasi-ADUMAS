<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] != 'admin') {
    echo "<script>alert('Anda tidak memiliki akses ke halaman ini!'); location.href='../login.php';</script>";
    exit;
}

$username = $_SESSION['username'];
$stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE username = ?");
mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$admin = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$admin) {
    $admin = ['nama' => 'Admin', 'foto' => ''];
}

$fotoAdmin = !empty($admin['foto']) ? basename($admin['foto']) : '';
$pathFotoAdmin = __DIR__ . '/../asset/img/users/' . $fotoAdmin;
$urlFotoAdmin = '../asset/img/foto.png';
if ($fotoAdmin !== '' && file_exists($pathFotoAdmin)) {
    $urlFotoAdmin = '../asset/img/users/' . $fotoAdmin;
}

$error = '';
$success = '';

if (isset($_GET['id'])) {
    $id_user = intval($_GET['id']);
    $query = "SELECT * FROM users WHERE id_user = $id_user";
    $result = mysqli_query($conn, $query);
    if (mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);
    } else {
        echo "<script>alert('User tidak ditemukan!'); location.href='data_pengguna.php';</script>";
        exit;
    }
} else {
    echo "<script>alert('ID user tidak ditemukan!'); location.href='data_pengguna.php';</script>";
    exit;
}

if (isset($_POST['update'])) {
    $nama = trim($_POST['nama']);
    $username_edit = trim($_POST['username']);
    $password = trim($_POST['password']);
    $telepon = trim($_POST['telepon']);
    $role = trim($_POST['role']);

    $foto_lama = $user['foto'];
    $foto_baru = $foto_lama;

    if (!empty($_FILES['foto']['name'])) {
        $target_dir = "../asset/img/users/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0755, true);
        }
        
        $file_ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $new_filename = $username_edit . '_' . time() . '.' . $file_ext;
        $target_file = $target_dir . $new_filename;
        
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (!in_array($file_ext, $allowed)) {
            $error = "Format foto tidak didukung.";
        } elseif ($_FILES['foto']['size'] > 2000000) {
            $error = "Ukuran foto maksimal 2MB.";
        } else {
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $target_file)) {
                if ($foto_lama && file_exists($target_dir . $foto_lama)) {
                    unlink($target_dir . $foto_lama);
                }
                $foto_baru = $new_filename;
            } else {
                $error = "Gagal upload foto.";
            }
        }
    }

    if (empty($error)) {
        if (!empty($nama) && !empty($username_edit) && !empty($telepon) && !empty($role)) {
            $cek = mysqli_query($conn, "SELECT * FROM users WHERE username = '$username_edit' AND id_user != $id_user");
            if (mysqli_num_rows($cek) > 0) {
                $error = "Username sudah digunakan!";
            } else {
                if (!empty($password)) {
                    $query = "UPDATE users SET nama='$nama', username='$username_edit', password='$password', telp='$telepon', role='$role', foto='$foto_baru' WHERE id_user=$id_user";
                } else {
                    $query = "UPDATE users SET nama='$nama', username='$username_edit', telp='$telepon', role='$role', foto='$foto_baru' WHERE id_user=$id_user";
                }
                if (mysqli_query($conn, $query)) {
                    $success = "Data user berhasil diperbarui!";
                    $query = "SELECT * FROM users WHERE id_user = $id_user";
                    $result = mysqli_query($conn, $query);
                    $user = mysqli_fetch_assoc($result);
                } else {
                    $error = "Terjadi kesalahan saat memperbarui data.";
                }
            }
        } else {
            $error = "Nama, Username, Telepon, dan Role harus diisi.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User — ADUMAS Admin</title>
    <link rel="icon" type="image/x-icon" href="../asset/img/logo.png">
    <link rel="stylesheet" href="admin.css">
</head>
<body>

<header class="topbar">
    <div class="topbar-left">
        <button class="menu-toggle" id="menuToggle" type="button" aria-label="Buka menu" style="cursor:pointer;pointer-events:auto;display:flex;align-items:center;justify-content:center;background:var(--bg-main);border:none;border-radius:8px;width:40px;height:40px;font-size:20px;color:#64748b;z-index:1300;position:relative;">☰</button>
        <div class="brand">
            <div class="brand-logo">🏛️</div>
            <div class="brand-text">
                <h1>ADUMAS</h1>
                <span>Admin Panel</span>
            </div>
        </div>
    </div>
    <div class="topbar-right">
        <a href="profil.php" class="admin-profile">
            <img src="<?= htmlspecialchars($urlFotoAdmin) ?>" alt="Admin">
            <div class="admin-info">
                <span class="name"><?= htmlspecialchars($admin['nama']) ?></span>
                <span class="role">Administrator</span>
            </div>
        </a>
        <a href="../logout.php" class="logout-btn" title="Logout">🚪</a>
    </div>
</header>

<nav class="sidebar" id="sidebar">
    <div class="sidebar-title">Menu Utama</div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php"><span class="menu-icon">🏠</span> <span class="menu-text">Dashboard</span></a></li>
        <li><a href="data_pengaduan.php"><span class="menu-icon">📄</span> <span class="menu-text">Data pengaduan</span></a></li>
        <li><a href="verifikasi.php"><span class="menu-icon">✅</span> <span class="menu-text">Verifikasi</span></a></li>
        <li><a href="tanggapan.php"><span class="menu-icon">💬</span> <span class="menu-text">Tanggapan</span></a></li>
        <li><a href="data_pengguna.php" class="active"><span class="menu-icon">👥</span> <span class="menu-text">Pengguna</span></a></li>
        <li><a href="laporan.php"><span class="menu-icon">📊</span> <span class="menu-text">Laporan</span></a></li>
        <li><a href="profil.php"><span class="menu-icon">👤</span> <span class="menu-text">Profil</span></a></li>
    </ul>
</nav>
<div class="overlay" id="overlay"></div>

<main class="main" id="main">
    <section class="page-header">
        <h2>Edit User</h2>
        <p>Perbarui data user.</p>
    </section>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <div class="card" style="max-width:600px;margin:0 auto;">
        <div class="card-header">
            <h3>Form Edit User</h3>
        </div>
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="nama">Nama Lengkap</label>
                    <input type="text" class="form-control" id="nama" name="nama" value="<?= htmlspecialchars($user['nama']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" class="form-control" id="username" name="username" value="<?= htmlspecialchars($user['username']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="password">Kata Sandi (Kosongkan jika tidak ingin mengubah)</label>
                    <input type="password" class="form-control" id="password" name="password">
                </div>
                <div class="form-group">
                    <label for="telepon">No. Telepon</label>
                    <input type="text" class="form-control" id="telepon" name="telepon" value="<?= htmlspecialchars($user['telp']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="role">Role</label>
                    <select class="form-select" id="role" name="role" required>
                        <option value="masyarakat" <?= $user['role'] == 'masyarakat' ? 'selected' : '' ?>>Masyarakat</option>
                        <option value="petugas" <?= $user['role'] == 'petugas' ? 'selected' : '' ?>>Petugas</option>
                        <option value="admin" <?= $user['role'] == 'admin' ? 'selected' : '' ?>>Admin</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="foto">Foto Profil</label>
                    <?php if (!empty($user['foto'])): ?>
                        <img id="preview-foto" src="../asset/img/users/<?= htmlspecialchars($user['foto']) ?>" alt="Foto" class="preview-avatar">
                    <?php else: ?>
                        <img id="preview-foto" src="../asset/img/foto.png" alt="Preview" class="preview-avatar">
                    <?php endif; ?>
                    <input type="file" class="form-control" id="foto" name="foto" accept="image/*" onchange="previewFoto(this)">
                    <small style="color:var(--text-muted);">Kosongkan jika tidak ingin mengubah foto</small>
                </div>
                <div style="display:flex;gap:10px;flex-wrap:wrap;">
                    <button type="submit" name="update" class="btn btn-primary">Perbarui Data</button>
                    <a href="data_pengguna.php" class="btn btn-secondary">Kembali</a>
                </div>
            </form>
        </div>
    </div>
</main>

<script>
const menuToggle = document.getElementById('menuToggle');
const sidebar = document.getElementById('sidebar');
const main = document.getElementById('main');
const overlay = document.getElementById('overlay');

menuToggle.addEventListener('click', () => {
    if (window.innerWidth <= 992) {
        sidebar.classList.toggle('mobile-open');
        overlay.classList.toggle('show');
    } else {
        sidebar.classList.toggle('collapsed');
        main.classList.toggle('expanded');
    }
});

overlay.addEventListener('click', () => {
    sidebar.classList.remove('mobile-open');
    overlay.classList.remove('show');
});

window.addEventListener('resize', () => {
    if (window.innerWidth > 992) {
        sidebar.classList.remove('mobile-open');
        overlay.classList.remove('show');
    }
});

function previewFoto(input) {
    var preview = document.getElementById('preview-foto');
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
        }
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

</body>
</html>