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
$total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM pengaduan WHERE id_user=$id_user"))['total'];
$proses = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS proses FROM pengaduan WHERE id_user=$id_user AND status='proses'"))['proses'];
$selesai = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS selesai FROM pengaduan WHERE id_user=$id_user AND status='selesai'"))['selesai'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Dashboard — ADUMAS</title>
  <link rel="icon" type="image/x-icon" href="../asset/img/logo.png">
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
  font-weight:600;
  padding:10px 18px;
  border-radius:10px;
  transition:0.25s;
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
}
.navbar-toggle:hover{
  background:rgba(99,102,241,0.1);
}
.navbar-toggle-icon{font-size:24px;line-height:1;}
.navbar-toggle-text{font-size:0.9rem;font-weight:600;color:var(--dark);}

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
}

.card-grid{
  display:grid;
  grid-template-columns:repeat(auto-fit,minmax(250px,1fr));
  gap:20px;
  margin-bottom:30px;
}

.stat-card{
  background:var(--white);
  padding:25px;
  border-radius:16px;
  box-shadow:0 4px 20px rgba(0,0,0,0.06);
  text-align:center;
  transition:0.3s;
}
.stat-card:hover{
  transform:translateY(-5px);
}
.stat-card h3{
  font-size:2.5rem;
  font-weight:800;
  margin:10px 0;
}
.stat-card p{
  color:var(--gray);
  font-size:0.9rem;
  margin:0;
}
.stat-card.blue h3{color:var(--primary);}
.stat-card.yellow h3{color:#f59e0b;}
.stat-card.green h3{color:#10b981;}

.menu-grid{
  display:grid;
  grid-template-columns:repeat(auto-fit,minmax(280px,1fr));
  gap:20px;
}

.menu-card{
  background:var(--white);
  padding:30px;
  border-radius:16px;
  box-shadow:0 4px 20px rgba(0,0,0,0.06);
  text-align:center;
  transition:0.3s;
}
.menu-card:hover{
  transform:translateY(-5px);
}
.menu-icon{
  font-size:2.5rem;
  margin-bottom:15px;
}
.menu-card h4{
  font-size:1.1rem;
  font-weight:700;
  margin-bottom:10px;
}
.menu-card p{
  color:var(--gray);
  font-size:0.9rem;
  margin-bottom:20px;
}
.menu-btn{
  display:inline-block;
  padding:12px 24px;
  border-radius:10px;
  font-weight:600;
  text-decoration:none;
  transition:0.3s;
}
.btn-primary{background:var(--primary);color:white;}
.btn-primary:hover{background:var(--primary-dark);}
.btn-success{background:#10b981;color:white;}
.btn-success:hover{background:#059669;}

.welcome-card{
  background:var(--white);
  padding:30px;
  border-radius:16px;
  box-shadow:0 4px 20px rgba(0,0,0,0.06);
  margin-bottom:30px;
  border-left:5px solid #10b981;
}
.welcome-card h2{
  font-size:1.5rem;
  font-weight:800;
  color:#10b981;
  margin-bottom:15px;
}
.welcome-card > p{
  color:var(--gray);
  margin-bottom:10px;
}
.welcome-card hr{
  border:none;
  border-top:2px dashed #e2e8f0;
  margin:25px 0;
}
.welcome-card h4{
  font-size:1.1rem;
  font-weight:700;
  color:var(--dark);
  margin-bottom:15px;
}
.welcome-card ul{
  list-style:none;
  padding-left:0;
}
.welcome-card ul li{
  position:relative;
  padding-left:25px;
  margin-bottom:10px;
  color:var(--gray);
  line-height:1.7;
}
.welcome-card ul li::before{
  content:"✓";
  position:absolute;
  left:0;
  color:#10b981;
  font-weight:700;
}
.welcome-card ul li b{
  color:var(--dark);
  font-weight:600;
}
.welcome-card > p i{
  color:#f59e0b;
  font-weight:500;
}
.role-badge{
  display:inline-block;
  background:#10b981;
  color:white;
  padding:4px 12px;
  border-radius:20px;
  font-size:0.8rem;
  font-weight:600;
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
  margin-top:40px;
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
    padding:100px 15px 40px;
  }
  .card-grid, .menu-grid{
    grid-template-columns:1fr;
  }
  .menu-card{
    padding:20px;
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
      <a href="index.php" class="active">Home</a>
      <a href="pengaduan.php">Buat Pengaduan</a>
      <a href="riwayat.php">Riwayat</a>
      <a href="profil.php">Profil</a>
      <a href="../logout.php" class="btn-logout">Logout</a>
    </ul>
  </div>
</nav>

<div class="main-content">
  <div class="welcome-card">
    <h2>Selamat Datang, <?= htmlspecialchars($user['nama']); ?>!</h2>
    <p>Anda login sebagai <span class="role-badge">Masyarakat</span></p>
    <p>Melalui dashboard ini, Anda dapat mengajukan pengaduan, melihat status laporan Anda, dan berinteraksi dengan petugas.</p>

    <hr>

    <h4>Cara Mengajukan Pengaduan:</h4>
    <ul>
        <li>Klik menu <a href="pengaduan.php" style="text-decoration: none;"><b>"Buat Pengaduan"</b></a>.</li>
        <li>Isi formulir seperti judul laporan, isi pengaduan, dan lokasi kejadian.</li>
        <li>Upload foto atau bukti pendukung.</li>
        <li>Pastikan semua data sudah benar.</li>
        <li>Klik tombol <b>"Kirim"</b> untuk mengirim laporan.</li>
    </ul>

    <p><i>Setelah dikirim, Anda bisa melihat status pengaduan di menu <a href="riwayat.php" style="text-decoration: none; color:#f59e0b;">"Riwayat Laporan"</a>.</i></p>
</div>

  <div class="card-grid">
    <div class="stat-card blue">
      <p>Total Pengaduan</p>
      <h3><?= $total ?></h3>
    </div>
    <div class="stat-card yellow">
      <p>Sedang Diproses</p>
      <h3><?= $proses ?></h3>
    </div>
    <div class="stat-card green">
      <p>Selesai</p>
      <h3><?= $selesai ?></h3>
    </div>
  </div>

  <div class="menu-grid">
    <div class="menu-card">
      <div class="menu-icon">📝</div>
      <h4>Buat Pengaduan Baru</h4>
      <p>Laporkan masalah Anda kepada pihak berwenang.</p>
      <a href="pengaduan.php" class="menu-btn btn-success">Buat Sekarang</a>
    </div>

    <div class="menu-card">
      <div class="menu-icon">📋</div>
      <h4>Riwayat Pengaduan</h4>
      <p>Lihat status dan tindak lanjut laporan Anda.</p>
      <a href="riwayat.php" class="menu-btn btn-primary">Lihat Riwayat</a>
    </div>

    <div class="menu-card">
      <div class="menu-icon">👤</div>
      <h4>Profil</h4>
      <p> Kelola informasi profil Anda.</p>
      <a href="profil.php" class="menu-btn btn-primary">Lihat Profil</a>
    </div>

  </div>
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

</body>
</html>