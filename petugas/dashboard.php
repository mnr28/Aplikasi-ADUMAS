   <?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] != 'petugas') {
    echo "<script>
        alert('Anda tidak memiliki akses!');
        location.href='../login.php';
    </script>";
    exit;
}

$username = $_SESSION['username'] ?? '';

$stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE username = ?");
mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$petugas = mysqli_fetch_assoc($result);

// fallback biar gak error
if (!$petugas) {
    $petugas = ['nama' => 'User'];
}

$fotoUser = !empty($petugas['foto']) ? basename($petugas['foto']) : '';
$pathFotoUser = __DIR__ . '/../asset/img/users/' . $fotoUser;
$urlFotoUser = '../asset/img/foto.png';
if ($fotoUser !== '' && file_exists($pathFotoUser)) {
    $urlFotoUser = '../asset/img/users/' . $fotoUser;
}

$stats = [
    'total' => 0,
    'menunggu' => 0,
    'proses' => 0,
    'selesai' => 0
];

$statQuery = mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = '0' THEN 1 ELSE 0 END) AS menunggu,
        SUM(CASE WHEN status = 'proses' THEN 1 ELSE 0 END) AS proses,
        SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) AS selesai
    FROM pengaduan"
);

if ($statQuery) {
    $statRow = mysqli_fetch_assoc($statQuery);
    if ($statRow) {
        $stats['total'] = (int) ($statRow['total'] ?? 0);
        $stats['menunggu'] = (int) ($statRow['menunggu'] ?? 0);
        $stats['proses'] = (int) ($statRow['proses'] ?? 0);
        $stats['selesai'] = (int) ($statRow['selesai'] ?? 0);
    }
}

$pengaduanList = [];
$listQuery = mysqli_query(
    $conn,
    "SELECT p.id_pengaduan, p.tgl_pengaduan, p.isi_laporan, p.foto, p.status, p.lokasi, p.latitude, p.longitude, u.nama
    FROM pengaduan p
    JOIN users u ON p.id_user = u.id_user
    ORDER BY p.tgl_pengaduan DESC"
);

