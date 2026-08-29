<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] != 'admin') {
    echo "<script>alert('Anda tidak memiliki akses ke halaman ini!'); location.href='../login.php';</script>";
    exit;
}

$username = $_SESSION['username'];
$stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE username = ?");
mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$admin = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$admin) {
    $admin = ['nama' => 'Admin', 'foto' => ''];
}

$fotoAdmin = !empty($admin['foto']) ? basename($admin['foto']) : '';
$pathFotoAdmin = __DIR__ . '/../asset/img/users/' . $fotoAdmin;
$urlFotoAdmin = '../asset/img/foto.png';
if ($fotoAdmin !== '' && file_exists($pathFotoAdmin)) {
    $urlFotoAdmin = '../asset/img/users/' . $fotoAdmin;
}

$filter_bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$filter_tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

$nama_bulan = ['01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April','05'=>'Mei','06'=>'Juni','07'=>'Juli','08'=>'Agustus','09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'];

$total = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM pengaduan WHERE MONTH(tgl_pengaduan) = '$filter_bulan' AND YEAR(tgl_pengaduan) = '$filter_tahun'"));
$menunggu = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM pengaduan WHERE MONTH(tgl_pengaduan) = '$filter_bulan' AND YEAR(tgl_pengaduan) = '$filter_tahun' AND status = '0'"));
$proses = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM pengaduan WHERE MONTH(tgl_pengaduan) = '$filter_bulan' AND YEAR(tgl_pengaduan) = '$filter_tahun' AND status = 'proses'"));
$selesai = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM pengaduan WHERE MONTH(tgl_pengaduan) = '$filter_bulan' AND YEAR(tgl_pengaduan) = '$filter_tahun' AND status = 'selesai'"));

