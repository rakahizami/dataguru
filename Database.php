<?php
date_default_timezone_set("Asia/Jakarta");

class Database {
    private $host = "localhost";
    private $user = "root";
    private $pass = "";
    private $db_name = "sekolah";
    public $koneksi;

    public function __construct() {
        // Hubungkan ke MySQL host tanpa memilih database terlebih dahulu
        $this->koneksi = new mysqli($this->host, $this->user, $this->pass);
        if ($this->koneksi->connect_error) {
            die("Koneksi gagal: " . $this->koneksi->connect_error);
        }

        // Buat database jika belum ada
        $db = $this->koneksi->real_escape_string($this->db_name);
        if (!$this->koneksi->query("CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci")) {
            die("Gagal membuat database: " . $this->koneksi->error);
        }

        // Pilih database
        if (!$this->koneksi->select_db($this->db_name)) {
            die("Gagal memilih database: " . $this->koneksi->error);
        }

        $this->koneksi->set_charset("utf8mb4");
        $this->koneksi->query("SET time_zone = '+07:00'");
        
        $this->checkAndImportSql();
        $this->autoMigrate();
    }

    private function checkAndImportSql() {
        // Cek apakah tabel guru sudah ada
        $tableCheck = $this->koneksi->query("SHOW TABLES LIKE 'guru'");
        if ($tableCheck && $tableCheck->num_rows > 0) {
            return; // Tabel sudah ada, lewati impor
        }

        // Jalankan impor sekolah.sql jika berkas tersebut ada
        $sqlFile = __DIR__ . '/sekolah.sql';
        if (file_exists($sqlFile)) {
            $sql = file_get_contents($sqlFile);
            
            // Eksekusi multi query untuk menjalankan semua perintah SQL dari dump
            if ($this->koneksi->multi_query($sql)) {
                do {
                    // Bersihkan hasil query agar koneksi tidak tersumbat
                    if ($result = $this->koneksi->store_result()) {
                        $result->free();
                    }
                } while ($this->koneksi->next_result());
            }
        }
    }