if ($listQuery) {
    while ($row = mysqli_fetch_assoc($listQuery)) {
        $pengaduanList[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Petugas - ADUMAS</title>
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
  --radius-lg:16px;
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
body.sidebar-open {
  overflow:hidden;
  position:fixed;
  width:100%;
}

a{
  color:inherit;
}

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

.sidebar.closed{
  transform:translateX(-100%);
}

.sidebar-menu{
  list-style:none;
  display:flex;
  flex-direction:column;
  gap:8px;
}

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

.sidebar-menu a:hover{
  background:#fef3c7;
  color:#92400e;
}

.sidebar-menu a.active{
  background:var(--yellow);
  color:#78350f;
  box-shadow:0 8px 18px rgba(250, 204, 21, 0.35);
}

.menu-emoji{
  width:20px;
  text-align:center;
  font-size:14px;
}

.sidebar-footer{
  margin-top:auto;
  border-top:1px solid #e2e8f0;
  padding-top:10px;
}

.logout-link{
  display:flex;
  align-items:center;
  gap:8px;
  padding:10px;
  border-radius:8px;
  text-decoration:none;
  font-weight:600;
  font-size:13px;
  color:#b91c1c;
  transition:var(--transition);
}

.logout-link:hover{
  background:#fee2e2;
  color:#991b1b;
}

.topbar{
  position:fixed;
  top:0;
  left:0;
  right:0;
  height:50px;
  background: white;
  display:flex;
  align-items:center;
  justify-content:space-between;
  padding:0 14px;
  border-bottom:1px solid #dbe3f1;
  z-index:1400;
}

.sidebar-toggle{
  display:none;
  border:1px solid #cbd5e1;
  background:var(--white);
  border-radius:8px;
  padding:6px 8px;
  font-size:14px;
  cursor:pointer;
}
.menu-toggle-wrapper{display:flex;flex-direction:column;align-items:center;gap:2px;}
.menu-label{font-size:10px;color:var(--muted);font-weight:600;display:none;}

.brand-box{
  display:flex;
  align-items:center;
  gap:12px;
}

.logo-circle{
  width:32px;
  height:32px;
  border-radius:8px;
  background:var(--blue);
  color:var(--yellow);
  display:flex;
  align-items:center;
  justify-content:center;
  font-size:16px;
}

.logo-circle img{
  width:24px;
  height:24px;
}

.brand-title{
  font-size:14px;
  font-weight:700;
  line-height:1.1;
  color:var(--blue);
}

.brand-subtitle{
  font-size:10px;
  color:var(--muted);
}

.user-panel{
  display:flex;
  align-items:center;
  gap:8px;
  background:#eff6ff;
  padding:6px 10px;
  border-radius:8px;
}

.profil {
  text-decoration: none;
}

.user-avatar{
  width:28px;
  height:28px;
  border-radius:50%;
  object-fit:cover;
  border:2px solid #bfdbfe;
}

.main{
  margin-left:var(--sidebar-width);
  padding:20px 24px;
  z-index:1000;
  position:relative;
  max-width:calc(100vw - var(--sidebar-width));
}

.welcome-card{
  background:linear-gradient(135deg, #1e3a8a 0%, #2563eb 50%, #3b82f6 100%);
  color:var(--white);
  border-radius:var(--radius-xl);
  box-shadow:var(--shadow-lg);
  padding:28px 32px;
  position:relative;
  overflow:hidden;
}

.welcome-card::before{
  content:'';
  position:absolute;
  top:-50%;
  right:-20%;
  width:300px;
  height:300px;
  background:rgba(255,255,255,0.1);
  border-radius:50%;
}

.welcome-card::after{
  content:'';
  position:absolute;
  bottom:-30%;
  right:-10%;
  width:200px;
  height:200px;
  background:rgba(255,255,255,0.05);
  border-radius:50%;
}

.welcome-card h2{
  font-size:24px;
  font-weight:700;
  position:relative;
  z-index:1;
}

.welcome-card p{
  margin-top:10px;
  color:rgba(255,255,255,0.85);
  font-size:14px;
  position:relative;
  z-index:1;
}

.stats-grid{
  display:grid;
  grid-template-columns:repeat(4, 1fr);
  gap:20px;
  margin-top:24px;
}

.stat-card{
  background:var(--white);
  border-radius:var(--radius-lg);
  padding:20px;
  box-shadow:var(--shadow-soft);
  border:1px solid #e2e8f0;
  transition:var(--transition);
  position:relative;
  overflow:hidden;
}

.stat-card::before{
  content:'';
  position:absolute;
  top:0;
  left:0;
  width:4px;
  height:100%;
  border-radius:var(--radius-lg) 0 0 var(--radius-lg);
}

.stat-card.total::before{background:var(--blue);}
.stat-card.menunggu::before{background:#f59e0b;}
.stat-card.proses::before{background:#3b82f6;}
.stat-card.selesai::before{background:#10b981;}

.stat-card:hover{
  transform:translateY(-4px);
  box-shadow:var(--shadow-md);
}

.stat-top{
  display:flex;
  align-items:center;
  justify-content:space-between;
  margin-bottom:12px;
}

.stat-emoji{
  width:48px;
  height:48px;
  border-radius:12px;
  display:flex;
  align-items:center;
  justify-content:center;
  font-size:24px;
}

.stat-card.total .stat-emoji{background:#eff6ff;}
.stat-card.menunggu .stat-emoji{background:#fef3c7;}
.stat-card.proses .stat-emoji{background:#dbeafe;}
.stat-card.selesai .stat-emoji{background:#dcfce7;}

.stat-value{
  font-size:32px;
  font-weight:700;
  color:var(--text);
  line-height:1;
}

.stat-label{
  font-size:13px;
  color:var(--muted);
  font-weight:500;
}

.panel{
  margin-top:24px;
  background:var(--white);
  border-radius:var(--radius-xl);
  box-shadow:var(--shadow-md);
  overflow:hidden;
  border:1px solid #e2e8f0;
}

.panel-head{
  padding:18px 24px;
  display:flex;
  flex-wrap:wrap;
  gap:16px;
  align-items:center;
  justify-content:space-between;
  border-bottom:1px solid #e2e8f0;
  background:linear-gradient(to right, #f8fafc, #ffffff);
}

.panel-head h3{font-size:16px;font-weight:600;color:var(--text);}

.controls{
  display:flex;
  flex-wrap:wrap;
  gap:12px;
  align-items:center;
}

.controls .input-search{
  width:100%;
  max-width:240px;
}

input[type="search"],
select{
  border:1px solid #e2e8f0;
  border-radius:8px;
  background:#fff;
  padding:10px 14px;
  min-height:38px;
  font-size:13px;
  outline:none;
  transition:var(--transition);
  width:100%;
  box-sizing:border-box;
}

input[type="search"]:focus,
select:focus{
  border-color:var(--blue-light);
  box-shadow:0 0 0 3px rgba(59,130,246,0.15);
}

.btn-reset{
  border:none;
  border-radius:8px;
  padding:10px 18px;
  min-height:38px;
  background:var(--blue);
  color:#fff;
  font-weight:600;
  font-size:13px;
  cursor:pointer;
  transition:var(--transition);
  display:inline-flex;
  align-items:center;
  justify-content:center;
}

.btn-reset:hover{
  background:#1d4ed8;
  transform:translateY(-1px);
  box-shadow:var(--shadow-md);
}

.table-wrap{
  overflow:auto;
  padding:0 16px 16px;
}

table{
  width:100%;
  border-collapse:collapse;
  min-width:700px;
}

th,td{
  padding:14px 16px;
  border-bottom:1px solid #e2e8f0;
  vertical-align:middle;
  font-size:13px;
  text-align:left;
}

th{
  background:#f8fafc;
  color:var(--muted);
  font-size:11px;
  font-weight:600;
  text-transform:uppercase;
  letter-spacing:0.5px;
  border-bottom:2px solid #e2e8f0;
}

tbody tr{
  transition:var(--transition);
}

tbody tr:hover{
  background:#f8fafc;
}

.status{
  display:inline-block;
  padding:6px 12px;
  border-radius:20px;
  font-size:11px;
  font-weight:600;
  text-transform:capitalize;
}

.status-menunggu{background:#fef3c7;color:#92400e;}
.status-proses{background:#dbeafe;color:#1e40af;}
.status-selesai{background:#dcfce7;color:#166534;}

.thumb{width:52px;height:52px;object-fit:cover;border-radius:10px;border:2px solid #f1f5f9;transition:var(--transition);}
.thumb:hover{transform:scale(1.1);}

.btn-detail{
  display:inline-block;
  padding:8px 14px;
  border-radius:8px;
  background:linear-gradient(135deg, #3b82f6, #2563eb);
  color:#fff;
  text-decoration:none;
  font-size:12px;
  font-weight:500;
  transition:var(--transition);
  border:none;
  cursor:pointer;
  box-shadow:0 2px 4px rgba(59,130,246,0.3);
}

.btn-detail:hover{
  background:linear-gradient(135deg, #2563eb, #1d4ed8);
  transform:translateY(-1px);
  box-shadow:0 4px 8px rgba(59,130,246,0.4);
}

.btn-map{background:linear-gradient(135deg, #0ea5e9, #0284c7);margin-top:6px;font-size:11px;padding:6px 10px;}
.btn-map:hover{background:linear-gradient(135deg, #0284c7, #0369a1);}

.empty-row{
  text-align:center;
  color:var(--muted);
  font-style:italic;
  font-size:13px;
}

.modal-overlay{
  position:fixed;
  inset:0;
  background:rgba(15, 23, 42, 0.7);
  display:none;
  align-items:center;
  justify-content:center;
  padding:20px;
  z-index:1500;
  backdrop-filter:blur(4px);
  animation:fadeIn 0.2s ease;
}

@keyframes fadeIn{
  from{opacity:0;}
  to{opacity:1;}
}

.modal-overlay.show{
  display:flex;
}

.modal-card{
  width:100%;
  max-width:540px;
  background:var(--white);
  border-radius:var(--radius-xl);
  box-shadow:var(--shadow-lg);
  overflow:hidden;
  animation:slideUp 0.3s ease;
}

@keyframes slideUp{
  from{transform:translateY(20px);opacity:0;}
  to{transform:translateY(0);opacity:1;}
}

.modal-head{
  padding:16px 20px;
  background:linear-gradient(135deg, var(--blue), #3b82f6);
  color:#fff;
  display:flex;
  align-items:center;
  justify-content:space-between;
  font-size:15px;
  font-weight:600;
}

.modal-body{
  padding:18px;
  display:grid;
  gap:12px;
  font-size:13px;
  color:var(--text);
}

.modal-body p{
  margin:0;
  line-height:1.5;
}

.modal-body strong{
  color:var(--text);
  font-weight:600;
}

.map-frame{
  width:100%;
  height:280px;
  border:0;
  border-radius:8px;
  border:1px solid #e2e8f0;
  margin-top:8px;
}

.modal-close{
  border:none;
  background:transparent;
  color:#fff;
  font-size:22px;
  cursor:pointer;
  padding:0;
  line-height:1;
  opacity:0.8;
  transition:opacity 0.2s;
}

.modal-close:hover{
  opacity:1;
}

@media (max-width:1100px){
  .stats-grid{
    grid-template-columns:repeat(2, 1fr);
  }
}

@media (max-width:900px){
  .sidebar{
    transform:translateX(-100%);
    top:0;
    height:100vh;
    z-index:1500;
  }

  .sidebar.closed{
    transform:translateX(-100%);
  }

  .sidebar.open{
    transform:translateX(0);
  }

  .sidebar-toggle{
    display:inline-flex;
    align-items:center;
    justify-content:center;
  }

  .menu-toggle-wrapper{
    flex-direction:row;
    gap:6px;
  }

  .menu-label{
    display:block;
  }

  .overlay{
    position:fixed;
    inset:0;
    background:rgba(15,23,42,.3);
    display:none;
    z-index:1100;
  }

  .overlay.show{
    display:block;
  }

  @media (min-width:901px){
    .overlay.show{
      display:none;
    }
  }

  .main{
    margin-left:0;
    padding:16px;
    max-width:100vw;
  }

  .topbar{
    padding:0 16px;
  }

  .brand-title{
    font-size:15px;
  }

  .brand-subtitle{
    display:none;
  }

  .user-panel span{
    display:none;
  }
}

@media (max-width:620px){
  .stats-grid{
    grid-template-columns:1fr;
    gap:16px;
  }

  .stat-card{
    padding:16px;
    display:flex;
    align-items:center;
    justify-content:space-between;
  }

  .stat-top{
    margin-bottom:0;
    gap:16px;
  }

  .stat-emoji{
    width:40px;
    height:40px;
    font-size:20px;
  }

  .stat-value{
    font-size:28px;
  }

  .stat-label{
    font-size:12px;
  }

  .panel-head{
    flex-direction:column;
    align-items:stretch;
    padding:14px 16px;
  }

  .panel-head h3{
    text-align:center;
    margin-bottom:8px;
  }

  .controls{
    flex-direction:column;
    gap:10px;
  }

  input[type="search"],
  select,
  .btn-reset{
    width:100%;
    min-width:unset;
  }

  .table-wrap{
    padding:0 12px 12px;
  }

  th, td{
    padding:10px 8px;
    font-size:12px;
  }

  .thumb{
    width:40px;
    height:40px;
  }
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
    <div>
      <div class="brand-title">ADUMAS</div>
      <div class="brand-subtitle">Panel Petugas</div>
    </div>
  </div>
  <div class="user-panel">
    <span><a href="../petugas/profil.php" class="profil"><?= htmlspecialchars($petugas['nama']); ?></a></span>
    <a href="../petugas/profil.php" class="profil"><img id="preview-foto" src="<?= htmlspecialchars($urlFotoUser); ?>" alt="Foto Profil" class="user-avatar"></a>
  </div>
</header>

<nav class="sidebar" id="sidebar">
  <ul class="sidebar-menu">
    <li><a href="dashboard.php" class="active"><span class="menu-emoji">📊</span> Dashboard</a></li>
    <li><a href="data_pengaduan.php"><span class="menu-emoji">📁</span> Data Pengaduan</a></li>
    <li><a href="verifikasi.php"><span class="menu-emoji">✅</span> Verifikasi</a></li>
    <li><a href="tanggapan.php"><span class="menu-emoji">💬</span> Tanggapan</a></li>
    <li><a href="profil.php"><span class="menu-emoji">👤</span> Profil</a></li>
  </ul>

  <div class="sidebar-footer">
    <a href="../logout.php" class="logout-link"><span class="menu-emoji">🚪</span> Logout</a>
  </div>
</nav>
<div class="overlay" id="overlay"></div>

<main class="main">
  <section class="welcome-card">
    <h2>Selamat Datang, <?= htmlspecialchars($petugas['nama']); ?></h2>
    <p>Kelola dan pantau laporan masyarakat dengan mudah dan cepat.</p>
  </section>

  <section class="stats-grid">
    <article class="stat-card total">
      <div class="stat-top">
        <span class="stat-emoji">📊</span>
        <span class="stat-value"><?= $stats['total']; ?></span>
      </div>
      <div class="stat-label">Jumlah Pengaduan</div>
    </article>
    <article class="stat-card menunggu">
      <div class="stat-top">
        <span class="stat-emoji">⏳</span>
        <span class="stat-value"><?= $stats['menunggu']; ?></span>
      </div>
      <div class="stat-label">Menunggu</div>
    </article>
    <article class="stat-card proses">
      <div class="stat-top">
        <span class="stat-emoji">🔄</span>
        <span class="stat-value"><?= $stats['proses']; ?></span>
      </div>
      <div class="stat-label">Diproses</div>
    </article>
    <article class="stat-card selesai">
      <div class="stat-top">
        <span class="stat-emoji">✅</span>
        <span class="stat-value"><?= $stats['selesai']; ?></span>
      </div>
      <div class="stat-label">Selesai</div>
    </article>
  </section>

  <section class="panel">
    <div class="panel-head">
      <h3>Data Pengaduan Terbaru</h3>
      <div class="controls">
        <input type="search" id="searchInput" class="input-search" placeholder="Cari nama pelapor atau isi laporan...">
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
            <th>Tanggal</th>
            <th>Nama Pelapor</th>
            <th>Laporan</th>
            <th>Foto</th>
            <th>Lokasi</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody id="pengaduanTableBody">
          <?php if (empty($pengaduanList)): ?>
            <tr>
              <td colspan="8" class="empty-row">Belum ada data pengaduan.</td>
            </tr>
          <?php else: ?>
            <?php $no = 1; foreach ($pengaduanList as $item): ?>
              <?php
              $statusRaw = $item['status'] ?? '0';
              $statusClass = 'status-menunggu';
              $statusText = 'Menunggu';
              if ($statusRaw === 'proses') {
                  $statusClass = 'status-proses';
                  $statusText = 'Diproses';
              } elseif ($statusRaw === 'selesai') {
                  $statusClass = 'status-selesai';
                  $statusText = 'Selesai';
              }
              ?>
              <tr data-status="<?= strtolower($statusText); ?>">
                <td><?= $no++; ?></td>
                <td><?= date('d/m/Y', strtotime($item['tgl_pengaduan'])); ?></td>
                <td><?= htmlspecialchars($item['nama']); ?></td>
                <td><?= htmlspecialchars(mb_strimwidth($item['isi_laporan'], 0, 90, '...')); ?></td>
                <td>
                  <?php if (!empty($item['foto'])): ?>
                    <a href="../uploads/<?= htmlspecialchars($item['foto']) ?>" target="_blank">
                      <img class="thumb" src="../uploads/<?= htmlspecialchars($item['foto']) ?>" alt="Bukti foto">
                    </a>
                  <?php else: ?>
                    -
                  <?php endif; ?>
                </td>
                <td><?= !empty($item['lokasi']) ? htmlspecialchars($item['lokasi']) : '-'; ?>
                <br>
                <?php if (!empty($item['lokasi']) || (!empty($item['latitude']) && !empty($item['longitude']))): ?>
                    <button
                      type="button"
                      class="btn-detail btn-map map-btn"
                      data-lokasi="<?= htmlspecialchars($item['lokasi'] ?? '-', ENT_QUOTES); ?>"
                      data-lat="<?= htmlspecialchars($item['latitude'] ?? '', ENT_QUOTES); ?>"
                      data-lng="<?= htmlspecialchars($item['longitude'] ?? '', ENT_QUOTES); ?>"
                    >
                      🗺️ Lihat Peta
                    </button>
                  <?php endif; ?>
                </td>
                <td><span class="status <?= $statusClass; ?>"><?= $statusText; ?></span></td>
                <td>
                  <button
                    type="button"
                    class="btn-detail detail-trigger"
                    data-id="<?= (int) $item['id_pengaduan']; ?>"
                    data-nama="<?= htmlspecialchars($item['nama'], ENT_QUOTES); ?>"
                    data-tanggal="<?= date('d/m/Y', strtotime($item['tgl_pengaduan'])); ?>"
                    data-status="<?= $statusText; ?>"
                    data-laporan="<?= htmlspecialchars($item['isi_laporan'], ENT_QUOTES); ?>"
                    data-lokasi="<?= htmlspecialchars($item['lokasi'] ?? '-', ENT_QUOTES); ?>"
                    data-lat="<?= htmlspecialchars($item['latitude'] ?? '', ENT_QUOTES); ?>"
                    data-lng="<?= htmlspecialchars($item['longitude'] ?? '', ENT_QUOTES); ?>"
                  >
                    Detail Pengaduan
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</main>

<div class="modal-overlay" id="detailModal">
  <div class="modal-card">
    <div class="modal-head">
      <h4>Detail Pengaduan</h4>
      <button class="modal-close" type="button" id="closeModalBtn">&times;</button>
    </div>
    <div class="modal-body">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
        <p><strong>ID:</strong> <span id="modalId">-</span></p>
        <p><strong>Tanggal:</strong> <span id="modalTanggal">-</span></p>
      </div>
      <p><strong>Pelapor:</strong> <span id="modalNama">-</span></p>
      <p><strong>Lokasi:</strong> <span id="modalLokasi">-</span></p>
      <p><strong>Status:</strong> <span id="modalStatus">-</span></p>
      <div>
        <strong>Isi Laporan:</strong>
        <p id="modalLaporan" style="margin-top:6px;color:var(--muted);">-</p>
      </div>
      <iframe id="modalMapFrame" class="map-frame" title="Peta Lokasi" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
      <a href="#" class="btn-detail" id="detailLink" style="text-align:center;margin-top:8px;">Lihat Detail Lengkap</a>
    </div>
  </div>
</div>

<div class="modal-overlay" id="mapModal">
  <div class="modal-card">
    <div class="modal-head">
      <h4>Peta Lokasi</h4>
      <button class="modal-close" type="button" id="closeMapModalBtn">&times;</button>
    </div>
    <div class="modal-body">
      <p style="margin-bottom:12px;"><strong>Lokasi:</strong> <span id="mapLokasiText">-</span></p>
      <iframe id="mapModalFrame" class="map-frame" title="Peta Lokasi Pengaduan" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
    </div>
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
  var tableBody = document.getElementById('pengaduanTableBody');
  var detailButtons = document.querySelectorAll('.detail-trigger');
  var mapButtons = document.querySelectorAll('.map-btn');
  var detailModal = document.getElementById('detailModal');
  var mapModal = document.getElementById('mapModal');
  var closeModalBtn = document.getElementById('closeModalBtn');
  var closeMapModalBtn = document.getElementById('closeMapModalBtn');

  function closeMobileSidebar() {
    sidebar.classList.remove('open');
    sidebar.classList.add('closed');
    overlay.classList.remove('show');
  }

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

  if (overlay) {
    overlay.addEventListener('click', closeMobileSidebar);
  }

  window.addEventListener('resize', function () {
    if (window.innerWidth > 900) {
      sidebar.classList.remove('closed');
      overlay.classList.remove('show');
    }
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
      var isVisible = matchKeyword && matchStatus;
      row.style.display = isVisible ? '' : 'none';
    });
  }

  if (searchInput) {
    searchInput.addEventListener('input', applyFilters);
  }

  if (statusFilter) {
    statusFilter.addEventListener('change', applyFilters);
  }

  if (resetFilterBtn) {
    resetFilterBtn.addEventListener('click', function () {
      searchInput.value = '';
      statusFilter.value = '';
      applyFilters();
    });
  }

  detailButtons.forEach(function (button) {
    if (button.classList.contains('map-btn')) {
      return;
    }
    button.addEventListener('click', function () {
      var id = button.getAttribute('data-id') || '-';
      var nama = button.getAttribute('data-nama') || '-';
      var tanggal = button.getAttribute('data-tanggal') || '-';
      var status = button.getAttribute('data-status') || '-';
      var laporan = button.getAttribute('data-laporan') || '-';
      var lokasi = button.getAttribute('data-lokasi') || '-';
      var lat = button.getAttribute('data-lat') || '';
      var lng = button.getAttribute('data-lng') || '';
      var mapUrl = '';
      var mapFrame = document.getElementById('modalMapFrame');

      document.getElementById('modalId').textContent = id;
      document.getElementById('modalNama').textContent = nama;
      document.getElementById('modalTanggal').textContent = tanggal;
      document.getElementById('modalStatus').textContent = status;
      document.getElementById('modalLokasi').textContent = lokasi;
      document.getElementById('modalLaporan').textContent = laporan;
      document.getElementById('detailLink').setAttribute('href', 'detail_pengaduan.php?id=' + id);
      if (lat !== '' && lng !== '') {
        mapUrl = 'https://maps.google.com/maps?q=' + encodeURIComponent(lat + ',' + lng) + '&z=15&output=embed';
        mapFrame.style.display = 'block';
      } else {
        if (lokasi !== '-') {
          mapUrl = 'https://maps.google.com/maps?q=' + encodeURIComponent(lokasi) + '&z=15&output=embed';
          mapFrame.style.display = 'block';
        } else {
          mapFrame.style.display = 'none';
        }
      }
      if (mapUrl !== '') {
        mapFrame.setAttribute('src', mapUrl);
      } else {
        mapFrame.setAttribute('src', '');
      }

      detailModal.classList.add('show');
    });
  });

  mapButtons.forEach(function (button) {
    button.addEventListener('click', function () {
      var lokasi = button.getAttribute('data-lokasi') || '-';
      var lat = button.getAttribute('data-lat') || '';
      var lng = button.getAttribute('data-lng') || '';
      var mapUrl = '';
      var mapFrame = document.getElementById('mapModalFrame');

      document.getElementById('mapLokasiText').textContent = lokasi;
      if (lat !== '' && lng !== '') {
        mapUrl = 'https://maps.google.com/maps?q=' + encodeURIComponent(lat + ',' + lng) + '&z=15&output=embed';
      } else if (lokasi !== '-') {
        mapUrl = 'https://maps.google.com/maps?q=' + encodeURIComponent(lokasi) + '&z=15&output=embed';
      }

      mapFrame.setAttribute('src', mapUrl);
      mapModal.classList.add('show');
    });
  });

  if (closeModalBtn) {
    closeModalBtn.addEventListener('click', function () {
      detailModal.classList.remove('show');
    });
  }

  if (detailModal) {
    detailModal.addEventListener('click', function (event) {
      if (event.target === detailModal) {
        detailModal.classList.remove('show');
      }
    });
  }

  if (closeMapModalBtn) {
    closeMapModalBtn.addEventListener('click', function () {
      mapModal.classList.remove('show');
    });
  }

  if (mapModal) {
    mapModal.addEventListener('click', function (event) {
      if (event.target === mapModal) {
        mapModal.classList.remove('show');
      }
    });
  }
})();
</script>
</body>
</html>

