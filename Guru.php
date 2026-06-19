<?php
require_once 'Database.php';

class Guru extends Database {

    public function __construct() {
        parent::__construct();
        $this->updateStatusExpired();
    }

    private function updateStatusExpired() {
        $hari_ini = date('Y-m-d');
        $query = "UPDATE guru SET status_tugas = 'Aktif', cuti_mulai = NULL, cuti_selesai = NULL, keterangan_status = NULL 
                  WHERE (status_tugas = 'Cuti' OR status_tugas = 'Izin') 
                  AND cuti_selesai < ? AND is_deleted = 0";
        $stmt = $this->koneksi->prepare($query);
        if ($stmt) {
            $stmt->bind_param("s", $hari_ini);
            $stmt->execute();
            $stmt->close();
        }
    }

    public function hitungAktif() {
        $query = "SELECT COUNT(*) as total FROM guru WHERE status_tugas = 'Aktif' AND is_deleted = 0";
        $hasil = $this->koneksi->query($query);
        $baris = $hasil->fetch_assoc();
        return $baris['total'];
    }

    public function tampilkanSemua() {
        $query = "SELECT * FROM guru WHERE is_deleted = 0 ORDER BY updated_at DESC, id DESC";
        $eksekusi = $this->koneksi->query($query);
        $hasil = [];
        while ($baris = $eksekusi->fetch_assoc()) {
            $hasil[] = $baris;
        }
        return $hasil;
    }

    public function hitungSemua() {
        $query = "SELECT COUNT(*) as total FROM guru WHERE is_deleted = 0";
        $hasil = $this->koneksi->query($query);
        $baris = $hasil->fetch_assoc();
        return $baris['total'];
    }

    public function ambilTerbaru($limit = 5) {
        $limit = (int) $limit;
        $query = "SELECT * FROM guru WHERE is_deleted = 0 ORDER BY updated_at DESC, id DESC LIMIT $limit";
        $eksekusi = $this->koneksi->query($query);
        $hasil = [];
        while ($baris = $eksekusi->fetch_assoc()) {
            $hasil[] = $baris;
        }
        return $hasil;
    }

    public function ambilDetail($id) {
        $stmt = $this->koneksi->prepare("SELECT * FROM guru WHERE id = ? AND is_deleted = 0");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $hasil = $stmt->get_result();
        $data = $hasil->fetch_assoc();
        $stmt->close();
        return $data;
    }

    public function cekNipAda($nip, $id_dikecualikan = null) {
        if ($id_dikecualikan !== null) {
            $stmt = $this->koneksi->prepare("SELECT COUNT(*) as total FROM guru WHERE nip = ? AND id != ? AND is_deleted = 0");
            $stmt->bind_param("si", $nip, $id_dikecualikan);
        } else {
            $stmt = $this->koneksi->prepare("SELECT COUNT(*) as total FROM guru WHERE nip = ? AND is_deleted = 0");
            $stmt->bind_param("s", $nip);
        }
        $stmt->execute();
        $hasil = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $hasil['total'] > 0;
    }

    public function tambah($nip, $nama, $mata_pelajaran, $no_hp, $deskripsi, $foto = null, $mata_pelajaran_2 = null) {
        $foto_val = $foto ?? '';
        $mp2_val = $mata_pelajaran_2 ?: null;
        $stmt = $this->koneksi->prepare("INSERT INTO guru (nip, nama, mata_pelajaran, mata_pelajaran_2, no_hp, deskripsi, foto, is_deleted, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, 0, NOW(), NOW())");
        $stmt->bind_param("sssssss", $nip, $nama, $mata_pelajaran, $mp2_val, $no_hp, $deskripsi, $foto_val);
        $berhasil = $stmt->execute();
        $stmt->close();
        return $berhasil;
    }

    public function edit($id, $nip, $nama, $mata_pelajaran, $no_hp, $deskripsi, $foto = null) {
        if ($foto) {
            $stmt = $this->koneksi->prepare("UPDATE guru SET nip = ?, nama = ?, mata_pelajaran = ?, no_hp = ?, deskripsi = ?, foto = ?, updated_at = NOW() WHERE id = ?");
            $stmt->bind_param("ssssssi", $nip, $nama, $mata_pelajaran, $no_hp, $deskripsi, $foto, $id);
        } else {
            $stmt = $this->koneksi->prepare("UPDATE guru SET nip = ?, nama = ?, mata_pelajaran = ?, no_hp = ?, deskripsi = ?, updated_at = NOW() WHERE id = ?");
            $stmt->bind_param("sssssi", $nip, $nama, $mata_pelajaran, $no_hp, $deskripsi, $id);
        }
        $berhasil = $stmt->execute();
        $stmt->close();
        return $berhasil;
    }

