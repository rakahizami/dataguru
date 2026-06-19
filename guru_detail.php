<?php
session_start();
require_once 'Guru.php';

// Proteksi halaman, baik admin maupun guru dapat melihat detail
if (!isset($_SESSION['admin']) && (!isset($_SESSION['role']) || $_SESSION['role'] !== 'guru')) { 
    header("Location: Login.php"); 
    exit; 
}

$id = $_GET['id'] ?? null;
if (!$id) { header("Location: guru_tampil.php"); exit; }

$objGuru = new Guru();
$guru    = $objGuru->ambilDetail($id);
if (!$guru) {
    echo "<script>alert('Data tidak ditemukan!'); window.location='guru_tampil.php';</script>";
    exit;
}

$foto_path = !empty($guru['foto']) ? 'uploads/foto_guru/' . $guru['foto'] : null;
$ada_foto  = $foto_path && file_exists($foto_path);
$inisial   = strtoupper(substr($guru['nama'], 0, 1));

// Format Mapel
$mapel = htmlspecialchars($guru['mata_pelajaran']);
if (!empty($guru['mata_pelajaran_2'])) {
    $mapel .= " &amp; " . htmlspecialchars($guru['mata_pelajaran_2']);
}

// Format Badge Status
$statusClass = 'status-aktif';
$statusTugas = !empty($guru['status_tugas']) ? $guru['status_tugas'] : 'Aktif';
if ($statusTugas === 'Cuti') $statusClass = 'status-cuti';
elseif ($statusTugas === 'Sakit') $statusClass = 'status-sakit';
elseif ($statusTugas === 'Izin') $statusClass = 'status-izin';

// Ambil Profil Singkat (bersihkan dari Riwayat Pendidikan terformat jika ada)
$desc_clean = $guru['deskripsi'] ?? '';
if (strpos($desc_clean, "=== PROFIL SINGKAT ===") !== false) {
    $parts = explode("=== PROFIL SINGKAT ===", $desc_clean);
    $desc_clean = trim($parts[1]);
} elseif (strpos($desc_clean, "=== RIWAYAT PENDIDIKAN ===") !== false) {
    $desc_clean = "";
}

