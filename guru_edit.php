<?php
session_start();
require_once 'Guru.php';
require_once 'Mapel.php';

// Proteksi halaman, hanya admin yang boleh masuk
if (!isset($_SESSION['admin'])) { 
    header("Location: Login.php"); 
    exit; 
}

$objGuru = new Guru();
$error   = "";
$sukses  = "";

// Ambil data guru berdasarkan ID
if (!isset($_GET['id'])) { 
    header("Location: guru_tampil.php"); 
    exit; 
}
$id   = $_GET['id'];
$guru = $objGuru->ambilDetail($id);
if (!$guru) {
    echo "<script>alert('Data tidak ditemukan!'); window.location='guru_tampil.php';</script>";
    exit;
}

// Daftar Mata Pelajaran
$objMapel = new Mapel();
$daftarMataPelajaran = $objMapel->ambilSemuaNama();

// Proses form edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nip               = trim($_POST['nip'] ?? '');
    $mata_pelajaran    = trim($_POST['mata_pelajaran'] ?? '');
    $mata_pelajaran_2  = trim($_POST['mata_pelajaran_2'] ?? '');
    $status_kepegawaian = trim($_POST['status_kepegawaian'] ?? '');
    $nuptk             = trim($_POST['nuptk'] ?? '');
    $sk_pengangkatan   = trim($_POST['sk_pengangkatan'] ?? '');
    $status_tugas      = trim($_POST['status_tugas'] ?? 'Aktif');
    $keterangan_status = trim($_POST['keterangan_status'] ?? '');
    $cuti_mulai        = trim($_POST['cuti_mulai'] ?? '');
    $cuti_selesai      = trim($_POST['cuti_selesai'] ?? '');
    $sertifikasi_ppg   = trim($_POST['sertifikasi_ppg'] ?? 'Belum Sertifikasi PPG');
 
    if (empty($nip)) {
        $error = "NIP guru wajib diisi!";
    } elseif (empty($mata_pelajaran)) {
        $error = "Mata Pelajaran Utama (Mata Pelajaran 1) wajib dipilih!";
    } elseif ($objGuru->cekNipAda($nip, $id)) {
        $error = "NIP sudah terdaftar untuk guru lain! Harap gunakan NIP yang unik.";
    } else {
        // Cek jika status Cuti atau Izin, tanggal harus diisi
        $is_durasi_required = ($status_tugas === 'Cuti' || $status_tugas === 'Izin');
        if ($is_durasi_required && (empty($cuti_mulai) || empty($cuti_selesai))) {
            $error = "Tanggal Mulai dan Tanggal Selesai wajib diisi jika status adalah " . $status_tugas . "!";
        } else {
            // Jalankan update alokasi mata pelajaran, kepegawaian, & status tugas oleh admin
            $berhasil = $objGuru->editMataPelajaranDanStatus(
                $id, 
                $nip,
                $mata_pelajaran, 
                $mata_pelajaran_2 ?: null, 
                $status_kepegawaian ?: null,
                $nuptk ?: null,
                $sk_pengangkatan ?: null,
                $status_tugas, 
                $keterangan_status,
                ($is_durasi_required ? $cuti_mulai : null),
                ($is_durasi_required ? $cuti_selesai : null),
                $sertifikasi_ppg
            );
            if ($berhasil) {
                header("Location: guru_tampil.php?pesan=edit_sukses");
                exit;
            } else {
                $error = "Gagal memperbarui data guru. Silakan coba lagi.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Tugas & Kepegawaian Guru — E-GURU</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .disabled-info {
            background-color: #f3f5f9;
            border-left: 4px solid var(--text-muted);
            padding: 12px 16px;
            font-size: 12.5px;
            color: #555;
            margin-bottom: 24px;
            border-radius: 0 var(--radius-md) var(--radius-md) 0;
        }
        .form-readonly-group {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
            margin-bottom: 20px;
            opacity: 0.85;
        }
        .info-box-sakit {
            background-color: #fdf2f2;
            border: 1px solid #f5b7b1;
            color: #78281f;
            padding: 12px 16px;
            border-radius: var(--radius-md);
            font-size: 12.5px;
            margin-top: 10px;
            display: none;
        }
    </style>
</head>
<body class="layout-app">

    <div class="sidebar">
        <h2>E-GURU</h2>
        <a href="index.php">🏠 Dashboard</a>
        <a href="guru_tampil.php" class="active">👨‍🏫 Data Guru</a>
        <a href="data_mapel.php">📚 Data Mapel</a>
        <a href="Logout.php" style="color: #ff7675; margin-top: auto; padding-bottom: 24px;">🚪 Keluar</a>
    </div>

    <div class="main-content">
        <div class="page-header">
            <h2>Edit Tugas & Kepegawaian Guru</h2>
            <a href="guru_tampil.php" class="btn-back">← Kembali</a>
        </div>

        <!-- Info badge nama guru yang sedang diedit -->
        <div class="edit-badge">
            ✏️ Sedang mengedit: <strong><?php echo htmlspecialchars($guru['nama']); ?></strong>
        </div>

        <div class="card form-card" style="max-width: 750px; padding:32px;">
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="disabled-info">
                🔒 <strong>Keamanan Data Guru:</strong> Sebagai Admin, Anda berwenang penuh mengisi **Data Kepegawaian**, **Status Tugas**, dan **Alokasi Mata Pelajaran**. Data pribadi guru (NIK, tempat/tanggal lahir, alamat, WhatsApp, foto, dsb.) dikunci demi menjaga privasi dan hanya bisa diedit oleh guru terkait melalui dashboard mereka.
            </div>

            <form method="POST" action="guru_edit.php?id=<?php echo $id; ?>">
                
                <!-- Identitas Guru (Terkunci / Read-Only bagi Admin) -->
                <div class="form-section-title" style="font-size: 14px; font-weight:700; color:var(--text-muted); margin-top:0; margin-bottom:14px; border-bottom:1.5px solid var(--border); padding-bottom:6px;">
                    👤 Identitas Pribadi (Terkunci)
                </div>
                <div class="form-readonly-group">
                    <div class="form-group">
                        <label>Nama Guru</label>
                        <input type="text" value="<?php echo htmlspecialchars($guru['nama']); ?>" disabled style="background-color:#eef2f9; cursor:not-allowed;">
                    </div>
                    <div class="form-group">
                        <label>WhatsApp Guru</label>
                        <input type="text" value="<?php echo htmlspecialchars($guru['no_hp']); ?>" disabled style="background-color:#eef2f9; cursor:not-allowed;">
                    </div>
                </div>

                <!-- Pemilihan Mata Pelajaran (Aktif) -->
                <div class="form-section-title" style="font-size: 14px; font-weight:700; color:var(--primary); margin-top:24px; margin-bottom:14px; border-bottom:1.5px solid var(--border); padding-bottom:6px;">
                    📚 Alokasi Mata Pelajaran Ajar
                </div>

                <div class="form-row-dua">
                    <div class="form-group">
                        <label for="mata_pelajaran">Mata Pelajaran 1 (Utama) <span class="required">*</span></label>
                        <select id="mata_pelajaran" name="mata_pelajaran" required>
                            <option value="" disabled>-- Pilih Mata Pelajaran --</option>
                            <?php foreach ($daftarMataPelajaran as $mp): ?>
                                <option value="<?php echo $mp; ?>" <?php echo ($guru['mata_pelajaran'] === $mp) ? 'selected' : ''; ?>>
                                    <?php echo $mp; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="mata_pelajaran_2">Mata Pelajaran 2 (Opsional / Tambahan)</label>
                        <select id="mata_pelajaran_2" name="mata_pelajaran_2">
                            <option value="">-- Tidak Ada / Mengajar 1 Mapel --</option>
                            <?php foreach ($daftarMataPelajaran as $mp): ?>
                                <option value="<?php echo $mp; ?>" <?php echo ($guru['mata_pelajaran_2'] === $mp) ? 'selected' : ''; ?>>
                                    <?php echo $mp; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Data Kepegawaian & Administrasi (Diisi Admin) -->
                <div class="form-section-title" style="font-size: 14px; font-weight:700; color:var(--primary); margin-top:28px; margin-bottom:14px; border-bottom:1.5px solid var(--border); padding-bottom:6px;">
                    💼 Data Kepegawaian & Administrasi (Diisi Admin)
                </div>

                <div class="form-row-dua">
                    <div class="form-group">
                        <label for="status_kepegawaian">Status Kepegawaian</label>
                        <select id="status_kepegawaian" name="status_kepegawaian">
                            <option value="" disabled <?php echo empty($guru['status_kepegawaian']) ? 'selected' : ''; ?>>Pilih Status</option>
                            <option value="PNS" <?php echo ($guru['status_kepegawaian'] === 'PNS') ? 'selected' : ''; ?>>PNS (Pegawai Negeri Sipil)</option>
                            <option value="PPPK" <?php echo ($guru['status_kepegawaian'] === 'PPPK') ? 'selected' : ''; ?>>PPPK (Pegawai Pemerintah dengan Perjanjian Kerja)</option>
                            <option value="Guru Tetap Yayasan" <?php echo ($guru['status_kepegawaian'] === 'Guru Tetap Yayasan') ? 'selected' : ''; ?>>Guru Tetap Yayasan</option>
                            <option value="Guru Honorer" <?php echo ($guru['status_kepegawaian'] === 'Guru Honorer') ? 'selected' : ''; ?>>Guru Honorer</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="nuptk">NUPTK (Nomor Unik Pendidik)</label>
                        <input type="text" id="nuptk" name="nuptk" value="<?php echo htmlspecialchars($guru['nuptk'] ?? ''); ?>" placeholder="Masukkan NUPTK 16 digit">
                    </div>
                </div>

                <div class="form-row-dua">
                    <div class="form-group">
                        <label for="nip">NIP (Nomor Induk Pegawai bagi ASN)</label>
                        <input type="text" id="nip" name="nip" value="<?php echo htmlspecialchars($guru['nip']); ?>" placeholder="Masukkan NIP guru" required>
                    </div>
                    <div class="form-group">
                        <label for="sk_pengangkatan">SK Pengangkatan (SK Terakhir)</label>
                        <input type="text" id="sk_pengangkatan" name="sk_pengangkatan" value="<?php echo htmlspecialchars($guru['sk_pengangkatan'] ?? ''); ?>" placeholder="Contoh: SK/889/KANWIL/2025">
                    </div>
                </div>

                <div class="form-row-dua">
                    <div class="form-group">
                        <label for="sertifikasi_ppg">Sertifikat Profesi Guru (PPG)</label>
                        <select id="sertifikasi_ppg" name="sertifikasi_ppg">
                            <option value="Belum Sertifikasi PPG" <?php echo ($guru['sertifikasi_ppg'] === 'Belum Sertifikasi PPG' || empty($guru['sertifikasi_ppg'])) ? 'selected' : ''; ?>>Belum PPG</option>
                            <option value="Sudah Sertifikasi PPG" <?php echo ($guru['sertifikasi_ppg'] === 'Sudah Sertifikasi PPG') ? 'selected' : ''; ?>>Sudah PPG (Sertifikasi)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        &nbsp;
                    </div>
                </div>

                <!-- Status Tugas & Ketersediaan (Aktif) -->
                <div class="form-section-title" style="font-size: 14px; font-weight:700; color:var(--primary); margin-top:28px; margin-bottom:14px; border-bottom:1.5px solid var(--border); padding-bottom:6px;">
                    📋 Pengaturan Status Kehadiran / Tugas (Dikelola Admin)
                </div>

                <div class="form-row-dua">
                    <div class="form-group">
                        <label for="status_tugas">Status Tugas</label>
                        <select id="status_tugas" name="status_tugas" onchange="toggleStatusFields(this.value)">
                            <option value="Aktif" <?php echo ($guru['status_tugas'] === 'Aktif') ? 'selected' : ''; ?>>🟢 Aktif Mengajar</option>
                            <option value="Cuti" <?php echo ($guru['status_tugas'] === 'Cuti') ? 'selected' : ''; ?>>🟡 Sedang Cuti</option>
                            <option value="Sakit" <?php echo ($guru['status_tugas'] === 'Sakit') ? 'selected' : ''; ?>>🔴 Sedang Sakit</option>
                            <option value="Izin" <?php echo ($guru['status_tugas'] === 'Izin') ? 'selected' : ''; ?>>🔵 Sedang Izin Keperluan Lain</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="keterangan_status">Keterangan / Alasan Status</label>
                        <input type="text" id="keterangan_status" name="keterangan_status" value="<?php echo htmlspecialchars($guru['keterangan_status'] ?? ''); ?>" placeholder="Contoh: influenza, Urusan Keluarga">
                    </div>
                </div>

                <!-- Area Khusus Cuti / Izin (Dinamis) -->
                <div id="areaCuti" class="form-row-dua" style="display: none; margin-top: 14px;">
                    <div class="form-group">
                        <label for="cuti_mulai" id="labelMulai">Tanggal Mulai Cuti <span class="required">*</span></label>
                        <input type="date" id="cuti_mulai" name="cuti_mulai" value="<?php echo htmlspecialchars($guru['cuti_mulai'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="cuti_selesai" id="labelSelesai">Tanggal Selesai Cuti <span class="required">*</span></label>
                        <input type="date" id="cuti_selesai" name="cuti_selesai" value="<?php echo htmlspecialchars($guru['cuti_selesai'] ?? ''); ?>">
                    </div>
                </div>

                <!-- Area Khusus Sakit (Dinamis Info) -->
                <div id="areaSakit" class="info-box-sakit">
                    ℹ️ <strong>Informasi Sakit:</strong> Sesuai kebijakan kepegawaian, jika guru mengambil status sakit, waktu kesembuhan belum dapat ditentukan secara pasti. Keterangan status akan ditampilkan sebagai pemulihan tanpa batasan tanggal selesai.
                </div>

                <div class="form-actions" style="margin-top: 35px; border-top: 1px solid var(--border); padding-top: 24px;">
                    <button type="submit" class="btn-simpan">💾 Simpan Perubahan Tugas & Status</button>
                    <a href="guru_tampil.php" class="btn-batal">Batal</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        function toggleStatusFields(status) {
            const areaCuti = document.getElementById('areaCuti');
            const areaSakit = document.getElementById('areaSakit');
            const inputMulai = document.getElementById('cuti_mulai');
            const inputSelesai = document.getElementById('cuti_selesai');
            const labelMulai = document.getElementById('labelMulai');
            const labelSelesai = document.getElementById('labelSelesai');

            if (status === 'Cuti' || status === 'Izin') {
                areaCuti.style.display = 'grid';
                areaSakit.style.display = 'none';
                inputMulai.setAttribute('required', 'required');
                inputSelesai.setAttribute('required', 'required');
                
                if (status === 'Izin') {
                    labelMulai.innerHTML = 'Tanggal Mulai Izin <span class="required">*</span>';
                    labelSelesai.innerHTML = 'Tanggal Selesai Izin <span class="required">*</span>';
                } else {
                    labelMulai.innerHTML = 'Tanggal Mulai Cuti <span class="required">*</span>';
                    labelSelesai.innerHTML = 'Tanggal Selesai Cuti <span class="required">*</span>';
                }
            } else if (status === 'Sakit') {
                areaCuti.style.display = 'none';
                areaSakit.style.display = 'block';
                inputMulai.removeAttribute('required');
                inputSelesai.removeAttribute('required');
            } else {
                areaCuti.style.display = 'none';
                areaSakit.style.display = 'none';
                inputMulai.removeAttribute('required');
                inputSelesai.removeAttribute('required');
            }
        }

        // Jalankan saat pertama kali dimuat agar menyesuaikan dengan data awal
        toggleStatusFields('<?php echo $guru['status_tugas']; ?>');
    </script>
</body>
</html>
