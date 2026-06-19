<?php
session_start();
require_once 'Mapel.php';

// Proteksi halaman, hanya admin yang boleh masuk
if (!isset($_SESSION['admin'])) { 
    header("Location: Login.php"); 
    exit; 
}

$objMapel = new Mapel();
$error = "";
$sukses = "";
$editMode = false;
$editId = null;
$editNama = "";

// Ambil parameter edit_id jika ada
if (isset($_GET['edit_id'])) {
    $editId = (int)$_GET['edit_id'];
    $mapelEdit = $objMapel->ambilDetail($editId);
    if ($mapelEdit) {
        $editMode = true;
        $editNama = $mapelEdit['nama_mapel'];
    }
}

// Proses hapus mapel
if (isset($_GET['aksi']) && $_GET['aksi'] === 'hapus' && isset($_GET['id'])) {
    $idHapus = (int)$_GET['id'];
    if ($objMapel->hapus($idHapus)) {
        header("Location: data_mapel.php?pesan=hapus_sukses");
        exit;
    } else {
        $error = "Gagal menghapus mata pelajaran.";
    }
}

// Proses form submit (Tambah / Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_mapel = trim($_POST['nama_mapel']);
    $action = $_POST['action'] ?? '';

    if (empty($nama_mapel)) {
        $error = "Nama mata pelajaran tidak boleh kosong!";
    } else {
        if ($action === 'tambah') {
            if ($objMapel->cekMapelAda($nama_mapel)) {
                $error = "Mata pelajaran sudah terdaftar!";
            } else {
                if ($objMapel->tambah($nama_mapel)) {
                    header("Location: data_mapel.php?pesan=tambah_sukses");
                    exit;
                } else {
                    $error = "Gagal menambahkan mata pelajaran baru.";
                }
            }
        } elseif ($action === 'edit' && $editId !== null) {
            if ($objMapel->cekMapelAda($nama_mapel, $editId)) {
                $error = "Mata pelajaran sudah terdaftar dengan nama tersebut!";
            } else {
                if ($objMapel->edit($editId, $nama_mapel)) {
                    header("Location: data_mapel.php?pesan=edit_sukses");
                    exit;
                } else {
                    $error = "Gagal mengubah mata pelajaran.";
                }
            }
        }
    }
}

$daftarMapel = $objMapel->tampilkanSemua();
$pesan = $_GET['pesan'] ?? '';

