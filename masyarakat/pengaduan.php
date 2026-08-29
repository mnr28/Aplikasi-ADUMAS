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

if (isset($_POST['submit'])) {
    $isi_laporan = trim($_POST['isi_laporan']);
    $lokasi = trim($_POST['lokasi']);
    $latitude = !empty($_POST['latitude']) ? (float)$_POST['latitude'] : 0;
    $longitude = !empty($_POST['longitude']) ? (float)$_POST['longitude'] : 0;
    $foto = null;
    $error = '';

    if (empty($isi_laporan)) {
        $error = "Isi laporan harus diisi.";
    }
    if (empty($lokasi)) {
        $error = "Lokasi kejadian harus diisi.";
    }
    if (empty($error)) {
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
            $target_dir = "../uploads/";
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            $foto_name = time() . "_" . basename($_FILES['foto']['name']);
            $target_file = $target_dir . $foto_name;

            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $ext = strtolower(pathinfo($foto_name, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed)) {
                $error = "Format foto harus JPG, JPEG, PNG, atau GIF.";
            } elseif (move_uploaded_file($_FILES['foto']['tmp_name'], $target_file)) {
                $foto = $foto_name;
            } else {
                $error = "Gagal mengupload foto.";
            }
        } else {
            $foto = null;
        }

        if (empty($error)) {
            $foto_val = !empty($foto) ? "'" . mysqli_real_escape_string($conn, $foto) . "'" : "NULL";
            $lat_val = $latitude ? $latitude : "NULL";
            $lng_val = $longitude ? $longitude : "NULL";
            $lokasi_val = "'" . mysqli_real_escape_string($conn, $lokasi) . "'";
            $isi_val = "'" . mysqli_real_escape_string($conn, $isi_laporan) . "'";
            
            $query = "INSERT INTO pengaduan (id_user, tgl_pengaduan, isi_laporan, foto, lokasi, latitude, longitude, status)
                              VALUES ($id_user, CURDATE(), $isi_val, $foto_val, $lokasi_val, $lat_val, $lng_val, '0')";
            
            if (mysqli_query($conn, $query)) {
                echo "<script>alert('Pengaduan berhasil dikirim!'); location.href='riwayat.php';</script>";
            } else {
                $error = "Gagal mengirim pengaduan.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Buat Pengaduan - Masyarakat</title>
  <link rel="icon" type="image/x-icon" href="../asset/img/logo.png">
  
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
    }
    .navbar-toggle:hover{
      background:rgba(99,102,241,0.1);
    }
    .navbar-toggle-icon{font-size:24px;line-height:1;}
    .navbar-toggle-text{font-size:0.9rem;font-weight:600;color:var(--dark);}
    main {
      flex: 1;
      padding: 120px 30px 50px;
      max-width: 1200px;
      margin: 0 auto;
      width: 100%;
    }

    .form-card {
      background: var(--white);
      padding: 40px;
      border-radius: 24px;
      box-shadow: 0 20px 60px rgba(0,0,0,0.1);
      max-width: 600px;
      margin: 0 auto;
    }

    .form-card h2 {
      color: #10b981;
      font-size: 1.7rem;
      font-weight: 800;
      text-align: center;
      margin-bottom: 10px;
    }

    .form-card .subtitle {
      text-align: center;
      color: var(--gray);
      margin-bottom: 30px;
    }

    .alert-error {
      background: #fee2e2;
      color: #dc2626;
      padding: 14px 18px;
      border-radius: 12px;
      margin-bottom: 20px;
      font-size: 0.9rem;
    }

    .form-group {
      margin-bottom: 20px;
    }

    .form-group label {
      display: block;
      font-weight: 600;
      margin-bottom: 8px;
      color: var(--dark);
    }

    .form-group input[type="text"],
    .form-group textarea,
    .form-group input[type="file"] {
      width: 100%;
      padding: 14px 18px;
      border: 2px solid #e2e8f0;
      border-radius: 12px;
      font-size: 1rem;
      transition: 0.25s;
      background: var(--white);
    }

    .form-group input[type="text"]:focus,
    .form-group textarea:focus,
    .form-group input[type="file"]:focus {
      outline: none;
      border-color: var(--primary);
    }

    .form-group textarea {
      min-height: 150px;
      resize: vertical;
    }

    .form-hint {
      font-size: 0.85rem;
      color: var(--gray);
      margin-top: 6px;
    }

    .btn-gps {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 12px 20px;
      background: #6366f1;
      color: white;
      border: none;
      border-radius: 10px;
      font-size: 0.95rem;
      font-weight: 600;
      cursor: pointer;
      transition: 0.3s;
    }

    .btn-gps:hover {
      background: #4f46e5;
      transform: translateY(-2px);
    }

    .gps-status {
      font-size: 0.85rem;
      margin-top: 8px;
      padding: 8px 12px;
      border-radius: 8px;
    }

    .gps-status.success {
      background: #dcfce7;
      color: #166534;
    }

    .gps-status.error {
      background: #fee2e2;
      color: #dc2626;
    }

    .coord-display {
      font-size: 0.85rem;
      color: var(--gray);
      margin-top: 6px;
    }

    .btn-submit {
      width: 100%;
      padding: 14px;
      background: #10b981;
      color: white;
      border: none;
      border-radius: 12px;
      font-size: 1rem;
      font-weight: 700;
      cursor: pointer;
      transition: 0.3s;
      margin-top: 10px;
    }

    .btn-submit:hover {
      background: #059669;
      transform: translateY(-2px);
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
      main {
        padding: 100px 15px 40px;
      }
      .form-card{padding:20px;}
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
      <a href="pengaduan.php" class="active">Buat Pengaduan</a>
      <a href="riwayat.php">Riwayat</a>
      <a href="profil.php">Profil</a>
      <a href="../logout.php" class="btn-logout">Logout</a>
    </ul>
  </div>
</nav>

  <main>
    <div class="form-card">
      <h2>Buat Pengaduan Baru</h2>
      <p class="subtitle">Laporkan masalah Anda kepada pihak berwenang</p>

      <?php if (!empty($error)): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="post" enctype="multipart/form-data">
        <div class="form-group">
          <label for="isi_laporan">Isi Laporan</label>
          <textarea id="isi_laporan" name="isi_laporan" rows="5" placeholder="Tuliskan keluhan atau laporan Anda di sini..." required></textarea>
        </div>

        <div class="form-group">
          <label for="lokasi">Lokasi Kejadian</label>
          <input type="text" id="lokasi" name="lokasi" placeholder="Masukkan lokasi kejadian" required>
        </div>

        <div class="form-group">
          <label>Ambil Lokasi Otomatis (GPS)</label>
          <button type="button" class="btn-gps" onclick="getLocation()">📍 Ambil Lokasi Saya</button>
          <p id="gps-status" class="gps-status"></p>
          <p id="coord-display" class="coord-display"></p>
          <input type="hidden" id="latitude" name="latitude" value="">
          <input type="hidden" id="longitude" name="longitude" value="">
        </div>

        <div class="form-group">
          <label for="foto">Foto</label>
          <input type="file" id="foto" name="foto" accept="image/*">
          <p class="form-hint">Format: JPG, PNG, JPEG, atau GIF.</p>
        </div>

        <button type="submit" name="submit" class="btn-submit">Kirim Pengaduan</button>
      </form>
    </div>
  </main>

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

<script>
function getLocation() {
  var status = document.getElementById('gps-status');
  var latInput = document.getElementById('latitude');
  var lngInput = document.getElementById('longitude');
  var lokasiInput = document.getElementById('lokasi');

  if (!navigator.geolocation) {
    status.textContent = 'Geolocation tidak didukung browser ini.';
    status.className = 'gps-status error';
    return;
  }

  status.textContent = 'Mengambil lokasi...';
  status.className = 'gps-status';

  navigator.geolocation.getCurrentPosition(
    function(position) {
      var lat = position.coords.latitude;
      var lng = position.coords.longitude;

      latInput.value = lat;
      lngInput.value = lng;

      status.textContent = '✓ Lokasi berhasil diambil!';
      status.className = 'gps-status success';

      if (lokasiInput.value === '') {
        lokasiInput.value = 'Koordinat: ' + lat.toFixed(6) + ', ' + lng.toFixed(6);
      }

      var coordDisplay = document.getElementById('coord-display');
      if (coordDisplay) {
        coordDisplay.textContent = '📍 Lat: ' + lat.toFixed(6) + ', Lng: ' + lng.toFixed(6);
      }
    },
    function(error) {
      switch(error.code) {
        case error.PERMISSION_DENIED:
          status.textContent = 'Izin lokasi ditolak. Mohon aktifkan GPS.';
          break;
        case error.POSITION_UNAVAILABLE:
          status.textContent = 'Informasi lokasi tidak tersedia.';
          break;
        case error.TIMEOUT:
          status.textContent = 'Permintaan lokasi timeout.';
          break;
        default:
          status.textContent = 'Terjadi kesalahan: ' + error.message;
      }
      status.className = 'gps-status error';
    },
    { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
  );
}
</script>

</body>
</html>