<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'petugas') {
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
$petugas = mysqli_fetch_assoc($result_user);
mysqli_stmt_close($stmt_user);
if (!$petugas) {
    $petugas = ['nama' => 'Petugas', 'foto' => ''];
}

$fotoUser = !empty($petugas['foto']) ? basename($petugas['foto']) : '';
$pathFotoUser = __DIR__ . '/../asset/img/users/' . $fotoUser;
$urlFotoUser = '../asset/img/foto.png';
if ($fotoUser !== '' && file_exists($pathFotoUser)) {
    $urlFotoUser = '../asset/img/users/' . $fotoUser;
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
<title>Detail Pengaduan - ADUMAS</title>
<style>
:root{
  --blue:#1e40af;
  --blue-light:#3b82f6;
  --yellow:#facc15;
  --bg:#f1f5f9;
  --text:#1e293b;
  --muted:#64748b;
  --white:#ffffff;
  --radius-md:8px;
  --radius-lg:12px;
  --radius-xl:20px;
  --sidebar-width:200px;
  --shadow-soft:0 2px 8px rgba(15,23,42,0.05);
  --shadow-md:0 4px 12px rgba(15,23,42,0.1);
  --shadow-lg:0 10px 30px rgba(15,23,42,0.15);
  --transition:.3s ease;
}

*{
  margin:0;
  padding:0;
  box-sizing:border-box;
}

body{
  font-family:'Segoe UI', Tahoma, sans-serif;
  background:var(--bg);
  color:var(--text);
  min-height:100vh;
  padding-top:50px;
  overflow:auto;
}

a{color:inherit;}

.sidebar{
  position:fixed;
  top:50px;
  left:0;
  width:var(--sidebar-width);
  height:calc(100vh - 50px);
  background: #0f172a;
  border-right:1px solid #dbe3f1;
  padding:12px 10px;
  z-index:1200;
  display:flex;
  flex-direction:column;
  transition:transform var(--transition);
}

.sidebar.closed{transform:translateX(-100%);}

.sidebar-menu{list-style:none;display:flex;flex-direction:column;gap:8px;}

.sidebar-menu a{
  display:flex;
  align-items:center;
  gap:8px;
  padding:10px 12px;
  text-decoration:none;
  border-radius:8px;
  color: white;
  font-weight:600;
  font-size:13px;
  transition:var(--transition);
}

.sidebar-menu a:hover{background:#fef3c7;color:#92400e;}
.sidebar-menu a.active{background:var(--yellow);color:#78350f;box-shadow:0 8px 18px rgba(250, 204, 21, 0.35);}

.menu-emoji{width:20px;text-align:center;font-size:14px;}
.sidebar-footer{margin-top:auto;border-top:1px solid #e2e8f0;padding-top:10px;}

.logout-link{
  display:flex;align-items:center;gap:8px;padding:10px;border-radius:8px;
  text-decoration:none;font-weight:600;font-size:13px;color:#b91c1c;transition:var(--transition);
}
.logout-link:hover{background:#fee2e2;color:#991b1b;}

.topbar{
  position:fixed;top:0;left:0;right:0;height:50px;background:white;
  display:flex;align-items:center;justify-content:space-between;padding:0 14px;
  border-bottom:1px solid #dbe3f1;z-index:1400;
}

.sidebar-toggle{display:none;border:1px solid #cbd5e1;background:white;border-radius:8px;padding:6px 8px;font-size:14px;cursor:pointer;}
.menu-toggle-wrapper{display:flex;flex-direction:column;align-items:center;gap:2px;}
.menu-label{font-size:10px;color:var(--muted);font-weight:600;display:none;}
.brand-box{display:flex;align-items:center;gap:12px;}

.logo-circle{width:32px;height:32px;border-radius:8px;background:var(--blue);color:var(--yellow);display:flex;align-items:center;justify-content:center;font-size:16px;}
.logo-circle img{width:24px;height:24px;}
.brand-title{font-size:14px;font-weight:700;line-height:1.1;color:var(--blue);}
.brand-subtitle{font-size:10px;color:var(--muted);}

.user-panel{display:flex;align-items:center;gap:8px;background:#eff6ff;padding:6px 10px;border-radius:8px;}
.profil{text-decoration:none;}
.user-avatar{width:28px;height:28px;border-radius:50%;object-fit:cover;border:2px solid #bfdbfe;}

.main{margin-left:var(--sidebar-width);padding:20px 24px;z-index:1000;position:relative;max-width:calc(100vw - var(--sidebar-width));}

.page-title{background:linear-gradient(135deg, #1e3a8a 0%, #2563eb 50%, #3b82f6 100%);color:var(--white);border-radius:var(--radius-xl);box-shadow:var(--shadow-lg);padding:28px 32px;position:relative;overflow:hidden;}
.page-title::before{content:'';position:absolute;top:-50%;right:-20%;width:300px;height:300px;background:rgba(255,255,255,0.1);border-radius:50%;}
.page-title::after{content:'';position:absolute;bottom:-30%;right:-10%;width:200px;height:200px;background:rgba(255,255,255,0.05);border-radius:50%;}
.page-title h2{font-size:24px;font-weight:700;position:relative;z-index:1;}
.page-title p{margin-top:10px;color:rgba(255,255,255,0.85);font-size:14px;position:relative;z-index:1;}

.btn-back{
  display:inline-flex;
  align-items:center;
  gap:8px;
  padding:10px 18px;
  border-radius:10px;
  background:var(--blue);
  color:var(--white);
  text-decoration:none;
  font-weight:500;
  font-size:13px;
  transition:var(--transition);
  box-shadow:var(--shadow-soft);
  margin-bottom:16px;
}
.btn-back:hover{background:#1d4ed8;transform:translateY(-2px);box-shadow:var(--shadow-md);}

.panel{background:var(--white);border-radius:var(--radius-xl);box-shadow:var(--shadow-md);overflow:hidden;border:1px solid #e2e8f0;margin-bottom:20px;}
.panel-head{padding:18px 24px;border-bottom:1px solid #e2e8f0;background:linear-gradient(to right, #f8fafc, #ffffff);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;}
.panel-head h3{font-size:16px;font-weight:600;color:var(--text);}
.panel-body{padding:24px;}

.status{display:inline-block;padding:8px 16px;border-radius:20px;font-size:12px;font-weight:600;text-transform:capitalize;}
.status-menunggu{background:#fef3c7;color:#92400e;}
.status-proses{background:#dbeafe;color:#1e40af;}
.status-selesai{background:#dcfce7;color:#166534;}

.detail-grid{display:grid;grid-template-columns:repeat(2, 1fr);gap:16px;margin-bottom:24px;}
.detail-item{background:#f8fafc;border-radius:12px;padding:16px;border:1px solid #e2e8f0;transition:var(--transition);}
.detail-item:hover{background:#fff;box-shadow:var(--shadow-soft);transform:translateY(-2px);}
.detail-item label{display:block;font-size:11px;color:var(--muted);margin-bottom:8px;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;}
.detail-item span{font-size:15px;font-weight:600;color:var(--text);}

.laporan-box{background:linear-gradient(135deg, #f8fafc, #f1f5f9);border-left:4px solid var(--blue);padding:20px;border-radius:12px;margin-bottom:24px;}
.laporan-box strong{display:block;margin-bottom:10px;font-size:14px;color:var(--text);}
.laporan-box p{font-size:14px;line-height:1.7;white-space:pre-wrap;color:#475569;}

.photo{max-width:100%;max-height:350px;border-radius:12px;border:2px solid #e2e8f0;margin-bottom:24px;cursor:pointer;transition:var(--transition);}
.photo:hover{transform:scale(1.02);box-shadow:var(--shadow-md);}

.map-container{margin-bottom:24px;}
.map-container label{display:block;font-size:11px;color:var(--muted);margin-bottom:8px;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;}
.map-frame{width:100%;height:300px;border:0;border-radius:12px;border:2px solid #e2e8f0;}

.tanggapan-box{background:linear-gradient(135deg, #dcfce7, #bbf7d0);border-radius:12px;padding:20px;margin-top:20px;border:1px solid #86efac;}
.tanggapan-box h4{font-size:14px;color:#166534;margin-bottom:10px;display:flex;align-items:center;gap:8px;}
.tanggapan-box p{font-size:14px;line-height:1.7;color:#15803d;}
.tanggapan-box .tgl{margin-top:12px;font-size:12px;color:#64748b;}

@media (max-width:900px){
  .sidebar{transform:translateX(-100%);top:0;height:100vh;z-index:1500;}
  .sidebar.closed{transform:translateX(-100%);}
  .sidebar.open{transform:translateX(0);}
  .sidebar-toggle{display:inline-flex;align-items:center;justify-content:center;}
  .menu-toggle-wrapper{flex-direction:row;gap:6px;}
  .menu-label{display:block;}
  .overlay{position:fixed;inset:0;background:rgba(15,23,42,.3);display:none;z-index:1100;}
  .overlay.show{display:block;}
  .main{margin-left:0;padding:16px;max-width:100vw;}
  .topbar{padding:0 16px;}
  .brand-title{font-size:15px;}
  .brand-subtitle,.user-panel span{display:none;}
  .detail-grid{grid-template-columns:1fr;}
}

@media (max-width:620px){
  .panel-body{padding:16px;}
  .detail-grid{grid-template-columns:1fr;}
  .detail-item{padding:14px;}
  .laporan-box{padding:14px;}
  .page-title{padding:20px 24px;}
  .page-title h2{font-size:20px;}
}
</style>
</head>

<body>
<header class="topbar">
  <div class="brand-box">
    <div class="menu-toggle-wrapper">
      <button class="sidebar-toggle" id="sidebarToggle" type="button" aria-label="Toggle Menu">☰</button>
      <span class="menu-label">Menu</span>
    </div>
    <div class="logo-circle"><img src="../asset/img/logo.png" alt="Logo ADUMAS"></div>
    <div><div class="brand-title">ADUMAS</div><div class="brand-subtitle">Panel Petugas</div></div>
  </div>
  <div class="user-panel">
    <span><a href="profil.php" class="profil"><?= htmlspecialchars($petugas['nama']); ?></a></span>
    <a href="profil.php" class="profil"><img src="<?= htmlspecialchars($urlFotoUser); ?>" alt="Foto Profil" class="user-avatar"></a>
  </div>
</header>

<nav class="sidebar" id="sidebar">
  <ul class="sidebar-menu">
    <li><a href="dashboard.php"><span class="menu-emoji">📊</span> Dashboard</a></li>
    <li><a href="data_pengaduan.php"><span class="menu-emoji">📁</span> Data Pengaduan</a></li>
    <li><a href="verifikasi.php"><span class="menu-emoji">✅</span> Verifikasi</a></li>
    <li><a href="tanggapan.php"><span class="menu-emoji">💬</span> Tanggapan</a></li>
    <li><a href="profil.php"><span class="menu-emoji">👤</span> Profil</a></li>
  </ul>
  <div class="sidebar-footer"><a href="../logout.php" class="logout-link"><span class="menu-emoji">🚪</span> Logout</a></div>
</nav>
<div class="overlay" id="overlay"></div>

<main class="main">
  <a href="data_pengaduan.php" class="btn-back">← Kembali</a>
  <section class="page-title">
    <h2>Detail Pengaduan</h2>
    <p>Lihat detail lengkap pengaduan dari masyarakat.</p>
  </section>
<br>
  <section class="panel">
    <div class="panel-head">
      <h3>Informasi Pengaduan</h3>
      <?php if ($pengaduan['status'] === 'proses'): ?>
        <span class="status status-proses">Diproses</span>
      <?php elseif ($pengaduan['status'] === 'selesai'): ?>
        <span class="status status-selesai">Selesai</span>
      <?php else: ?>
        <span class="status status-menunggu">Menunggu</span>
      <?php endif; ?>
    </div>
    <div class="panel-body">
      <div class="detail-grid">
        <div class="detail-item">
          <label>Pelapor</label>
          <span><?= htmlspecialchars($pengaduan['nama_user']); ?></span>
        </div>
        <div class="detail-item">
          <label>Tanggal</label>
          <span><?= date('d/m/Y', strtotime($pengaduan['tgl_pengaduan'])); ?></span>
        </div>
        <div class="detail-item">
          <label>ID Pengaduan</label>
          <span>#<?= (int) $pengaduan['id_pengaduan']; ?></span>
        </div>
        <div class="detail-item">
          <label>Lokasi</label>
          <span><?= !empty($pengaduan['lokasi']) ? htmlspecialchars($pengaduan['lokasi']) : '-'; ?></span>
        </div>
      </div>

      <div class="laporan-box">
        <strong>Isi Laporan:</strong>
        <p><?= htmlspecialchars($pengaduan['isi_laporan']); ?></p>
      </div>

      <?php if (!empty($pengaduan['foto'])): ?>
        <a href="../uploads/<?= htmlspecialchars($pengaduan['foto']) ?>" target="_blank">
          <img class="photo" src="../uploads/<?= htmlspecialchars($pengaduan['foto']) ?>" alt="Bukti foto">
        </a>
      <?php endif; ?>

      <?php if (!empty($pengaduan['lokasi']) || (!empty($pengaduan['latitude']) && !empty($pengaduan['longitude']))): ?>
        <div class="map-container">
          <label>Peta Lokasi Kejadian</label>
          <iframe src="https://maps.google.com/maps?q=<?= urlencode(!empty($pengaduan['latitude']) && !empty($pengaduan['longitude']) ? $pengaduan['latitude'] . ',' . $pengaduan['longitude'] : $pengaduan['lokasi'] . ', Indonesia') ?>&z=15&output=embed" class="map-frame" title="Peta Lokasi Pengaduan" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
        </div>
      <?php endif; ?>

      <?php if ($tanggapan): ?>
        <div class="tanggapan-box">
          <h4>💬 Tanggapan Petugas</h4>
          <p><?= htmlspecialchars($tanggapan['tanggapan']); ?></p>
          <div class="tgl">Tanggal: <?= date('d/m/Y', strtotime($tanggapan['tgl_tanggapan'])); ?></div>
        </div>
      <?php endif; ?>
    </div>
  </section>
</main>

<script>
(function () {
  var sidebarToggle = document.getElementById('sidebarToggle');
  var sidebar = document.getElementById('sidebar');
  var overlay = document.getElementById('overlay');

  function closeMobileSidebar() {sidebar.classList.remove('open');sidebar.classList.add('closed');overlay.classList.remove('show');}

  if (sidebarToggle) {
    sidebarToggle.addEventListener('click', function () {
      if (window.innerWidth <= 900) {
        if (sidebar.classList.contains('closed')) {
          sidebar.classList.remove('closed');
          sidebar.classList.add('open');
          overlay.classList.add('show');
        } else {
          sidebar.classList.add('closed');
          sidebar.classList.remove('open');
          overlay.classList.remove('show');
        }
      }
    });
  }

  if (overlay) {overlay.addEventListener('click', closeMobileSidebar);}
  window.addEventListener('resize', function () {
    if (window.innerWidth > 900) {sidebar.classList.remove('closed');overlay.classList.remove('show');}
  });
})();
</script>
</body>
</html>