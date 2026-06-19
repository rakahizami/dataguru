<?php
require_once 'Database.php';

class Mapel extends Database {

    public function __construct() {
        parent::__construct();
    }

    public function tampilkanSemua() {
        $query = "SELECT m.*, 
                  (SELECT GROUP_CONCAT(g.nama SEPARATOR ', ') 
                   FROM guru g 
                   WHERE (g.mata_pelajaran = m.nama_mapel OR g.mata_pelajaran_2 = m.nama_mapel) 
                     AND g.is_deleted = 0) as nama_guru,
                  (SELECT GROUP_CONCAT(CONCAT(g.id, ':', g.nama) SEPARATOR '||') 
                   FROM guru g 
                   WHERE (g.mata_pelajaran = m.nama_mapel OR g.mata_pelajaran_2 = m.nama_mapel) 
                     AND g.is_deleted = 0) as guru_list
                  FROM mapel m
                  ORDER BY m.nama_mapel ASC";
        $eksekusi = $this->koneksi->query($query);
        $hasil = [];
        if ($eksekusi) {
            while ($baris = $eksekusi->fetch_assoc()) {
                $hasil[] = $baris;
            }
        }
        return $hasil;
    }

    public function ambilSemuaNama() {
        $query = "SELECT nama_mapel FROM mapel ORDER BY nama_mapel ASC";
        $eksekusi = $this->koneksi->query($query);
        $hasil = [];
        if ($eksekusi) {
            while ($baris = $eksekusi->fetch_assoc()) {
                $hasil[] = $baris['nama_mapel'];
            }
        }
        return $hasil;
    }

    public function ambilDetail($id) {
        $stmt = $this->koneksi->prepare("SELECT * FROM mapel WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $hasil = $stmt->get_result();
            $data = $hasil->fetch_assoc();
            $stmt->close();
            return $data;
        }
        return null;
    }

    public function cekMapelAda($nama_mapel, $id_dikecualikan = null) {
        if ($id_dikecualikan !== null) {
            $stmt = $this->koneksi->prepare("SELECT COUNT(*) as total FROM mapel WHERE nama_mapel = ? AND id != ?");
            $stmt->bind_param("si", $nama_mapel, $id_dikecualikan);
        } else {
            $stmt = $this->koneksi->prepare("SELECT COUNT(*) as total FROM mapel WHERE nama_mapel = ?");
            $stmt->bind_param("s", $nama_mapel);
        }
        if ($stmt) {
            $stmt->execute();
            $hasil = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            return $hasil['total'] > 0;
        }
        return false;
    }

    public function tambah($nama_mapel) {
        $nama_mapel = trim($nama_mapel);
        $stmt = $this->koneksi->prepare("INSERT INTO mapel (nama_mapel) VALUES (?)");
        if ($stmt) {
            $stmt->bind_param("s", $nama_mapel);
            $berhasil = $stmt->execute();
            $stmt->close();
            return $berhasil;
        }
        return false;
    }

    public function edit($id, $nama_mapel) {
        $nama_mapel = trim($nama_mapel);
        
        $mapelLama = $this->ambilDetail($id);
        if (!$mapelLama) return false;
        
        $namaLama = $mapelLama['nama_mapel'];
        
        $this->koneksi->begin_transaction();
        
        try {
            $stmt = $this->koneksi->prepare("UPDATE mapel SET nama_mapel = ? WHERE id = ?");
            $stmt->bind_param("si", $nama_mapel, $id);
            $stmt->execute();
            $stmt->close();
            
            $stmtGuru1 = $this->koneksi->prepare("UPDATE guru SET mata_pelajaran = ? WHERE mata_pelajaran = ?");
            $stmtGuru1->bind_param("ss", $nama_mapel, $namaLama);
            $stmtGuru1->execute();
            $stmtGuru1->close();
            
            $stmtGuru2 = $this->koneksi->prepare("UPDATE guru SET mata_pelajaran_2 = ? WHERE mata_pelajaran_2 = ?");
            $stmtGuru2->bind_param("ss", $nama_mapel, $namaLama);
            $stmtGuru2->execute();
            $stmtGuru2->close();
            
            $this->koneksi->commit();
            return true;
        } catch (Exception $e) {
            $this->koneksi->rollback();
            return false;
        }
    }

    public function hapus($id) {
        $mapelLama = $this->ambilDetail($id);
        if (!$mapelLama) return false;
        
        $namaLama = $mapelLama['nama_mapel'];
        
        $this->koneksi->begin_transaction();
        
        try {
            $stmt = $this->koneksi->prepare("DELETE FROM mapel WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();
            
            $stmtGuru1 = $this->koneksi->prepare("UPDATE guru SET mata_pelajaran = '' WHERE mata_pelajaran = ?");
            $stmtGuru1->bind_param("s", $namaLama);
            $stmtGuru1->execute();
            $stmtGuru1->close();
            
            $stmtGuru2 = $this->koneksi->prepare("UPDATE guru SET mata_pelajaran_2 = NULL WHERE mata_pelajaran_2 = ?");
            $stmtGuru2->bind_param("s", $namaLama);
            $stmtGuru2->execute();
            $stmtGuru2->close();
            
            $this->koneksi->commit();
            return true;
        } catch (Exception $e) {
            $this->koneksi->rollback();
            return false;
        }
    }
}
?>
