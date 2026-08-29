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

if (isset($_POST['daftar'])) {
    $nama = trim($_POST['nama']);
    $username_regist = trim($_POST['username']);
    $password = trim($_POST['password']);
    $telepon = trim($_POST['telepon']);
    $role = trim($_POST['role']);

    $foto = null;
    if (!empty($_FILES['foto']['name'])) {
        $target_dir = "../asset/img/users/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0755, true);
        }
        
        $file_ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $new_filename = $username_regist . '_' . time() . '.' . $file_ext;
        $target_file = $target_dir . $new_filename;
        
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (in_array($file_ext, $allowed) && $_FILES['foto']['size'] <= 2000000) {
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $target_file)) {
                $foto = $new_filename;
            }
        }
    }

    if (!empty($nama) && !empty($username_regist) && !empty($password) && !empty($telepon) && !empty($role)) {
        $cek = mysqli_query($conn, "SELECT * FROM users WHERE username = '$username_regist'");
        if (mysqli_num_rows($cek) > 0) {
            $error = "Username sudah digunakan!";
        } else {
            $query = "INSERT INTO users (nama, username, password, telp, role, foto) VALUES ('$nama', '$username_regist', '$password', '$telepon', '$role', '$foto')";
            if (mysqli_query($conn, $query)) {
                $success = "Registrasi berhasil!";
            } else {
                $error = "Terjadi kesalahan saat registrasi.";
            }
        }
    } else {
        $error = "Semua field harus diisi.";
    }
}

$query_users = "SELECT * FROM users ORDER BY role, id_user DESC";
$result_users = mysqli_query($conn, $query_users);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pengguna — ADUMAS Admin</title>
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
        <h2>Data Pengguna</h2>
        <p>Kelola semua pengguna sistem dan tambah pengguna baru.</p>
    </section>

    <div class="card">
        <div class="card-header">
            <h3>Tambah Pengguna Baru</h3>
        </div>
        <div class="card-body">
            <?php if($error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if($success): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" style="display:grid;grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:16px;">
                <div class="form-group">
                    <label for="nama">Nama Lengkap</label>
                    <input type="text" id="nama" name="nama" placeholder="Masukkan nama" required>
                </div>

                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" placeholder="Masukkan username" required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Masukkan password" required>
                </div>

                <div class="form-group">
                    <label for="telp">No. Telepon</label>
                    <input type="text" id="telp" name="telepon" placeholder="Masukkan nomor telepon" required>
                </div>

                <div class="form-group">
                    <label for="role">Role</label>
                    <select id="role" name="role" required>
                        <option value="">-- Pilih Role --</option>
                        <option value="masyarakat">Masyarakat</option>
                        <option value="petugas">Petugas</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="foto">Foto Profil</label>
                    <input type="file" id="foto" name="foto" accept="image/*">
                </div>

                <div style="grid-column: 1 / -1; display: flex; gap: 12px; justify-content: flex-start;">
                    <button type="submit" name="daftar" class="btn btn-primary">Daftar Pengguna</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3>Daftar Pengguna</h3>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Foto</th>
                        <th>Nama Lengkap</th>
                        <th>Username</th>
                        <th>Telepon</th>
                        <th>Role</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $no = 1;
                    if (mysqli_num_rows($result_users) > 0) {
                        mysqli_data_seek($result_users, 0);
                        while ($row = mysqli_fetch_assoc($result_users)) {
                            $roleClass = $row['role'] == 'admin' ? 'status-menunggu' : ($row['role'] == 'petugas' ? 'status-proses' : 'status-selesai');
                            $foto = !empty($row['foto']) ? "../asset/img/users/".$row['foto'] : "";
                            $fotoHtml = $foto ? "<img src='{$foto}' alt='Foto' style='width:40px;height:40px;border-radius:50%;object-fit:cover;border:2px solid var(--primary);'>" : "<img src='../asset/img/foto.png' alt='Foto' style='width:40px;height:40px;border-radius:50%;object-fit:cover;border:2px solid var(--primary);'>";
                            echo "<tr>
                                <td>{$no}</td>
                                <td>{$fotoHtml}</td>
                                <td>".htmlspecialchars($row['nama'])."</td>
                                <td>".htmlspecialchars($row['username'])."</td>
                                <td>".htmlspecialchars($row['telp'])."</td>
                                <td><span class='status {$roleClass}'>".ucfirst($row['role'])."</span></td>
                                <td>
                                    <a href='edit_user.php?id={$row['id_user']}' class='btn btn-warning btn-sm'>Edit</a>
                                    <a href='hapus_user.php?id={$row['id_user']}' class='btn btn-danger btn-sm' onclick=\"return confirm('Yakin hapus?')\">Hapus</a>
                                </td>
                            </tr>";
                            $no++;
                        }
                    } else {
                        echo "<tr><td colspan='7' class='empty-row'>Tidak ada data pengguna.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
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
</script>

</body>
</html>