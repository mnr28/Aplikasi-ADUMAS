<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] != 'admin') {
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

$query = "SELECT p.*, u.nama AS nama_user, t.tanggapan, t.tgl_tanggapan FROM pengaduan p JOIN users u ON p.id_user = u.id_user LEFT JOIN tanggapan t ON p.id_pengaduan = t.id_pengaduan ORDER BY p.tgl_pengaduan DESC";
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
    <title>Data Pengaduan — ADUMAS Admin</title>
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
        <li><a href="data_pengaduan.php" class="active"><span class="menu-icon">📄</span> <span class="menu-text">Data pengaduan</span></a></li>
        <li><a href="verifikasi.php"><span class="menu-icon">✅</span> <span class="menu-text">Verifikasi</span></a></li>
        <li><a href="tanggapan.php"><span class="menu-icon">💬</span> <span class="menu-text">Tanggapan</span></a></li>
        <li><a href="data_pengguna.php"><span class="menu-icon">👥</span> <span class="menu-text">Pengguna</span></a></li>
        <li><a href="laporan.php"><span class="menu-icon">📊</span> <span class="menu-text">Laporan</span></a></li>
        <li><a href="profil.php"><span class="menu-icon">👤</span> <span class="menu-text">Profil</span></a></li>
    </ul>
</nav>
<div class="overlay" id="overlay"></div>

<main class="main" id="main">
    <section class="page-header">
        <h2>Data Pengaduan</h2>
        <p>Kelola dan lihat semua laporan pengaduan dari masyarakat.</p>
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
                        <th>Tanggal</th>
                        <th>Pelapor</th>
                        <th>Laporan</th>
                        <th>Foto</th>
                        <th>Lokasi</th>
                        <th>Status</th>
                        <th>Keterangan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody id="pengaduanTableBody">
                    <?php if (empty($pengaduanList)): ?>
                        <tr><td colspan="9" class="empty-row">Belum ada data pengaduan.</td></tr>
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
                            <tr data-status="<?= strtolower($statusText); ?>">
                                <td><?= $no++; ?></td>
                                <td><?= date('d/m/Y', strtotime($item['tgl_pengaduan'])); ?></td>
                                <td><?= htmlspecialchars($item['nama_user']); ?></td>
                                <td><?= htmlspecialchars(mb_strimwidth($item['isi_laporan'], 0, 80, '...')); ?></td>
                                <td>
                                    <?php if (!empty($item['foto'])): ?>
                                        <a href="../uploads/<?= htmlspecialchars($item['foto']) ?>" target="_blank"><img class="thumb" src="../uploads/<?= htmlspecialchars($item['foto']) ?>" alt="Bukti foto"></a>
                                    <?php else: ?>-<?php endif; ?>
                                </td>
                                <td>
                                    <?= !empty($item['lokasi']) ? htmlspecialchars($item['lokasi']) : '-'; ?>
                                    <?php if (!empty($item['lokasi']) || (!empty($item['latitude']) && !empty($item['longitude']))): ?>
                                        <button type="button" class="btn btn-info btn-sm map-btn" data-lokasi="<?= htmlspecialchars($item['lokasi'] ?? '-', ENT_QUOTES); ?>" data-lat="<?= htmlspecialchars($item['latitude'] ?? '', ENT_QUOTES); ?>" data-lng="<?= htmlspecialchars($item['longitude'] ?? '', ENT_QUOTES); ?>">🗺️</button>
                                    <?php endif; ?>
                                </td>
                                <td><span class="status <?= $statusClass; ?>"><?= $statusText; ?></span></td>
                                <td><span class="status <?= $ketClass; ?>"><?= $ketText; ?></span></td>
                                <td><a href="detail_pengaduan.php?id=<?= (int) $item['id_pengaduan']; ?>" class="btn btn-primary btn-sm">Detail</a></td>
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