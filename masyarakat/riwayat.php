<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] != 'masyarakat') {
    echo "<script>
        alert('Anda tidak memiliki akses ke halaman ini!');
        location.href='../login.php';
    </script>";
    exit;
}

$username = $_SESSION['username'];

$stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE username = ?");
mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

$id_user = $user['id_user'];

$query = "SELECT p.*, t.tanggapan, t.tgl_tanggapan, u_petugas.nama AS nama_petugas
    FROM pengaduan p
    LEFT JOIN tanggapan t ON p.id_pengaduan = t.id_pengaduan
    LEFT JOIN users u_petugas ON t.id_petugas = u_petugas.id_user
    WHERE p.id_user = ?
    ORDER BY p.tgl_pengaduan DESC";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $id_user);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Riwayat Pengaduan — ADUMAS</title>
  <link rel="icon" type="image/x-icon" href="../asset/img/logo.png">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <style>
:root{
  --primary:#2563eb;
  --primary-dark:#1d4ed8;
  --dark:#0f172a;
  --gray:#64748b;
  --light:#f8fafc;
  --white:#fff;
}

*{
  margin:0;
  padding:0;
  box-sizing:border-box;
}

body{
  font-family:'Segoe UI',sans-serif;
  background:var(--light);
  color:var(--dark);
  line-height:1.6;
  min-height:100vh;
  display:flex;
  flex-direction:column;
}

.navbar{
  position:fixed;
  top:0;
  width:100%;
  background:rgba(255,255,255,0.98);
  backdrop-filter:blur(10px);
  box-shadow:0 2px 20px rgba(0,0,0,0.08);
  z-index:1000;
}
.navbar .container{
  display:flex;
  justify-content:space-between;
  align-items:center;
  height:80px;
  max-width:1200px;
  margin:0 auto;
  padding:0 30px;
}
.navbar-brand{
  display:flex;
  align-items:center;
  gap:12px;
  text-decoration:none;
}
.navbar-brand img{
  width:55px;
  height:55px;
  object-fit:contain;
}
.brand-text{
  display:flex;
  flex-direction:column;
  line-height:1.2;
}
.brand-title{
  font-size:1.3rem;
  font-weight:800;
  color:var(--primary);
  text-transform:uppercase;
  letter-spacing:1px;
}
.brand-subtitle{
  font-size:0.7rem;
  color:var(--gray);
}
.navbar-menu{
  display:flex;
  align-items:center;
  list-style:none;
  gap:20px;
}
.navbar-menu a{
  text-decoration:none;
  color:var(--dark);
  font-weight:600;
  font-size:0.9rem;
  padding:10px 18px;
  border-radius:10px;
  transition:0.25s;
}
.navbar-menu a:hover,
.navbar-menu a.active{
  background:rgba(37,99,235,0.08);
  color:var(--primary);
}
.btn-logout{
  color:#dc2626 !important;
}
.btn-logout:hover{
  background:rgba(220,38,38,0.15) !important;
  color:#dc2626 !important;
}
.navbar-toggle{
  display:none;
  background:none;
  border:none;
  cursor:pointer;
  color:var(--dark);
  align-items:center;
  gap:8px;
  padding:8px 12px;
  border-radius:8px;
  transition:background 0.2s;
}
.navbar-toggle:hover{
  background:rgba(99,102,241,0.1);
}
.navbar-toggle-icon{
  font-size:24px;
  line-height:1;
}
.navbar-toggle-text{
  font-size:0.9rem;
  font-weight:600;
  color:var(--dark);
}

.main-content{
  flex:1;
  padding:120px 30px 50px;
  max-width:1200px;
  margin:0 auto;
  width:100%;
}

.page-header{
  margin-bottom:30px;
}
.page-header h1{
  font-size:1.8rem;
  font-weight:800;
  color:  #10b981;
}

.table-card{
  background:var(--white);
  border-radius:16px;
  box-shadow:0 4px 20px rgba(0,0,0,0.06),0 0 0 1px rgba(99,102,241,0.1);
  overflow:hidden;
  border:1px solid #e2e8f0;
  position:relative;
}
.table-wrapper{
  overflow-x:auto;
  position:relative;
}
.table-wrapper::after{
  content:'← geser →';
  position:absolute;
  right:10px;
  top:-30px;
  font-size:0.75rem;
  color:#94a3b8;
  pointer-events:none;
  opacity:0.7;
}