if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="laporan_pengaduan_'.$nama_bulan[$filter_bulan].'_'.$filter_tahun.'.xls"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    $query = mysqli_query($conn, "SELECT p.id_pengaduan, p.tgl_pengaduan, p.isi_laporan, p.foto, p.lokasi, p.latitude, p.longitude, p.status, u.nama FROM pengaduan p JOIN users u ON p.id_user = u.id_user WHERE MONTH(p.tgl_pengaduan) = '$filter_bulan' AND YEAR(p.tgl_pengaduan) = '$filter_tahun' ORDER BY p.id_pengaduan DESC");
    
    echo '<!DOCTYPE html>
    <html>
    <head>
    <meta charset="UTF-8">
    <title>Laporan Pengaduan - '.$nama_bulan[$filter_bulan].' '.$filter_tahun.'</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; color: #000; }
        .header { text-align: center; margin-bottom: 15px; }
        .header h1 { font-size: 16px; margin-bottom: 2px; }
        .header p { font-size: 10px; color: #666; }
        .stats { margin-bottom: 10px; font-size: 10px; }
        .stats span { margin-right: 15px; }
        table { width: 100%; border-collapse: collapse; font-size: 9px; }
        th { background: #2563eb; color: #fff; padding: 5px; text-align: left; font-weight: bold; }
        td { padding: 4px 5px; border: 1px solid #ccc; }
        .footer { margin-top: 10px; font-size: 9px; color: #666; text-align: right; }
    </style>
    </head>
    <body>
    <div class="header">
        <h1>LAPORAN PENGADUAN MASYARAKAT</h1>
        <p>Bulan: '.$nama_bulan[$filter_bulan].' '.$filter_tahun.' | Total: '.$total.' | Menunggu: '.$menunggu.' | Proses: '.$proses.' | Selesai: '.$selesai.'</p>
    </div>
    <table>
    <tr>
        <th>No</th>
        <th>Nama</th>
        <th>Tanggal</th>
        <th>Laporan</th>
        <th>Lokasi</th>
        <th>Status</th>
    </tr>';
    
    $no = 1;
    while ($row = mysqli_fetch_assoc($query)) {
        $status = ($row['status'] == '0') ? 'Menunggu' : (($row['status'] == 'proses') ? 'Proses' : 'Selesai');
        $lokasi = !empty($row['lokasi']) ? $row['lokasi'] : '-';
        echo '<tr>
            <td>'.$no.'</td>
            <td>'.$row['nama'].'</td>
            <td>'.date('d/m/Y', strtotime($row['tgl_pengaduan'])).'</td>
            <td>'.$row['isi_laporan'].'</td>
            <td>'.$lokasi.'</td>
            <td>'.$status.'</td>
        </tr>';
        $no++;
    }
    echo '</table>
    <div class="footer">Dicetak: '.date('d/m/Y').' | ADUMAS</div>
    </body>
    </html>';
    exit;
}

$query = mysqli_query($conn, "SELECT p.id_pengaduan, p.tgl_pengaduan, p.isi_laporan, p.foto, p.lokasi, p.latitude, p.longitude, p.status, u.nama FROM pengaduan p JOIN users u ON p.id_user = u.id_user WHERE MONTH(p.tgl_pengaduan) = '$filter_bulan' AND YEAR(p.tgl_pengaduan) = '$filter_tahun' ORDER BY p.id_pengaduan DESC");

$print_date = date('d F Y');
$admin_name = htmlspecialchars($admin['nama']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan — ADUMAS Admin</title>
    <link rel="icon" type="image/x-icon" href="../asset/img/logo.png">
    <link rel="stylesheet" href="admin.css">
</head>
<body>

<header class="topbar">
    <div class="topbar-left">
        <button class="menu-toggle" id="menuToggle" type="button" aria-label="Buka menu" style="cursor:pointer;pointer-events:auto;display:flex;align-items:center;justify-content:center;background:var(--bg-main);border:none;border-radius:8px;width:40px;height:40px;font-size:20px;color:#64748b;z-index:1300;position:relative;">☰</button>
        <div class="brand">
            <div class="brand-logo"><img src="../asset/img/logo.png" alt="Logo"></div>
            <div class="brand-text">
                <h1>ADUMAS</h1>
                <span>Admin Panel</span>
            </div>
        </div>
    </div>
    <div class="topbar-right">
        <a href="profil.php" class="admin-profile">
            <img src="<?= htmlspecialchars($urlFotoAdmin) ?>" alt="Admin">
            <div class="admin-info">
                <span class="name"><?= htmlspecialchars($admin['nama']) ?></span>
                <span class="role">Administrator</span>
            </div>
        </a>
        <a href="../logout.php" class="logout-btn" title="Logout">🚪</a>
    </div>
</header>

<nav class="sidebar" id="sidebar">
    <div class="sidebar-title">Menu Utama</div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php"><span class="menu-icon">🏠</span> <span class="menu-text">Dashboard</span></a></li>
        <li><a href="data_pengaduan.php"><span class="menu-icon">📄</span> <span class="menu-text">Data pengaduan</span></a></li>
        <li><a href="verifikasi.php"><span class="menu-icon">✅</span> <span class="menu-text">Verifikasi</span></a></li>
        <li><a href="tanggapan.php"><span class="menu-icon">💬</span> <span class="menu-text">Tanggapan</span></a></li>
        <li><a href="data_pengguna.php"><span class="menu-icon">👥</span> <span class="menu-text">Pengguna</span></a></li>
        <li><a href="laporan.php" class="active"><span class="menu-icon">📊</span> <span class="menu-text">Laporan</span></a></li>
        <li><a href="profil.php"><span class="menu-icon">👤</span> <span class="menu-text">Profil</span></a></li>
    </ul>
</nav>
<div class="overlay" id="overlay"></div>

<main class="main" id="main">
    <section class="page-header">
        <h2>Laporan Pengaduan Bulan <?= $nama_bulan[$filter_bulan] ?> <?= $filter_tahun ?></h2>
        <p>Lihat dan export laporan pengaduan masyarakat.</p>
    </section>

    <div class="card">
        <div class="card-body">
            <form method="GET" class="controls" style="flex-wrap:wrap;gap:12px;">
                <div class="form-group" style="margin-bottom:0;flex:1;min-width:120px;">
                    <label for="bulan">Bulan</label>
                    <select name="bulan" id="bulan">
                        <?php
                        foreach($nama_bulan as $key=>$val){
                            $selected = ($key == $filter_bulan) ? 'selected' : '';
                            echo "<option value='$key' $selected>$val</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom:0;flex:1;min-width:120px;">
                    <label for="tahun">Tahun</label>
                    <input type="number" name="tahun" id="tahun" value="<?= $filter_tahun ?>" min="2020" max="<?= date('Y') ?>">
                </div>
                <div style="display:flex;gap:8px;align-items:flex-end;margin-bottom:0;">
                    <button type="submit" class="btn btn-primary">Tampilkan</button>
                    <button type="button" class="btn btn-secondary" onclick="window.print()">Cetak</button>
                    <a href="?bulan=<?= $filter_bulan ?>&tahun=<?= $filter_tahun ?>&export=excel" class="btn btn-success" target="_blank">Export Excel</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card print-area">
        <div class="card-header print-hide">
            <h3>Daftar Laporan</h3>
        </div>
        
        <div class="print-header">
            <div class="print-logo">
                <img src="../asset/img/logo.png" alt="Logo ADUMAS">
            </div>
            <div class="print-title">
                <h1>ADUMAS</h1>
                <h2>LAPORAN PENGADUAN MASYARAKAT</h2>
                <p class="print-period">Periode: <?= $nama_bulan[$filter_bulan] ?> <?= $filter_tahun ?></p>
            </div>
        </div>

        <div class="print-summary">
            <div class="summary-box total">
                <span class="summary-value"><?= $total ?></span>
                <span class="summary-label">Total</span>
            </div>
            <div class="summary-box proses">
                <span class="summary-value"><?= $proses ?></span>
                <span class="summary-label">Diproses</span>
            </div>
            <div class="summary-box selesai">
                <span class="summary-value"><?= $selesai ?></span>
                <span class="summary-label">Selesai</span>
            </div>
            <div class="summary-box menunggu">
                <span class="summary-value"><?= $menunggu ?></span>
                <span class="summary-label">Menunggu</span>
            </div>
        </div>

        <div class="print-divider"></div>

        <div class="table-wrap">
            <table class="print-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Pelapor</th>
                        <th>Tanggal</th>
                        <th>Isi Laporan</th>
                        <th>Lokasi</th>
                        <th>Foto</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $no = 1;
                    if (mysqli_num_rows($query) > 0) {
                        mysqli_data_seek($query, 0);
                        while ($row = mysqli_fetch_assoc($query)) {
                            $lokasiText = !empty($row['lokasi']) ? htmlspecialchars($row['lokasi']) : '-';
                            $statusText = 'Menunggu';
                            $statusClass = 'menunggu';
                            if($row['status'] == 'proses') { $statusText = 'Diproses'; $statusClass = 'proses'; }
                            elseif($row['status'] == 'selesai') { $statusText = 'Selesai'; $statusClass = 'selesai'; }
                            $fotoImg = !empty($row['foto']) ? '<img src="../uploads/'.$row['foto'].'" alt="Foto" class="foto-thumb">' : '-';
                            echo "<tr>
                                <td>{$no}</td>
                                <td>".htmlspecialchars($row['nama'])."</td>
                                <td>".date('d/m/Y', strtotime($row['tgl_pengaduan']))."</td>
                                <td>".htmlspecialchars($row['isi_laporan'])."</td>
                                <td>{$lokasiText}</td>
                                <td>{$fotoImg}</td>
                                <td><span class='status-badge {$statusClass}'>{$statusText}</span></td>
                            </tr>";
                            $no++;
                        }
                    } else {
                        echo "<tr><td colspan='7' class='empty-row'>Tidak ada data</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>

        <div class="print-footer">
            <div class="print-date">Dicetak: <?= $print_date ?></div>
            <div class="print-signature">
                <div class="signature-line"></div>
                <div class="signature-name"><?= $admin_name ?></div>
                <div class="signature-label">Admin ADUMAS</div>
            </div>
        </div>
    </div>
</main>

<style>
:root {
    --primary: #334155;
    --primary-light: #475569;
    --primary-dark: #1e293b;
    --accent: #3b82f6;
    --bg-white: #ffffff;
    --bg-light: #f8fafc;
    --text-dark: #1e293b;
    --text-medium: #64748b;
    --text-light: #94a3b8;
    --border: #e2e8f0;
    --border-dark: #cbd5e1;
    --success: #10b981;
    --warning: #f59e0b;
    --danger: #ef4444;
    --shadow: 0 1px 3px rgba(0,0,0,0.08);
    --shadow-md: 0 4px 6px rgba(0,0,0,0.07);
}

@media print {
    @page { size: A4; margin: 12mm; }
    
    * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    
    html, body { 
        font-family: Arial, Helvetica, sans-serif; 
        font-size: 10px; 
        background: white !important; 
        margin: 0 !important; 
        padding: 0 !important; 
        color: var(--text-dark) !important;
    }
    
    .topbar, .sidebar, .overlay, .page-header, .card-header, .controls, .btn, a, .form-group, .print-hide { display: none !important; }
    
    .main { 
        margin: 0 !important; 
        padding: 0 !important; 
        width: 100% !important; 
    }
    
    .card { 
        border: none !important; 
        box-shadow: none !important; 
        margin: 0 !important; 
        padding: 0 !important; 
        background: white !important;
    }
    
    .table-wrap { 
        padding: 0 !important; 
        overflow: visible !important; 
    }
    
    .print-header {
        display: flex !important;
        align-items: center;
        gap: 15px;
        padding-bottom: 15px;
        margin-bottom: 20px;
        border-bottom: 2px solid var(--primary) !important;
    }
    
    .print-logo img {
        width: 50px;
        height: 50px;
    }
    
    .print-title h1 {
        font-size: 22px !important;
        margin: 0 !important;
        color: var(--primary-dark) !important;
    }
    
    .print-title h2 {
        font-size: 14px !important;
        font-weight: 600;
        margin: 3px 0 !important;
        color: var(--text-dark) !important;
    }
    
    .print-period {
        font-size: 11px !important;
        color: var(--text-medium) !important;
    }
    
    .print-summary {
        display: flex !important;
        gap: 12px;
        margin-bottom: 20px;
    }
    
    .summary-box {
        flex: 1;
        padding: 10px 12px !important;
        border-radius: 6px !important;
    }
    
    .summary-value {
        font-size: 18px !important;
        font-weight: bold;
    }
    
    .summary-label {
        font-size: 9px !important;
    }
    
    .print-divider {
        display: block !important;
        height: 1px;
        background: var(--border-dark) !important;
        margin: 15px 0 !important;
    }
    
    table { 
        width: 100% !important; 
        border-collapse: collapse !important; 
    }
    
    thead { display: table-header-group; }
    
    tr { page-break-inside: avoid; }
    
    th, td { 
        padding: 7px 10px !important; 
        border: 1px solid #cbd5e1 !important; 
        font-size: 9px !important; 
        text-align: left !important; 
        vertical-align: middle !important;
    }
    
    th { 
        background: var(--primary) !important; 
        color: #fff !important; 
        font-weight: bold !important;
        font-size: 9px !important;
    }
    
    tr:nth-child(even) td {
        background: #f8fafc !important;
    }
    
    tr:hover td {
        background: #f1f5f9 !important;
    }
    
    td { word-wrap: break-word; }
    
    .foto-thumb {
        width: 32px !important;
        height: 32px !important;
        border-radius: 50% !important;
    }
    
    .status-badge {
        padding: 3px 8px !important;
        font-size: 8px !important;
        border-radius: 10px !important;
    }
    
    .empty-row { display: none; }
    
    .print-footer {
        display: flex !important;
        justify-content: space-between;
        align-items: flex-end;
        margin-top: 25px;
        padding-top: 15px;
        border-top: 1px solid var(--border-dark) !important;
    }
    
    .print-date {
        font-size: 9px !important;
        color: var(--text-medium) !important;
    }
    
    .print-signature {
        text-align: right !important;
    }
    
    .signature-line {
        width: 120px !important;
        border-bottom: 1px solid var(--text-dark) !important;
        margin-bottom: 5px !important;
    }
    
    .signature-name {
        font-size: 10px !important;
        font-weight: bold;
    }
    
    .signature-label {
        font-size: 8px !important;
        color: var(--text-medium) !important;
    }
}

@media screen {
    .print-header {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 20px;
        background: var(--bg-white);
        border-bottom: 2px solid var(--primary);
        margin: -10px -10px 20px -10px;
    }
    
    .print-logo img {
        width: 55px;
        height: 55px;
        object-fit: contain;
    }
    
    .print-title h1 {
        font-size: 24px;
        font-weight: 700;
        color: var(--primary-dark);
        margin: 0;
        letter-spacing: -0.5px;
    }
    
    .print-title h2 {
        font-size: 14px;
        font-weight: 600;
        color: var(--text-dark);
        margin: 4px 0 0 0;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .print-period {
        font-size: 12px;
        color: var(--text-medium);
        margin: 6px 0 0 0;
    }
    
    .print-summary {
        display: flex;
        gap: 12px;
        margin-bottom: 20px;
    }
    
    .summary-box {
        flex: 1;
        padding: 14px 16px;
        border-radius: 8px;
        text-align: center;
        box-shadow: var(--shadow);
    }
    
    .summary-box.total { background: var(--primary); color: white; }
    .summary-box.proses { background: var(--warning); color: white; }
    .summary-box.selesai { background: var(--success); color: white; }
    .summary-box.menunggu { background: var(--text-light); color: white; }
    
    .summary-value {
        font-size: 22px;
        font-weight: 700;
        display: block;
    }
    
    .summary-label {
        font-size: 10px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        opacity: 0.9;
    }
    
    .print-divider {
        height: 2px;
        background: linear-gradient(to right, var(--primary), var(--border));
        margin: 20px 0;
    }
    
    .print-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 11px;
    }
    
    .print-table thead th {
        background: var(--primary);
        color: white;
        padding: 12px 14px;
        text-align: left;
        font-weight: 600;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }
    
    .print-table tbody td {
        padding: 12px 14px;
        border-bottom: 1px solid var(--border);
        vertical-align: middle;
    }
    
    .print-table tbody tr:nth-child(even) {
        background: var(--bg-light);
    }
    
    .print-table tbody tr:hover {
        background: #f1f5f9;
    }
    
    .foto-thumb {
        width: 36px;
        height: 36px;
        object-fit: cover;
        border-radius: 50%;
        border: 2px solid var(--border);
    }
    
    .status-badge {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 12px;
        font-size: 10px;
        font-weight: 600;
        text-transform: uppercase;
    }
    
    .status-badge.menunggu { background: #e2e8f0; color: var(--text-medium); }
    .status-badge.proses { background: #fef3c7; color: #b45309; }
    .status-badge.selesai { background: #d1fae5; color: #047857; }
    
    .print-footer {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        margin-top: 25px;
        padding-top: 15px;
        border-top: 1px solid var(--border);
    }
    
    .print-date {
        font-size: 11px;
        color: var(--text-medium);
    }
    
    .print-signature {
        text-align: right;
    }
    
    .signature-line {
        width: 150px;
        border-bottom: 2px solid var(--text-dark);
        margin-bottom: 8px;
    }
    
    .signature-name {
        font-size: 12px;
        font-weight: 600;
        color: var(--text-dark);
    }
    
    .signature-label {
        font-size: 10px;
        color: var(--text-medium);
    }
}
</style>

<script>
const menuToggle = document.getElementById('menuToggle');
const sidebar = document.getElementById('sidebar');
const main = document.getElementById('main');
const overlay = document.getElementById('overlay');

menuToggle.addEventListener('click', () => {
    if (window.innerWidth <= 992) {
        sidebar.classList.toggle('mobile-open');
        overlay.classList.toggle('show');
    } else {
        sidebar.classList.toggle('collapsed');
        main.classList.toggle('expanded');
    }
});

overlay.addEventListener('click', () => {
    sidebar.classList.remove('mobile-open');
    overlay.classList.remove('show');
});

window.addEventListener('resize', () => {
    if (window.innerWidth > 992) {
        sidebar.classList.remove('mobile-open');
        overlay.classList.remove('show');
    }
});
</script>

</body>
</html>