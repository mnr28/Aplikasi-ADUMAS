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
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$user) {
    $user = [
        'nama' => 'Admin',
        'username' => $username,
        'telp' => '-',
        'foto' => ''
    ];
}

$fotoUser = !empty($user['foto']) ? basename($user['foto']) : '';
$pathFotoUser = __DIR__ . '/../asset/img/users/' . $fotoUser;
$urlFotoUser = '../asset/img/foto.png';
if ($fotoUser !== '' && file_exists($pathFotoUser)) {
    $urlFotoUser = '../asset/img/users/' . $fotoUser;
}

$edit_mode = isset($_GET['edit']) && $_GET['edit'] == '1';

if (isset($_POST['update'])) {
    $nama = trim($_POST['nama']);
    $telp = trim($_POST['telp']);
    $password = trim($_POST['password']);
    $error = '';

    $foto_lama = $user['foto'];
    $foto_baru = $foto_lama;

    if (!empty($_FILES['foto']['name'])) {
        $target_dir = "../asset/img/users/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0755, true);
        }
        
        $file_ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $new_filename = $username . '_' . time() . '.' . $file_ext;
        $target_file = $target_dir . $new_filename;
        
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (!in_array($file_ext, $allowed)) {
            $error = "Format foto tidak didukung. Gunakan JPG, PNG, GIF, atau WebP.";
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
        if (empty($nama) || empty($telp)) {
            $error = "Nama dan telepon harus diisi.";
        } else {
            $update_query = "UPDATE users SET nama = ?, telp = ?, foto = ?";
            $params = [$nama, $telp, $foto_baru];
            $types = "sss";

            if (!empty($password)) {
                $update_query .= ", password = ?";
                $params[] = $password;
                $types .= "s";
            }

            $update_query .= " WHERE username = ?";
            $params[] = $username;
            $types .= "s";

            $stmt_update = mysqli_prepare($conn, $update_query);
            mysqli_stmt_bind_param($stmt_update, $types, ...$params);
            if (mysqli_stmt_execute($stmt_update)) {
                echo "<script>alert('Profil berhasil diperbarui!'); location.href='profil.php';</script>";
            } else {
                $error = "Gagal memperbarui profil.";
            }
            mysqli_stmt_close($stmt_update);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil — ADUMAS Admin</title>
    <link rel="icon" type="image/x-icon" href="../asset/img/logo.png">
    <link rel="stylesheet" href="admin.css">
</head>
<body>

<header class="topbar">
    <div class="topbar-left">
        <button class="menu-toggle" id="menuToggle" type="button" aria-label="Buka menu" style="cursor:pointer;pointer-events:auto;display:flex;align-items:center;justify-content:center;background:var(--bg-main);border:none;border-radius:8px;width:40px;height:40px;font-size:20px;color:#64748b;z-index:1300;position:relative;">☰</button>
        <div class="brand">
            <div class="brand-logo"><img src="../asset/img/logo.png" alt="Logo"></div>
            <div class="brand-text">
                <h1>ADUMAS</h1>
                <span>Admin Panel</span>
            </div>
        </div>
    </div>
    <div class="topbar-right">
        <a href="profil.php" class="admin-profile">
            <img src="<?= htmlspecialchars($urlFotoUser) ?>" alt="Admin">
            <div class="admin-info">
                <span class="name"><?= htmlspecialchars($user['nama']) ?></span>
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
        <li><a href="data_pengguna.php"><span class="menu-icon">👥</span> <span class="menu-text">Pengguna</span></a></li>
        <li><a href="laporan.php"><span class="menu-icon">📊</span> <span class="menu-text">Laporan</span></a></li>
        <li><a href="profil.php" class="active"><span class="menu-icon">👤</span> <span class="menu-text">Profil</span></a></li>
    </ul>
</nav>
<div class="overlay" id="overlay"></div>

<main class="main" id="main">
    <section class="page-header">
        <h2>Profil Admin</h2>
        <p>Kelola informasi akun Anda.</p>
    </section>

    <div class="card">
        <div class="card-body">
            <?php if (!empty($error)): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if (!$edit_mode): ?>
                <div style="text-align:center;margin-bottom:24px;">
                    <img src="<?= htmlspecialchars($urlFotoUser) ?>" alt="Foto Profil" style="width:140px;height:140px;border-radius:50%;object-fit:cover;border:4px solid var(--primary);box-shadow:var(--shadow-lg);">
                </div>

                <div class="info-grid">
                    <div class="info-box">
                        <label>Nama</label>
                        <p><?= htmlspecialchars($user['nama']) ?></p>
                    </div>

                    <div class="info-box">
                        <label>Username</label>
                        <p><?= htmlspecialchars($user['username']) ?></p>
                    </div>

                    <div class="info-box">
                        <label>Telepon</label>
                        <p><?= htmlspecialchars($user['telp']) ?></p>
                    </div>

                    <div class="info-box">
                        <label>Role</label>
                        <p><span class="status status-proses">Admin</span></p>
                    </div>
                </div>

                <a href="profil.php?edit=1" class="btn btn-primary">Edit Profil</a>
            <?php else: ?>
                <form method="post" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="nama">Nama</label>
                        <input type="text" id="nama" name="nama" value="<?= htmlspecialchars($user['nama']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" value="<?= htmlspecialchars($user['username']) ?>" readonly>
                    </div>

                    <div class="form-group">
                        <label for="telp">Telepon</label>
                        <input type="text" id="telp" name="telp" value="<?= htmlspecialchars($user['telp']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="password">Password Baru (Opsional)</label>
                        <input type="password" id="password" name="password" placeholder="Kosongkan jika tidak ingin mengubah">
                    </div>

                    <div class="form-group">
                        <label for="foto">Foto Profil</label>
                        <input type="file" id="foto" name="foto" accept="image/*" onchange="previewFoto(this)">
                        <input type="hidden" name="foto_lama" value="<?= htmlspecialchars($user['foto'] ?? '') ?>">
                        <div id="preview-container" style="margin-top:12px;">
                            <?php 
                                $foto_edit_exists = !empty($user['foto']) && file_exists(__DIR__ . '/../asset/img/users/' . $user['foto']);
                            ?>
                            <?php if ($foto_edit_exists): ?>
                                <img id="preview-foto" src="../asset/img/users/<?= htmlspecialchars($user['foto']) ?>" alt="Preview" style="width:100px;height:100px;border-radius:50%;object-fit:cover;border:2px solid var(--primary);">
                            <?php else: ?>
                                <img id="preview-foto" src="../asset/img/foto.png" alt="Preview" style="width:100px;height:100px;border-radius:50%;object-fit:cover;border:2px solid var(--primary);display:none;">
                            <?php endif; ?>
                        </div>
                    </div>

                    <div style="display:flex;gap:12px;">
                        <a href="profil.php" class="btn btn-secondary">Batal</a>
                        <button type="submit" name="update" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            <?php endif; ?>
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