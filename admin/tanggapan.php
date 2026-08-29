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

if (isset($_POST['kirim_tanggapan'])) {
    $id_pengaduan = intval($_POST['id_pengaduan']);
    $tanggapan = trim($_POST['tanggapan']);
    
    if (!empty($tanggapan) && $id_pengaduan > 0) {
        $cek = mysqli_query($conn, "SELECT * FROM tanggapan WHERE id_pengaduan = $id_pengaduan");
        if (mysqli_num_rows($cek) > 0) {
            mysqli_query($conn, "UPDATE tanggapan SET tanggapan = '$tanggapan', tgl_tanggapan = NOW() WHERE id_pengaduan = $id_pengaduan");
        } else {
            $username = $_SESSION['username'];
            $petugas = mysqli_query($conn, "SELECT id_user FROM users WHERE username = '$username'");
            $petugasData = mysqli_fetch_assoc($petugas);
            $id_petugas = $petugasData['id_user'];
            mysqli_query($conn, "INSERT INTO tanggapan (id_pengaduan, id_petugas, tanggapan, tgl_tanggapan) VALUES ($id_pengaduan, $id_petugas, '$tanggapan', NOW())");
        }
        echo "<script>alert('Tanggapan berhasil dikirim!'); location.href='tanggapan.php';</script>";
        exit;
    }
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

$autoFillData = null;
if (isset($_GET['id']) && intval($_GET['id']) > 0) {
    $id_pengaduan = intval($_GET['id']);
    $stmt = mysqli_prepare($conn, "SELECT p.*, u.nama AS nama_user FROM pengaduan p JOIN users u ON p.id_user = u.id_user WHERE p.id_pengaduan = ?");
    mysqli_stmt_bind_param($stmt, "i", $id_pengaduan);
    mysqli_stmt_execute($stmt);
    $resultAuto = mysqli_stmt_get_result($stmt);
    if ($row = mysqli_fetch_assoc($resultAuto)) {
        $autoFillData = $row;
    }
    mysqli_stmt_close($stmt);
}

$petugasNama = $admin['nama'] ?? 'Petugas';

$query = "SELECT p.*, u.nama AS nama_user, t.tanggapan, t.tgl_tanggapan 
          FROM pengaduan p 
          JOIN users u ON p.id_user = u.id_user 
          LEFT JOIN tanggapan t ON p.id_pengaduan = t.id_pengaduan
          WHERE p.status IN ('0', 'proses', 'selesai')
          ORDER BY 
            CASE p.status 
                WHEN '0' THEN 1 
                WHEN 'proses' THEN 2 
                WHEN 'selesai' THEN 3 
            END, p.tgl_pengaduan DESC";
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
    <title>Tanggapan — ADUMAS Admin</title>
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
        <li><a href="tanggapan.php" class="active"><span class="menu-icon">💬</span> <span class="menu-text">Tanggapan</span></a></li>
        <li><a href="data_pengguna.php"><span class="menu-icon">👥</span> <span class="menu-text">Pengguna</span></a></li>
        <li><a href="laporan.php"><span class="menu-icon">📊</span> <span class="menu-text">Laporan</span></a></li>
        <li><a href="profil.php"><span class="menu-icon">👤</span> <span class="menu-text">Profil</span></a></li>
    </ul>
</nav>
<div class="overlay" id="overlay"></div>

<main class="main" id="main">
    <section class="page-header">
        <h2>Tanggapan Pengaduan</h2>
        <p>Kirim tanggapan untuk pengaduan dari masyarakat.</p>
    </section>

    <div class="card">
        <div class="card-header">
            <h3>Daftar Pengaduan</h3>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Pelapor</th>
                        <th>Laporan</th>
                        <th>Lokasi</th>
                        <th>Foto</th>
                        <th>Status</th>
                        <th>Keterangan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($pengaduanList)): ?>
                        <tr><td colspan="9" class="empty-row">Belum ada pengaduan.</td></tr>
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
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><?= date('d/m/Y', strtotime($item['tgl_pengaduan'])); ?></td>
                                <td><?= htmlspecialchars($item['nama_user']); ?></td>
                                <td><?= htmlspecialchars(mb_strimwidth($item['isi_laporan'], 0, 60, '...')); ?></td>
                                <td>
                                    <?= !empty($item['lokasi']) ? htmlspecialchars($item['lokasi']) : '-'; ?>
                                    <?php if (!empty($item['lokasi']) || (!empty($item['latitude']) && !empty($item['longitude']))): ?>
                                        <button type="button" class="btn btn-info btn-sm map-btn" data-lokasi="<?= htmlspecialchars($item['lokasi'] ?? '-', ENT_QUOTES); ?>" data-lat="<?= htmlspecialchars($item['latitude'] ?? '', ENT_QUOTES); ?>" data-lng="<?= htmlspecialchars($item['longitude'] ?? '', ENT_QUOTES); ?>">🗺️</button>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($item['foto'])): ?><a href="../uploads/<?= htmlspecialchars($item['foto']) ?>" target="_blank"><img class="thumb" src="../uploads/<?= htmlspecialchars($item['foto']) ?>" alt="Bukti foto"></a><?php else: ?>-<?php endif; ?>
                                </td>
                                <td><span class="status <?= $statusClass; ?>"><?= $statusText; ?></span></td>
                                <td><span class="status <?= $ketClass; ?>"><?= $ketText; ?></span></td>
                                <td><button type="button" class="btn btn-primary btn-sm trigger-tanggapan" data-id="<?= (int) $item['id_pengaduan']; ?>" data-nama="<?= htmlspecialchars($item['nama_user'], ENT_QUOTES); ?>" data-tanggal="<?= date('d/m/Y', strtotime($item['tgl_pengaduan'])); ?>" data-laporan="<?= htmlspecialchars($item['isi_laporan'], ENT_QUOTES); ?>" data-lokasi="<?= htmlspecialchars($item['lokasi'] ?? '-', ENT_QUOTES); ?>" data-lat="<?= htmlspecialchars($item['latitude'] ?? '', ENT_QUOTES); ?>" data-lng="<?= htmlspecialchars($item['longitude'] ?? '', ENT_QUOTES); ?>" data-foto="<?= htmlspecialchars($item['foto'] ?? '', ENT_QUOTES); ?>" data-tanggapan="<?= htmlspecialchars($item['tanggapan'] ?? '', ENT_QUOTES); ?>" data-tgl-tanggapan="<?= !empty($item['tgl_tanggapan']) ? date('d/m/Y', strtotime($item['tgl_tanggapan'])) : ''; ?>">💬 Beri Tanggapan</button></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<div class="modal-overlay" id="tanggapanModal">
    <div class="modal" style="max-width:640px;">
        <div class="modal-header">
            <span>💬 Beri Tanggapan</span>
            <button type="button" id="closeModalBtn">&times;</button>
        </div>
        <div class="modal-body">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:16px;">
                <div class="info-box"><label>Pelapor</label><p id="modalNama">-</p></div>
                <div class="info-box"><label>Tanggal</label><p id="modalTanggal">-</p></div>
                <div class="info-box" style="grid-column:span 2;"><label>Lokasi</label><p id="modalLokasi">-</p></div>
            </div>
            
            <div id="mapContainer" style="margin-bottom:16px;display:none;">
                <iframe id="mapFrame" class="map-frame" title="Peta Lokasi Pengaduan" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
            </div>
            
            <div style="background:var(--bg-main);border-left:4px solid var(--primary);padding:12px;border-radius:8px;margin-bottom:16px;">
                <strong style="font-size:12px;color:var(--text-muted);">Isi Laporan:</strong>
                <p id="modalLaporan" style="margin-top:8px;font-size:14px;"></p>
            </div>
            
            <a id="modalFotoLink" href="" target="_blank" style="display:none;margin-bottom:16px;"><img id="modalFoto" style="max-width:100%;max-height:200px;border-radius:8px;border:2px solid var(--border);" alt="Foto"></a>
            
            <div id="tanggapanLama" style="display:none;background:var(--success-subtle);border-radius:8px;padding:12px;margin-bottom:16px;border:1px solid var(--success);">
                <strong style="color:var(--success);font-size:12px;">📝 Tanggapan Sebelumnya:</strong>
                <p id="isiTanggapan" style="margin-top:8px;font-size:14px;color:var(--text-dark);"></p>
                <p id="tglTanggapan" style="font-size:11px;color:var(--text-muted);margin-top:8px;"></p>
            </div>
            
            <form method="post" action="tanggapan.php" id="formTanggapan">
                <div class="form-group">
                    <label>Pilih Template Otomatis:</label>
                    <select id="templateSelect" style="margin-bottom:12px;">
                        <option value="">-- Pilih Template --</option>
                        <option value="standar">Template Standar (Lengkap)</option>
                        <option value="sedang_diproses">Sedang Diproses</option>
                        <option value="selesai">Selesai</option>
                    </select>
                    <label>Isi Tanggapan:</label>
                    <input type="hidden" name="id_pengaduan" id="inputIdPengaduan" value="">
                    <textarea name="tanggapan" id="inputTanggapan" rows="4" placeholder="Tulis tanggapan Anda..." required style="resize:vertical;"></textarea>
                </div>
                <button type="submit" name="kirim_tanggapan" class="btn btn-primary" style="width:100%;">Kirim Tanggapan</button>
            </form>
        </div>
    </div>
