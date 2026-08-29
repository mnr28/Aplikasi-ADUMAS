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

if (isset($_POST['kirim_tanggapan'])) {
    $id_pengaduan = intval($_POST['id_pengaduan']);
    $tanggapan = trim($_POST['tanggapan']);
    
    if (!empty($tanggapan) && $id_pengaduan > 0) {
        $cek = mysqli_query($conn, "SELECT * FROM tanggapan WHERE id_pengaduan = $id_pengaduan");
        if (mysqli_num_rows($cek) > 0) {
            mysqli_query($conn, "UPDATE tanggapan SET tanggapan = '$tanggapan', tgl_tanggapan = NOW() WHERE id_pengaduan = $id_pengaduan");
        } else {
            $username = $_SESSION['username'];
            $petugas = mysqli_query($conn, "SELECT id_user FROM users WHERE username = '$username'");
            $petugasData = mysqli_fetch_assoc($petugas);
            $id_petugas = $petugasData['id_user'];
            mysqli_query($conn, "INSERT INTO tanggapan (id_pengaduan, id_petugas, tanggapan, tgl_tanggapan) VALUES ($id_pengaduan, $id_petugas, '$tanggapan', NOW())");
        }
        echo "<script>alert('Tanggapan berhasil dikirim!'); location.href='tanggapan.php';</script>";
        exit;
    }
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

$autoFillData = null;
if (isset($_GET['id']) && intval($_GET['id']) > 0) {
    $id_pengaduan = intval($_GET['id']);
    $stmt = mysqli_prepare($conn, "SELECT p.*, u.nama AS nama_user FROM pengaduan p JOIN users u ON p.id_user = u.id_user WHERE p.id_pengaduan = ?");
    mysqli_stmt_bind_param($stmt, "i", $id_pengaduan);
    mysqli_stmt_execute($stmt);
    $resultAuto = mysqli_stmt_get_result($stmt);
    if ($row = mysqli_fetch_assoc($resultAuto)) {
        $autoFillData = $row;
    }
    mysqli_stmt_close($stmt);
}

$petugasNama = $petugas['nama'] ?? 'Petugas';

$query = "SELECT p.*, u.nama AS nama_user, t.tanggapan, t.tgl_tanggapan 
          FROM pengaduan p 
          JOIN users u ON p.id_user = u.id_user 
          LEFT JOIN tanggapan t ON p.id_pengaduan = t.id_pengaduan
          WHERE p.status IN ('0', 'proses', 'selesai')
          ORDER BY 
            CASE p.status 
                WHEN '0' THEN 1 
                WHEN 'proses' THEN 2 
                WHEN 'selesai' THEN 3 
            END, p.tgl_pengaduan DESC";
$result = mysqli_query($conn, $query);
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
<title>Tanggapan - ADUMAS</title>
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

.panel{background:var(--white);border-radius:var(--radius-xl);box-shadow:var(--shadow-md);overflow:hidden;border:1px solid #e2e8f0;margin-bottom:20px;}
.panel-head{padding:18px 24px;border-bottom:1px solid #e2e8f0;background:linear-gradient(to right, #f8fafc, #ffffff);}
.panel-head h3{font-size:16px;font-weight:600;color:var(--text);}

.table-wrap{overflow:auto;padding:0 16px 16px;}
table{width:100%;border-collapse:collapse;min-width:800px;}

th,td{padding:14px 16px;border-bottom:1px solid #e2e8f0;vertical-align:middle;font-size:13px;text-align:left;}
th{background:#f8fafc;color:var(--muted);font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;border-bottom:2px solid #e2e8f0;}
tbody tr{transition:var(--transition);}
tbody tr:hover{background:#f8fafc;}

.thumb{width:52px;height:52px;object-fit:cover;border-radius:10px;border:2px solid #f1f5f9;transition:var(--transition);}
.thumb:hover{transform:scale(1.1);}

.status{display:inline-block;padding:8px 14px;border-radius:20px;font-size:11px;font-weight:600;text-transform:capitalize;}
.status-menunggu{background:#fef3c7;color:#92400e;}
.status-proses{background:#dbeafe;color:#1e40af;}
.status-selesai{background:#dcfce7;color:#166534;}

.btn-action{display:inline-flex;align-items:center;gap:6px;padding:10px 16px;border-radius:10px;background:linear-gradient(135deg, #8b5cf6, #7c3aed);color:#fff;text-decoration:none;font-size:12px;font-weight:500;transition:var(--transition);border:none;cursor:pointer;box-shadow:0 2px 8px rgba(139, 92, 246, 0.3);}
.btn-action:hover{background:linear-gradient(135deg, #7c3aed, #6d28d9);transform:translateY(-2px);box-shadow:0 4px 12px rgba(139, 92, 246, 0.4);}

.btn-map{background:linear-gradient(135deg, #0ea5e9, #0284c7);padding:8px 10px;font-size:11px;}
.btn-map:hover{background:linear-gradient(135deg, #0284c7, #0369a1);}

.map-frame{width:100%;height:300px;border:0;border-radius:12px;border:2px solid #e2e8f0;margin-top:8px;}

.empty-row{text-align:center;color:var(--muted);font-style:italic;font-size:13px;padding:30px;}

.modal-overlay{position:fixed;inset:0;background:rgba(15, 23, 42, 0.7);display:none;align-items:center;justify-content:center;padding:20px;z-index:1500;backdrop-filter:blur(4px);animation:fadeIn 0.2s ease;}
@keyframes fadeIn{from{opacity:0;}to{opacity:1;}}
.modal-overlay.show{display:flex;}

.modal-card{width:100%;max-width:640px;max-height:90vh;background:var(--white);border-radius:var(--radius-xl);box-shadow:var(--shadow-lg);overflow:hidden;animation:slideUp 0.3s ease;display:flex;flex-direction:column;}
@keyframes slideUp{from{transform:translateY(20px);opacity:0;}to{transform:translateY(0);opacity:1;}}

.modal-head{padding:18px 24px;background:linear-gradient(135deg, var(--blue), #3b82f6);color:#fff;display:flex;align-items:center;justify-content:space-between;font-size:16px;font-weight:600;flex-shrink:0;}
.modal-head h4{display:flex;align-items:center;gap:10px;}
.modal-close{border:none;background:transparent;color:#fff;font-size:24px;cursor:pointer;padding:0;line-height:1;opacity:0.8;transition:opacity 0.2s;}
.modal-close:hover{opacity:1;}

.modal-body{padding:24px;font-size:14px;color:var(--text);overflow-y:auto;flex:1;}

.detail-grid{display:grid;grid-template-columns:repeat(2, 1fr);gap:16px;margin-bottom:20px;}
.detail-item{background:#f8fafc;border-radius:12px;padding:16px;border:1px solid #e2e8f0;}
.detail-item label{display:block;font-size:11px;color:var(--muted);margin-bottom:8px;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;}
.detail-item span{font-size:15px;font-weight:600;color:var(--text);}

.laporan-box{background:linear-gradient(135deg, #f8fafc, #f1f5f9);border-left:4px solid var(--blue);padding:18px;border-radius:12px;margin-bottom:20px;}
.laporan-box p{font-size:14px;line-height:1.7;white-space:pre-wrap;color:#475569;}

.photo{max-width:100%;max-height:250px;border-radius:12px;border:2px solid #e2e8f0;margin-bottom:20px;display:block;}

.tanggapan-lama{background:linear-gradient(135deg, #dcfce7, #bbf7d0);border-radius:12px;padding:16px;margin-bottom:20px;border:1px solid #86efac;}
.tanggapan-lama h5{font-size:12px;color:#166534;margin-bottom:10px;display:flex;align-items:center;gap:8px;}
.tanggapan-lama p{font-size:14px;line-height:1.6;color:#15803d;}
.tanggapan-lama .tgl{margin-top:10px;font-size:12px;color:#64748b;}

.tanggapan-form{margin-top:20px;background:#f8fafc;border-radius:16px;padding:20px;border:1px solid #e2e8f0;flex-shrink:0;}
.tanggapan-form h5{font-size:15px;color:var(--text);margin-bottom:16px;font-weight:600;}
.tanggapan-form textarea{width:100%;border:2px solid #e2e8f0;border-radius:12px;padding:16px;font-family:inherit;font-size:14px;resize:none;min-height:120px;max-height:200px;outline:none;transition:var(--transition);background:#fff;color:var(--text);line-height:1.6;}
.tanggapan-form textarea::placeholder{color:#94a3b8;}
.tanggapan-form textarea:focus{border-color:var(--blue-light);box-shadow:0 0 0 4px rgba(59,130,246,0.15);background:#fff;}

.btn-kirim{width:100%;background:linear-gradient(135deg, var(--blue), #3b82f6);color:#fff;border:none;border-radius:12px;padding:14px 24px;font-weight:600;font-size:15px;cursor:pointer;margin-top:16px;transition:var(--transition);box-shadow:0 4px 12px rgba(30, 64, 175, 0.3);}
.btn-kirim:hover{background:linear-gradient(135deg, #1d4ed8, #2563eb);transform:translateY(-2px);box-shadow:0 6px 16px rgba(30, 64, 175, 0.4);}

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
  .table-wrap{padding:0 12px 12px;}
  th, td{padding:10px 8px;font-size:12px;}
  .thumb{width:40px;height:40px;}
  .modal-card{max-width:100%;}
  .modal-body{padding:16px;}
  .detail-grid{grid-template-columns:1fr;}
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
    <li><a href="tanggapan.php" class="active"><span class="menu-emoji">💬</span> Tanggapan</a></li>
    <li><a href="profil.php"><span class="menu-emoji">👤</span> Profil</a></li>
  </ul>
  <div class="sidebar-footer"><a href="../logout.php" class="logout-link"><span class="menu-emoji">🚪</span> Logout</a></div>
</nav>
<div class="overlay" id="overlay"></div>

<main class="main">
  <section class="page-title">
    <h2>Tanggapan Pengaduan</h2>
    <p>Kirim tanggapan untuk pengaduan dari masyarakat.</p>
  </section>
<br>
  <section class="panel">
    <div class="panel-head"><h3>Daftar Pengaduan</h3></div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>No</th>
            <th>Tanggal</th>
            <th>Pelapor</th>
            <th>Laporan</th>
            <th>Lokasi</th>
            <th>Foto</th>
            <th>Status</th>
            <th>Keterangan</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($pengaduanList)): ?>
            <tr><td colspan="9" class="empty-row">Belum ada pengaduan.</td></tr>
          <?php else: ?>
            <?php $no = 1; foreach ($pengaduanList as $item): ?>
              <?php
              $statusRaw = $item['status'] ?? '0';
              $statusClass = 'status-menunggu';
              $statusText = 'Menunggu';
              if ($statusRaw === 'proses') {$statusClass = 'status-proses';$statusText = 'Diproses';}
              elseif ($statusRaw === 'selesai') {$statusClass = 'status-selesai';$statusText = 'Selesai';}
              
              $adaTanggapan = !empty($item['tanggapan']);
              $ketClass = $adaTanggapan ? 'status-selesai' : 'status-menunggu';
              $ketText = $adaTanggapan ? 'Sudah ditanggapi' : 'Belum ditanggapi';
              ?>
              <tr>
                <td><?= $no++; ?></td>
                <td><?= date('d/m/Y', strtotime($item['tgl_pengaduan'])); ?></td>
                <td><?= htmlspecialchars($item['nama_user']); ?></td>
                <td><?= htmlspecialchars(mb_strimwidth($item['isi_laporan'], 0, 60, '...')); ?></td>
                <td>
                  <?= !empty($item['lokasi']) ? htmlspecialchars($item['lokasi']) : '-'; ?>
                  <?php if (!empty($item['lokasi']) || (!empty($item['latitude']) && !empty($item['longitude']))): ?>
                    <button type="button" class="btn-action btn-map trigger-map" data-lokasi="<?= htmlspecialchars($item['lokasi'] ?? '-', ENT_QUOTES); ?>" data-lat="<?= htmlspecialchars($item['latitude'] ?? '', ENT_QUOTES); ?>" data-lng="<?= htmlspecialchars($item['longitude'] ?? '', ENT_QUOTES); ?>">🗺️</button>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if (!empty($item['foto'])): ?><a href="../uploads/<?= htmlspecialchars($item['foto']) ?>" target="_blank"><img class="thumb" src="../uploads/<?= htmlspecialchars($item['foto']) ?>" alt="Bukti foto"></a><?php else: ?>-<?php endif; ?>
                </td>
                <td><span class="status <?= $statusClass; ?>"><?= $statusText; ?></span></td>
                <td><span class="status <?= $ketClass; ?>"><?= $ketText; ?></span></td>
                <td><button type="button" class="btn-action trigger-tanggapan" data-id="<?= (int) $item['id_pengaduan']; ?>" data-nama="<?= htmlspecialchars($item['nama_user'], ENT_QUOTES); ?>" data-tanggal="<?= date('d/m/Y', strtotime($item['tgl_pengaduan'])); ?>" data-laporan="<?= htmlspecialchars($item['isi_laporan'], ENT_QUOTES); ?>" data-lokasi="<?= htmlspecialchars($item['lokasi'] ?? '-', ENT_QUOTES); ?>" data-lat="<?= htmlspecialchars($item['latitude'] ?? '', ENT_QUOTES); ?>" data-lng="<?= htmlspecialchars($item['longitude'] ?? '', ENT_QUOTES); ?>" data-foto="<?= htmlspecialchars($item['foto'] ?? '', ENT_QUOTES); ?>" data-tanggapan="<?= htmlspecialchars($item['tanggapan'] ?? '', ENT_QUOTES); ?>" data-tgl-tanggapan="<?= !empty($item['tgl_tanggapan']) ? date('d/m/Y', strtotime($item['tgl_tanggapan'])) : ''; ?>">💬 Beri Tanggapan</button></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</main>

<div class="modal-overlay" id="tanggapanModal">
  <div class="modal-card">
    <div class="modal-head">
      <h4>💬 Beri Tanggapan</h4>
      <button class="modal-close" type="button" id="closeModalBtn">&times;</button>
    </div>
    <div class="modal-body">
      <div class="detail-grid">
        <div class="detail-item"><label>Pelapor</label><span id="modalNama">-</span></div>
        <div class="detail-item"><label>Tanggal Pengaduan</label><span id="modalTanggal">-</span></div>
        <div class="detail-item" style="grid-column: span 2;"><label>Lokasi</label><span id="modalLokasi">-</span></div>
      </div>
      
      <div id="mapContainer" style="margin-bottom:16px;display:none;">
        <iframe id="mapFrame" class="map-frame" title="Peta Lokasi Pengaduan" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
      </div>
      
      <div class="laporan-box">
        <p id="modalLaporan"></p>
      </div>
      
      <a id="modalFotoLink" href="" target="_blank" style="display:none;"><img id="modalFoto" class="photo" alt="Foto"></a>
      
      <div class="tanggapan-lama" id="tanggapanLama" style="display:none;">
        <h5>📝 Tanggapan Sebelumnya</h5>
        <p id="isiTanggapan"></p>
        <div class="tgl" id="tglTanggapan"></div>
      </div>
      
      <div class="tanggapan-form">
        <h5>Isi Tanggapan Baru:</h5>
        <div style="margin-bottom:12px;">
          <label for="templateSelect" style="display:block;font-size:12px;color:var(--muted);margin-bottom:6px;font-weight:600;">Pilih Template:</label>
          <select id="templateSelect" style="border:2px solid #e2e8f0;border-radius:8px;padding:10px 12px;font-size:13px;width:100%;background:#fff;cursor:pointer;">
            <option value="">-- Pilih Template Otomatis --</option>
            <option value="standar">Template Standar (Lengkap)</option>
            <option value="sedang_diproses">Sedang Diproses</option>
            <option value="selesai">Selesai</option>
          </select>
        </div>
        <form method="post" action="tanggapan.php" id="formTanggapan">
          <input type="hidden" name="id_pengaduan" id="inputIdPengaduan" value="">
          <textarea name="tanggapan" id="inputTanggapan" placeholder="Tulis tanggapan Anda untuk pengaduan ini..." required></textarea>
          <button type="submit" name="kirim_tanggapan" class="btn-kirim">Kirim Tanggapan</button>
        </form>
      </div>
    </div>
  </div>
</div>

<div class="modal-overlay" id="mapModal">
  <div class="modal-card">
    <div class="modal-head">
      <h4>🗺️ Peta Lokasi</h4>
      <button class="modal-close" type="button" id="closeMapModalBtn">&times;</button>
    </div>
    <div class="modal-body">
      <p style="margin-bottom:12px;font-weight:600;">Lokasi: <span id="mapLokasiText">-</span></p>
      <iframe id="mapModalFrame" class="map-frame" title="Peta Lokasi Pengaduan" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
    </div>
  </div>
</div>

<script>
(function () {
  var sidebarToggle = document.getElementById('sidebarToggle');
  var sidebar = document.getElementById('sidebar');
  var overlay = document.getElementById('overlay');
  var modal = document.getElementById('tanggapanModal');
  var mapModal = document.getElementById('mapModal');
  var closeModalBtn = document.getElementById('closeModalBtn');
  var closeMapModalBtn = document.getElementById('closeMapModalBtn');
  var triggerButtons = document.querySelectorAll('.trigger-tanggapan');
  var mapButtons = document.querySelectorAll('.trigger-map');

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

  mapButtons.forEach(function (button) {
    button.addEventListener('click', function (e) {
      e.stopPropagation();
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

  if (closeMapModalBtn) {
    closeMapModalBtn.addEventListener('click', function () {mapModal.classList.remove('show');});
  }
  if (mapModal) {
    mapModal.addEventListener('click', function (event) {if (event.target === mapModal) {mapModal.classList.remove('show');}});
  }

  triggerButtons.forEach(function (button) {
    button.addEventListener('click', function () {
      var id = button.getAttribute('data-id');
      var nama = button.getAttribute('data-nama');
      var tanggal = button.getAttribute('data-tanggal');
      var laporan = button.getAttribute('data-laporan');
      var lokasi = button.getAttribute('data-lokasi') || '-';
      var lat = button.getAttribute('data-lat') || '';
      var lng = button.getAttribute('data-lng') || '';
      var foto = button.getAttribute('data-foto');
      var tanggapan = button.getAttribute('data-tanggapan');
      var tglTanggapan = button.getAttribute('data-tgl-tanggapan');

      autoFillData = {
        id_pengaduan: id,
        nama_user: nama,
        isi_laporan: laporan,
        lokasi: lokasi
      };

      if (templateSelect) templateSelect.value = '';

      document.getElementById('modalNama').textContent = nama;
      document.getElementById('modalTanggal').textContent = tanggal;
      document.getElementById('modalLokasi').textContent = lokasi;
      document.getElementById('modalLaporan').textContent = laporan;
      document.getElementById('inputIdPengaduan').value = id;
      document.getElementById('inputTanggapan').value = tanggapan || '';

      var mapContainer = document.getElementById('mapContainer');
      var mapFrame = document.getElementById('mapFrame');
      var mapUrl = '';
      if (lat !== '' && lng !== '') {
        mapUrl = 'https://maps.google.com/maps?q=' + encodeURIComponent(lat + ',' + lng) + '&z=15&output=embed';
        mapContainer.style.display = 'block';
      } else if (lokasi !== '-') {
        mapUrl = 'https://maps.google.com/maps?q=' + encodeURIComponent(lokasi) + '&z=15&output=embed';
        mapContainer.style.display = 'block';
      } else {
        mapContainer.style.display = 'none';
      }
      mapFrame.setAttribute('src', mapUrl);

      var imgLink = document.getElementById('modalFotoLink');
      var img = document.getElementById('modalFoto');
      if (foto && foto !== '') {
        imgLink.href = '../uploads/' + foto;
        img.src = '../uploads/' + foto;
        imgLink.style.display = 'block';
      } else {
        imgLink.style.display = 'none';
      }

      var boxLama = document.getElementById('tanggapanLama');
      if (tanggapan && tanggapan !== '') {
        document.getElementById('isiTanggapan').textContent = tanggapan;
        document.getElementById('tglTanggapan').textContent = '📅 Tanggal: ' + tglTanggapan;
        boxLama.style.display = 'block';
      } else {boxLama.style.display = 'none';}

      modal.classList.add('show');
    });
  });

  if (closeModalBtn) {closeModalBtn.addEventListener('click', function () {modal.classList.remove('show');});}
  if (modal) {modal.addEventListener('click', function (event) {if (event.target === modal) {modal.classList.remove('show');}});}

  var templateSelect = document.getElementById('templateSelect');
  var inputTanggapan = document.getElementById('inputTanggapan');

  var autoFillData = <?= json_encode($autoFillData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var petugasNama = <?= json_encode($petugasNama, JSON_HEX_TAG); ?>;

  function getWaktu() {
  const now = new Date();
  return now.toLocaleString('id-ID', {
    day: '2-digit',
    month: 'long',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  });
}

var templates = {
  'standar': function(nama, laporan, lokasi) {
    return 'Halo, ' + nama + ' 👋\n\n' +
    '📌 Terima kasih atas laporan yang telah Anda sampaikan terkait:\n"' + laporan + '".\n\n' +
    '📍 Lokasi kejadian:\n"' + lokasi + '".\n\n' +
    '🛠️ Laporan Anda saat ini sedang dalam proses penanganan oleh petugas yang berwenang. ' +
    'Kami akan melakukan verifikasi serta tindak lanjut sesuai prosedur.\n\n' +
    '⏳ Mohon menunggu informasi selanjutnya.\n\n' +
    '📅 Waktu tanggapan: ' + getWaktu() + '\n\n' +
    'Hormat kami,\n' + petugasNama;
  },

  'sedang_diproses': function(nama, laporan, lokasi) {
    return 'Halo, ' + nama + ' 👋\n\n' +
    '📌 Terima kasih atas laporan Anda terkait:\n"' + laporan + '".\n\n' +
    '📍 Lokasi:\n"' + lokasi + '".\n\n' +
    '🔄 Saat ini laporan Anda sedang dalam proses penanganan dan verifikasi lapangan.\n\n' +
    '⏳ Mohon menunggu informasi lebih lanjut.\n\n' +
    '📅 Waktu tanggapan: ' + getWaktu() + '\n\n' +
    'Hormat kami,\n' + petugasNama;
  },

  'selesai': function(nama, laporan, lokasi) {
    return 'Halo, ' + nama + ' 👋\n\n' +
    '📌 Terima kasih atas laporan Anda terkait:\n"' + laporan + '".\n\n' +
    '📍 Lokasi:\n"' + lokasi + '".\n\n' +
    '✅ Kami informasikan bahwa laporan Anda telah selesai ditindaklanjuti.\n\n' +
    '🙏 Terima kasih atas partisipasi Anda.\n\n' +
    '📅 Waktu penyelesaian: ' + getWaktu() + '\n\n' +
    'Hormat kami,\n' + petugasNama;
  }
};

  if (autoFillData) {
    var modalNama = document.getElementById('modalNama');
    var modalTanggal = document.getElementById('modalTanggal');
    var modalLokasi = document.getElementById('modalLokasi');
    var modalLaporan = document.getElementById('modalLaporan');

    if (modalNama) modalNama.textContent = autoFillData.nama_user;
    if (modalTanggal) modalTanggal.textContent = autoFillData.tgl_pengaduan ? new Date(autoFillData.tgl_pengaduan).toLocaleDateString('id-ID') : '-';
    if (modalLokasi) modalLokasi.textContent = autoFillData.lokasi || '-';
    if (modalLaporan) modalLaporan.textContent = autoFillData.isi_laporan || '-';

    document.getElementById('inputIdPengaduan').value = autoFillData.id_pengaduan;

    if (templateSelect) {
      templateSelect.value = 'standar';
      var template = templates['standar'](autoFillData.nama_user, autoFillData.isi_laporan, autoFillData.lokasi || '-');
      if (inputTanggapan) inputTanggapan.value = template;
    }

    if (modal) modal.classList.add('show');
  }

  if (templateSelect && inputTanggapan) {
    templateSelect.addEventListener('change', function() {
      var selected = this.value;
      if (selected && templates[selected] && autoFillData) {
        var template = templates[selected](autoFillData.nama_user, autoFillData.isi_laporan, autoFillData.lokasi || '-');
        inputTanggapan.value = template;
      } else if (selected === '') {
        inputTanggapan.value = '';
      }
    });
  }
})();
</script>
</body>
</html>