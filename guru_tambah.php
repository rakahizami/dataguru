<?php
session_start();
require_once 'Guru.php';
require_once 'Mapel.php';

// Proteksi halaman, hanya admin yang boleh masuk
if (!isset($_SESSION['admin'])) { 
    header("Location: Login.php"); 
    exit; 
}

$error = "";

// Daftar Mata Pelajaran
$objMapel = new Mapel();
$daftarMataPelajaran = $objMapel->ambilSemuaNama();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nip              = trim($_POST['nip']);
    $nama             = trim($_POST['nama']);
    $mata_pelajaran   = trim($_POST['mata_pelajaran']);
    $mata_pelajaran_2 = trim($_POST['mata_pelajaran_2']);
    $no_hp            = trim($_POST['no_hp']);
    $deskripsi        = trim($_POST['deskripsi']);

    if (empty($nip) || empty($nama) || empty($mata_pelajaran) || empty($no_hp)) {
        $error = "Field NIP, Nama Lengkap, Mata Pelajaran 1, dan No. HP wajib diisi!";
    } else {
        $objGuru = new Guru();
        
        if ($objGuru->cekNipAda($nip)) {
            $error = "NIP sudah terdaftar! Harap gunakan NIP yang berbeda.";
        } else {
            $foto_nama = null;

            // Proses upload foto jika ada
            if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
                $upload_hasil = $objGuru->uploadFoto($_FILES['foto']);
                if (isset($upload_hasil['error'])) {
                    $error = $upload_hasil['error'];
                } else {
                    $foto_nama = $upload_hasil['nama'];
                }
            }

            if (empty($error)) {
                // Tambahkan guru (dengan MAPEL 2)
                $berhasil = $objGuru->tambah($nip, $nama, $mata_pelajaran, $no_hp, $deskripsi, $foto_nama, $mata_pelajaran_2 ?: null);
                if ($berhasil) {
                    header("Location: guru_tampil.php?pesan=tambah_sukses");
                    exit;
                } else {
                    if ($foto_nama) {
                        $objGuru->hapusFoto($foto_nama);
                    }
                    $error = "Gagal menyimpan data guru baru. Silakan coba lagi.";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Guru — E-GURU</title>
    <link rel="stylesheet" href="style.css">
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
            <h2>Tambah Guru Baru</h2>
            <a href="guru_tampil.php" class="btn-back">← Kembali</a>
        </div>

        <div class="card form-card">
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" action="guru_tambah.php" enctype="multipart/form-data">
                
                <!-- Area Upload Foto -->
                <div class="foto-upload-area">
                    <div class="foto-preview" id="fotoPreviewContainer">
                        <div class="foto-placeholder" id="fotoPlaceholder">📷</div>
                        <img id="fotoPreviewImg" src="" style="display: none; width: 100%; height: 100%; object-fit: cover;">
                    </div>
                    <div class="foto-upload-info">
                        <label for="fotoInput" class="btn-upload-foto">
                            📁 Pilih Foto Guru
                        </label>
                        <input type="file" id="fotoInput" name="foto" accept="image/*">
                        <span class="form-hint">Mendukung JPG, PNG, atau WEBP. Maks 2MB.</span>
                    </div>
                </div>

                <div class="form-row-dua">
                    <div class="form-group">
                        <label for="nip">NIP <span class="required">*</span></label>
                        <input type="text" id="nip" name="nip" placeholder="Masukkan NIP guru"
                               value="<?php echo htmlspecialchars($_POST['nip'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="nama">Nama Lengkap <span class="required">*</span></label>
                        <input type="text" id="nama" name="nama" placeholder="Masukkan nama lengkap beserta gelar"
                               value="<?php echo htmlspecialchars($_POST['nama'] ?? ''); ?>" required>
                    </div>
                </div>

                <div class="form-row-dua">
                    <div class="form-group">
                        <label for="mata_pelajaran">Mata Pelajaran 1 (Utama) <span class="required">*</span></label>
                        <select id="mata_pelajaran" name="mata_pelajaran" required>
                            <option value="" disabled selected>-- Pilih Mata Pelajaran 1 --</option>
                            <?php foreach ($daftarMataPelajaran as $mp): ?>
                                <option value="<?php echo $mp; ?>" <?php echo (isset($_POST['mata_pelajaran']) && $_POST['mata_pelajaran'] === $mp) ? 'selected' : ''; ?>>
                                    <?php echo $mp; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="mata_pelajaran_2">Mata Pelajaran 2 (Opsional)</label>
                        <select id="mata_pelajaran_2" name="mata_pelajaran_2">
                            <option value="" selected>-- Tidak Ada / Mengajar 1 Mapel --</option>
                            <?php foreach ($daftarMataPelajaran as $mp): ?>
                                <option value="<?php echo $mp; ?>" <?php echo (isset($_POST['mata_pelajaran_2']) && $_POST['mata_pelajaran_2'] === $mp) ? 'selected' : ''; ?>>
                                    <?php echo $mp; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row-dua">
                    <div class="form-group">
                        <label for="no_hp">No. WhatsApp <span class="required">*</span></label>
                        <input type="text" id="no_hp" name="no_hp" placeholder="Contoh: 08123456789"
                               value="<?php echo htmlspecialchars($_POST['no_hp'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group" style="grid-column: span 1;">
                        &nbsp;
                    </div>
                </div>

                <div class="form-group">
                    <label for="deskripsi">Deskripsi / Profil Singkat</label>
                    <textarea id="deskripsi" name="deskripsi" rows="4"
                              placeholder="Tuliskan latar belakang atau profil singkat guru ini..."><?php echo htmlspecialchars($_POST['deskripsi'] ?? ''); ?></textarea>
                    <small class="form-hint">Opsional. Informasi awal tentang guru.</small>
                </div>

                <div class="form-actions" style="margin-top: 30px; border-top: 1px solid var(--border); padding-top: 20px;">
                    <button type="submit" class="btn-simpan">💾 Simpan Guru Baru</button>
                    <a href="guru_tampil.php" class="btn-batal">Batal</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Script JavaScript untuk Preview Live Foto -->
    <script>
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
                fotoPreviewImg.src = '';
                fotoPreviewImg.style.display = 'none';
                fotoPlaceholder.style.display = 'block';
            }
        });
    </script>
</body>
</html>
