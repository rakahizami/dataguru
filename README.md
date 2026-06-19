# 🏫 E-GURU — Sistem Informasi & Portofolio Guru Sekolah

E-GURU adalah aplikasi berbasis web (PHP & MySQL) yang dirancang untuk membantu sekolah dalam mengelola data administrasi guru, pembagian tugas mengajar (mata pelajaran), kehadiran/keaktifan tugas, serta portofolio digital masing-masing guru secara dinamis dan aman.

---

## ✨ Fitur Utama

### 👑 Panel Administrasi (Admin)
- **Ringkasan Statistik**: Visualisasi cepat jumlah total guru dan guru aktif secara real-time.
- **Manajemen Guru**: Tambah, edit tugas kepegawaian (NUPTK, SK Pengangkatan, status PPG), edit status tugas, dan hapus data guru.
- **Pencarian Pintar**: *Live Search* data guru berdasarkan nama, NIP, atau mata pelajaran langsung tanpa reload halaman.
- **Soft Delete & Undo**: Fitur penghapusan aman (soft delete) dengan tombol pemulihan instan (*Undo*) jika terjadi kesalahan penghapusan.
- **Manajemen Mata Pelajaran**: Tambah, edit, dan hapus mata pelajaran secara global dengan sinkronisasi otomatis ke data pengampu guru.

### 👨‍🏫 Panel Dashboard Guru
- **Kelola Data Diri Mandiri**: Guru dapat melengkapi profil pribadi (NIK, Tempat/Tanggal Lahir, Alamat, Kontak Darurat) serta riwayat pendidikan formal secara terpisah demi menjaga privasi.
- **Keamanan Akun**: Fitur ganti password mandiri dengan enkripsi **BCrypt**.
- **Direktori Rekan Guru**: Melihat direktori rekan sesama guru sekolah dengan pembatasan informasi sensitif untuk menjaga kerahasiaan data pribadi.

### ⚡ Otomatisasi Sistem
- **Auto-Initialization Database**: Sistem akan otomatis mendeteksi dan membuat database serta mengimpor berkas `sekolah.sql` pada saat aplikasi pertama kali dijalankan (*Zero Configuration*).
- **Auto-Hashing Password**: Otomatis mengamankan password default menggunakan enkripsi BCrypt saat pengguna masuk pertama kali.

---

## 🛠️ Prasyarat Sistem
- **Web Server**: Apache / Nginx (Kompatibel dengan XAMPP/Laragon)
- **PHP**: Versi 8.0 ke atas
- **Database**: MySQL / MariaDB

---

## 🚀 Cara Instalasi & Penggunaan

1. **Unduh Proyek**:
   Unduh zip proyek ini atau klon repositori ini, lalu masukkan ke dalam folder root server lokal Anda (misalnya `htdocs` jika Anda menggunakan XAMPP).
   
2. **Aktifkan Server Lokal**:
   Buka XAMPP Control Panel dan aktifkan modul **Apache** dan **MySQL**.

3. **Jalankan Aplikasi**:
   Buka browser Anda dan akses rute proyek, misalnya:
   `http://localhost/e-guru/` atau `http://localhost/New folder/`

4. **Inisialisasi Database Otomatis**:
   Anda tidak perlu mengimpor database secara manual di phpMyAdmin! Cukup jalankan aplikasi di browser, sistem secara otomatis akan membuat database bernama `sekolah` dan mengimpor seluruh tabel serta data awal dari berkas `sekolah.sql`.

---

## 🔑 Informasi Akun Default

### 1. Akun Admin Sekolah
- **Username**: `admin`
- **Password**: `admin123`

### 2. Akun Guru (Contoh)
- **Username (NIP)**: `19800101200501` (NIP Drs. Ahmad Subagja)
- **Password**: `ahmad` (Password default adalah nama depan guru dalam huruf kecil)

*Catatan: Segera ubah password default Anda pada halaman keamanan setelah berhasil login demi keamanan data.*

---

## 📂 Struktur Berkas Proyek
- `Database.php` — Koneksi dan auto-inisialisasi database.
- `User.php` — Logika autentikasi multi-role (Admin & Guru) dan enkripsi password.
- `Guru.php` & `Mapel.php` — Model data untuk pengolahan data guru dan mata pelajaran.
- `Login.php` & `Logout.php` — Halaman autentikasi sistem.
- `index.php` — Dashboard utama admin.
- `dashboard_guru.php` — Dashboard guru untuk memperbarui data diri dan melihat rekan kerja.
- `sekolah.sql` — Dump struktur dan data database awal.
- `style.css` — Berkas styling UI aplikasi.