</div>

<div class="modal-overlay" id="mapModal">
    <div class="modal">
        <div class="modal-header">
            <span>🗺️ Peta Lokasi</span>
            <button type="button" id="closeMapModalBtn">&times;</button>
        </div>
        <div class="modal-body">
            <p style="margin-bottom:12px;font-weight:600;">Lokasi: <span id="mapLokasiText">-</span></p>
            <iframe id="mapModalFrame" class="map-frame" title="Peta Lokasi Pengaduan" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
        </div>
    </div>
</div>

<script>
const menuToggle = document.getElementById('menuToggle');
const sidebar = document.getElementById('sidebar');
const main = document.getElementById('main');
const overlay = document.getElementById('overlay');
const modal = document.getElementById('tanggapanModal');
const mapModal = document.getElementById('mapModal');
const closeModalBtn = document.getElementById('closeModalBtn');
const closeMapModalBtn = document.getElementById('closeMapModalBtn');
const triggerButtons = document.querySelectorAll('.trigger-tanggapan');
const mapButtons = document.querySelectorAll('.map-btn');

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

mapButtons.forEach(function (button) {
    button.addEventListener('click', function (e) {
        e.stopPropagation();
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

triggerButtons.forEach(function (button) {
    button.addEventListener('click', function () {
        const id = button.getAttribute('data-id');
        const nama = button.getAttribute('data-nama');
        const tanggal = button.getAttribute('data-tanggal');
        const laporan = button.getAttribute('data-laporan');
        const lokasi = button.getAttribute('data-lokasi') || '-';
        const lat = button.getAttribute('data-lat') || '';
        const lng = button.getAttribute('data-lng') || '';
        const foto = button.getAttribute('data-foto');
        const tanggapan = button.getAttribute('data-tanggapan');
        const tglTanggapan = button.getAttribute('data-tgl-tanggapan');

        currentData = { nama: nama, laporan: laporan, lokasi: lokasi };
        templateSelect.value = '';

        document.getElementById('modalNama').textContent = nama;
        document.getElementById('modalTanggal').textContent = tanggal;
        document.getElementById('modalLokasi').textContent = lokasi;
        document.getElementById('modalLaporan').textContent = laporan;
        document.getElementById('inputIdPengaduan').value = id;
        document.getElementById('inputTanggapan').value = tanggapan || '';

        const mapContainer = document.getElementById('mapContainer');
        const mapFrame = document.getElementById('mapFrame');
        let mapUrl = '';
        if (lat !== '' && lng !== '') {
            mapUrl = 'https://maps.google.com/maps?q=' + encodeURIComponent(lat + ',' + lng) + '&z=15&output=embed';
            mapContainer.style.display = 'block';
        } else if (lokasi !== '-') {
            mapUrl = 'https://maps.google.com/maps?q=' + encodeURIComponent(lokasi) + '&z=15&output=embed';
            mapContainer.style.display = 'block';
        } else {
            mapContainer.style.display = 'none';
        }
        mapFrame.setAttribute('src', mapUrl);

        const imgLink = document.getElementById('modalFotoLink');
        const img = document.getElementById('modalFoto');
        if (foto && foto !== '') {
            imgLink.href = '../uploads/' + foto;
            img.src = '../uploads/' + foto;
            imgLink.style.display = 'block';
        } else {
            imgLink.style.display = 'none';
        }

        const boxLama = document.getElementById('tanggapanLama');
        if (tanggapan && tanggapan !== '') {
            document.getElementById('isiTanggapan').textContent = tanggapan;
            document.getElementById('tglTanggapan').textContent = '📅 Tanggal: ' + tglTanggapan;
            boxLama.style.display = 'block';
        } else {
            boxLama.style.display = 'none';
        }

        modal.classList.add('show');
    });
});

closeModalBtn.addEventListener('click', function () {modal.classList.remove('show');});
modal.addEventListener('click', function (event) {if (event.target === modal) {modal.classList.remove('show');}});

const templateSelect = document.getElementById('templateSelect');
const inputTanggapan = document.getElementById('inputTanggapan');
let currentData = { nama: '', laporan: '', lokasi: '' };

function getWaktu() {
    const now = new Date();
    return now.toLocaleString('id-ID', {
        day: '2-digit',
        month: 'long',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

const templates = {
    'standar': function(nama, laporan, lokasi) {
        return 'Halo, ' + nama + ' 👋\n\n' +
        'Terima kasih atas laporan yang telah Anda sampaikan.\n\n' +
        '📌 Laporan: "' + laporan + '"\n' +
        '📍 Lokasi: "' + lokasi + '"\n\n' +
        'Saat ini laporan Anda sedang dalam proses penanganan oleh petugas. ' +
        'Kami akan melakukan verifikasi serta tindak lanjut.\n\n' +
        'Mohon menunggu informasi selanjutnya.\n\n' +
        '📅 Waktu: ' + getWaktu() + '\n\n' +
        'Hormat kami,\nAdmin';
    },
    'sedang_diproses': function(nama, laporan, lokasi) {
        return 'Halo, ' + nama + ' 👋\n\n' +
        'Terima kasih atas laporan Anda.\n\n' +
        '📌 Laporan: "' + laporan + '"\n' +
        '📍 Lokasi: "' + lokasi + '"\n\n' +
        'Saat ini laporan Anda sedang dalam proses penanganan dan verifikasi lapangan.\n\n' +
        'Mohon menunggu informasi lebih lanjut.\n\n' +
        '📅 Waktu: ' + getWaktu() + '\n\n' +
        'Hormat kami,\nAdmin';
    },
    'selesai': function(nama, laporan, lokasi) {
        return 'Halo, ' + nama + ' 👋\n\n' +
        'Terima kasih atas laporan Anda.\n\n' +
        '📌 Laporan: "' + laporan + '"\n' +
        '📍 Lokasi: "' + lokasi + '"\n\n' +
        'Kami informasikan bahwa laporan Anda telah selesai ditindaklanjuti.\n\n' +
        'Terima kasih atas partisipasi Anda.\n\n' +
        '📅 Waktu: ' + getWaktu() + '\n\n' +
        'Hormat kami,\nAdmin';
    }
};

if (templateSelect && inputTanggapan) {
    templateSelect.addEventListener('change', function() {
        const selected = this.value;
        if (selected && templates[selected]) {
            const template = templates[selected](currentData.nama, currentData.laporan, currentData.lokasi);
            inputTanggapan.value = template;
        }
    });
}
</script>

</body>
</html>