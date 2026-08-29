<?php
include 'config/koneksi.php';

$total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan"))['total'] ?? 0;
$proses = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan WHERE status='proses'"))['total'] ?? 0;
$selesai = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan WHERE status='selesai'"))['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ADUMAS — Aduan Masyarakat</title>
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

@keyframes fadeInUp{
  from{
    opacity:0;
    transform:translateY(30px);
  }
  to{
    opacity:1;
    transform:translateY(0);
  }
}

@keyframes fadeIn{
  from{opacity:0;}
  to{opacity:1;}
}

@keyframes slideInLeft{
  from{
    opacity:0;
    transform:translateX(-50px);
  }
  to{
    opacity:1;
    transform:translateX(0);
  }
}

@keyframes slideInRight{
  from{
    opacity:0;
    transform:translateX(50px);
  }
  to{
    opacity:1;
    transform:translateX(0);
  }
}

@keyframes pulse{
  0%,100%{transform:scale(1);}
  50%{transform:scale(1.05);}
}

@keyframes float{
  0%,100%{transform:translateY(0);}
  50%{transform:translateY(-10px);}
}

.animate-fade-in-up{
  animation:fadeInUp 0.8s ease forwards;
}

.animate-fade-in{
  animation:fadeIn 0.6s ease forwards;
}

.animate-slide-left{
  animation:slideInLeft 0.8s ease forwards;
}

.animate-slide-right{
  animation:slideInRight 0.8s ease forwards;
}

.delay-1{animation-delay:0.1s;opacity:0;}
.delay-2{animation-delay:0.2s;opacity:0;}
.delay-3{animation-delay:0.3s;opacity:0;}
.delay-4{animation-delay:0.4s;opacity:0;}
.delay-5{animation-delay:0.5s;opacity:0;}

.animate-fade-in-up,
.animate-slide-left,
.animate-slide-right{
  opacity:0;
  transform:translateY(30px);
  transition:all 0.8s ease;
}

.animate-fade-in-up.visible,
.animate-fade-in-up.visible{
  opacity:1;
  transform:translateY(0);
}

.animate-slide-left{
  transform:translateX(-50px);
}

.animate-slide-left.visible{
  opacity:1;
  transform:translateX(0);
}

.animate-slide-right{
  transform:translateX(50px);
}