    public function editMataPelajaranDanStatus($id, $nip, $mata_pelajaran, $mata_pelajaran_2, $status_kepegawaian, $nuptk, $sk_pengangkatan, $status_tugas, $keterangan_status, $cuti_mulai = null, $cuti_selesai = null, $sertifikasi_ppg = null) {
        $mp2_val = $mata_pelajaran_2 ?: null;
        $c_mulai = !empty($cuti_mulai) ? $cuti_mulai : null;
        $c_selesai = !empty($cuti_selesai) ? $cuti_selesai : null;
        $ppg_val = $sertifikasi_ppg ?: 'Belum Sertifikasi PPG';
        
        $stmt = $this->koneksi->prepare("UPDATE guru SET nip = ?, mata_pelajaran = ?, mata_pelajaran_2 = ?, status_kepegawaian = ?, nuptk = ?, sk_pengangkatan = ?, status_tugas = ?, keterangan_status = ?, cuti_mulai = ?, cuti_selesai = ?, sertifikasi_ppg = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("sssssssssssi", $nip, $mata_pelajaran, $mp2_val, $status_kepegawaian, $nuptk, $sk_pengangkatan, $status_tugas, $keterangan_status, $c_mulai, $c_selesai, $ppg_val, $id);
        $berhasil = $stmt->execute();
        $stmt->close();
        return $berhasil;
    }

    public function editDataDiriGuru($id, $nik, $nama, $tempat_lahir, $tanggal_lahir, $jenis_kelamin, $golongan_darah, $agama, $status_pernikahan, $alamat, $no_hp, $email, $status_kepegawaian, $nuptk, $sk_pengangkatan, $pendidikan_univ, $pendidikan_jurusan, $pendidikan_tahun, $pendidikan_ipk, $sertifikasi_ppg, $pelatihan_diklat, $deskripsi, $status_tugas = 'Aktif', $keterangan_status = null, $password = null, $foto = null) {
        
        // Format riwayat pendidikan ke deskripsi secara otomatis
        $riwayat_pend = "=== RIWAYAT PENDIDIKAN ===\n";
        $riwayat_pend .= "Pendidikan Formal:\n";
        $riwayat_pend .= "- Universitas: " . ($pendidikan_univ ?: '-') . "\n";
        $riwayat_pend .= "- Jurusan: " . ($pendidikan_jurusan ?: '-') . "\n";
        $riwayat_pend .= "- Tahun Lulus: " . ($pendidikan_tahun ?: '-') . "\n";
        $riwayat_pend .= "- IPK: " . ($pendidikan_ipk ?: '-') . "\n\n";
        $riwayat_pend .= "Pelatihan & Sertifikasi:\n";
        $riwayat_pend .= "- Sertifikasi PPG: " . ($sertifikasi_ppg ?: '-') . "\n";
        $riwayat_pend .= "- Pelatihan/Seminar: " . ($pelatihan_diklat ?: '-') . "\n\n";
        $riwayat_pend .= "=== PROFIL SINGKAT ===\n";
        $riwayat_pend .= $deskripsi;

        $t_lahir = !empty($tanggal_lahir) ? $tanggal_lahir : null;

        if ($foto) {
            if ($password) {
                $hash_pass = password_hash($password, PASSWORD_BCRYPT);
                $query = "UPDATE guru SET nik = ?, nama = ?, tempat_lahir = ?, tanggal_lahir = ?, jenis_kelamin = ?, golongan_darah = ?, agama = ?, status_pernikahan = ?, alamat = ?, no_hp = ?, email = ?, status_kepegawaian = ?, nuptk = ?, sk_pengangkatan = ?, pendidikan_univ = ?, pendidikan_jurusan = ?, pendidikan_tahun = ?, pendidikan_ipk = ?, sertifikasi_ppg = ?, pelatihan_diklat = ?, deskripsi = ?, status_tugas = ?, keterangan_status = ?, password = ?, foto = ?, updated_at = NOW() WHERE id = ?";
                $stmt = $this->koneksi->prepare($query);
                $stmt->bind_param("sssssssssssssssssssssssssi", $nik, $nama, $tempat_lahir, $t_lahir, $jenis_kelamin, $golongan_darah, $agama, $status_pernikahan, $alamat, $no_hp, $email, $status_kepegawaian, $nuptk, $sk_pengangkatan, $pendidikan_univ, $pendidikan_jurusan, $pendidikan_tahun, $pendidikan_ipk, $sertifikasi_ppg, $pelatihan_diklat, $riwayat_pend, $status_tugas, $keterangan_status, $hash_pass, $foto, $id);
            } else {
                $query = "UPDATE guru SET nik = ?, nama = ?, tempat_lahir = ?, tanggal_lahir = ?, jenis_kelamin = ?, golongan_darah = ?, agama = ?, status_pernikahan = ?, alamat = ?, no_hp = ?, email = ?, status_kepegawaian = ?, nuptk = ?, sk_pengangkatan = ?, pendidikan_univ = ?, pendidikan_jurusan = ?, pendidikan_tahun = ?, pendidikan_ipk = ?, sertifikasi_ppg = ?, pelatihan_diklat = ?, deskripsi = ?, status_tugas = ?, keterangan_status = ?, foto = ?, updated_at = NOW() WHERE id = ?";
                $stmt = $this->koneksi->prepare($query);
                $stmt->bind_param("ssssssssssssssssssssssssi", $nik, $nama, $tempat_lahir, $t_lahir, $jenis_kelamin, $golongan_darah, $agama, $status_pernikahan, $alamat, $no_hp, $email, $status_kepegawaian, $nuptk, $sk_pengangkatan, $pendidikan_univ, $pendidikan_jurusan, $pendidikan_tahun, $pendidikan_ipk, $sertifikasi_ppg, $pelatihan_diklat, $riwayat_pend, $status_tugas, $keterangan_status, $foto, $id);
            }
        } else {
            if ($password) {
                $hash_pass = password_hash($password, PASSWORD_BCRYPT);
                $query = "UPDATE guru SET nik = ?, nama = ?, tempat_lahir = ?, tanggal_lahir = ?, jenis_kelamin = ?, golongan_darah = ?, agama = ?, status_pernikahan = ?, alamat = ?, no_hp = ?, email = ?, status_kepegawaian = ?, nuptk = ?, sk_pengangkatan = ?, pendidikan_univ = ?, pendidikan_jurusan = ?, pendidikan_tahun = ?, pendidikan_ipk = ?, sertifikasi_ppg = ?, pelatihan_diklat = ?, deskripsi = ?, status_tugas = ?, keterangan_status = ?, password = ?, updated_at = NOW() WHERE id = ?";
                $stmt = $this->koneksi->prepare($query);
                $stmt->bind_param("ssssssssssssssssssssssssi", $nik, $nama, $tempat_lahir, $t_lahir, $jenis_kelamin, $golongan_darah, $agama, $status_pernikahan, $alamat, $no_hp, $email, $status_kepegawaian, $nuptk, $sk_pengangkatan, $pendidikan_univ, $pendidikan_jurusan, $pendidikan_tahun, $pendidikan_ipk, $sertifikasi_ppg, $pelatihan_diklat, $riwayat_pend, $status_tugas, $keterangan_status, $hash_pass, $id);
            } else {
                $query = "UPDATE guru SET nik = ?, nama = ?, tempat_lahir = ?, tanggal_lahir = ?, jenis_kelamin = ?, golongan_darah = ?, agama = ?, status_pernikahan = ?, alamat = ?, no_hp = ?, email = ?, status_kepegawaian = ?, nuptk = ?, sk_pengangkatan = ?, pendidikan_univ = ?, pendidikan_jurusan = ?, pendidikan_tahun = ?, pendidikan_ipk = ?, sertifikasi_ppg = ?, pelatihan_diklat = ?, deskripsi = ?, status_tugas = ?, keterangan_status = ?, updated_at = NOW() WHERE id = ?";
                $stmt = $this->koneksi->prepare($query);
                $stmt->bind_param("sssssssssssssssssssssssi", $nik, $nama, $tempat_lahir, $t_lahir, $jenis_kelamin, $golongan_darah, $agama, $status_pernikahan, $alamat, $no_hp, $email, $status_kepegawaian, $nuptk, $sk_pengangkatan, $pendidikan_univ, $pendidikan_jurusan, $pendidikan_tahun, $pendidikan_ipk, $sertifikasi_ppg, $pelatihan_diklat, $riwayat_pend, $status_tugas, $keterangan_status, $id);
            }
        }
        $berhasil = $stmt->execute();
        $stmt->close();
        return $berhasil;
    }

    public function hapus($id) {
        $stmt = $this->koneksi->prepare("UPDATE guru SET is_deleted = 1, deleted_at = NOW() WHERE id = ?");
        $stmt->bind_param("i", $id);
        $berhasil = $stmt->execute();
        $stmt->close();
        return $berhasil;
    }

    public function pulihkan($id) {
        $stmt = $this->koneksi->prepare("UPDATE guru SET is_deleted = 0, deleted_at = NULL WHERE id = ?");
        $stmt->bind_param("i", $id);
        $berhasil = $stmt->execute();
        $stmt->close();
        return $berhasil;
    }

    public function uploadFoto($file) {
        $folder = 'uploads/foto_guru/';
        if (!is_dir($folder)) mkdir($folder, 0755, true);

        $ekstensi_ok = ['jpg', 'jpeg', 'png', 'webp'];
        $ekstensi    = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $ukuran_maks = 2 * 1024 * 1024;

        if (!in_array($ekstensi, $ekstensi_ok))
            return ['error' => 'Format tidak didukung. Gunakan JPG, PNG, atau WEBP.'];
        if ($file['size'] > $ukuran_maks)
            return ['error' => 'Ukuran foto maksimal 2 MB.'];

        $nama_file = 'guru_' . time() . '_' . mt_rand(100, 999) . '.' . $ekstensi;
        if (move_uploaded_file($file['tmp_name'], $folder . $nama_file))
            return ['nama' => $nama_file];

        return ['error' => 'Gagal menyimpan foto. Periksa izin folder uploads/.'];
    }

    public function hapusFoto($nama_file) {
        $path = 'uploads/foto_guru/' . $nama_file;
        if ($nama_file && file_exists($path)) unlink($path);
    }
}
?>
