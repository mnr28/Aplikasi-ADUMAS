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

$username = $_SESSION['username'];

$stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE username = ?");
mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$user) {
    $user = [
        'nama' => 'Petugas',
        'username' => $username,
        'telp' => '-',
        'foto' => ''
    ];
}

$fotoUser = !empty($user['foto']) ? basename($user['foto']) : '';
$pathFotoUser = __DIR__ . '/../asset/img/users/' . $fotoUser;
$urlFotoUser = '../asset/img/foto.png';
if ($fotoUser !== '' && file_exists($pathFotoUser)) {
    $urlFotoUser = '../asset/img/users/' . $fotoUser;
}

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
<title>Profil - ADUMAS</title>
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
.panel-body{padding:24px;}

.alert-error{background:#fee2e2;color:#dc2626;padding:12px 14px;border-radius:8px;margin-bottom:18px;font-size:14px;}

.profile-avatar-wrap{text-align:center;margin-bottom:24px;}

.profile-avatar{
  width:120px;
  height:120px;
  border-radius:50%;
  object-fit:cover;
  border:4px solid #bfdbfe;
}

.info-grid{
  display:grid;
  grid-template-columns:repeat(2, 1fr);
  gap:16px;
  margin-bottom:20px;
}

.info-box{
  background:#f8fafc;
  border:1px solid #e2e8f0;
  border-radius:10px;
  padding:16px;
}

.info-box label{
  font-size:12px;
  color:var(--muted);
  display:block;
  margin-bottom:6px;
  font-weight:600;
}

.info-box p{font-size:15px;font-weight:600;}

.role-badge{
  display:inline-block;
  padding:5px 10px;
  border-radius:20px;
  background:#dbeafe;
  color:#1e40af;
  font-size:12px;
  font-weight:700;
}

.btn-edit{
  display:inline-block;
  padding:10px 20px;
  border-radius:8px;
  background:var(--blue);
  color:#fff;
  text-decoration:none;
  font-weight:600;
  font-size:13px;
  transition:var(--transition);
  border:none;
  cursor:pointer;
}

.btn-edit:hover{background:#1d4ed8;}

.form-group{margin-bottom:16px;}

.form-group label{
  display:block;
  margin-bottom:7px;
  font-weight:600;
  font-size:13px;
}

.form-group input{
  width:100%;
  border:1px solid #cbd5e1;
  border-radius:8px;
  background:#fff;
  padding:10px 12px;
  font-size:14px;
  outline:none;
  transition:var(--transition);
}

.form-group input:focus{
  border-color:#93c5fd;
  box-shadow:0 0 0 2px rgba(59,130,246,0.15);
}

.form-group input[readonly]{
  background:#f1f5f9;
  color:var(--muted);
}

.preview-avatar{
  width:80px;
  height:80px;
  border-radius:50%;
  object-fit:cover;
  border:3px solid #93c5fd;
  margin-top:10px;
  display:block;
}

.btn-group{display:flex;gap:10px;margin-top:20px;}

.btn-submit,.btn-cancel{
  border:none;
  border-radius:8px;
  padding:10px 20px;
  font-weight:600;
  font-size:13px;
  cursor:pointer;
  transition:var(--transition);
}

.btn-submit{background:var(--blue);color:#fff;}
.btn-submit:hover{background:#1d4ed8;}

.btn-cancel{background:#e2e8f0;color:#334155;text-decoration:none;display:inline-block;}
.btn-cancel:hover{background:#cbd5e1;}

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
  .panel-body{padding:16px;}
  .info-grid{grid-template-columns:1fr;}
  .profile-avatar{width:100px;height:100px;}
  .btn-group{flex-direction:column;}
  .btn-submit,.btn-cancel{width:100%;text-align:center;}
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
    <span><a href="profil.php" class="profil"><?= htmlspecialchars($user['nama']); ?></a></span>
    <a href="profil.php" class="profil"><img src="<?= htmlspecialchars($urlFotoUser); ?>" alt="Foto Profil" class="user-avatar"></a>
  </div>
</header>

<nav class="sidebar" id="sidebar">
  <ul class="sidebar-menu">
    <li><a href="dashboard.php"><span class="menu-emoji">📊</span> Dashboard</a></li>
    <li><a href="data_pengaduan.php"><span class="menu-emoji">📁</span> Data Pengaduan</a></li>
    <li><a href="verifikasi.php"><span class="menu-emoji">✅</span> Verifikasi</a></li>
    <li><a href="tanggapan.php"><span class="menu-emoji">💬</span> Tanggapan</a></li>
    <li><a href="profil.php" class="active"><span class="menu-emoji">👤</span> Profil</a></li>
  </ul>
  <div class="sidebar-footer"><a href="../logout.php" class="logout-link"><span class="menu-emoji">🚪</span> Logout</a></div>
</nav>
<div class="overlay" id="overlay"></div>

<main class="main">
  <section class="page-title">
    <h2>Profil Petugas</h2>
    <p>Kelola informasi akun Anda.</p>
  </section>

  <section class="panel">
    <div class="panel-body">

      <?php if (!empty($error)): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <?php if (!$edit_mode): ?>
        <div class="profile-avatar-wrap">
          <?php 
            $foto_exists = !empty($user['foto']) && file_exists(__DIR__ . '/../asset/img/users/' . $user['foto']);
          ?>
          <?php if ($foto_exists): ?>
            <img src="../asset/img/users/<?= htmlspecialchars($user['foto']) ?>" alt="Foto Profil" class="profile-avatar">
          <?php else: ?>
            <img src="../asset/img/foto.png" alt="Foto Profil" class="profile-avatar">
          <?php endif; ?>
        </div>

        <div class="info-grid">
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
            <p><span class="role-badge">Petugas</span></p>
          </div>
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
            <div id="preview-container">
              <?php 
                $foto_edit_exists = !empty($user['foto']) && file_exists(__DIR__ . '/../asset/img/users/' . $user['foto']);
              ?>
              <?php if ($foto_edit_exists): ?>
                <img id="preview-foto" src="../asset/img/users/<?= htmlspecialchars($user['foto']) ?>" alt="Preview" class="preview-avatar">
              <?php else: ?>
                <img id="preview-foto" src="../asset/img/foto.png" alt="Preview" class="preview-avatar" style="display:none;">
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