    private function autoMigrate() {
        // Pastikan tabel guru sudah ada di database
        $tableCheck = $this->koneksi->query("SHOW TABLES LIKE 'guru'");
        if ($tableCheck && $tableCheck->num_rows > 0) {
            // 1. Cek & Tambah kolom created_at jika belum ada
            $colCreated = $this->koneksi->query("SHOW COLUMNS FROM guru LIKE 'created_at'");
            if ($colCreated && $colCreated->num_rows === 0) {
                $this->koneksi->query("ALTER TABLE guru ADD created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP");
                // Sinkronkan nilai awal dengan updated_at agar record lama tidak dianggap sebagai "Baru" saat migrasi
                $this->koneksi->query("UPDATE guru SET created_at = updated_at WHERE created_at IS NOT NULL AND updated_at IS NOT NULL");
            }

            // 2. Cek & Tambah kolom no_hp jika belum ada
            $colNoHp = $this->koneksi->query("SHOW COLUMNS FROM guru LIKE 'no_hp'");
            if ($colNoHp && $colNoHp->num_rows === 0) {
                $this->koneksi->query("ALTER TABLE guru ADD no_hp VARCHAR(15) DEFAULT NULL");
            }

            // 2. Cek & Tambah kolom deskripsi jika belum ada
            $colDeskripsi = $this->koneksi->query("SHOW COLUMNS FROM guru LIKE 'deskripsi'");
            if ($colDeskripsi && $colDeskripsi->num_rows === 0) {
                $this->koneksi->query("ALTER TABLE guru ADD deskripsi TEXT DEFAULT NULL");
            }

            // 3. Cek & Tambah kolom foto jika belum ada
            $colFoto = $this->koneksi->query("SHOW COLUMNS FROM guru LIKE 'foto'");
            if ($colFoto && $colFoto->num_rows === 0) {
                $this->koneksi->query("ALTER TABLE guru ADD foto VARCHAR(255) DEFAULT NULL");
            }

            // 4. Cek & Tambah kolom updated_at jika belum ada
            $colUpdated = $this->koneksi->query("SHOW COLUMNS FROM guru LIKE 'updated_at'");
            if ($colUpdated && $colUpdated->num_rows === 0) {
                $this->koneksi->query("ALTER TABLE guru ADD updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP()");
            }

            // 5. Cek & Tambah UNIQUE index pada kolom nip jika belum ada
            $colNipIndex = $this->koneksi->query("SHOW INDEX FROM guru WHERE Column_name = 'nip' AND Non_unique = 0");
            if ($colNipIndex && $colNipIndex->num_rows === 0) {
                // Menggunakan supresi error (@) untuk mengantisipasi data bawaan yang mungkin terlanjur duplikat
                @$this->koneksi->query("ALTER TABLE guru ADD UNIQUE INDEX uq_nip (nip)");
            }

            // 6. Migrasi Kolom-Kolom Baru untuk Dashboard & Fitur Baru
            $columnsResult = $this->koneksi->query("SHOW COLUMNS FROM guru");
            $existingColumns = [];
            if ($columnsResult) {
                while ($col = $columnsResult->fetch_assoc()) {
                    $existingColumns[] = strtolower($col['Field']);
                }
            }

            $newCols = [
                'nik' => "VARCHAR(20) DEFAULT NULL",
                'tempat_lahir' => "VARCHAR(50) DEFAULT NULL",
                'tanggal_lahir' => "DATE DEFAULT NULL",
                'jenis_kelamin' => "VARCHAR(20) DEFAULT NULL",
                'golongan_darah' => "VARCHAR(5) DEFAULT NULL",
                'agama' => "VARCHAR(20) DEFAULT NULL",
                'status_pernikahan' => "VARCHAR(30) DEFAULT NULL",
                'alamat' => "TEXT DEFAULT NULL",
                'email' => "VARCHAR(100) DEFAULT NULL",
                'status_kepegawaian' => "VARCHAR(50) DEFAULT NULL",
                'nuptk' => "VARCHAR(20) DEFAULT NULL",
                'sk_pengangkatan' => "VARCHAR(100) DEFAULT NULL",
                'mata_pelajaran_2' => "VARCHAR(50) DEFAULT NULL",
                'password' => "VARCHAR(255) DEFAULT NULL",
                'status_tugas' => "VARCHAR(50) DEFAULT 'Aktif'",
                'keterangan_status' => "VARCHAR(255) DEFAULT NULL",
                'is_deleted' => "TINYINT(1) DEFAULT 0",
                'deleted_at' => "TIMESTAMP NULL DEFAULT NULL",
                'pendidikan_univ' => "VARCHAR(100) DEFAULT NULL",
                'pendidikan_jurusan' => "VARCHAR(100) DEFAULT NULL",
                'pendidikan_tahun' => "VARCHAR(10) DEFAULT NULL",
                'pendidikan_ipk' => "VARCHAR(10) DEFAULT NULL",
                'sertifikasi_ppg' => "VARCHAR(50) DEFAULT NULL",
                'pelatihan_diklat' => "TEXT DEFAULT NULL",
                'cuti_mulai' => "DATE DEFAULT NULL",
                'cuti_selesai' => "DATE DEFAULT NULL",
                'kontak_darurat' => "VARCHAR(100) DEFAULT NULL"
            ];

            foreach ($newCols as $colName => $colType) {
                if (!in_array(strtolower($colName), $existingColumns)) {
                    $this->koneksi->query("ALTER TABLE guru ADD $colName $colType");
                }
            }

            // 7. Reset password semua guru ke nama awalnya (jika belum di-reset)
            // flagFile ini memastikan migrasi berjalan otomatis satu kali
            $flagFile = __DIR__ . '/.password_reset_flag';
            $flagFileAlt = __DIR__ . '/password_reset_flag';
            if (!file_exists($flagFile) && !file_exists($flagFileAlt)) {
                $query = $this->koneksi->query("SELECT id, nama FROM guru");
                if ($query) {
                    while ($row = $query->fetch_assoc()) {
                        $firstName = $this->getFirstName($row['nama']);
                        $hash = password_hash(strtolower($firstName), PASSWORD_BCRYPT);
                        
                        $stmt = $this->koneksi->prepare("UPDATE guru SET password = ? WHERE id = ?");
                        if ($stmt) {
                            $stmt->bind_param("si", $hash, $row['id']);
                            $stmt->execute();
                            $stmt->close();
                        }
                    }
                }
                file_put_contents($flagFile, time());
            }

            // 8. Cek & Buat tabel mapel jika belum ada
            $tableMapelCheck = $this->koneksi->query("SHOW TABLES LIKE 'mapel'");
            if ($tableMapelCheck && $tableMapelCheck->num_rows === 0) {
                $this->koneksi->query("CREATE TABLE `mapel` (
                  `id` int(11) NOT NULL AUTO_INCREMENT,
                  `nama_mapel` varchar(100) NOT NULL UNIQUE,
                  PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

                // Isi data awal (default subjects)
                $defaultMapel = [
                    "Matematika", "Fisika", "Biologi", "Kimia", "IPA", "IPS", 
                    "Bahasa Indonesia", "Bahasa Inggris", "Informatika", 
                    "Olahraga", "Seni Budaya", "Ekonomi", "Sejarah", 
                    "Geografi", "Sosiologi", "PKn", "Agama Islam", 
                    "Agama Kristen", "Agama Katolik", "Agama Hindu", 
                    "Agama Buddha", "Agama Khonghucu", "Bimbingan Konseling", 
                    "Pramuka", "Prakarya"
                ];
                
                // Tambahkan juga mapel unik yang saat ini ada di tabel guru agar tidak hilang
                $existingMapelQuery = $this->koneksi->query("
                    SELECT DISTINCT mata_pelajaran AS mp FROM guru WHERE mata_pelajaran != '' AND is_deleted = 0
                    UNION
                    SELECT DISTINCT mata_pelajaran_2 AS mp FROM guru WHERE mata_pelajaran_2 IS NOT NULL AND mata_pelajaran_2 != '' AND is_deleted = 0
                ");
                if ($existingMapelQuery) {
                    while ($row = $existingMapelQuery->fetch_assoc()) {
                        $mpName = trim($row['mp']);
                        $found = false;
                        foreach ($defaultMapel as $dm) {
                            if (strcasecmp($dm, $mpName) === 0) {
                                $found = true;
                                break;
                            }
                        }
                        if (!$found && !empty($mpName)) {
                            $defaultMapel[] = ucwords(strtolower($mpName));
                        }
                    }
                }

                foreach ($defaultMapel as $mp) {
                    $stmt = $this->koneksi->prepare("INSERT IGNORE INTO mapel (nama_mapel) VALUES (?)");
                    if ($stmt) {
                        $stmt->bind_param("s", $mp);
                        $stmt->execute();
                        $stmt->close();
                    }
                }
            }
        }
    }

    public function getFirstName($nama) {
        $nama = preg_replace('/\s+/', ' ', trim($nama));
        $words = explode(' ', $nama);
        $common_titles = ['drs.', 'dr.', 'ir.', 'prof.', 'h.', 'hj.', 'pdt.', 'drs', 'dr', 'ir', 'prof', 'h', 'hj'];
        
        foreach ($words as $word) {
            $word_clean = trim($word);
            $word_lower = strtolower($word_clean);
            
            if ($word_clean === '' || in_array($word_lower, $common_titles)) {
                continue;
            }
            if (substr($word_clean, -1) === '.') {
                continue;
            }
            
            return rtrim($word_clean, ',');
        }
        return explode(' ', $nama)[0];
    }
}
?>