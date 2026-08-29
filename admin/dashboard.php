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

$total_pengaduan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM pengaduan"))['total'];
$proses_pengaduan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM pengaduan WHERE status = 'proses'"))['total'];
$selesai_pengaduan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM pengaduan WHERE status = 'selesai'"))['total'];
$menunggu_pengaduan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM pengaduan WHERE status = '0'"))['total'];
$total_petugas = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE role = 'petugas'"))['total'];
$total_masyarakat = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE role = 'masyarakat'"))['total'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — ADUMAS Admin</title>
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
        <li><a href="dashboard.php" class="active"><span class="menu-icon">🏠</span> <span class="menu-text">Dashboard</span></a></li>
        <li><a href="data_pengaduan.php"><span class="menu-icon">📄</span> <span class="menu-text">Data pengaduan</span></a></li>
        <li><a href="verifikasi.php"><span class="menu-icon">✅</span> <span class="menu-text">Verifikasi</span></a></li>
        <li><a href="tanggapan.php"><span class="menu-icon">💬</span> <span class="menu-text">Tanggapan</span></a></li>
        <li><a href="data_pengguna.php"><span class="menu-icon">👥</span> <span class="menu-text">Pengguna</span></a></li>
        <li><a href="laporan.php"><span class="menu-icon">📊</span> <span class="menu-text">Laporan</span></a></li>
        <li><a href="profil.php"><span class="menu-icon">👤</span> <span class="menu-text">Profil</span></a></li>
    </ul>
</nav>
<div class="overlay" id="overlay"></div>

<main class="main" id="main">
    <section class="page-header">
        <h2>Dashboard Administrator</h2>
        <p>Selamat datang! Kelola sistem pengaduan masyarakat dengan mudah.</p>
    </section>

    <div class="stats-grid">
        <div class="stat-card primary">
            <div class="stat-icon">📋</div>
            <div class="stat-value"><?= $total_pengaduan ?></div>
            <div class="stat-label">Total Laporan</div>
        </div>
        <div class="stat-card warning">
            <div class="stat-icon">⏳</div>
            <div class="stat-value"><?= $menunggu_pengaduan ?></div>
            <div class="stat-label">Menunggu</div>
        </div>
        <div class="stat-card info">
            <div class="stat-icon">🔄</div>
            <div class="stat-value"><?= $proses_pengaduan ?></div>
            <div class="stat-label">Diproses</div>
        </div>
        <div class="stat-card success">
            <div class="stat-icon">✅</div>
            <div class="stat-value"><?= $selesai_pengaduan ?></div>
            <div class="stat-label">Selesai</div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3>Menu Cepat</h3>
        </div>
        <div class="card-body">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px;">
                <a href="data_pengaduan.php" class="btn btn-primary" style="text-align: center;">📄 Data Pengaduan</a>
                <a href="verifikasi.php" class="btn btn-warning" style="text-align: center;">✅ Verifikasi</a>
                <a href="tanggapan.php" class="btn btn-info" style="text-align: center;">💬 Tanggapan</a>
                <a href="data_pengguna.php" class="btn btn-success" style="text-align: center;">👥 Data Pengguna</a>
                <a href="laporan.php" class="btn btn-secondary" style="text-align: center;">📊 Laporan & Statistik</a>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3>Statistik Pengguna</h3>
        </div>
        <div class="card-body">
            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px;">
                <div class="info-box">
                    <label>Jumlah Petugas</label>
                    <p><?= $total_petugas ?> 👮</p>
                </div>
                <div class="info-box">
                    <label>Jumlah Masyarakat</label>
                    <p><?= $total_masyarakat ?> 👥</p>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
const menuToggle = document.getElementById('menuToggle');
const sidebar = document.getElementById('sidebar');
const main = document.getElementById('main');
const overlay = document.getElementById('overlay');

if (menuToggle && sidebar && overlay) {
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

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && sidebar.classList.contains('mobile-open')) {
            sidebar.classList.remove('mobile-open');
            overlay.classList.remove('show');
        }
    });
}
</script>

</body>
</html>