.animate-slide-right.visible{
  opacity:1;
  transform:translateX(0);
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
  width:80px;
  height:80px;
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
  cursor:pointer;
  background:none;
  border:none;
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

.hero{
  min-height:100vh;
  display:flex;
  align-items:center;
  padding:100px 20px 60px;
  background:linear-gradient(135deg,#0f172a,#1e293b);
  color:white;
}
.hero-container{
  max-width:1100px;
  margin:0 auto;
  display:grid;
  grid-template-columns:1fr 1fr;
  gap:50px;
  align-items:center;
}
.hero h1{
  font-size:2.8rem;
  font-weight:800;
  line-height:1.2;
}
.hero span{
  color:var(--primary);
}
.hero p{
  margin:20px 0;
  color:#94a3b8;
  font-size:1.1rem;
}
.hero-buttons{
  display:flex;
  gap:15px;
}
.hero img{
  width:100%;
  max-width:400px;
  border-radius:20px;
  animation:float 4s ease-in-out infinite;
}

.btn{
  display:inline-block;
  padding:12px 24px;
  border-radius:12px;
  text-decoration:none;
  font-weight:600;
  font-size:1rem;
  transition:0.3s;
}
.btn-primary{
  background:var(--primary);
  color:white;
}
.btn-primary:hover{
  background:var(--primary-dark);
  transform:translateY(-2px);
}
.btn-secondary{
  background:rgba(255,255,255,0.1);
  border:1px solid rgba(255,255,255,0.2);
  color:white;
}
.btn-secondary:hover{
  background:rgba(255,255,255,0.15);
}

.section{
  min-height:100vh;
  padding:80px 20px;
  display:flex;
  flex-direction:column;
  justify-content:center;
}
.section .container{
  max-width:1000px;
  margin:0 auto;
  width:100%;
}
.section h2{
  font-size:2rem;
  font-weight:700;
  text-align:center;
  margin-bottom:10px;
}
.section-desc{
  text-align:center;
  color:var(--gray);
  margin-bottom:40px;
}

.grid{
  display:grid;
  gap:25px;
}
.grid-3{
  grid-template-columns:repeat(auto-fit,minmax(250px,1fr));
}

.card{
  background:var(--white);
  padding:35px 25px;
  border-radius:20px;
  text-align:center;
  box-shadow:0 10px 40px rgba(0,0,0,0.08);
  transition:0.3s;
}
.card:hover{
  transform:translateY(-8px);
}
.card-icon{
  width:70px;
  height:70px;
  background:linear-gradient(135deg,#2563eb,#3b82f6);
  border-radius:20px;
  display:flex;
  align-items:center;
  justify-content:center;
  margin:0 auto 20px;
  font-size:1.8rem;
}
.card h3{
  font-size:1.3rem;
  margin-bottom:10px;
}
.card p{
  color:var(--gray);
  font-size:0.95rem;
}

.statistik{
  background:linear-gradient(135deg,#0f172a,#1e293b);
  color:white;
}
.statistik .card{
  background:rgba(255,255,255,0.05);
  border:1px solid rgba(255,255,255,0.1);
}
.statistik h3{
  font-size:2.5rem;
  color:#3b82f6;
}
.statistik p{
  color:#94a3b8;
}

.tentang-box{
  background:var(--white);
  padding:50px;
  border-radius:24px;
  text-align:center;
  box-shadow:0 10px 40px rgba(0,0,0,0.08);
}
.tentang-box p{
  color:var(--gray);
  margin-bottom:15px;
  line-height:1.8;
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
  .hero-container{
    grid-template-columns:1fr;
    text-align:center;
  }
  .hero h1{
    font-size:2rem;
  }
  .hero-buttons{
    justify-content:center;
  }
  .hero img{
    display:block;
    max-width:280px;
    margin:30px auto 0;
  }
  .navbar-menu{
    display:none;
    position:absolute;
    top:70px;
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
  .tentang-box{
    padding:30px 20px;
  }
}
</style>
</head>

<body>

<nav class="navbar">
  <div class="container">
    <a href="#home" class="navbar-brand animate-fade-in-up">
      <img src="asset/img/logo.png" alt="Logo">
      <div class="brand-text">
        <span class="brand-title">ADUMAS</span>
        <span class="brand-subtitle">Aduan masyarakat</span>
      </div>
    </a>

    <button class="navbar-toggle" onclick="document.querySelector('.navbar-menu').classList.toggle('active')">
  <span class="navbar-toggle-icon">☰</span>
  <span class="navbar-toggle-text">Menu</span>
</button>

    <ul class="navbar-menu animate-fade-in-up delay-2">
      <a href="#home">Home</a>
      <a href="#prosedur">Prosedur</a>
      <a href="#statistik">Statistik</a>
      <a href="#tentang">Tentang</a>
      <a href="login.php" class="btn-nav">Masuk</a>
      <a href="daftar.php" class="btn-nav btn-nav-primary">Daftar</a>
    </ul>
  </div>
</nav>


<section class="hero" id="home">
  <div class="hero-container">
    <div class="animate-slide-left">
      <h1>Layanan Aduan<br><span>Masyarakat</span></h1>
      <p>Platform terpercaya untuk menyampaikan aspirasi dan keluhan masyarakat. Cepat, mudah, dan transparan dalam penanganan pengaduan.</p>
      <div class="hero-buttons">
        <a href="daftar.php" class="btn btn-primary">Daftar Sekarang</a>
        <a href="login.php" class="btn btn-secondary">Masuk</a>
      </div>
    </div>
    <div class="animate-slide-right" style="text-align:right;">
      <img src="asset/img/ilustrasi.png">
    </div>
  </div>
</section>


<section class="section" id="prosedur">
  <div class="container">
    <h2 class="animate-fade-in-up">Cara Mengadu</h2>
    <p class="section-desc animate-fade-in-up delay-1">Ikuti langkah mudah berikut</p>

    <div class="grid grid-3">
      <div class="card animate-fade-in-up delay-2">
        <div class="card-icon">👤</div>
        <h3>1. Daftar Akun</h3>
        <p>Buat akun masyarakat terlebih dahulu untuk mengirim pengaduan</p>
      </div>

      <div class="card animate-fade-in-up delay-3">
        <div class="card-icon">📝</div>
        <h3>2. Kirim Laporan</h3>
        <p>Tulis pengaduan lengkap dengan bukti dan kirim ke sistem</p>
      </div>

      <div class="card animate-fade-in-up delay-4">
        <div class="card-icon">✓</div>
        <h3>3. Tunggu Proses</h3>
        <p>Laporan akan diproses dan diverifikasi oleh admin</p>
      </div>
    </div>
  </div>
</section>


<section class="section statistik" id="statistik">
  <div class="container">
    <h2 class="animate-fade-in-up">Statistik Pengaduan</h2>
    <p class="section-desc animate-fade-in-up delay-1" style="color:#94a3b8;">Data pengaduan masyarakat</p>

    <div class="grid grid-3">
      <div class="card animate-fade-in-up delay-2">
        <h3><?= $total ?></h3>
        <p>Total Laporan</p>
      </div>

      <div class="card animate-fade-in-up delay-3">
        <h3><?= $proses ?></h3>
        <p>Sedang Diproses</p>
      </div>

      <div class="card animate-fade-in-up delay-4">
        <h3><?= $selesai ?></h3>
        <p>Selesai Dikerjakan</p>
      </div>
    </div>
  </div>
</section>


<section class="section" id="tentang">
  <div class="container">
    <h2 class="animate-fade-in-up">Tentang ADUMAS</h2>
    <div class="tentang-box animate-fade-in-up delay-2">
        <span style="font-size:3rem;">🏛️</span>
      <p>ADUMAS adalah platform pengaduan masyarakat yang dirancang untuk memudahkan warga melaporkan berbagai masalah dan keluhan kepada pihak berwenang.</p>
      <p>Dengan antarmuka yang modern dan sistem yang efisien, kami berkomitmen untuk meningkatkan transparansi dan responsivitas dalam penanganan pengaduan.</p>
      <p><strong>Bergabunglah dengan kami dalam mewujudkan pelayanan publik yang lebih baik!</strong></p>
    </div>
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
        <li><a href="#home">Beranda</a></li>
        <li><a href="#prosedur">Prosedur</a></li>
        <li><a href="#statistik">Statistik</a></li>
        <li><a href="#tentang">Tentang</a></li>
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
const observerOptions={
  threshold:0.1,
  rootMargin:"0px 0px -50px 0px"
};

const observer=new IntersectionObserver((entries)=>{
  entries.forEach(entry=>{
    if(entry.isIntersecting){
      entry.target.classList.add('visible');
    }
  });
},observerOptions);

document.querySelectorAll('.animate-fade-in-up, .animate-slide-left, .animate-slide-right').forEach(el=>{
  observer.observe(el);
});

document.querySelectorAll('a[href^="#"]').forEach(anchor=>{
  anchor.addEventListener('click',function(e){
    e.preventDefault();
    const target=document.querySelector(this.getAttribute('href'));
    if(target){
      target.scrollIntoView({behavior:'smooth',block:'start'});
    }
  });
});
</script>

</body>
</html>