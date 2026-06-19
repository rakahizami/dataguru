<?php
session_start();
require_once 'Guru.php';
if (!isset($_SESSION['admin'])) { header("Location: Login.php"); exit; }

$objGuru     = new Guru();
$totalGuru   = $objGuru->hitungSemua();
$guruAktif   = $objGuru->hitungAktif();
$guruTerbaru = $objGuru->ambilTerbaru(5);
$admin       = $_SESSION['admin'];

// Salam berdasarkan jam
$jam = (int) date('H');
if ($jam >= 5  && $jam < 12) $salam = "Selamat Pagi";
elseif ($jam >= 12 && $jam < 15) $salam = "Selamat Siang";
elseif ($jam >= 15 && $jam < 18) $salam = "Selamat Sore";
else $salam = "Selamat Malam";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard — E-GURU</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="layout-app">

    <div class="sidebar">
        <h2>E-GURU</h2>
        <a href="index.php" class="active">🏠 Dashboard</a>
        <a href="guru_tampil.php">👨‍🏫 Data Guru</a>
        <a href="data_mapel.php">📚 Data Mapel</a>
        <a href="Logout.php" style="color: #ff7675; margin-top: auto; padding-bottom: 24px;">🚪 Keluar</a>
    </div>

    <div class="main-content">

        <!-- Greeting -->
        <div class="dash-greeting">
            <div>
                <p class="dash-salam"><?php echo $salam; ?>, <strong><?php echo htmlspecialchars($admin); ?></strong> 👋</p>
                <p class="dash-sub">Berikut ringkasan data sistem hari ini.</p>
            </div>
            <div class="dash-date"><?php echo date('l, d F Y'); ?></div>
        </div>

        <!-- Stat Cards -->
        <div class="dash-stats">
            <div class="stat-card stat-blue">
                <div class="stat-icon">👨‍🏫</div>
                <div class="stat-info">
                    <div class="stat-number"><?php echo $totalGuru; ?></div>
                    <div class="stat-label">Total Guru</div>
                </div>
            </div>
            <div class="stat-card stat-green">
                <div class="stat-icon">✅</div>
                <div class="stat-info">
                    <div class="stat-number"><?php echo $guruAktif; ?></div>
                    <div class="stat-label">Guru Aktif</div>
                </div>
            </div>
            <div class="stat-card stat-orange">
                <div class="stat-icon">📋</div>
                <div class="stat-info">
                    <div class="stat-number"><?php echo date('Y'); ?></div>
                    <div class="stat-label">Tahun Ajaran</div>
                </div>
            </div>
        </div>

        <!-- Shortcut Cards -->
        <div class="dash-section-title">Menu Cepat</div>
        <div class="dash-shortcuts" style="grid-template-columns: repeat(3, 1fr);">
            <a href="guru_tampil.php" class="shortcut-card">
                <div class="shortcut-icon">📋</div>
                <div class="shortcut-label">Lihat Semua Guru</div>
                <div class="shortcut-desc">Tampilkan seluruh data guru</div>
            </a>
            <a href="guru_tambah.php" class="shortcut-card">
                <div class="shortcut-icon">➕</div>
                <div class="shortcut-label">Tambah Guru Baru</div>
                <div class="shortcut-desc">Daftarkan guru baru ke sistem</div>
            </a>
            <a href="data_mapel.php" class="shortcut-card">
                <div class="shortcut-icon">📚</div>
                <div class="shortcut-label">Kelola Data Mapel</div>
                <div class="shortcut-desc">Tampilkan & edit mata pelajaran</div>
            </a>
        </div>

        <!-- Tabel Guru Terbaru -->
        <div class="dash-section-title">Guru Baru Ditambahkan</div>
        <div class="card">
            <table>
                <thead>
                    <tr>
                        <th>Nama Guru</th>
                        <th>Mata Pelajaran</th>
                        <th>No. HP</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($guruTerbaru)) : foreach ($guruTerbaru as $g) : ?>
                    <tr>
                        <td><?php echo htmlspecialchars($g['nama']); ?></td>
                        <td><?php echo htmlspecialchars($g['mata_pelajaran']); ?></td>
                        <td><?php echo htmlspecialchars($g['no_hp']); ?></td>
                        <td>
                            <a href="guru_detail.php?id=<?php echo $g['id']; ?>" class="btn-sm btn-detail">Detail</a>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="4" style="text-align:center; color:#aaa;">Belum ada data guru.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div><!-- /.main-content -->
</body>
</html>
