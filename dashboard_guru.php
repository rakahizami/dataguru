<?php
session_start();
require_once 'Guru.php';

// Cek apakah guru sudah masuk, jika belum arahkan ke login.php
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'guru' || !isset($_SESSION['guru_id'])) {
    header("Location: Login.php");
    exit;
}

$objGuru = new Guru();
$id = $_SESSION['guru_id'];
$error = "";
$sukses = "";

// Ambil data terbaru dari guru tersebut
$guru = $objGuru->ambilDetail($id);
if (!$guru) {
    session_destroy();
    header("Location: Login.php");
    exit;
}

// Proses form edit data diri
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Identitas Pribadi
    $nama               = trim($_POST['nama'] ?? '');
    $nik                = trim($_POST['nik'] ?? '');
    $tempat_lahir       = trim($_POST['tempat_lahir'] ?? '');
    $tanggal_lahir      = trim($_POST['tanggal_lahir'] ?? '');
    $jenis_kelamin      = trim($_POST['jenis_kelamin'] ?? '');
    $golongan_darah     = trim($_POST['golongan_darah'] ?? '');
    $agama              = trim($_POST['agama'] ?? '');
    $status_pernikahan  = trim($_POST['status_pernikahan'] ?? '');
    $alamat             = trim($_POST['alamat'] ?? '');
    $no_hp              = trim($_POST['no_hp'] ?? '');
    $email              = trim($_POST['email'] ?? '');
    $kontak_darurat     = trim($_POST['kontak_darurat'] ?? '');

    // 2. Riwayat Pendidikan
    $pendidikan_univ    = trim($_POST['pendidikan_univ'] ?? '');
    $pendidikan_jurusan = trim($_POST['pendidikan_jurusan'] ?? '');
    $pendidikan_tahun   = trim($_POST['pendidikan_tahun'] ?? '');
    $pendidikan_ipk     = trim($_POST['pendidikan_ipk'] ?? '');
    $sertifikasi_ppg    = $guru['sertifikasi_ppg'] ?? 'Belum Sertifikasi PPG';
    $pelatihan_diklat   = trim($_POST['pelatihan_diklat'] ?? '');
    $profil_singkat     = trim($_POST['profil_singkat'] ?? '');

    // 3. Data Kepegawaian (Terkunci untuk Guru, dikelola Admin)
    $status_kepegawaian = $guru['status_kepegawaian'] ?? '';
    $nuptk              = $guru['nuptk'] ?? '';
    $sk_pengangkatan    = $guru['sk_pengangkatan'] ?? '';

    // 4. Status Tugas & Keterangan (Terkunci untuk Guru, diambil dari data lama database)
    $status_tugas       = $guru['status_tugas'] ?? 'Aktif';
    $keterangan_status  = $guru['keterangan_status'] ?? null;
    $cuti_mulai         = $guru['cuti_mulai'] ?? null;
    $cuti_selesai       = $guru['cuti_selesai'] ?? null;

    // 5. Password Baru (opsional)
    $password_baru      = $_POST['password_baru'] ?? '';

    if (empty($nama) || empty($no_hp)) {
        $error = "Nama Lengkap dan Nomor WhatsApp wajib diisi!";
    } else {
        $foto_nama = null;
        $upload_sukses = true;

        // Cek jika memilih foto baru
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload_hasil = $objGuru->uploadFoto($_FILES['foto']);
            if (isset($upload_hasil['error'])) {
                $error = $upload_hasil['error'];
                $upload_sukses = false;
            } else {
                $foto_nama = $upload_hasil['nama'];
            }
        }

        if ($upload_sukses) {
            if ($foto_nama && !empty($guru['foto'])) {
                $objGuru->hapusFoto($guru['foto']);
            }

            $berhasil = $objGuru->editDataDiriGuru(
                $id,
                $nik,
                $nama,
                $tempat_lahir,
                $tanggal_lahir,
                $jenis_kelamin,
                $golongan_darah,
                $agama,
                $status_pernikahan,
                $alamat,
                $no_hp,
                $email,
                $status_kepegawaian,
                $nuptk,
                $sk_pengangkatan,
                $pendidikan_univ,
                $pendidikan_jurusan,
                $pendidikan_tahun,
                $pendidikan_ipk,
                $sertifikasi_ppg,
                $pelatihan_diklat,
                $profil_singkat,
                $status_tugas,
                $keterangan_status,
                $password_baru ?: null,
                $foto_nama
            );

            if ($berhasil) {
                // Simpan Kontak Darurat
                $stmt_darurat = $objGuru->koneksi->prepare("UPDATE guru SET kontak_darurat = ? WHERE id = ?");
                $stmt_darurat->bind_param("si", $kontak_darurat, $id);
                $stmt_darurat->execute();
                $stmt_darurat->close();

                // Untuk status tugas dan tanggal yang diatur admin, kita biarkan saja sesuai database karena fungsinya disave
                if (!empty($cuti_mulai) || !empty($cuti_selesai)) {
                    $stmt_sync = $objGuru->koneksi->prepare("UPDATE guru SET cuti_mulai = ?, cuti_selesai = ? WHERE id = ?");
                    $stmt_sync->bind_param("ssi", $cuti_mulai, $cuti_selesai, $id);
                    $stmt_sync->execute();
                    $stmt_sync->close();
                }
                
                $sukses = "Data diri Anda berhasil diperbarui!";
                // Refresh data guru setelah update
                $guru = $objGuru->ambilDetail($id);
                $_SESSION['guru_nama'] = $guru['nama'];
            } else {
                if ($foto_nama) {
                    $objGuru->hapusFoto($foto_nama);
                }
                $error = "Gagal menyimpan perubahan. Silakan coba lagi.";
            }
        }
    }
}

