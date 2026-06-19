<?php
require_once 'Database.php';

class User extends Database {
    public function login($username, $password) {
        $stmt = $this->koneksi->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $hasil = $stmt->get_result();

        if ($hasil->num_rows > 0) {
            $user_data = $hasil->fetch_assoc();
            
            // 1. Coba verifikasi dengan hash BCrypt
            if (password_verify($password, $user_data['password'])) {
                return true;
            }
            
            // 2. Fallback: Coba verifikasi dengan teks biasa (migrasi password lama)
            if ($password === $user_data['password']) {
                // Generate hash baru
                $new_hash = password_hash($password, PASSWORD_BCRYPT);
                
                // Update database ke hash baru secara otomatis
                $update_stmt = $this->koneksi->prepare("UPDATE users SET password = ? WHERE id = ?");
                $update_stmt->bind_param("si", $new_hash, $user_data['id']);
                $update_stmt->execute();
                $update_stmt->close();
                
                return true;
            }
        }
        
        return false;
    }

    public function loginMultiRole($username, $password) {
        // 1. Cek di tabel users (untuk admin)
        $stmt = $this->koneksi->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $hasil = $stmt->get_result();

        if ($hasil->num_rows > 0) {
            $user_data = $hasil->fetch_assoc();
            
            // Verifikasi password BCrypt
            if (password_verify($password, $user_data['password'])) {
                $stmt->close();
                return ['role' => 'admin', 'username' => $user_data['username']];
            }
            // Fallback teks biasa
            if ($password === $user_data['password']) {
                $new_hash = password_hash($password, PASSWORD_BCRYPT);
                $update_stmt = $this->koneksi->prepare("UPDATE users SET password = ? WHERE id = ?");
                $update_stmt->bind_param("si", $new_hash, $user_data['id']);
                $update_stmt->execute();
                $update_stmt->close();
                $stmt->close();
                return ['role' => 'admin', 'username' => $user_data['username']];
            }
        }
        $stmt->close();

        // 2. Cek di tabel guru (untuk guru), pastikan tidak didelete secara logis
        $stmt = $this->koneksi->prepare("SELECT * FROM guru WHERE nip = ? AND is_deleted = 0");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $hasil = $stmt->get_result();

        if ($hasil->num_rows > 0) {
            $guru_data = $hasil->fetch_assoc();

            // Jika password kosong, default-nya adalah nama awalnya (lowercase)
            if (empty($guru_data['password'])) {
                $firstName = strtolower($this->getFirstName($guru_data['nama']));
                if (strtolower($password) === $firstName) {
                    // Auto-hash dan simpan password default ke database agar aman
                    $new_hash = password_hash(strtolower($firstName), PASSWORD_BCRYPT);
                    $update_stmt = $this->koneksi->prepare("UPDATE guru SET password = ? WHERE id = ?");
                    if ($update_stmt) {
                        $update_stmt->bind_param("si", $new_hash, $guru_data['id']);
                        $update_stmt->execute();
                        $update_stmt->close();
                    }

                    $stmt->close();
                    return [
                        'role' => 'guru',
                        'id' => $guru_data['id'],
                        'nama' => $guru_data['nama'],
                        'nip' => $guru_data['nip']
                    ];
                }
            } else {
                // Verifikasi password
                if (password_verify($password, $guru_data['password'])) {
                    $stmt->close();
                    return [
                        'role' => 'guru',
                        'id' => $guru_data['id'],
                        'nama' => $guru_data['nama'],
                        'nip' => $guru_data['nip']
                    ];
                }
                // Fallback jika belum ter-hash
                if ($password === $guru_data['password']) {
                    $new_hash = password_hash($password, PASSWORD_BCRYPT);
                    $update_stmt = $this->koneksi->prepare("UPDATE guru SET password = ? WHERE id = ?");
                    $update_stmt->bind_param("si", $new_hash, $guru_data['id']);
                    $update_stmt->execute();
                    $update_stmt->close();
                    $stmt->close();
                    return [
                        'role' => 'guru',
                        'id' => $guru_data['id'],
                        'nama' => $guru_data['nama'],
                        'nip' => $guru_data['nip']
                    ];
                }
            }
        }
        $stmt->close();

        return false;
    }
}
?>