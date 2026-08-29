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

$edit_mode = isset($_GET['edit']) && $_GET['edit'] == '1';

if (isset($_POST['update'])) {
    $nama = trim($_POST['nama']);
    $telp = trim($_POST['telp']);
    $password = trim($_POST['password']);
    $error = '';

    $foto_lama = $user['foto'];
    $foto_baru = $foto_lama;

    if (!empty($_FILES['foto']['name'])) {
        $target_dir = "../asset/img/users/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0755, true);
        }
        
        $file_ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $new_filename = $username . '_' . time() . '.' . $file_ext;
        $target_file = $target_dir . $new_filename;
        
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (!in_array($file_ext, $allowed)) {
            $error = "Format foto tidak didukung. Gunakan JPG, PNG, GIF, atau WebP.";
        } elseif ($_FILES['foto']['size'] > 2000000) {
            $error = "Ukuran foto maksimal 2MB.";
        } else {
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $target_file)) {
                if ($foto_lama && file_exists($target_dir . $foto_lama)) {
                    unlink($target_dir . $foto_lama);
                }
                $foto_baru = $new_filename;
            } else {
                $error = "Gagal upload foto.";
            }
        }
    }

    if (empty($error)) {
        if (empty($nama) || empty($telp)) {
            $error = "Nama dan telepon harus diisi.";
        } else {
            $update_query = "UPDATE users SET nama = ?, telp = ?, foto = ?";
            $params = [$nama, $telp, $foto_baru];
            $types = "sss";

            if (!empty($password)) {
                $update_query .= ", password = ?";
                $params[] = $password;
                $types .= "s";
            }

            $update_query .= " WHERE username = ?";
            $params[] = $username;
            $types .= "s";

            $stmt_update = mysqli_prepare($conn, $update_query);
            mysqli_stmt_bind_param($stmt_update, $types, ...$params);
            if (mysqli_stmt_execute($stmt_update)) {
                echo "<script>alert('Profil berhasil diperbarui!'); location.href='profil.php';</script>";
            } else {
                $error = "Gagal memperbarui profil.";
            }
            mysqli_stmt_close($stmt_update);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Profil - Masyarakat</title>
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
      position:fixed;
      top:20px;
      right:20px;
      z-index:1001;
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
      max-width: 500px;
      margin: 0 auto;
    }

    @media(max-width:576px){
      .form-card{padding:20px;}
    }

    .form-card h2 {
      color:  #10b981;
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

    .info-box {
      background: #f8fafc;
      padding: 20px;
      border-radius: 12px;
      margin-bottom: 15px;
    }

    .info-box label {
      font-size: 0.85rem;
      color: var(--gray);
      font-weight: 600;
      display: block;
      margin-bottom: 4px;
    }

    .info-box p {
      font-size: 1rem;
      color: var(--dark);
      margin: 0;
      font-weight: 500;
    }

    .role-badge {
      display: inline-block;
      background: #10b981;
      color: white;
      padding: 4px 12px;
      border-radius: 20px;
      font-size: 0.8rem;
      font-weight: 600;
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
      margin-bottom: 18px;
    }

    .form-group label {
      display: block;
      font-weight: 600;
      margin-bottom: 8px;
      color: var(--dark);
    }

    .form-group input {
      width: 100%;
      padding: 14px 18px;
      border: 2px solid #e2e8f0;
      border-radius: 12px;
      font-size: 1rem;
      transition: 0.25s;
    }

    .form-group input:focus {
      outline: none;
      border-color: var(--primary);
    }

    .form-group input[readonly] {
      background: #f1f5f9;
      color: var(--gray);
    }

    .btn-group {
      display: flex;
      gap: 12px;
      margin-top: 20px;
    }

    .btn-submit {
      flex: 1;
      padding: 14px;
      background: var(--primary);
      color: white;
      border: none;
      border-radius: 12px;
      font-size: 1rem;
      font-weight: 700;
      cursor: pointer;
      transition: 0.3s;
    }

    .btn-submit:hover {
      background: var(--primary-dark);
    }

    .btn-cancel {
      flex: 1;
      padding: 14px;
      background: #64748b;
      color: white;
      border: none;
      border-radius: 12px;
      font-size: 1rem;
      font-weight: 700;
      cursor: pointer;
      transition: 0.3s;
      text-decoration: none;
      text-align: center;
    }

    .btn-cancel:hover {
      background: #475569;
    }

    .btn-edit {
      display: block;
      width: 100%;
      padding: 14px;
      background: var(--primary);
      color: white;
      border: none;
      border-radius: 12px;
      font-size: 1rem;
      font-weight: 700;
      cursor: pointer;
      transition: 0.3s;
      text-align: center;
      text-decoration: none;
      margin-top: 20px;
    }

    .btn-edit:hover {
      background: var(--primary-dark);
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
      .navbar-toggle{
        display:block;
        position:fixed;
        top:20px;
        right:20px;
      }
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
      .form-card {
        padding: 20px;
      }
      .btn-group{
        flex-direction:column;
      }
      .btn-submit, .btn-cancel{
        width:100%;
      }
    }
  </style>
</head>
<body>
  <button class="navbar-toggle" onclick="document.querySelector('.navbar-menu').classList.toggle('active')">
  <span class="navbar-toggle-icon">☰</span>
  <span class="navbar-toggle-text">Menu</span>
</button>

  <nav class="navbar">
  <div class="container">
    <a href="index.php" class="navbar-brand">
      <img src="../asset/img/logo.png" alt="Logo">
      <div class="brand-text">
        <span class="brand-title">ADUMAS</span>
        <span class="brand-subtitle">Aduan masyarakat</span>
      </div>
    </a>
    <ul class="navbar-menu">
      <a href="index.php">Home</a>
      <a href="pengaduan.php">Buat Pengaduan</a>
      <a href="riwayat.php">Riwayat</a>
      <a href="profil.php" class="active">Profil</a>
      <a href="../logout.php" class="btn-logout">Logout</a>
    </ul>
  </div>
</nav>

  <main>
    <div class="form-card">
      <h2>Profil Anda</h2>
      <p class="subtitle">Kelola informasi akun Anda</p>

      <?php if (!empty($error)): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <?php if (!$edit_mode): ?>
        <div style="text-align: center; margin-bottom: 20px;">
          <?php 
            $foto_path = !empty($user['foto']) ? '../asset/img/users/' . $user['foto'] : '';
            $foto_exists = !empty($user['foto']) && file_exists(__DIR__ . '/../asset/img/users/' . $user['foto']);
          ?>
          <?php if ($foto_exists): ?>
            <img src="../asset/img/users/<?= htmlspecialchars($user['foto']) ?>" alt="Foto Profil" style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover; border: 4px solid var(--primary);">
          <?php else: ?>
            <img src="../asset/img/foto.png" alt="Foto Profil" style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover; border: 4px solid var(--primary);">
          <?php endif; ?>
        </div>

        <div class="info-box">
          <label>Nama</label>
          <p><?= htmlspecialchars($user['nama']) ?></p>
        </div>

        <div class="info-box">
          <label>Username</label>
          <p><?= htmlspecialchars($user['username']) ?></p>
        </div>

        <div class="info-box">
          <label>Telepon</label>
          <p><?= htmlspecialchars($user['telp']) ?></p>
        </div>

        <div class="info-box">
          <label>Role</label>
          <p><span class="role-badge">Masyarakat</span></p>
        </div>

        <a href="profil.php?edit=1" class="btn-edit">Edit Profil</a>
      <?php else: ?>
        <form method="post" enctype="multipart/form-data">
          <div class="form-group">
            <label for="nama">Nama</label>
            <input type="text" id="nama" name="nama" value="<?= htmlspecialchars($user['nama']) ?>" required>
          </div>

          <div class="form-group">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" value="<?= htmlspecialchars($user['username']) ?>" readonly>
          </div>

          <div class="form-group">
            <label for="telp">Telepon</label>
            <input type="text" id="telp" name="telp" value="<?= htmlspecialchars($user['telp']) ?>" required>
          </div>

          <div class="form-group">
            <label for="password">Password Baru (Opsional)</label>
            <input type="password" id="password" name="password" placeholder="Kosongkan jika tidak ingin mengubah">
          </div>

          <div class="form-group">
            <label for="foto">Foto Profil</label>
            <input type="file" id="foto" name="foto" accept="image/*" onchange="previewFoto(this)">
            <input type="hidden" name="foto_lama" value="<?= htmlspecialchars($user['foto'] ?? '') ?>">
            <div id="preview-container" style="margin-top: 10px;">
              <?php 
                $foto_edit_path = !empty($user['foto']) ? '../asset/img/users/' . $user['foto'] : '';
                $foto_edit_exists = !empty($user['foto']) && file_exists(__DIR__ . '/../asset/img/users/' . $user['foto']);
              ?>
              <?php if ($foto_edit_exists): ?>
                <img id="preview-foto" src="../asset/img/users/<?= htmlspecialchars($user['foto']) ?>" alt="Preview" style="width: 100px; height: 100px; border-radius: 50%; object-fit: cover; border: 3px solid var(--primary);">
              <?php else: ?>
                <img id="preview-foto" src="../asset/img/foto.png" alt="Preview" style="width: 100px; height: 100px; border-radius: 50%; object-fit: cover; border: 3px solid var(--primary); display: none;">
              <?php endif; ?>
            </div>
          </div>

          <div class="btn-group">
            <a href="profil.php" class="btn-cancel">Batal</a>
            <button type="submit" name="update" class="btn-submit">Simpan</button>
          </div>
        </form>
      <?php endif; ?>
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
    function previewFoto(input) {
      var preview = document.getElementById('preview-foto');
      if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
          preview.src = e.target.result;
          preview.style.display = 'block';
        }
        reader.readAsDataURL(input.files[0]);
      }
    }
  </script>
</body>
</html>
