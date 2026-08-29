<?php
session_start();
include 'config/koneksi.php';

$error = '';

if (isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (!empty($username) && !empty($password)) {
        $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE username = ?");
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($row = mysqli_fetch_assoc($result)) {
            if ($password === $row['password']) {
                $_SESSION['username'] = $row['username'];
                $_SESSION['status'] = "login";
                $_SESSION['role'] = $row['role'];
                $_SESSION['id_user'] = $row['id_user'];

                if ($row['role'] == 'admin') {
                    header("Location: admin/dashboard.php");
                } elseif ($row['role'] == 'petugas') {
                    header("Location: petugas/dashboard.php");
                } else {
                    header("Location: masyarakat/index.php");
                }
                exit();
            } else {
                $error = "Password salah.";
            }
        } else {
            $error = "Username tidak ditemukan.";
        }

        mysqli_stmt_close($stmt);
    } else {
        $error = "Username dan password harus diisi.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — ADUMAS</title>
  <link rel="icon" type="image/png" href="asset/img/logo.png">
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
.navbar-menu a:hover{
  background:rgba(37,99,235,0.08);
  color:var(--primary);
}
.btn-nav{
  padding:10px 22px;
  border-radius:10px;
  font-weight:600;
  font-size:0.9rem;
  border:2px solid var(--primary);
  background:transparent;
  color:var(--primary);
}
.btn-nav:hover{
  background:var(--primary);
  color:white;
}
.btn-nav-primary{
  background:var(--primary);
  color:white;
  border:2px solid var(--primary);
}
.btn-nav-primary:hover{
  background:var(--primary-dark);
  border-color:var(--primary-dark);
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

.login-section{
  min-height:100vh;
  display:flex;
  align-items:center;
  justify-content:center;
  padding:100px 20px 50px;
  background:linear-gradient(135deg,#0f172a,#1e293b);
}

.login-card{
  background:var(--white);
  padding:50px;
  border-radius:24px;
  width:100%;
  max-width:450px;
  box-shadow:0 20px 60px rgba(0,0,0,0.3);
}

.login-card h2{
  font-size:1.8rem;
  font-weight:800;
  color:var(--primary);
  text-align:center;
  margin-bottom:10px;
}

.login-card .subtitle{
  text-align:center;
  color:var(--gray);
  margin-bottom:30px;
}

.alert-error{
  background:#fee2e2;
  color:#dc2626;
  padding:14px 18px;
  border-radius:12px;
  margin-bottom:20px;
  font-size:0.9rem;
  font-weight:500;
}

.form-group{
  margin-bottom:20px;
}

.form-group label{
  display:block;
  font-weight:600;
  margin-bottom:8px;
  color:var(--dark);
}

.form-group input{
  width:100%;
  padding:14px 18px;
  border:2px solid #e2e8f0;
  border-radius:12px;
  font-size:1rem;
  transition:0.25s;
}

.form-group input:focus{
  outline:none;
  border-color:var(--primary);
}

.btn-login{
  width:100%;
  padding:14px;
  background:var(--primary);
  color:white;
  border:none;
  border-radius:12px;
  font-size:1rem;
  font-weight:700;
  cursor:pointer;
  transition:0.3s;
  margin-top:10px;
}

.btn-login:hover{
  background:var(--primary-dark);
  transform:translateY(-2px);
}

.login-footer{
  text-align:center;
  margin-top:25px;
  color:var(--gray);
}

.login-footer a{
  color:var(--primary);
  font-weight:600;
  text-decoration:none;
}

.login-footer a:hover{
  text-decoration:underline;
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
  color:#2563eb;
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
  .login-card{
    padding:35px 25px;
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
      <img src="asset/img/logo.png" alt="Logo">
      <div class="brand-text">
        <span class="brand-title">ADUMAS</span>
        <span class="brand-subtitle">Aduan masyarakat</span>
      </div>
    </a>

    <ul class="navbar-menu">
      <a href="index.php">Beranda</a>
      <a href="login.php" class="btn-nav">Masuk</a>
      <a href="daftar.php" class="btn-nav btn-nav-primary">Daftar</a>
    </ul>
  </div>
</nav>

<section class="login-section">
  <div class="login-card">
    <h2>Masuk</h2>
    <p class="subtitle">Selamat datang kembali di ADUMAS</p>

    <?php if (!empty($error)): ?>
      <div class="alert-error"><?= htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="form-group">
        <label>Username</label>
        <input type="text" name="username" placeholder="Masukkan username" required>
      </div>

      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" placeholder="Masukkan password" required>
      </div>

      <button type="submit" name="login" class="btn-login">Masuk</button>
    </form>

    <p class="login-footer">Belum punya akun? <a href="daftar.php">Daftar di sini</a></p>
  </div>
</section>

<footer class="site-footer">
  <div class="footer-container">
    <div class="footer-about">
      <div class="footer-brand">
        <img src="asset/img/logo.png" alt="Logo">
        <span>ADUMAS</span>
      </div>
      <p class="footer-desc">Platform pengaduan masyarakat untuk menyampaikan aspirasi dan keluhan dengan mudah, cepat, dan transparan.</p>
    </div>
    
    <div class="footer-links-section">
      <h4>Menu</h4>
      <ul class="footer-links">
        <li><a href="index.php">Beranda</a></li>
        <li><a href="index.php#prosedur">Prosedur</a></li>
        <li><a href="index.php#statistik">Statistik</a></li>
        <li><a href="index.php#tentang">Tentang</a></li>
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