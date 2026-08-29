<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    echo "<script>alert('Anda tidak memiliki akses ke halaman ini!'); location.href='../login.php';</script>";
    exit;
}

if (!isset($_GET['id'])) {
    echo "<script>alert('ID pengaduan tidak ditemukan!'); location.href='data_pengaduan.php';</script>";
    exit;
}

$username = $_SESSION['username'];
$stmt_user = mysqli_prepare($conn, "SELECT nama, foto FROM users WHERE username = ?");
mysqli_stmt_bind_param($stmt_user, "s", $username);
mysqli_stmt_execute($stmt_user);
$result_user = mysqli_stmt_get_result($stmt_user);
$admin = mysqli_fetch_assoc($result_user);
mysqli_stmt_close($stmt_user);
if (!$admin) {
    $admin = ['nama' => 'Admin', 'foto' => ''];
}

$fotoAdmin = !empty($admin['foto']) ? basename($admin['foto']) : '';
$pathFotoAdmin = __DIR__ . '/../asset/img/users/' . $fotoAdmin;
$urlFotoAdmin = '../asset/img/foto.png';
if ($fotoAdmin !== '' && file_exists($pathFotoAdmin)) {
    $urlFotoAdmin = '../asset/img/users/' . $fotoAdmin;
}

$id_pengaduan = intval($_GET['id']);
$query = "SELECT p.*, u.nama AS nama_user FROM pengaduan p JOIN users u ON p.id_user = u.id_user WHERE p.id_pengaduan = $id_pengaduan";
$result = mysqli_query($conn, $query);

if (!$result || mysqli_num_rows($result) < 1) {
    echo "<script>alert('Pengaduan tidak ditemukan!'); location.href='data_pengaduan.php';</script>";
    exit;
}

$pengaduan = mysqli_fetch_assoc($result);
$tanggapan = null;
$cek_tanggapan = mysqli_query($conn, "SELECT * FROM tanggapan WHERE id_pengaduan = $id_pengaduan");
if ($cek_tanggapan && mysqli_num_rows($cek_tanggapan) > 0) {
    $tanggapan = mysqli_fetch_assoc($cek_tanggapan);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pengaduan — ADUMAS Admin</title>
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
        <li><a href="data_pengaduan.php" class="active"><span class="menu-icon">📄</span> <span class="menu-text">Data pengaduan</span></a></li>
        <li><a href="verifikasi.php"><span class="menu-icon">✅</span> <span class="menu-text">Verifikasi</span></a></li>
        <li><a href="tanggapan.php"><span class="menu-icon">💬</span> <span class="menu-text">Tanggapan</span></a></li>
        <li><a href="data_pengguna.php"><span class="menu-icon">👥</span> <span class="menu-text">Pengguna</span></a></li>
        <li><a href="laporan.php"><span class="menu-icon">📊</span> <span class="menu-text">Laporan</span></a></li>
        <li><a href="profil.php"><span class="menu-icon">👤</span> <span class="menu-text">Profil</span></a></li>
    </ul>
</nav>
<div class="overlay" id="overlay"></div>

<main class="main" id="main">
    <a href="data_pengaduan.php" class="back-btn">← Kembali</a>
    
    <section class="page-header">
        <h2>Detail Pengaduan</h2>
        <p>Lihat detail lengkap pengaduan dari masyarakat.</p>
    </section>

    <div class="card">
        <div class="card-header">
            <h3>Informasi Pengaduan</h3>
            <?php if ($pengaduan['status'] === 'proses'): ?>
                <span class="status status-proses">Diproses</span>
            <?php elseif ($pengaduan['status'] === 'selesai'): ?>
                <span class="status status-selesai">Selesai</span>
            <?php else: ?>
                <span class="status status-menunggu">Menunggu</span>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <div class="info-grid" style="margin-bottom:24px;">
                <div class="info-box">
                    <label>Pelapor</label>
                    <p><?= htmlspecialchars($pengaduan['nama_user']); ?></p>
                </div>
                <div class="info-box">
                    <label>Tanggal</label>
                    <p><?= date('d/m/Y', strtotime($pengaduan['tgl_pengaduan'])); ?></p>
                </div>
                <div class="info-box">
                    <label>ID Pengaduan</label>
                    <p>#<?= (int) $pengaduan['id_pengaduan']; ?></p>
                </div>
                <div class="info-box">
                    <label>Lokasi</label>
                    <p><?= !empty($pengaduan['lokasi']) ? htmlspecialchars($pengaduan['lokasi']) : '-'; ?></p>
                </div>
            </div>

            <div style="background:var(--bg-main);border-left:4px solid var(--primary);padding:16px;border-radius:8px;margin-bottom:24px;">
                <strong style="font-size:12px;color:var(--text-muted);text-transform:uppercase;">Isi Laporan:</strong>
                <p style="margin-top:8px;font-size:14px;line-height:1.7;"><?= htmlspecialchars($pengaduan['isi_laporan']); ?></p>
            </div>

            <?php if (!empty($pengaduan['foto'])): ?>
                <div style="margin-bottom:24px;">
                    <label style="display:block;font-size:12px;color:var(--text-muted);margin-bottom:8px;font-weight:600;text-transform:uppercase;">Foto Bukti</label>
                    <a href="../uploads/<?= htmlspecialchars($pengaduan['foto']) ?>" target="_blank">
                        <img style="max-width:100%;max-height:350px;border-radius:12px;border:2px solid var(--border);" src="../uploads/<?= htmlspecialchars($pengaduan['foto']) ?>" alt="Bukti foto">
                    </a>
                </div>
            <?php endif; ?>

            <?php if (!empty($pengaduan['lokasi']) || (!empty($pengaduan['latitude']) && !empty($pengaduan['longitude']))): ?>
                <div style="margin-bottom:24px;">
                    <label style="display:block;font-size:12px;color:var(--text-muted);margin-bottom:8px;font-weight:600;text-transform:uppercase;">Peta Lokasi</label>
                    <iframe src="https://maps.google.com/maps?q=<?= urlencode(!empty($pengaduan['latitude']) && !empty($pengaduan['longitude']) ? $pengaduan['latitude'] . ',' . $pengaduan['longitude'] : $pengaduan['lokasi'] . ', Indonesia') ?>&z=15&output=embed" class="map-frame" title="Peta Lokasi Pengaduan" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                </div>
            <?php endif; ?>

            <?php if ($tanggapan): ?>
                <div style="background:var(--success-subtle);border-radius:12px;padding:16px;border:1px solid var(--success);">
                    <strong style="color:var(--success);font-size:14px;">💬 Tanggapan Petugas</strong>
                    <p style="margin-top:12px;font-size:14px;line-height:1.7;color:var(--text-dark);"><?= htmlspecialchars($tanggapan['tanggapan']); ?></p>
                    <p style="margin-top:12px;font-size:12px;color:var(--text-muted);">Tanggal: <?= date('d/m/Y', strtotime($tanggapan['tgl_tanggapan'])); ?></p>
                </div>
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
</script>

</body>
</html>