$is_own_profile = isset($_SESSION['role']) && $_SESSION['role'] === 'guru' && $_SESSION['guru_id'] == $id;
$is_admin = isset($_SESSION['admin']);
$info_terbatas = !$is_admin && !$is_own_profile;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Guru — <?php echo htmlspecialchars($guru['nama']); ?></title>
    <link rel="stylesheet" href="style.css">
    <style>
        .profile-container {
            max-width: 900px;
            margin: 0 auto;
        }
        .profile-header-premium {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            padding: 40px 30px;
            color: white;
            text-align: center;
            border-radius: var(--radius-lg) var(--radius-lg) 0 0;
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-md);
        }
        .profile-header-premium::before {
            content: '';
            position: absolute;
            top: -20%; right: -10%;
            width: 250px; height: 250px;
            border-radius: 50%;
            background: rgba(255,255,255,0.04);
        }
        .profile-header-premium h2 {
            font-size: 24px;
            font-weight: 700;
            margin-top: 15px;
            margin-bottom: 5px;
        }
        .profile-header-premium p {
            font-size: 14px;
            opacity: 0.88;
            margin-bottom: 15px;
        }
        .badge-status-tugas {
            display: inline-block;
            padding: 4px 12px;
            border-radius: var(--radius-pill);
            font-size: 12px;
            font-weight: 700;
        }
        .status-aktif { background-color: #d4efdf; color: #1a6b3a; border: 1px solid #27ae60; }
        .status-cuti { background-color: #fdebd0; color: #b7950b; border: 1px solid #f39c12; }
        .status-sakit { background-color: #fadbd8; color: #78281f; border: 1px solid #e74c3c; }
        .status-izin { background-color: #ebf5fb; color: #1b4f72; border: 1px solid #3498db; }
        
        .profile-details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-top: 24px;
        }
        @media (max-width: 768px) {
            .profile-details-grid {
                grid-template-columns: 1fr;
            }
        }
        .info-card {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            border: 1px solid var(--border);
            box-shadow: var(--shadow-sm);
            padding: 24px;
        }
        .info-card-title {
            font-size: 14px;
            font-weight: 700;
            color: var(--primary);
            border-bottom: 1.5px solid var(--border);
            padding-bottom: 10px;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .info-card-title span {
            font-size: 18px;
        }
        .info-grid {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .info-item {
            display: flex;
            justify-content: space-between;
            font-size: 13.5px;
            border-bottom: 1px solid #f9fbfd;
            padding-bottom: 6px;
        }
        .info-item:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }
        .info-item-label {
            font-weight: 600;
            color: var(--text-muted);
            width: 45%;
        }
        .info-item-value {
            color: var(--text);
            text-align: right;
            width: 55%;
            font-weight: 500;
            word-break: break-word;
        }
        .full-width-card {
            grid-column: span 2;
        }
        @media (max-width: 768px) {
            .full-width-card {
                grid-column: span 1;
            }
        }
    </style>
</head>
<body class="layout-app">

    <div class="sidebar">
        <h2>E-GURU</h2>
        <?php if (isset($_SESSION['admin'])): ?>
            <a href="index.php">🏠 Dashboard</a>
            <a href="guru_tampil.php" class="active">👨‍🏫 Data Guru</a>
            <a href="data_mapel.php">📚 Data Mapel</a>
        <?php else: ?>
            <a href="dashboard_guru.php" class="active">🏠 Dashboard Guru</a>
        <?php endif; ?>
        <a href="Logout.php" style="color:#ff8a80; margin-top:auto; padding-bottom: 24px;">🚪 Keluar</a>
    </div>

    <div class="main-content">
        <div class="profile-container">
            
            <!-- Premium Profile Header -->
            <div class="profile-header-premium">
                <?php if ($ada_foto): ?>
                    <img src="<?php echo $foto_path; ?>?v=<?php echo time(); ?>"
                         alt="Foto <?php echo htmlspecialchars($guru['nama']); ?>"
                         class="profile-foto" style="margin-bottom:0;">
                <?php else: ?>
                    <div class="profile-avatar" style="margin-bottom:0; background:rgba(255,255,255,0.18)"><?php echo $inisial; ?></div>
                <?php endif; ?>

                <h2><?php echo htmlspecialchars($guru['nama']); ?></h2>
                <p style="font-family: monospace; font-size: 13.5px; opacity: 0.95; margin-bottom: 6px;">NIP: <?php echo htmlspecialchars($guru['nip']); ?></p>
                <p>👨‍🏫 Guru Pengampu: <strong><?php echo $mapel; ?></strong></p>
                
                <?php if (!$info_terbatas): ?>
                <div>
                    <span class="badge-status-tugas <?php echo $statusClass; ?>">
                        Status Tugas: <?php echo htmlspecialchars($statusTugas); ?>
                        <?php if ($statusTugas === 'Cuti' || $statusTugas === 'Izin'): ?>
                            (Mulai: <?php echo $guru['cuti_mulai'] ? date('d-m-Y', strtotime($guru['cuti_mulai'])) : '-'; ?> s/d <?php echo $guru['cuti_selesai'] ? date('d-m-Y', strtotime($guru['cuti_selesai'])) : '-'; ?>)
                            <?php if (!empty($guru['keterangan_status'])): ?>
                                - <?php echo htmlspecialchars($guru['keterangan_status']); ?>
                            <?php endif; ?>
                        <?php elseif ($statusTugas === 'Sakit'): ?>
                            (Masa pemulihan belum ditentukan)
                            <?php if (!empty($guru['keterangan_status'])): ?>
                                - <?php echo htmlspecialchars($guru['keterangan_status']); ?>
                            <?php endif; ?>
                        <?php else: ?>
                            <?php if (!empty($guru['keterangan_status'])): ?>
                                (<?php echo htmlspecialchars($guru['keterangan_status']); ?>)
                            <?php endif; ?>
                        <?php endif; ?>
                    </span>
                </div>
                <?php endif; ?>
            </div>

            <?php if ($info_terbatas): ?>
                <!-- Informasi yang Diperbolehkan untuk Rekan Guru -->
                <div class="profile-details-grid" style="margin-top: 24px;">
                    <!-- Kontak & Alamat Rekan Guru -->
                    <div class="info-card">
                        <div class="info-card-title"><span>📞</span> Kontak Rekan Guru</div>
                        <div class="info-grid">
                            <div class="info-item">
                                <span class="info-item-label">No. WhatsApp / Telp</span>
                                <span class="info-item-value" style="color: var(--success-dark); font-weight:700;"><?php echo htmlspecialchars($guru['no_hp']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-item-label">Email Profesional</span>
                                <span class="info-item-value" style="color: var(--info);"><?php echo htmlspecialchars($guru['email'] ?: '—'); ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="info-card">
                        <div class="info-card-title"><span>🏠</span> Alamat Domisili</div>
                        <p style="font-size:13.5px; line-height:1.7; color:#4a5568;">
                            <?php echo nl2br(htmlspecialchars($guru['alamat'] ?: 'Belum mengisi alamat domisili lengkap.')); ?>
                        </p>
                    </div>
                </div>

                <!-- Informasi Dibatasi (NIK, Pendidikan, Kepegawaian, dll) -->
                <div class="card" style="margin-top: 20px; padding: 30px 24px; text-align: center;">
                    <div style="font-size: 36px; margin-bottom: 12px;">🔒</div>
                    <h3 style="color: var(--primary); font-weight: 700; margin-bottom: 8px; font-size: 16px;">Sebagian Detail Pribadi Dibatasi</h3>
                    <p style="color: var(--text-muted); font-size: 13px; max-width: 500px; margin: 0 auto; line-height: 1.6;">
                        Data sensitif seperti NIK, Tempat/Tanggal Lahir, Riwayat Pendidikan Formal, dan Berkas Administrasi Kepegawaian disembunyikan demi keamanan informasi.
                    </p>
                </div>
            <?php else: ?>
                <!-- Profile Details Grid -->
                <div class="profile-details-grid">
                    
                    <!-- 1. Identitas Pribadi -->
                    <div class="info-card">
                        <div class="info-card-title"><span>👤</span> Identitas Pribadi</div>
                        <div class="info-grid">
                            <div class="info-item">
                                <span class="info-item-label">Nama Lengkap</span>
                                <span class="info-item-value"><?php echo htmlspecialchars($guru['nama']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-item-label">NIK (KTP)</span>
                                <span class="info-item-value"><?php echo htmlspecialchars($guru['nik'] ?: '—'); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-item-label">Tempat, Tgl Lahir</span>
                                <span class="info-item-value">
                                    <?php 
                                    $lahir = $guru['tempat_lahir'] ?: '';
                                    if (!empty($guru['tanggal_lahir'])) {
                                        $lahir .= ($lahir ? ', ' : '') . date('d M Y', strtotime($guru['tanggal_lahir']));
                                    }
                                    echo htmlspecialchars($lahir ?: '—');
                                    ?>
                                </span>
                            </div>
                            <div class="info-item">
                                <span class="info-item-label">Jenis Kelamin</span>
                                <span class="info-item-value"><?php echo htmlspecialchars($guru['jenis_kelamin'] ?: '—'); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-item-label">Golongan Darah</span>
                                <span class="info-item-value"><?php echo htmlspecialchars($guru['golongan_darah'] ?: '—'); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-item-label">Agama</span>
                                <span class="info-item-value"><?php echo htmlspecialchars($guru['agama'] ?: '—'); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-item-label">Status Pernikahan</span>
                                <span class="info-item-value"><?php echo htmlspecialchars($guru['status_pernikahan'] ?: '—'); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-item-label">WhatsApp</span>
                                <span class="info-item-value" style="color: var(--success-dark); font-weight:700;"><?php echo htmlspecialchars($guru['no_hp']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-item-label">Email Profesional</span>
                                <span class="info-item-value" style="color: var(--info);"><?php echo htmlspecialchars($guru['email'] ?: '—'); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-item-label">Kontak Darurat</span>
                                <span class="info-item-value" style="color: #c0392b; font-weight:700;"><?php echo htmlspecialchars($guru['kontak_darurat'] ?: '—'); ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Riwayat Pendidikan -->
                    <div class="info-card">
                        <div class="info-card-title"><span>🎓</span> Pendidikan & Sertifikasi</div>
                        <div class="info-grid">
                            <div class="info-item">
                                <span class="info-item-label">Universitas</span>
                                <span class="info-item-value"><?php echo htmlspecialchars($guru['pendidikan_univ'] ?: '—'); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-item-label">Jurusan/Prodi</span>
                                <span class="info-item-value"><?php echo htmlspecialchars($guru['pendidikan_jurusan'] ?: '—'); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-item-label">Tahun Lulus</span>
                                <span class="info-item-value"><?php echo htmlspecialchars($guru['pendidikan_tahun'] ?: '—'); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-item-label">IPK Terakhir</span>
                                <span class="info-item-value"><?php echo htmlspecialchars($guru['pendidikan_ipk'] ?: '—'); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-item-label">Status PPG</span>
                                <span class="info-item-value" style="color:#d35400;"><?php echo htmlspecialchars($guru['sertifikasi_ppg'] ?: 'Belum Sertifikasi'); ?></span>
                            </div>
                        </div>

                        <?php if (!empty($guru['pelatihan_diklat'])): ?>
                            <div style="margin-top: 20px; padding-top: 12px; border-top: 1px dashed var(--border);">
                                <span style="font-weight: 700; font-size:12px; color:var(--text-muted); text-transform:uppercase;">📜 Pelatihan & Seminar:</span>
                                <p style="font-size:13px; color:#4a5568; line-height: 1.6; margin-top:6px; white-space: pre-wrap;"><?php echo htmlspecialchars($guru['pelatihan_diklat']); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- 3. Kepegawaian & Administrasi -->
                    <div class="info-card">
                        <div class="info-card-title"><span>💼</span> Kepegawaian & Administrasi</div>
                        <div class="info-grid">
                            <div class="info-item">
                                <span class="info-item-label">Status Pegawai</span>
                                <span class="info-item-value"><?php echo htmlspecialchars($guru['status_kepegawaian'] ?: '—'); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-item-label">NIP (Pegawai ASN)</span>
                                <span class="info-item-value" style="font-family:monospace;"><?php echo htmlspecialchars($guru['nip']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-item-label">NUPTK</span>
                                <span class="info-item-value" style="font-family:monospace;"><?php echo htmlspecialchars($guru['nuptk'] ?: '—'); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-item-label">SK Pengangkatan</span>
                                <span class="info-item-value"><?php echo htmlspecialchars($guru['sk_pengangkatan'] ?: '—'); ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- 4. Alamat Domisili -->
                    <div class="info-card">
                        <div class="info-card-title"><span>🏠</span> Alamat Domisili</div>
                        <p style="font-size:13.5px; line-height:1.7; color:#4a5568;">
                            <?php echo nl2br(htmlspecialchars($guru['alamat'] ?: 'Belum mengisi alamat domisili lengkap.')); ?>
                        </p>
                    </div>

                    <!-- 5. Profil Singkat (Full Width) -->
                    <?php if (!empty($desc_clean)): ?>
                    <div class="info-card full-width-card">
                        <div class="info-card-title"><span>📝</span> Profil Singkat & Biografi</div>
                        <p style="font-size:14px; line-height:1.8; color:#333; white-space: pre-wrap;">
                            <?php echo htmlspecialchars($desc_clean); ?>
                        </p>
                    </div>
                    <?php endif; ?>

                </div>
            <?php endif; ?>

            <!-- Back Actions -->
            <div style="margin-top: 30px; display:flex; gap:12px; margin-bottom:50px;">
                <?php if (isset($_SESSION['admin'])): ?>
                    <a href="guru_edit.php?id=<?php echo $guru['id']; ?>" class="btn-simpan" style="background-color: var(--warning); box-shadow:none;">✏️ Edit Mapel</a>
                    <a href="guru_tampil.php" class="btn-back">← Kembali ke Daftar</a>
                <?php else: ?>
                    <a href="dashboard_guru.php" class="btn-back">← Kembali ke Dashboard</a>
                <?php endif; ?>
            </div>

        </div>
    </div>

</body>
</html>