$foto_path = !empty($guru['foto']) ? 'uploads/foto_guru/' . $guru['foto'] : null;
$ada_foto  = $foto_path && file_exists($foto_path);
$inisial   = strtoupper(substr($guru['nama'], 0, 1));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Guru — E-GURU</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .form-section-title {
            font-size: 15px;
            font-weight: 700;
            color: var(--primary);
            border-bottom: 2px solid var(--border);
            padding-bottom: 8px;
            margin-top: 28px;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .form-section-title span {
            font-size: 18px;
        }
        .badge-status-tugas {
            display: inline-block;
            padding: 4px 10px;
            border-radius: var(--radius-pill);
            font-size: 12px;
            font-weight: 700;
            margin-top: 5px;
        }
        .status-aktif { background-color: #d4efdf; color: #1a6b3a; border: 1px solid #27ae60; }
        .status-cuti { background-color: #fdebd0; color: #b7950b; border: 1px solid #f39c12; }
        .status-sakit { background-color: #fadbd8; color: #78281f; border: 1px solid #e74c3c; }
        .status-izin { background-color: #ebf5fb; color: #1b4f72; border: 1px solid #3498db; }
        
        .tab-menu {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 1.5px solid var(--border);
            padding-bottom: 1px;
            flex-wrap: wrap;
        }
        .tab-btn {
            padding: 10px 18px;
            background: none;
            border: none;
            border-bottom: 3px solid transparent;
            font-weight: 600;
            color: var(--text-muted);
            cursor: pointer;
            font-size: 13.5px;
            transition: all 0.2s;
        }
        .tab-btn:hover {
            color: var(--primary);
        }
        .tab-btn.active {
            color: var(--primary);
            border-bottom-color: var(--secondary);
        }
        .tab-content {
            display: none;
        }
        .tab-content.active {
            display: block;
        }
        
        .card-rekan {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            padding: 18px;
            text-align: center;
            box-shadow: var(--shadow-sm);
            transition: all 0.2s;
        }
        .card-rekan:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }
        .rekan-avatar {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--border);
            margin: 0 auto 10px;
        }
        .rekan-initial {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            font-weight: 700;
            font-size: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            border: 2px solid var(--border);
        }
    </style>
</head>
<body class="layout-app">

    <div class="sidebar">
        <h2>E-GURU</h2>
        <a href="dashboard_guru.php" class="active">🏠 Dashboard Guru</a>
        <a href="Logout.php" style="color: #ff7675; margin-top: auto; padding-bottom: 24px;">🚪 Keluar</a>
    </div>

    <div class="main-content">
        <!-- Header -->
        <div class="dash-greeting">
            <div>
                <p class="dash-salam">Selamat Datang, <strong><?php echo htmlspecialchars($guru['nama']); ?></strong> 👋</p>
                <p class="dash-sub">Kelola data diri Anda & lihat direktori guru di sekolah.</p>
            </div>
            <div style="text-align: right;">
                <div class="dash-date"><?php echo date('d F Y'); ?></div>
                <div>
                    <?php
                    $statusClass = 'status-aktif';
                    if ($guru['status_tugas'] === 'Cuti') $statusClass = 'status-cuti';
                    elseif ($guru['status_tugas'] === 'Sakit') $statusClass = 'status-sakit';
                    elseif ($guru['status_tugas'] === 'Izin') $statusClass = 'status-izin';
                    ?>
                    <span class="badge-status-tugas <?php echo $statusClass; ?>">
                        Status Kehadiran: <?php echo htmlspecialchars($guru['status_tugas'] ?? 'Aktif'); ?>
                    </span>
                </div>
            </div>
        </div>

        <?php if ($sukses): ?>
            <div class="alert alert-success">✅ <?php echo $sukses; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger">❌ <?php echo $error; ?></div>
        <?php endif; ?>

        <div class="card form-card" style="max-width: 850px; padding: 32px;">
            <!-- Tab Menu -->
            <div class="tab-menu">
                <button type="button" class="tab-btn active" onclick="switchTab(event, 'identitas')">👤 Identitas Pribadi</button>
                <button type="button" class="tab-btn" onclick="switchTab(event, 'pendidikan')">🎓 Riwayat Pendidikan</button>
                <button type="button" class="tab-btn" onclick="switchTab(event, 'kepegawaian')">💼 Kepegawaian & Status</button>
                <button type="button" class="tab-btn" onclick="switchTab(event, 'keamanan')">🔒 Keamanan</button>
                <button type="button" class="tab-btn" onclick="switchTab(event, 'rekan_guru')">👨‍🏫 Rekan Guru</button>
            </div>

            <form method="POST" enctype="multipart/form-data">
                
                <!-- Area Ganti Foto Profil (Hanya tampil untuk form edit, disembunyikan di tab Rekan Guru) -->
                <div id="fotoUploadArea" class="foto-upload-area" style="margin-bottom: 30px;">
                    <div class="foto-preview" id="fotoPreviewContainer">
                        <div class="foto-placeholder" id="fotoPlaceholder" style="<?php echo $ada_foto ? 'display: none;' : ''; ?>">
                            <span class="foto-inisial"><?php echo $inisial; ?></span>
                        </div>
                        <img id="fotoPreviewImg" src="<?php echo $ada_foto ? $foto_path : ''; ?>" style="<?php echo $ada_foto ? 'display: block;' : 'display: none;'; ?> width: 100%; height: 100%; object-fit: cover;">
                    </div>
                    <div class="foto-upload-info">
                        <label for="fotoInput" class="btn-upload-foto">
                            📷 Unggah Foto Baru
                        </label>
                        <input type="file" id="fotoInput" name="foto" accept="image/*">
                        <span class="form-hint">Format JPG, PNG, atau WEBP. Maksimal 2MB.</span>
                    </div>
                </div>

                <!-- 1. Identitas Pribadi -->
                <div id="identitas" class="tab-content active">
                    <div class="form-section-title"><span>👤</span> Identitas Pribadi</div>
                    
                    <div class="form-row-dua">
                        <div class="form-group">
                            <label for="nama">Nama Lengkap (beserta gelar) <span class="required">*</span></label>
                            <input type="text" id="nama" name="nama" value="<?php echo htmlspecialchars($guru['nama']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="nik">NIK (Nomor Induk Kependudukan)</label>
                            <input type="text" id="nik" name="nik" value="<?php echo htmlspecialchars($guru['nik'] ?? ''); ?>" placeholder="Masukkan NIK 16 digit">
                        </div>
                    </div>

                    <div class="form-row-dua">
                        <div class="form-group">
                            <label for="tempat_lahir">Tempat Lahir</label>
                            <input type="text" id="tempat_lahir" name="tempat_lahir" value="<?php echo htmlspecialchars($guru['tempat_lahir'] ?? ''); ?>" placeholder="Contoh: Jakarta">
                        </div>
                        <div class="form-group">
                            <label for="tanggal_lahir">Tanggal Lahir</label>
                            <input type="date" id="tanggal_lahir" name="tanggal_lahir" value="<?php echo htmlspecialchars($guru['tanggal_lahir'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="form-row-dua">
                        <div class="form-group">
                            <label for="jenis_kelamin">Jenis Kelamin</label>
                            <select id="jenis_kelamin" name="jenis_kelamin">
                                <option value="" disabled <?php echo empty($guru['jenis_kelamin']) ? 'selected' : ''; ?>>Pilih jenis kelamin</option>
                                <option value="Laki-laki" <?php echo ($guru['jenis_kelamin'] === 'Laki-laki') ? 'selected' : ''; ?>>Laki-laki</option>
                                <option value="Perempuan" <?php echo ($guru['jenis_kelamin'] === 'Perempuan') ? 'selected' : ''; ?>>Perempuan</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="golongan_darah">Golongan Darah</label>
                            <select id="golongan_darah" name="golongan_darah">
                                <option value="" disabled <?php echo empty($guru['golongan_darah']) ? 'selected' : ''; ?>>Pilih gol. darah</option>
                                <option value="A" <?php echo ($guru['golongan_darah'] === 'A') ? 'selected' : ''; ?>>A</option>
                                <option value="B" <?php echo ($guru['golongan_darah'] === 'B') ? 'selected' : ''; ?>>B</option>
                                <option value="AB" <?php echo ($guru['golongan_darah'] === 'AB') ? 'selected' : ''; ?>>AB</option>
                                <option value="O" <?php echo ($guru['golongan_darah'] === 'O') ? 'selected' : ''; ?>>O</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-row-dua">
                        <div class="form-group">
                            <label for="agama">Agama</label>
                            <select id="agama" name="agama">
                                <option value="" disabled <?php echo empty($guru['agama']) ? 'selected' : ''; ?>>Pilih Agama</option>
                                <option value="Islam" <?php echo ($guru['agama'] === 'Islam') ? 'selected' : ''; ?>>Islam</option>
                                <option value="Kristen" <?php echo ($guru['agama'] === 'Kristen') ? 'selected' : ''; ?>>Kristen</option>
                                <option value="Katolik" <?php echo ($guru['agama'] === 'Katolik') ? 'selected' : ''; ?>>Katolik</option>
                                <option value="Hindu" <?php echo ($guru['agama'] === 'Hindu') ? 'selected' : ''; ?>>Hindu</option>
                                <option value="Budha" <?php echo ($guru['agama'] === 'Budha') ? 'selected' : ''; ?>>Budha</option>
                                <option value="Konghucu" <?php echo ($guru['agama'] === 'Konghucu') ? 'selected' : ''; ?>>Konghucu</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="status_pernikahan">Status Pernikahan</label>
                            <select id="status_pernikahan" name="status_pernikahan">
                                <option value="" disabled <?php echo empty($guru['status_pernikahan']) ? 'selected' : ''; ?>>Pilih Status</option>
                                <option value="Belum Menikah" <?php echo ($guru['status_pernikahan'] === 'Belum Menikah') ? 'selected' : ''; ?>>Belum Menikah</option>
                                <option value="Menikah" <?php echo ($guru['status_pernikahan'] === 'Menikah') ? 'selected' : ''; ?>>Menikah</option>
                                <option value="Cerai Hidup" <?php echo ($guru['status_pernikahan'] === 'Cerai Hidup') ? 'selected' : ''; ?>>Cerai Hidup</option>
                                <option value="Cerai Mati" <?php echo ($guru['status_pernikahan'] === 'Cerai Mati') ? 'selected' : ''; ?>>Cerai Mati</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="alamat">Alamat Domisili Lengkap</label>
                        <textarea id="alamat" name="alamat" rows="3" placeholder="Masukkan alamat lengkap RT/RW, kelurahan, kecamatan, dan kota/kabupaten"><?php echo htmlspecialchars($guru['alamat'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-row-dua">
                        <div class="form-group">
                            <label for="no_hp">No. WhatsApp <span class="required">*</span></label>
                            <input type="text" id="no_hp" name="no_hp" value="<?php echo htmlspecialchars($guru['no_hp']); ?>" required placeholder="Contoh: 08123456789">
                        </div>
                        <div class="form-group">
                            <label for="email">Email Profesional</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($guru['email'] ?? ''); ?>" placeholder="Contoh: nama@sekolah.sch.id">
                        </div>
                    </div>

                    <div class="form-row-dua">
                        <div class="form-group">
                            <label for="kontak_darurat">Kontak Darurat (Hubungan & No. HP)</label>
                            <input type="text" id="kontak_darurat" name="kontak_darurat" value="<?php echo htmlspecialchars($guru['kontak_darurat'] ?? ''); ?>" placeholder="Contoh: Istri - 08123456789">
                        </div>
                        <div class="form-group">
                            &nbsp;
                        </div>
                    </div>
                </div>

                <!-- 2. Riwayat Pendidikan -->
                <div id="pendidikan" class="tab-content">
                    <div class="form-section-title"><span>🎓</span> Pendidikan Formal</div>
                    <div class="form-row-dua">
                        <div class="form-group">
                            <label for="pendidikan_univ">Nama Universitas</label>
                            <input type="text" id="pendidikan_univ" name="pendidikan_univ" value="<?php echo htmlspecialchars($guru['pendidikan_univ'] ?? ''); ?>" placeholder="Contoh: Universitas Indonesia">
                        </div>
                        <div class="form-group">
                            <label for="pendidikan_jurusan">Jurusan / Program Studi</label>
                            <input type="text" id="pendidikan_jurusan" name="pendidikan_jurusan" value="<?php echo htmlspecialchars($guru['pendidikan_jurusan'] ?? ''); ?>" placeholder="Contoh: Pendidikan Fisika">
                        </div>
                    </div>
                    <div class="form-row-dua">
                        <div class="form-group">
                            <label for="pendidikan_tahun">Tahun Lulus</label>
                            <input type="text" id="pendidikan_tahun" name="pendidikan_tahun" value="<?php echo htmlspecialchars($guru['pendidikan_tahun'] ?? ''); ?>" placeholder="Contoh: 2018">
                        </div>
                        <div class="form-group">
                            <label for="pendidikan_ipk">IPK Terakhir</label>
                            <input type="text" id="pendidikan_ipk" name="pendidikan_ipk" value="<?php echo htmlspecialchars($guru['pendidikan_ipk'] ?? ''); ?>" placeholder="Contoh: 3.75">
                        </div>
                    </div>

                    <div class="form-section-title"><span>📜</span> Pelatihan & Sertifikasi Kependidikan</div>
                    <div class="form-row-dua">
                        <div class="form-group">
                            <label for="sertifikasi_ppg">Sertifikat Profesi Guru (PPG)</label>
                            <select id="sertifikasi_ppg" disabled style="background-color:#eef2f9; cursor:not-allowed;">
                                <option value="Belum Sertifikasi PPG" <?php echo ($guru['sertifikasi_ppg'] === 'Belum Sertifikasi PPG' || empty($guru['sertifikasi_ppg'])) ? 'selected' : ''; ?>>Belum PPG</option>
                                <option value="Sudah Sertifikasi PPG" <?php echo ($guru['sertifikasi_ppg'] === 'Sudah Sertifikasi PPG') ? 'selected' : ''; ?>>Sudah PPG (Sertifikasi)</option>
                            </select>
                            <small class="form-hint">Sertifikat PPG dikunci dan hanya diisi oleh Admin.</small>
                        </div>
                        <div class="form-group" style="grid-column: span 1;">
                            &nbsp;
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="pelatihan_diklat">Pelatihan, Diklat, atau Seminar yang Pernah Diikuti</label>
                        <textarea id="pelatihan_diklat" name="pelatihan_diklat" rows="3" placeholder="Contoh: - Pelatihan Kurikulum Merdeka (2024)&#10;- Diklat Metode Mengajar Inovatif (2025)"><?php echo htmlspecialchars($guru['pelatihan_diklat'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-section-title"><span>📝</span> Profil Singkat / Deskripsi Tambahan</div>
                    <div class="form-group">
                        <label for="profil_singkat">Profil Singkat / Deskripsi Bebas</label>
                        <textarea id="profil_singkat" name="profil_singkat" rows="4" placeholder="Tuliskan bio atau profil singkat Anda di sini. Ini akan ditampilkan secara detail kepada publik."><?php 
                            // Bersihkan deskripsi lama dari riwayat pendidikan terformat agar tidak duplikat saat diedit
                            $desc_clean = $guru['deskripsi'] ?? '';
                            if (strpos($desc_clean, "=== PROFIL SINGKAT ===") !== false) {
                                $parts = explode("=== PROFIL SINGKAT ===", $desc_clean);
                                $desc_clean = trim($parts[1]);
                            } elseif (strpos($desc_clean, "=== RIWAYAT PENDIDIKAN ===") !== false) {
                                $desc_clean = "";
                            }
                            echo htmlspecialchars($desc_clean); 
                        ?></textarea>
                        <small class="form-hint">Catatan: Riwayat Pendidikan Formal & Pelatihan di atas akan digabungkan secara otomatis ke dalam profil publik Anda.</small>
                    </div>
                </div>

                <!-- 3. Kepegawaian & Status -->
                <div id="kepegawaian" class="tab-content">
                    <div class="form-section-title"><span>💼</span> Data Kepegawaian & Administrasi</div>
                    <div class="form-row-dua">
                        <div class="form-group">
                            <label for="status_kepegawaian">Status Kepegawaian</label>
                            <select id="status_kepegawaian" disabled style="background-color:#eef2f9; cursor:not-allowed;">
                                <option value="" disabled <?php echo empty($guru['status_kepegawaian']) ? 'selected' : ''; ?>>Pilih Status</option>
                                <option value="PNS" <?php echo ($guru['status_kepegawaian'] === 'PNS') ? 'selected' : ''; ?>>PNS (Pegawai Negeri Sipil)</option>
                                <option value="PPPK" <?php echo ($guru['status_kepegawaian'] === 'PPPK') ? 'selected' : ''; ?>>PPPK (Pegawai Pemerintah dengan Perjanjian Kerja)</option>
                                <option value="Guru Tetap Yayasan" <?php echo ($guru['status_kepegawaian'] === 'Guru Tetap Yayasan') ? 'selected' : ''; ?>>Guru Tetap Yayasan</option>
                                <option value="Guru Honorer" <?php echo ($guru['status_kepegawaian'] === 'Guru Honorer') ? 'selected' : ''; ?>>Guru Honorer</option>
                            </select>
                            <small class="form-hint">Status Kepegawaian dikunci oleh Admin.</small>
                        </div>
                        <div class="form-group">
                            <label for="nuptk">NUPTK (Nomor Unik Pendidik)</label>
                            <input type="text" id="nuptk" value="<?php echo htmlspecialchars($guru['nuptk'] ?? ''); ?>" placeholder="Belum diisi" disabled style="background-color:#eef2f9; cursor:not-allowed;">
                            <small class="form-hint">NUPTK dikunci oleh Admin.</small>
                        </div>
                    </div>

                    <div class="form-row-dua">
                        <div class="form-group">
                            <label for="nip_disabled">NIP (Nomor Induk Pegawai bagi ASN)</label>
                            <input type="text" id="nip_disabled" value="<?php echo htmlspecialchars($guru['nip']); ?>" disabled style="background-color:#eef2f9; cursor:not-allowed;">
                            <small class="form-hint">NIP Anda dikunci oleh Admin.</small>
                        </div>
                        <div class="form-group">
                            <label for="sk_pengangkatan">SK Pengangkatan (SK Terakhir)</label>
                            <input type="text" id="sk_pengangkatan" value="<?php echo htmlspecialchars($guru['sk_pengangkatan'] ?? ''); ?>" placeholder="Belum diisi" disabled style="background-color:#eef2f9; cursor:not-allowed;">
                            <small class="form-hint">SK Pengangkatan dikunci oleh Admin.</small>
                        </div>
                    </div>

                    <div class="form-section-title"><span>📋</span> Status Kehadiran & Tugas Saat Ini (Dikelola Admin)</div>
                    <div class="disabled-info" style="background-color: #f7f9fc; border-left: 4px solid var(--secondary); padding: 12px; font-size: 13px; color: #555; border-radius: 4px; margin-bottom: 16px;">
                        🔒 <strong>Status Tugas Terkunci:</strong> Status kehadiran, alasan, dan durasi cuti/sakit dikelola sepenuhnya oleh Admin Sekolah.
                    </div>
                    
                    <div class="form-row-dua" style="opacity: 0.9;">
                        <div class="form-group">
                            <label>Status Tugas</label>
                            <input type="text" value="<?php 
                                $st = $guru['status_tugas'] ?? 'Aktif';
                                if ($st === 'Aktif') echo '🟢 Aktif Mengajar';
                                elseif ($st === 'Cuti') echo '🟡 Sedang Cuti';
                                elseif ($st === 'Sakit') echo '🔴 Sedang Sakit';
                                elseif ($st === 'Izin') echo '🔵 Sedang Izin Keperluan Lain';
                                else echo htmlspecialchars($st);
                            ?>" disabled style="background-color:#eef2f9; cursor:not-allowed;">
                        </div>
                        <div class="form-group">
                            <label>Keterangan Tambahan / Tanggal</label>
                            <input type="text" value="<?php 
                                if (($guru['status_tugas'] ?? '') === 'Cuti' || ($guru['status_tugas'] ?? '') === 'Izin') {
                                    $tgl = 'Masa ' . $guru['status_tugas'] . ': ' . ($guru['cuti_mulai'] ? date('d-m-Y', strtotime($guru['cuti_mulai'])) : '-') . ' s/d ' . ($guru['cuti_selesai'] ? date('d-m-Y', strtotime($guru['cuti_selesai'])) : '-');
                                    if (!empty($guru['keterangan_status'])) $tgl .= ' [' . $guru['keterangan_status'] . ']';
                                    echo $tgl;
                                } elseif (($guru['status_tugas'] ?? '') === 'Sakit') {
                                    echo 'Masa pemulihan belum ditentukan (Sakit)' . (!empty($guru['keterangan_status']) ? ' [' . $guru['keterangan_status'] . ']' : '');
                                } else {
                                    echo htmlspecialchars($guru['keterangan_status'] ?: 'Tidak ada keterangan tambahan.');
                                }
                            ?>" disabled style="background-color:#eef2f9; cursor:not-allowed;">
                        </div>
                    </div>
                </div>

                <!-- 4. Keamanan -->
                <div id="keamanan" class="tab-content">
                    <div class="form-section-title"><span>🔒</span> Ganti Password</div>
                    <div class="form-group" style="max-width: 450px;">
                        <label for="password_baru">Password Baru</label>
                        <input type="password" id="password_baru" name="password_baru" placeholder="Masukkan password baru">
                        <span class="form-hint">Opsional. Kosongkan jika Anda tidak ingin mengganti password Anda.</span>
                    </div>
                </div>

                <!-- Form Submit Button (Hanya tampil untuk form edit, disembunyikan di tab Rekan Guru via JS) -->
                <div id="formActionsArea" class="form-actions" style="margin-top: 35px; border-top: 1px solid var(--border); padding-top: 24px;">
                    <button type="submit" class="btn-simpan">💾 Simpan Perubahan Profil</button>
                </div>
            </form>

            <!-- 5. Rekan Guru (Terbatas: Foto, Nama, NIP, Mapel) -->
            <div id="rekan_guru" class="tab-content">
                <div class="form-section-title"><span>👨‍🏫</span> Rekan Guru Sekolah</div>
                <p style="color: var(--text-muted); font-size:13px; margin-bottom: 20px;">
                    Berikut adalah direktori rekan kerja guru di sekolah. Demi menjaga privasi, data pribadi rahasia seperti NIK, alamat, WhatsApp, dan riwayat pendidikan tidak ditampilkan.
                </p>

                <!-- Search Input Rekan Guru -->
                <div style="margin-bottom: 24px;">
                    <input type="text" id="searchRekanInput" placeholder="🔍 Cari rekan guru berdasarkan nama, NIP, atau mata pelajaran..." style="width: 100%; padding: 12px 18px; border: 1.5px solid var(--border); border-radius: var(--radius-md); font-size: 13.5px; outline: none; background: #fafbff;">
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 20px;" id="rekanGuruContainer">
                    <?php 
                    $semuaGuru = $objGuru->tampilkanSemua();
                    if (!empty($semuaGuru)):
                        foreach ($semuaGuru as $r):
                            $r_foto_path = !empty($r['foto']) ? 'uploads/foto_guru/' . $r['foto'] : null;
                            $r_ada_foto  = $r_foto_path && file_exists($r_foto_path);
                            $r_inisial   = strtoupper(substr($r['nama'], 0, 1));
                            $r_mapel = htmlspecialchars($r['mata_pelajaran']);
                            if (!empty($r['mata_pelajaran_2'])) {
                                $r_mapel .= " &amp; " . htmlspecialchars($r['mata_pelajaran_2']);
                            }
                    ?>
                        <div class="card-rekan" data-nama="<?php echo strtolower($r['nama']); ?>" data-nip="<?php echo strtolower($r['nip']); ?>" data-mapel="<?php echo strtolower($r['mata_pelajaran'] . ' ' . ($r['mata_pelajaran_2'] ?? '')); ?>" data-kontak="<?php echo strtolower($r['no_hp'] . ' ' . ($r['email'] ?? '')); ?>">
                            <?php if ($r_ada_foto): ?>
                                <img src="<?php echo $r_foto_path; ?>" class="rekan-avatar" alt="Foto">
                            <?php else: ?>
                                <div class="rekan-initial"><?php echo $r_inisial; ?></div>
                            <?php endif; ?>
                            
                            <h4 style="font-size: 14px; font-weight: 700; color: var(--primary); margin-bottom: 4px;"><?php echo htmlspecialchars($r['nama']); ?></h4>
                            <p style="font-family: monospace; font-size: 12px; color: var(--text-muted); margin-bottom: 8px;">NIP: <?php echo htmlspecialchars($r['nip']); ?></p>
                            
                            <div style="margin-bottom: 10px;">
                                <span class="badge" style="background-color: #ebf5fb; color: #2980b9; border: 1px solid #3498db; font-size: 11px; padding: 2px 10px; border-radius:4px;">
                                    <?php echo $r_mapel; ?>
                                </span>
                            </div>

                            <div style="font-size: 11.5px; text-align: left; border-top: 1px dashed var(--border); padding-top: 8px; margin-bottom: 12px; display: flex; flex-direction: column; gap: 4px;">
                                <div style="color: #27ae60; font-weight: 600;">
                                    📞 WA: <?php echo htmlspecialchars($r['no_hp']); ?>
                                </div>
                                <div style="color: #2980b9; text-overflow: ellipsis; overflow: hidden; white-space: nowrap;" title="<?php echo htmlspecialchars($r['email'] ?? ''); ?>">
                                    ✉️ <?php echo htmlspecialchars($r['email'] ?: '—'); ?>
                                </div>
                            </div>

                            <div style="margin-top: auto;">
                                <a href="guru_detail.php?id=<?php echo $r['id']; ?>" class="btn-sm btn-detail" style="font-size: 11px; padding: 4px 10px; width: 100%; box-sizing: border-box; justify-content: center; display: inline-flex;">Lihat Profil</a>
                            </div>
                        </div>
                    <?php 
                        endforeach; 
                    else: 
                    ?>
                        <p style="color:var(--text-muted); text-align:center; grid-column: 1/-1;">Belum ada rekan guru terdaftar.</p>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>

    <script>
        // Switch tab
        function switchTab(evt, tabId) {
            // Sembunyikan semua tab content
            const tabContents = document.getElementsByClassName("tab-content");
            for (let i = 0; i < tabContents.length; i++) {
                tabContents[i].classList.remove("active");
            }

            // Nonaktifkan semua tab button
            const tabBtns = document.getElementsByClassName("tab-btn");
            for (let i = 0; i < tabBtns.length; i++) {
                tabBtns[i].classList.remove("active");
            }

            // Tampilkan tab saat ini & aktifkan button
            document.getElementById(tabId).classList.add("active");
            evt.currentTarget.classList.add("active");

            // Sembunyikan/Tampilkan upload foto & simpan tombol jika berada di tab Rekan Guru
            const fotoUploadArea = document.getElementById('fotoUploadArea');
            const formActionsArea = document.getElementById('formActionsArea');

            if (tabId === 'rekan_guru') {
                fotoUploadArea.style.display = 'none';
                formActionsArea.style.display = 'none';
            } else {
                fotoUploadArea.style.display = 'flex';
                formActionsArea.style.display = 'flex';
            }
        }

        // Live Preview Foto Profil
        const fotoInput = document.getElementById('fotoInput');
        const fotoPreviewImg = document.getElementById('fotoPreviewImg');
        const fotoPlaceholder = document.getElementById('fotoPlaceholder');

        fotoInput.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    fotoPreviewImg.src = e.target.result;
                    fotoPreviewImg.style.display = 'block';
                    fotoPlaceholder.style.display = 'none';
                }
                reader.readAsDataURL(file);
            } else {
                const adaFotoAwal = <?php echo $ada_foto ? 'true' : 'false'; ?>;
                const fotoAwalPath = '<?php echo $ada_foto ? $foto_path : ""; ?>';
                
                if (adaFotoAwal) {
                    fotoPreviewImg.src = fotoAwalPath;
                    fotoPreviewImg.style.display = 'block';
                    fotoPlaceholder.style.display = 'none';
                } else {
                    fotoPreviewImg.src = '';
                    fotoPreviewImg.style.display = 'none';
                    fotoPlaceholder.style.display = 'block';
                }
            }
        });

        // Live Search Rekan Guru
        const searchRekanInput = document.getElementById('searchRekanInput');
        const rekanGuruContainer = document.getElementById('rekanGuruContainer');

        if (searchRekanInput) {
            searchRekanInput.addEventListener('input', function() {
                const query = this.value.toLowerCase().trim();
                const cards = rekanGuruContainer.getElementsByClassName('card-rekan');
                
                for (let i = 0; i < cards.length; i++) {
                    const card = cards[i];
                    const nama = card.getAttribute('data-nama');
                    const nip = card.getAttribute('data-nip');
                    const mapel = card.getAttribute('data-mapel');
                    const kontak = card.getAttribute('data-kontak') || '';
                    
                    if (nama.includes(query) || nip.includes(query) || mapel.includes(query) || kontak.includes(query)) {
                        card.style.display = 'block';
                    } else {
                        card.style.display = 'none';
                    }
                }
            });
        }
    </script>
</body>
</html>