.table{
  width:100%;
  border-collapse:collapse;
}

.table th,
.table td{
  padding:16px 18px;
  text-align:left;
  border-bottom:1px solid #f1f5f9;
  vertical-align:top;
}

.table th{
  background:linear-gradient(135deg,#6366f1,#8b5cf6);
  color:white;
  font-weight:600;
  font-size:0.8rem;
  text-transform:uppercase;
  letter-spacing:0.5px;
  border:none;
}

.table th:first-child{
  border-radius:12px 0 0 0;
}
.table th:last-child{
  border-radius:0 12px 0 0;
}
.table th:nth-child(7), .table td:nth-child(7){
  min-width:200px;
  width:300px;
  max-width:350px;
}
.no-tanggapan{
  color:#94a3b8;
  font-style:italic;
  display:inline-block;
  padding:20px 0;
}

.table tbody tr{
  transition:all 0.2s ease;
}

.table tbody tr:hover{
  background:linear-gradient(90deg,rgba(99,102,241,0.05),rgba(139,92,246,0.05));
  transform:translateX(2px);
}

.table tbody tr:nth-child(even){
  background:#fafbfc;
}
.table tbody tr:nth-child(even):hover{
  background:linear-gradient(90deg,rgba(99,102,241,0.08),rgba(139,92,246,0.08));
}

.table img{
  border-radius:10px;
  max-width:80px;
  box-shadow:0 2px 8px rgba(0,0,0,0.1);
  border:2px solid #f1f5f9;
  transition:transform 0.2s ease;
}
.table img:hover{
  transform:scale(1.1);
}

.table .no-cell{
  text-align:center;
}
.table .no-badge{
  display:inline-flex;
  align-items:center;
  justify-content:center;
  width:32px;
  height:32px;
  background:linear-gradient(135deg,#e0e7ff,#c7d2fe);
  color:#4338ca;
  border-radius:50%;
  font-size:0.85rem;
  font-weight:700;
  box-shadow:0 2px 6px rgba(99,102,241,0.2);
}

.table .date-cell{
  font-weight:600;
  color:#475569;
  font-size:0.9rem;
}

.table .isi-laporan{
  max-width:250px;
  line-height:1.5;
  color:#334155;
}

.status-badge{
  display:inline-flex;
  align-items:center;
  gap:6px;
  padding:6px 14px;
  border-radius:20px;
  font-size:0.75rem;
  font-weight:700;
  text-transform:uppercase;
  letter-spacing:0.5px;
  box-shadow:0 2px 8px rgba(0,0,0,0.1);
  white-space:nowrap;
}
.status-badge::before{
  content:'';
  width:6px;
  height:6px;
  border-radius:50%;
  background:currentColor;
}
.status-pending{
  background:linear-gradient(135deg,#fef3c7,#fde68a);
  color:#d97706;
  border:1px solid #fbbf24;
}
.status-proses{
  background:linear-gradient(135deg,#dbeafe,#bfdbfe);
  color:#2563eb;
  border:1px solid #60a5fa;
}
.status-selesai{
  background:linear-gradient(135deg,#dcfce7,#bbf7d0);
  color:#16a34a;
  border:1px solid #4ade80;
}
.status-badge::before{
  content:'';
  width:6px;
  height:6px;
  border-radius:50%;
  background:currentColor;
}

.tanggapan-box{
  background:linear-gradient(135deg,#f0fdf4,#dcfce7);
  padding:14px;
  border-radius:10px;
  font-size:0.85rem;
  border-left:4px solid #22c55e;
  box-shadow:0 2px 10px rgba(34,197,94,0.15);
  min-height:80px;
  word-wrap:break-word;
  overflow:visible;
  display:block;
  width:100%;
}
.tanggapan-box strong{
  color:#15803d;
  font-size:0.8rem;
  display:inline-block;
}
.tanggapan-box .petugas-label{
  display:block;
  margin-top:2px;
}
.tanggapan-box p{
  margin:8px 0 0;
  color:#166534;
  line-height:1.5;
  font-weight:500;
  word-break:break-word;
}

.empty-state{
  text-align:center;
  padding:60px 20px;
  color:var(--gray);
}
.empty-state p{
  margin-bottom:20px;
  font-size:1.1rem;
  font-weight:600;
  color:#64748b;
}

.modal-map{
  display:none;
  position:fixed;
  top:0;
  left:0;
  width:100%;
  height:100%;
  background:rgba(0,0,0,0.7);
  z-index:2000;
  justify-content:center;
  align-items:center;
  padding:20px;
}
.modal-map.active{display:flex;}
.modal-map-content{
  background:white;
  border-radius:16px;
  width:100%;
  max-width:700px;
  max-height:90vh;
  overflow:hidden;
}
.modal-map-header{
  padding:20px;
  background:var(--primary);
  color:white;
  display:flex;
  justify-content:space-between;
  align-items:center;
}
.modal-map-header h3{margin:0;font-size:1.1rem;}
.modal-map-close{
  background:none;
  border:none;
  color:white;
  font-size:1.5rem;
  cursor:pointer;
  padding:0;
}
.modal-map-body{
  height:350px;
}
#map{width:100%;height:100%;}
.coord-info{
  padding:15px 20px;
  background:#f8fafc;
  font-size:0.85rem;
  color:var(--gray);
}

.site-footer{
  background:linear-gradient(135deg,#0f172a,#1e293b);
  color:#94a3b8;
  padding:50px 20px 25px;
}
.footer-container{
  max-width:1100px;
  margin:0 auto;
  display:grid;
  grid-template-columns:repeat(auto-fit,minmax(200px,1fr));
  gap:40px;
}
.footer-brand{
  display:flex;
  align-items:center;
  gap:12px;
  margin-bottom:15px;
}
.footer-brand img{
  width:65px;
  height:65px;
  object-fit:contain;
}
.footer-brand span{
  font-size:1.2rem;
  font-weight:800;
  color:white;
  text-transform:uppercase;
}
.footer-desc{
  font-size:0.9rem;
  line-height:1.7;
}
.footer h4{
  color:white;
  font-size:1.1rem;
  margin-bottom:20px;
  font-weight:700;
}
.footer-links{
  list-style:none;
}
.footer-links li{
  margin-bottom:12px;
}
.footer-links a{
  color:#94a3b8;
  text-decoration:none;
  font-size:0.9rem;
  transition:0.2s;
}
.footer-links a:hover{
  color:var(--primary);
}
.footer-bottom{
  border-top:1px solid rgba(255,255,255,0.1);
  margin-top:auto;
  padding-top:25px;
  text-align:center;
  font-size:0.9rem;
}

@media(max-width:768px){
  .navbar-menu{
    display:none;
    position:absolute;
    top:80px;
    left:0;
    right:0;
    background:var(--white);
    flex-direction:column;
    padding:20px;
    gap:10px;
    box-shadow:0 10px 20px rgba(0,0,0,0.1);
  }
  .navbar-menu.active{
    display:flex;
  }
  .navbar-toggle{
    display:block;
  }
.main-content{
  flex:1;
  padding:120px 30px 50px;
  max-width:1200px;
  margin:0 auto;
  width:100%;
}
  .table-card{
    overflow-x:auto;
    -webkit-overflow-scrolling:touch;
  }
  .table{
    min-width:900px;
  }
  .table th, .table td{
    white-space:nowrap;
    font-size:0.8rem;
    padding:12px 14px;
  }
  .table th:first-child, .table td:first-child{
    position:sticky;
    left:0;
    background:inherit;
    z-index:1;
  }
  .table thead th:first-child{
    background:var(--dark);
  }
  .status-badge{
    padding:4px 10px;
    font-size:0.7rem;
  }
  .tanggapan-box{
    font-size:0.85rem;
    width:100%;
  }
  .table th:nth-child(7), .table td:nth-child(7){
    min-width:180px;
    width:auto;
    max-width:none;
  }
  .btn-edit{
    padding:6px 10px;
    font-size:0.75rem;
  }
}
  </style>
</head>
<body>

<nav class="navbar">
  <div class="container">
    <a href="index.php" class="navbar-brand">
      <img src="../asset/img/logo.png" alt="Logo">
      <div class="brand-text">
        <span class="brand-title">ADUMAS</span>
        <span class="brand-subtitle">Aduan masyarakat</span>
      </div>
    </a>
    <button class="navbar-toggle" onclick="document.querySelector('.navbar-menu').classList.toggle('active')">
  <span class="navbar-toggle-icon">☰</span>
  <span class="navbar-toggle-text">Menu</span>
</button>
    <ul class="navbar-menu">
      <a href="index.php">Home</a>
      <a href="pengaduan.php">Buat Pengaduan</a>
      <a href="riwayat.php" class="active">Riwayat</a>
      <a href="profil.php">Profil</a>
      <a href="../logout.php" class="btn-logout">Logout</a>
    </ul>
  </div>
</nav>


<div class="main-content">
  <div class="page-header">
    <h1>Riwayat Pengaduan</h1>
  </div>

  <?php if(mysqli_num_rows($result) > 0): ?>
    <div class="table-card">
      <div class="table-wrapper">
      <table class="table">
        <thead>
          <tr>
            <th>No</th>
            <th>Tanggal</th>
            <th>Isi Laporan</th>
            <th>Lokasi</th>
            <th>Foto</th>
            <th>Status</th>
            <th>Tanggapan</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php $no=1; while($row = mysqli_fetch_assoc($result)): ?>
          <tr class="pengaduan-row" id="row-<?= $row['id_pengaduan'] ?>">
            <td class="no-cell"><span class="no-badge"><?= $no++ ?></span></td>
            <td class="date-cell"><?= date('d/m/Y', strtotime($row['tgl_pengaduan'])) ?></td>
            <td class="isi-laporan"><?= nl2br(htmlspecialchars($row['isi_laporan'])) ?></td>
           
            <td>
                <?php if(!empty($row['lokasi'])): ?>
                  <span style="font-size:0.9rem;font-weight:600;color:#334155;"><?= htmlspecialchars($row['lokasi']) ?></span>
                  <?php if(!empty($row['latitude']) && !empty($row['longitude'])): ?>
                    <br><button type="button" onclick="showMap(<?= $row['latitude'] ?>, <?= $row['longitude'] ?>, '<?= htmlspecialchars(addslashes($row['lokasi'])) ?>')" style="margin-top:6px;padding:6px 12px;background:linear-gradient(135deg,#8b5cf6,#a78bfa);color:white;border:none;border-radius:6px;font-size:0.75rem;font-weight:600;cursor:pointer;box-shadow:0 2px 8px rgba(139,92,246,0.3);">🗺️ Lihat Peta</button>
                  <?php endif; ?>
                <?php else: ?>
                  <span style="color:#94a3b8;font-style:italic;">-</span>
                <?php endif; ?>
            </td>
            <td>
              <?php if(!empty($row['foto'])): ?>
                <img src="../uploads/<?= htmlspecialchars($row['foto']) ?>" alt="foto" loading="lazy">
              <?php else: ?>
                <span style="color:#94a3b8;font-style:italic;">-</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if($row['status'] == '0'): ?>
                <span class="status-badge status-pending">Menunggu</span>
              <?php elseif($row['status'] == 'proses'): ?>
                <span class="status-badge status-proses">Diproses</span>
              <?php else: ?>
                <span class="status-badge status-selesai">Selesai</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if(!empty($row['tanggapan'])): ?>
                <div class="tanggapan-box">
                  <strong>Tanggal:</strong> <?= date('d/m/Y', strtotime($row['tgl_tanggapan'])) ?>
                  <span class="petugas-label"><strong>Petugas:</strong> <?= htmlspecialchars($row['nama_petugas']) ?></span>
                  <p><?= nl2br(htmlspecialchars($row['tanggapan'])) ?></p>
                </div>
              <?php else: ?>
                <span class="no-tanggapan">Belum ada</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if($row['status'] == '0'): ?>
                <a href="edit_pengaduan.php?id=<?= $row['id_pengaduan'] ?>" class="btn-edit" style="display:inline-flex;align-items:center;gap:5px;padding:8px 16px;background:linear-gradient(135deg,#f59e0b,#fbbf24);color:white;border-radius:8px;text-decoration:none;font-size:0.8rem;font-weight:700;box-shadow:0 2px 10px rgba(245,158,11,0.3);transition:all 0.2s ease;"><span>✏️</span> Edit</a>
                <style>.btn-edit:hover{transform:translateY(-2px);box-shadow:0 4px 15px rgba(245,158,11,0.4);}</style>
              <?php endif; ?>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
      </div>
    </div>
  <?php else: ?>
    <div class="table-card">
      <div class="empty-state">
        <p>Belum ada pengaduan yang dikirim.</p>
        <a href="pengaduan.php" style="display:inline-block;padding:12px 24px;background:var(--primary);color:white;border-radius:10px;text-decoration:none;font-weight:600;">Buat Pengaduan</a>
      </div>
    </div>
  <?php endif; ?>
</div>

<footer class="site-footer">
  <div class="footer-container">
    <div class="footer-about">
      <div class="footer-brand">
        <img src="../asset/img/logo.png" alt="Logo">
        <span>ADUMAS</span>
      </div>
      <p class="footer-desc">Platform pengaduan masyarakat untuk menyampaikan aspirasi dan keluhan dengan mudah, cepat, dan transparan.</p>
    </div>
    
    <div class="footer-links-section">
      <h4>Menu</h4>
      <ul class="footer-links">
        <li><a href="index.php">Home</a></li>
        <li><a href="pengaduan.php">Buat Pengaduan</a></li>
        <li><a href="riwayat.php">Riwayat</a></li>
        <li><a href="profil.php">Profil</a></li>
      </ul>
    </div>
    
    <div class="footer-links-section">
      <h4>Kontak</h4>
      <ul class="footer-links">
        <li><a href="https://mnaufalr462@gmail.com">Email: infoadumas@gmail.com</a></li>
        <li><a href="https://wa.me/6282128648804">WhatsApp: +62 821 2864 8804</a></li>
        <li><a href="https://maps.app.goo.gl/c7harYu6Kua9hDv8A">Alamat: Perum jatihurip blok 9 nomer 51, RT 004, RW 014, Desa Jatihurip, Kecamatan Sumedang Utara, Kabupaten Sumedang</a></li>
      </ul>
    </div>
  </div>
  
  <div class="footer-bottom">
    <p>&copy; <?= date('Y') ?> <strong>ADUMAS</strong> — Layanan Aduan Masyarakat. All rights reserved.</p>
  </div>
</footer>

<div class="modal-map" id="modalMap">
  <div class="modal-map-content">
    <div class="modal-map-header">
      <h3>Lokasi Kejadian</h3>
      <button class="modal-map-close" onclick="closeMap()">&times;</button>
    </div>
    <div class="modal-map-body">
      <div id="map"></div>
    </div>
    <div class="coord-info" id="coordInfo"></div>
  </div>
</div>

<script>
var map = null;
var marker = null;

function showMap(lat, lng, label) {
  var modal = document.getElementById('modalMap');
  var coordInfo = document.getElementById('coordInfo');
  
  modal.classList.add('active');
  coordInfo.innerHTML = '<strong>Lokasi:</strong> ' + label + '<br><strong>Koordinat:</strong> ' + lat.toFixed(6) + ', ' + lng.toFixed(6);
  
  setTimeout(function() {
    if (map) {
      map.remove();
      map = null;
    }
    
    map = L.map('map').setView([lat, lng], 15);
    
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '© OpenStreetMap'
    }).addTo(map);
    
    marker = L.marker([lat, lng]).addTo(map)
      .bindPopup(label).openPopup();
  }, 100);
}

function closeMap() {
  document.getElementById('modalMap').classList.remove('active');
}

document.getElementById('modalMap').addEventListener('click', function(e) {
  if (e.target === this) closeMap();
});
</script>

</body>
</html>