if ($pesan === 'tambah_sukses') {
    $sukses = "Mata pelajaran baru berhasil ditambahkan!";
} elseif ($pesan === 'edit_sukses') {
    $sukses = "Mata pelajaran berhasil diubah!";
} elseif ($pesan === 'hapus_sukses') {
    $sukses = "Mata pelajaran berhasil dihapus!";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Mapel — E-GURU</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .mapel-layout {
            display: grid;
            grid-template-columns: 340px 1fr;
            gap: 24px;
            align-items: start;
        }
        @media (max-width: 992px) {
            .mapel-layout {
                grid-template-columns: 1fr;
            }
        }
        .search-container {
            margin-bottom: 16px;
        }
        .btn-batal-edit {
            background-color: #dfe6e9;
            color: #4a5568;
            border-radius: var(--radius-md);
            padding: 10px 20px;
            text-decoration: none;
            font-size: 13.5px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            transition: background 0.2s;
        }
        .btn-batal-edit:hover {
            background-color: #b2bec3;
            color: white;
        }
        .badge-total-mapel {
            background-color: var(--secondary);
            color: white;
            font-size: 13px;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: var(--radius-pill);
        }
        .guru-badge-container {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        .guru-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background-color: #f1f5f9;
            color: #334155;
            border: 1px solid #e2e8f0;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 12.5px;
            font-weight: 600;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
            transition: all 0.2s ease;
        }
        .guru-badge:hover {
            background-color: #e2e8f0;
            border-color: #cbd5e1;
            transform: translateY(-1px);
        }
        .guru-badge-icon {
            font-size: 13px;
            opacity: 0.85;
        }
    </style>
</head>
<body class="layout-app">

    <div class="sidebar">
        <h2>E-GURU</h2>
        <a href="index.php">🏠 Dashboard</a>
        <a href="guru_tampil.php">👨‍🏫 Data Guru</a>
        <a href="data_mapel.php" class="active">📚 Data Mapel</a>
        <a href="Logout.php" style="color:#ff8a80; margin-top:auto; padding-bottom: 24px;">🚪 Keluar</a>
    </div>

    <div class="main-content">
        <div class="page-header">
            <h2>Kelola Data Mata Pelajaran (Mapel) <span class="badge-total-mapel"><?php echo count($daftarMapel); ?> Mapel</span></h2>
        </div>

        <?php if ($sukses): ?>
            <div class="alert alert-success">✅ <?php echo $sukses; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger">❌ <?php echo $error; ?></div>
        <?php endif; ?>

        <div class="mapel-layout">
            <!-- Form Card (Tambah / Edit) -->
            <div class="card form-card" style="margin:0; width:100%;">
                <div class="form-section-title" style="margin-top:0; font-size:14px; font-weight:700;">
                    <?php echo $editMode ? "✏️ Edit Mata Pelajaran" : "➕ Tambah Mata Pelajaran Baru"; ?>
                </div>

                <form method="POST" action="data_mapel.php<?php echo $editMode ? '?edit_id=' . $editId : ''; ?>">
                    <input type="hidden" name="action" value="<?php echo $editMode ? 'edit' : 'tambah'; ?>">
                    
                    <div class="form-group">
                        <label for="nama_mapel">Nama Mata Pelajaran <span class="required">*</span></label>
                        <input type="text" id="nama_mapel" name="nama_mapel" 
                               value="<?php echo htmlspecialchars($editNama); ?>" 
                               placeholder="Contoh: Matematika Peminatan" required autofocus>
                    </div>

                    <div class="form-actions" style="margin-top: 20px;">
                        <button type="submit" class="btn-simpan">
                            <?php echo $editMode ? "💾 Simpan Perubahan" : "💾 Tambahkan"; ?>
                        </button>
                        <?php if ($editMode): ?>
                            <a href="data_mapel.php" class="btn-batal-edit">Batal</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Tabel Data Mapel -->
            <div>
                <!-- Search Box -->
                <div class="search-container">
                    <input type="text" id="liveSearchInput" class="search-input" placeholder="🔍 Cari mata pelajaran atau guru pengampu...">
                </div>

                <div class="card" style="margin:0;">
                    <table>
                        <thead>
                            <tr>
                                <th style="width: 50px;">No</th>
                                <th>Nama Mata Pelajaran</th>
                                <th>Guru Pengampu</th>
                                <th style="width: 150px; text-align: center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="mapelTableBody">
                            <?php 
                            $no = 1;
                            if (!empty($daftarMapel)):
                                foreach ($daftarMapel as $m): 
                                    $guruListStr = $m['guru_list'] ?? '';
                                    $guruList = [];
                                    if (!empty($guruListStr)) {
                                        $items = explode('||', $guruListStr);
                                        foreach ($items as $item) {
                                            $parts = explode(':', $item, 2);
                                            if (count($parts) === 2) {
                                                $guruList[] = [
                                                    'id' => (int)$parts[0],
                                                    'nama' => $parts[1]
                                                ];
                                            }
                                        }
                                    }
                                    $namaGuruList = array_map(function($g) { return $g['nama']; }, $guruList);
                                    $namaGuru = htmlspecialchars(implode(', ', $namaGuruList));
                            ?>
                                <tr>
                                    <td style="color:var(--text-muted);"><?php echo $no++; ?></td>
                                    <td>
                                        <span style="font-weight: 600;"><?php echo htmlspecialchars($m['nama_mapel']); ?></span>
                                    </td>
                                    <td>
                                        <?php if (!empty($guruList)): ?>
                                            <div class="guru-badge-container">
                                                <?php foreach ($guruList as $g): ?>
                                                    <div class="guru-badge">
                                                        <span class="guru-badge-icon">🧑‍🏫</span>
                                                        <span><?php echo htmlspecialchars($g['nama']); ?></span>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php else: ?>
                                            <span style="color: var(--text-muted); font-style: italic; font-size:12.5px;">Belum ada pengampu</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align: center;">
                                        <div class="action-group" style="justify-content: center;">
                                            <a href="data_mapel.php?edit_id=<?php echo $m['id']; ?>" class="btn-sm btn-edit">Edit</a>
                                            <a href="data_mapel.php?aksi=hapus&id=<?php echo $m['id']; ?>" 
                                               class="btn-sm btn-delete" 
                                               data-guru="<?php echo $namaGuru; ?>"
                                               onclick="return konfirmasiHapus(this, '<?php echo htmlspecialchars($m['nama_mapel'], ENT_QUOTES); ?>')">
                                               Hapus
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php 
                                endforeach; 
                            else: 
                            ?>
                                <tr>
                                    <td colspan="4" style="text-align:center; padding:36px; color:var(--text-muted);">
                                        Belum ada data mata pelajaran.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        // JavaScript Live Search
        const searchInput = document.getElementById('liveSearchInput');
        const tableBody = document.getElementById('mapelTableBody');

        searchInput.addEventListener('input', function() {
            const query = this.value.toLowerCase().trim();
            const rows = tableBody.getElementsByTagName('tr');

            for (let i = 0; i < rows.length; i++) {
                const row = rows[i];
                if (row.cells.length < 4) continue; // Skip if it's the "empty" message row

                const namaMapel = row.cells[1].textContent.toLowerCase();
                const namaGuru = row.cells[2].textContent.toLowerCase();

                if (namaMapel.includes(query) || namaGuru.includes(query)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            }
        });

        // JavaScript Safe Deletion Confirmation
        function konfirmasiHapus(el, namaMapel) {
            const guru = el.getAttribute('data-guru');
            if (guru && guru.trim() !== '') {
                return confirm(`⚠️ PERINGATAN!\n\nMata pelajaran "${namaMapel}" saat ini sedang diajar oleh:\n${guru}.\n\nJika Anda menghapus mapel ini, status penugasan guru-guru tersebut untuk mapel ini akan dikosongkan secara otomatis.\n\nApakah Anda yakin ingin menghapus mapel "${namaMapel}"?`);
            }
            return confirm(`Apakah Anda yakin ingin menghapus mata pelajaran "${namaMapel}"?`);
        }
    </script>
</body>
</html>
