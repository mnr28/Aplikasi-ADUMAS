<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] != 'petugas') {
    echo "<script>
        alert('Anda tidak memiliki akses ke halaman ini!');
        location.href='../login.php';
    </script>";
    exit;
}

if (isset($_GET['verif'])) {
    $id_pengaduan = intval($_GET['verif']);
    $update = mysqli_query($conn, "UPDATE pengaduan SET status='proses' WHERE id_pengaduan=$id_pengaduan");
    if ($update && mysqli_affected_rows($conn) > 0) {
        echo "<script>alert('Pengaduan berhasil diverifikasi!'); location.href='tanggapan.php';</script>";
    } else {
        echo "<script>alert('Gagal verifikasi pengaduan!'); location.href='verifikasi.php';</script>";
    }
    exit;
}

if (isset($_GET['selesai'])) {
    $id_pengaduan = intval($_GET['selesai']);
    $update = mysqli_query($conn, "UPDATE pengaduan SET status='selesai' WHERE id_pengaduan=$id_pengaduan");
    if ($update && mysqli_affected_rows($conn) > 0) {
        echo "<script>alert('Pengaduan telah diselesaikan!'); location.href='tanggapan.php';</script>";
    } else {
        echo "<script>alert('Gagal menyelesaikan pengaduan!'); location.href='verifikasi.php';</script>";
    }
    exit;
}

$username = $_SESSION['username'];

$stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE username = ?");
mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$petugas = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$petugas) {
    $petugas = ['nama' => 'User', 'foto' => ''];
}

$fotoUser = !empty($petugas['foto']) ? basename($petugas['foto']) : '';
$pathFotoUser = __DIR__ . '/../asset/img/users/' . $fotoUser;
$urlFotoUser = '../asset/img/foto.png';
if ($fotoUser !== '' && file_exists($pathFotoUser)) {
    $urlFotoUser = '../asset/img/users/' . $fotoUser;
}

