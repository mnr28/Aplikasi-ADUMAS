<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] != 'admin') {
    echo "<script>alert('Anda tidak memiliki akses ke halaman ini!'); location.href='../login.php';</script>";
    exit;
}

if (isset($_GET['verif'])) {
    $id_pengaduan = intval($_GET['verif']);
    $update = mysqli_query($conn, "UPDATE pengaduan SET status='proses' WHERE id_pengaduan=$id_pengaduan");
    if ($update && mysqli_affected_rows($conn) > 0) {
        echo "<script>alert('Pengaduan berhasil diverifikasi!'); location.href='verifikasi.php';</script>";
    } else {
        echo "<script>alert('Gagal verifikasi pengaduan!'); location.href='verifikasi.php';</script>";
    }
    exit;
}

if (isset($_GET['selesai'])) {
    $id_pengaduan = intval($_GET['selesai']);
    $update = mysqli_query($conn, "UPDATE pengaduan SET status='selesai' WHERE id_pengaduan=$id_pengaduan");
    if ($update && mysqli_affected_rows($conn) > 0) {
        echo "<script>alert('Pengaduan telah diselesaikan!'); location.href='verifikasi.php';</script>";
    } else {
        echo "<script>alert('Gagal menyelesaikan pengaduan!'); location.href='verifikasi.php';</script>";
    }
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

$result = mysqli_query($conn, "SELECT p.*, u.nama FROM pengaduan p JOIN users u ON p.id_user = u.id_user ORDER BY p.id_pengaduan DESC");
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
    <title>Verifikasi Pengaduan — ADUMAS Admin</title>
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
        <li><a href="verifikasi.php" class="active"><span class="menu-icon">✅</span> <span class="menu-text">Verifikasi</span></a></li>
        <li><a href="tanggapan.php"><span class="menu-icon">💬</span> <span class="menu-text">Tanggapan</span></a></li>
        <li><a href="data_pengguna.php" ><span class="menu-icon">👥</span> <span class="menu-text">Pengguna</span></a></li>
        <li><a href="laporan.php"><span class="menu-icon">📊</span> <span class="menu-text">Laporan</span></a></li>
        <li><a href="profil.php"><span class="menu-icon">👤</span> <span class="menu-text">Profil</span></a></li>
    </ul>
</nav>
<div class="overlay" id="overlay"></div>

<main class="main" id="main">
    <section class="page-header">
        <h2>Verifikasi Pengaduan</h2>
        <p>Kelola dan verifikasi pengaduan dari masyarakat.</p>
    </section>

    <div class="card">
        <div class="card-header">
            <h3>Daftar Pengaduan</h3>
            <div class="controls">
                <input type="search" id="searchInput" class="input-search" placeholder="Cari pelapor atau laporan...">
                <select id="statusFilter">
                    <option value="">Semua status</option>
                    <option value="menunggu">Menunggu</option>
                    <option value="diproses">Diproses</option>
                    <option value="selesai">Selesai</option>
                </select>
                <button class="btn btn-warning" id="resetFilterBtn" type="button">Reset</button>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama</th>
                        <th>Tanggal</th>
                        <th>Laporan</th>
                        <th>Lokasi</th>
                        <th>Foto</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody id="pengaduanTableBody">
                    <?php if (empty($pengaduanList)): ?>
                        <tr><td colspan="8" class="empty-row">Belum ada data pengaduan.</td></tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($pengaduanList as $row): ?>
                            <?php
                            $statusRaw = $row['status'] ?? '0';
                            $statusClass = 'status-menunggu';
                            $statusText = 'Menunggu';
                            if ($statusRaw === 'proses') {$statusClass = 'status-proses';$statusText = 'Diproses';}
                            elseif ($statusRaw === 'selesai') {$statusClass = 'status-selesai';$statusText = 'Selesai';}
                            ?>
                            <tr data-status="<?= strtolower($statusText); ?>">
                                <td><?= $no++; ?></td>
                                <td><?= htmlspecialchars($row['nama']); ?></td>
                                <td><?= date('d/m/Y', strtotime($row['tgl_pengaduan'])); ?></td>
                                <td><?= htmlspecialchars(mb_strimwidth($row['isi_laporan'], 0, 60, '...')); ?></td>
                                <td>
                                    <?php if(!empty($row['lokasi'])): ?>
                                        <?= htmlspecialchars($row['lokasi']); ?>
                                        <?php if(!empty($row['latitude']) && !empty($row['longitude'])): ?>
                                            <button type="button" class="btn btn-info btn-sm map-btn" data-lokasi="<?= htmlspecialchars($row['lokasi'] ?? '-', ENT_QUOTES); ?>" data-lat="<?= htmlspecialchars($row['latitude'] ?? '', ENT_QUOTES); ?>" data-lng="<?= htmlspecialchars($row['longitude'] ?? '', ENT_QUOTES); ?>">🗺️</button>
                                        <?php endif; ?>
                                    <?php else: ?>-<?php endif; ?>
                                </td>
                                <td>
                                    <?php if($row['foto']): ?><a href="../uploads/<?= htmlspecialchars($row['foto']) ?>" target="_blank"><img class="thumb" src="../uploads/<?= htmlspecialchars($row['foto']) ?>" alt="foto"></a><?php else: ?>-<?php endif; ?>
                                </td>
                                <td><span class="status <?= $statusClass; ?>"><?= $statusText; ?></span></td>
                                <td>
                                    <div class="action-buttons">
                                        <?php if($row['status'] == '0'): ?>
                                            <a href="?verif=<?= $row['id_pengaduan'] ?>" class="btn btn-warning btn-sm" onclick="return confirm('Verifikasi pengaduan ini?')">
                                                <span class="btn-icon">✓</span> Verifikasi
                                            </a>
                                        <?php elseif($row['status'] == 'proses'): ?>
                                            <a href="?selesai=<?= $row['id_pengaduan'] ?>" class="btn btn-success btn-sm" onclick="return confirm('Tandai pengaduan sebagai selesai?')">
                                                <span class="btn-icon">✓</span> Selesai
                                            </a>
                                        <?php else: ?>
                                            <span class="status status-selesai">✓ Selesai</span>
                                        <?php endif; ?>
                                        <a href="hapus_pengaduan.php?id=<?= $row['id_pengaduan'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin hapus pengaduan ini?')">
                                            <span class="btn-icon">✗</span> Hapus
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<div class="modal-overlay" id="mapModal">
    <div class="modal">
        <div class="modal-header">
            <span>Peta Lokasi</span>
            <button type="button" id="closeMapModalBtn">&times;</button>
        </div>
        <div class="modal-body">
            <p style="margin-bottom:12px;font-weight:600;">Lokasi: <span id="mapLokasiText">-</span></p>
            <iframe id="mapModalFrame" class="map-frame" title="Peta Lokasi Pengaduan" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
        </div>
    </div>
</div>

<style>
.input-search { min-width: 200px; }
.action-buttons { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }
.action-buttons .btn { display: inline-flex; align-items: center; gap: 5px; padding: 6px 12px; font-size: 11px; border-radius: 6px; font-weight: 600; transition: all 0.2s; }
.action-buttons .btn:hover { transform: translateY(-1px); box-shadow: 0 2px 8px rgba(0,0,0,0.15); }
.btn-icon { font-size: 12px; }
.status-selesai { padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; }
</style>

<script>
const menuToggle = document.getElementById('menuToggle');
const sidebar = document.getElementById('sidebar');
const main = document.getElementById('main');
const overlay = document.getElementById('overlay');
const searchInput = document.getElementById('searchInput');
const statusFilter = document.getElementById('statusFilter');
const resetFilterBtn = document.getElementById('resetFilterBtn');
const tableBody = document.getElementById('pengaduanTableBody');
const mapButtons = document.querySelectorAll('.map-btn');
const mapModal = document.getElementById('mapModal');
const closeMapModalBtn = document.getElementById('closeMapModalBtn');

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

function applyFilters() {
    const keyword = (searchInput.value || '').toLowerCase();
    const selectedStatus = (statusFilter.value || '').toLowerCase();
    const rows = tableBody.querySelectorAll('tr[data-status]');
    rows.forEach(function (row) {
        const rowText = row.textContent.toLowerCase();
        const rowStatus = (row.getAttribute('data-status') || '').toLowerCase();
        const matchKeyword = rowText.indexOf(keyword) !== -1;
        const matchStatus = selectedStatus === '' || rowStatus === selectedStatus;
        row.style.display = (matchKeyword && matchStatus) ? '' : 'none';
    });
}

searchInput.addEventListener('input', applyFilters);
statusFilter.addEventListener('change', applyFilters);
resetFilterBtn.addEventListener('click', function () {searchInput.value = '';statusFilter.value = '';applyFilters();});

mapButtons.forEach(function (button) {
    button.addEventListener('click', function () {
        const lokasi = button.getAttribute('data-lokasi') || '-';
        const lat = button.getAttribute('data-lat') || '';
        const lng = button.getAttribute('data-lng') || '';
        let mapUrl = '';
        const mapFrame = document.getElementById('mapModalFrame');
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

closeMapModalBtn.addEventListener('click', function () {mapModal.classList.remove('show');});
mapModal.addEventListener('click', function (event) {if (event.target === mapModal) {mapModal.classList.remove('show');}});
</script>

</body>
</html>