$result = mysqli_query($conn, "SELECT p.*, u.nama FROM pengaduan p JOIN users u ON p.id_user = u.id_user ORDER BY p.id_pengaduan DESC");
$pengaduanList = [];
while ($row = mysqli_fetch_assoc($result)) {
    $pengaduanList[] = $row;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Verifikasi Pengaduan - ADUMAS</title>
<style>
:root{
  --blue:#1e40af;
  --yellow:#facc15;
  --bg:#f1f5f9;
  --text:#1e293b;
  --muted:#64748b;
  --white:#ffffff;
  --radius-md:8px;
  --radius-lg:12px;
  --sidebar-width:200px;
  --shadow-soft:0 2px 8px rgba(15,23,42,0.05);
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

.page-title{background:linear-gradient(135deg, #1e3a8a, #2563eb);color:var(--white);border-radius:var(--radius-lg);box-shadow:var(--shadow-soft);padding:24px 28px;margin-bottom:20px;}
.page-title h2{font-size:22px;font-weight:600;}
.page-title p{margin-top:8px;color:#dbeafe;font-size:14px;}

.panel{background:var(--white);border-radius:var(--radius-lg);box-shadow:var(--shadow-soft);overflow:hidden;border:1px solid #e2e8f0;}
.panel-head{padding:16px 20px;display:flex;flex-wrap:wrap;gap:12px;align-items:center;justify-content:space-between;border-bottom:1px solid #e2e8f0;background:#f8fafc;}
.panel-head h3{font-size:15px;font-weight:600;color:var(--text);}
.controls{display:flex;flex-wrap:wrap;gap:10px;align-items:center;}
.input-search{width:100%;max-width:220px;}
input[type="search"],select{border:1px solid #cbd5e1;border-radius:6px;background:#fff;padding:8px 10px;min-height:34px;font-size:13px;outline:none;transition:var(--transition);width:100%;box-sizing:border-box;}
input[type="search"]:focus,select:focus{border-color:#93c5fd;box-shadow:0 0 0 2px rgba(59,130,246,0.15);}
.btn-reset{border:none;border-radius:6px;padding:8px 12px;min-height:34px;background:var(--blue);color:#fff;font-weight:600;font-size:13px;cursor:pointer;transition:var(--transition);}
.btn-reset:hover{background:#1d4ed8;}

.table-wrap{overflow:auto;padding:0 16px 16px;}
table{width:100%;border-collapse:collapse;min-width:800px;}

th,td{padding:12px 14px;border-bottom:1px solid #e2e8f0;vertical-align:middle;font-size:13px;text-align:left;}
th{background:#f1f5f9;color:var(--text);font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:0.3px;border-bottom:2px solid #cbd5e1;}
tbody tr{transition:var(--transition);}
tbody tr:hover{background:#f8fafc;}

.thumb{width:48px;height:48px;object-fit:cover;border-radius:8px;border:1px solid #e2e8f0;}

.status{display:inline-block;padding:5px 10px;border-radius:6px;font-size:11px;font-weight:600;text-transform:capitalize;}
.status-menunggu{background:#fef9c3;color:#854d0e;}
.status-proses{background:#dbeafe;color:#1e40af;}
.status-selesai{background:#dcfce7;color:#166534;}

.btn-action{display:inline-block;padding:7px 12px;border-radius:6px;text-decoration:none;font-size:12px;font-weight:500;transition:var(--transition);border:none;cursor:pointer;margin-right:4px;margin-bottom:4px;}
.btn-verif{background:#f59e0b;color:#fff;}
.btn-verif:hover{background:#d97706;}
.btn-selesai{background:#10b981;color:#fff;}
.btn-selesai:hover{background:#059669;}
.btn-hapus{background:#dc2626;color:#fff;}
.btn-hapus:hover{background:#b91c1c;}
.btn-map{background:#0ea5e9;color:#fff;font-size:11px;padding:5px 10px;}
.btn-map:hover{background:#0284c7;}

.empty-row{text-align:center;color:var(--muted);font-style:italic;font-size:13px;padding:30px;}

.modal-overlay{position:fixed;inset:0;background:rgba(15, 23, 42, 0.6);display:none;align-items:center;justify-content:center;padding:20px;z-index:1500;backdrop-filter:blur(2px);}
.modal-overlay.show{display:flex;}
.modal-card{width:100%;max-width:500px;background:var(--white);border-radius:var(--radius-lg);box-shadow:0 20px 40px rgba(0,0,0,0.15);overflow:hidden;}
.modal-head{padding:14px 18px;background:var(--blue);color:#fff;display:flex;align-items:center;justify-content:space-between;font-size:15px;font-weight:600;}
.modal-body{padding:18px;display:grid;gap:12px;font-size:13px;color:var(--text);}
.modal-body p{margin:0;line-height:1.5;}
.modal-body strong{color:var(--text);font-weight:600;}
.map-frame{width:100%;height:280px;border:0;border-radius:8px;border:1px solid #e2e8f0;margin-top:8px;}
.modal-close{border:none;background:transparent;color:#fff;font-size:22px;cursor:pointer;padding:0;line-height:1;opacity:0.8;transition:opacity 0.2s;}
.modal-close:hover{opacity:1;}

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
}

@media (max-width:620px){
  .panel-head{flex-direction:column;align-items:stretch;}
  .panel-head h3{text-align:center;margin-bottom:8px;}
  .controls{flex-direction:column;gap:8px;}
  input[type="search"],select,.btn-reset{width:100%;min-width:unset;}
  .table-wrap{padding:0 12px 12px;}
  th, td{padding:10px 8px;font-size:12px;}
  .thumb{width:36px;height:36px;}
  .btn-action{display:block;text-align:center;}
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
    <li><a href="verifikasi.php" class="active"><span class="menu-emoji">✅</span> Verifikasi</a></li>
    <li><a href="tanggapan.php"><span class="menu-emoji">💬</span> Tanggapan</a></li>
    <li><a href="profil.php"><span class="menu-emoji">👤</span> Profil</a></li>
  </ul>
  <div class="sidebar-footer"><a href="../logout.php" class="logout-link"><span class="menu-emoji">🚪</span> Logout</a></div>
</nav>
<div class="overlay" id="overlay"></div>

<main class="main">
  <section class="page-title">
    <h2>Verifikasi Pengaduan</h2>
    <p>Kelola dan verifikasi pengaduan dari masyarakat.</p>
  </section>

  <section class="panel">
    <div class="panel-head">
      <h3>Daftar Pengaduan</h3>
      <div class="controls">
        <input type="search" id="searchInput" class="input-search" placeholder="Cari pelapor atau laporan...">
        <select id="statusFilter">
          <option value="">Semua status</option>
          <option value="menunggu">Menunggu</option>
          <option value="diproses">Diproses</option>
          <option value="selesai">Selesai</option>
        </select>
        <button class="btn-reset" id="resetFilterBtn" type="button">Reset</button>
      </div>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>No</th>
            <th>Nama</th>
            <th>Tanggal</th>
            <th>Laporan</th>
            <th>Lokasi</th>
            <th>Foto</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($pengaduanList)): ?>
            <tr><td colspan="8" class="empty-row">Belum ada data pengaduan.</td></tr>
          <?php else: ?>
            <?php $no = 1; foreach ($pengaduanList as $row): ?>
              <?php
              $statusRaw = $row['status'] ?? '0';
              $statusClass = 'status-menunggu';
              $statusText = 'Menunggu';
              if ($statusRaw === 'proses') {$statusClass = 'status-proses';$statusText = 'Diproses';}
              elseif ($statusRaw === 'selesai') {$statusClass = 'status-selesai';$statusText = 'Selesai';}
              ?>
              <tr data-status="<?= strtolower($statusText); ?>">
                <td><?= $no++; ?></td>
                <td><?= htmlspecialchars($row['nama']); ?></td>
                <td><?= date('d/m/Y', strtotime($row['tgl_pengaduan'])); ?></td>
                <td><?= htmlspecialchars(mb_strimwidth($row['isi_laporan'], 0, 60, '...')); ?></td>
                <td>
                  <?php if(!empty($row['lokasi'])): ?>
                    <?= htmlspecialchars($row['lokasi']); ?>
                    <?php if(!empty($row['latitude']) && !empty($row['longitude'])): ?>
                      <button type="button" class="btn-action btn-map map-btn" data-lokasi="<?= htmlspecialchars($row['lokasi'] ?? '-', ENT_QUOTES); ?>" data-lat="<?= htmlspecialchars($row['latitude'] ?? '', ENT_QUOTES); ?>" data-lng="<?= htmlspecialchars($row['longitude'] ?? '', ENT_QUOTES); ?>">🗺️</button>
                    <?php endif; ?>
                  <?php else: ?>-<?php endif; ?>
                </td>
                <td>
                  <?php if($row['foto']): ?><a href="../uploads/<?= htmlspecialchars($row['foto']) ?>" target="_blank"><img class="thumb" src="../uploads/<?= htmlspecialchars($row['foto']) ?>" alt="foto"></a><?php else: ?>-<?php endif; ?>
                </td>
                <td><span class="status <?= $statusClass; ?>"><?= $statusText; ?></span></td>
                <td>
                  <?php if($row['status'] == '0'): ?>
                    <a href="?verif=<?= $row['id_pengaduan'] ?>" class="btn-action btn-verif" onclick="return confirm('Verifikasi pengaduan ini?')">Verifikasi</a>
                  <?php elseif($row['status'] == 'proses'): ?>
                    <a href="?selesai=<?= $row['id_pengaduan'] ?>" class="btn-action btn-selesai" onclick="return confirm('Tandai pengaduan sebagai selesai?')">Selesai</a>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</main>

<div class="modal-overlay" id="mapModal">
  <div class="modal-card">
    <div class="modal-head"><h4>Peta Lokasi</h4><button class="modal-close" type="button" id="closeMapModalBtn">&times;</button></div>
    <div class="modal-body">
      <p style="margin-bottom:12px;"><strong>Lokasi:</strong> <span id="mapLokasiText">-</span></p>
      <iframe id="mapModalFrame" class="map-frame" title="Peta Lokasi Pengaduan" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
    </div>
  </div>
</div>

<script>
(function () {
  var sidebarToggle = document.getElementById('sidebarToggle');
  var sidebar = document.getElementById('sidebar');
  var overlay = document.getElementById('overlay');
  var searchInput = document.getElementById('searchInput');
  var statusFilter = document.getElementById('statusFilter');
  var resetFilterBtn = document.getElementById('resetFilterBtn');
  var tableBody = document.querySelector('tbody');
  var mapButtons = document.querySelectorAll('.map-btn');
  var mapModal = document.getElementById('mapModal');
  var closeMapModalBtn = document.getElementById('closeMapModalBtn');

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

  function applyFilters() {
    var keyword = (searchInput.value || '').toLowerCase();
    var selectedStatus = (statusFilter.value || '').toLowerCase();
    var rows = tableBody.querySelectorAll('tr[data-status]');
    rows.forEach(function (row) {
      var rowText = row.textContent.toLowerCase();
      var rowStatus = (row.getAttribute('data-status') || '').toLowerCase();
      var matchKeyword = rowText.indexOf(keyword) !== -1;
      var matchStatus = selectedStatus === '' || rowStatus === selectedStatus;
      row.style.display = (matchKeyword && matchStatus) ? '' : 'none';
    });
  }

  if (searchInput) {searchInput.addEventListener('input', applyFilters);}
  if (statusFilter) {statusFilter.addEventListener('change', applyFilters);}
  if (resetFilterBtn) {resetFilterBtn.addEventListener('click', function () {searchInput.value = '';statusFilter.value = '';applyFilters();});}

  mapButtons.forEach(function (button) {
    button.addEventListener('click', function () {
      var lokasi = button.getAttribute('data-lokasi') || '-';
      var lat = button.getAttribute('data-lat') || '';
      var lng = button.getAttribute('data-lng') || '';
      var mapUrl = '';
      var mapFrame = document.getElementById('mapModalFrame');
      document.getElementById('mapLokasiText').textContent = lokasi;
      if (lat !== '' && lng !== '') {mapUrl = 'https://maps.google.com/maps?q=' + encodeURIComponent(lat + ',' + lng) + '&z=15&output=embed';}
      else if (lokasi !== '-') {mapUrl = 'https://maps.google.com/maps?q=' + encodeURIComponent(lokasi) + '&z=15&output=embed';}
      mapFrame.setAttribute('src', mapUrl);
      mapModal.classList.add('show');
    });
  });

  if (closeMapModalBtn) {closeMapModalBtn.addEventListener('click', function () {mapModal.classList.remove('show');});}
  if (mapModal) {mapModal.addEventListener('click', function (event) {if (event.target === mapModal) {mapModal.classList.remove('show');}});}
})();
</script>
</body>
</html>