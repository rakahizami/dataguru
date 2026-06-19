<?php
session_start();
require_once 'Guru.php';
if (!isset($_SESSION['admin'])) { header("Location: Login.php"); exit; }

// Proses hapus (Soft Delete)
if (isset($_GET['aksi']) && $_GET['aksi'] === 'hapus' && isset($_GET['id'])) {
    $objGuru = new Guru();
    $objGuru->hapus($_GET['id']);
    header("Location: guru_tampil.php?pesan=hapus_sukses&undo_id=" . $_GET['id']);
    exit;
}

// Proses pulihkan (Undo)
if (isset($_GET['aksi']) && $_GET['aksi'] === 'undo' && isset($_GET['id'])) {
    $objGuru = new Guru();
    $objGuru->pulihkan($_GET['id']);
    header("Location: guru_tampil.php?pesan=undo_sukses");
    exit;
}

$objGuru    = new Guru();
$daftarGuru = $objGuru->tampilkanSemua();
$pesan      = $_GET['pesan'] ?? '';

function labelAktivitas($guru) {
    if (empty($guru['created_at']) || empty($guru['updated_at'])) return null;
    
    $time_created = strtotime($guru['created_at']);
    $time_updated = strtotime($guru['updated_at']);
    
    $selisih_created = time() - $time_created;
    $selisih_updated = time() - $time_updated;
    
    // Jika baru ditambahkan (dibuat kurang dari 24 jam yang lalu)
    if ($selisih_created <= 86400) {
        if (abs($time_updated - $time_created) <= 5) {
            return 'baru';
        }
    }
    
    // Jika baru diedit (diupdate kurang dari 10 menit yang lalu)
    if ($selisih_updated <= 600) {
        if (abs($time_updated - $time_created) > 5) {
            return 'edit';
        }
    }
    
    return null;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Guru — E-GURU</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .search-container {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
        }
        .search-input {
            flex: 1;
            padding: 11px 16px;
            border: 1.5px solid var(--border);
            border-radius: var(--radius-md);
            font-size: 13.5px;
            outline: none;
            background: var(--bg-card);
            transition: all 0.2s;
        }
        .search-input:focus {
            border-color: var(--secondary);
            box-shadow: 0 0 0 3px rgba(42,82,152,0.1);
        }
        .badge-status-tugas {
            display: inline-block;
            padding: 2px 8px;
            border-radius: var(--radius-pill);
            font-size: 11px;
            font-weight: 700;
        }
        .status-aktif { background-color: #d4efdf; color: #1a6b3a; border: 1px solid #52be80; }
        .status-cuti { background-color: #fdebd0; color: #b7950b; border: 1px solid #f39c12; }
        .status-sakit { background-color: #fadbd8; color: #78281f; border: 1px solid #e74c3c; }
        .status-izin { background-color: #ebf5fb; color: #1b4f72; border: 1px solid #3498db; }
    </style>
</head>
<body class="layout-app">

    <div class="sidebar">
        <h2>E-GURU</h2>
        <a href="index.php">🏠 Dashboard</a>
        <a href="guru_tampil.php" class="active">👨‍🏫 Data Guru</a>
        <a href="data_mapel.php">📚 Data Mapel</a>
        <a href="Logout.php" style="color:#ff8a80; margin-top:auto; padding-bottom: 24px;">🚪 Keluar</a>
    </div>

    <div class="main-content">

        <div class="page-header">
            <h2>Daftar Guru</h2>
            <a href="guru_tambah.php" class="btn-tambah">+ Tambah Guru</a>
        </div>

        <!-- Alert Notification -->
        <?php if ($pesan === 'tambah_sukses'): ?>
            <div class="alert alert-success">✅ Data guru berhasil ditambahkan!</div>
        <?php elseif ($pesan === 'edit_sukses'): ?>
            <div class="alert alert-success">✏️ Data guru berhasil diperbarui!</div>
        <?php elseif ($pesan === 'undo_sukses'): ?>
            <div class="alert alert-success">↩️ Data guru berhasil dipulihkan kembali!</div>
        <?php elseif ($pesan === 'hapus_sukses'): ?>
            <div class="alert alert-danger" style="display:flex; justify-content:space-between; align-items:center; width:100%;">
                <span>🗑️ Data guru berhasil dihapus.</span>
                <?php if (isset($_GET['undo_id'])): ?>
                    <a href="guru_tampil.php?aksi=undo&id=<?php echo $_GET['undo_id']; ?>" class="btn-sm" style="background-color: var(--secondary); color:white; padding: 4px 12px; border-radius: var(--radius-sm); text-decoration:none; font-weight:700; display:inline-flex; align-items:center; gap:4px; transition: all 0.2s;">↩️ Batal / Undo</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Kotak Pencarian Live Search -->
        <div class="search-container">
            <input type="text" id="liveSearchInput" class="search-input" placeholder="🔍 Cari guru berdasarkan nama, NIP, atau mata pelajaran...">
        </div>

        <div class="card">
            <table>
                <thead>
                    <tr>
                        <th style="width:46px;">Foto</th>
                        <th style="width:38px;">No</th>
                        <th>NIP</th>
                        <th>Nama Lengkap</th>
                        <th>Mata Pelajaran</th>
                        <th>Status Tugas</th>
                        <th>Diperbarui</th>
                        <th style="min-width:170px;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="guruTableBody">
                <?php
                $no = 1;
                if (!empty($daftarGuru)):
                    foreach ($daftarGuru as $g):
                        $label     = labelAktivitas($g);
                        $foto_path = !empty($g['foto']) ? 'uploads/foto_guru/' . $g['foto'] : null;
                        $ada_foto  = $foto_path && file_exists($foto_path);

                        $row_class = '';
                        if ($label === 'edit') $row_class = 'row-baru-edit';
                        if ($label === 'baru') $row_class = 'row-baru-tambah';

                        // Format Mapel
                        $mapel = htmlspecialchars($g['mata_pelajaran']);
                        if (!empty($g['mata_pelajaran_2'])) {
                            $mapel .= " &amp; " . htmlspecialchars($g['mata_pelajaran_2']);
                        }

                        // Format Badge Status
                        $statusClass = 'status-aktif';
                        $statusTugas = !empty($g['status_tugas']) ? $g['status_tugas'] : 'Aktif';
                        if ($statusTugas === 'Cuti') $statusClass = 'status-cuti';
                        elseif ($statusTugas === 'Sakit') $statusClass = 'status-sakit';
                        elseif ($statusTugas === 'Izin') $statusClass = 'status-izin';
                ?>
                    <tr class="<?php echo $row_class; ?>">

                        <td>
                            <?php if ($ada_foto): ?>
                                <img src="<?php echo $foto_path; ?>" class="tabel-foto" alt="foto">
                            <?php else: ?>
                                <div class="tabel-inisial">
                                    <?php echo strtoupper(substr($g['nama'], 0, 1)); ?>
                                </div>
                            <?php endif; ?>
                        </td>

                        <td style="color:var(--text-muted); font-size:13px;"><?php echo $no++; ?></td>

                        <td style="font-family:monospace; font-size:13px; color:#555;">
                            <?php echo htmlspecialchars($g['nip']); ?>
                        </td>

                        <td>
                            <span style="font-weight:600;">
                                <?php echo htmlspecialchars($g['nama']); ?>
                            </span>
                            <?php if ($label === 'edit'): ?>
                                <span class="badge badge-edit">✏️ Baru Diedit</span>
                            <?php elseif ($label === 'baru'): ?>
                                <span class="badge badge-baru">🆕 Baru</span>
                            <?php endif; ?>
                        </td>

                        <td><?php echo $mapel; ?></td>

                        <td>
                            <span class="badge-status-tugas <?php echo $statusClass; ?>">
                                <?php echo htmlspecialchars($statusTugas); ?>
                            </span>
                            <?php if ($statusTugas === 'Cuti' || $statusTugas === 'Izin'): ?>
                                <small style="display:block; font-size:11px; color:var(--text-muted); margin-top:2px;">
                                    <?php echo ($g['cuti_mulai'] ? date('d/m/y', strtotime($g['cuti_mulai'])) : '-') . ' s/d ' . ($g['cuti_selesai'] ? date('d/m/y', strtotime($g['cuti_selesai'])) : '-'); ?>
                                </small>
                            <?php elseif ($statusTugas === 'Sakit'): ?>
                                <small style="display:block; font-size:11px; color:#c0392b; margin-top:2px;">
                                    Pulih: Belum Ditentukan
                                </small>
                            <?php endif; ?>
                        </td>

                        <td class="col-updated">
                            <?php
                            if (!empty($g['updated_at'])) {
                                $selisih = time() - strtotime($g['updated_at']);
                                if      ($selisih < 60)    echo 'Baru saja';
                                elseif  ($selisih < 3600)  echo floor($selisih / 60) . ' mnt lalu';
                                elseif  ($selisih < 86400) echo floor($selisih / 3600) . ' jam lalu';
                                else                       echo date('d M Y', strtotime($g['updated_at']));
                            } else { echo '—'; }
                            ?>
                        </td>

                        <td>
                            <div class="action-group">
                                <a href="guru_detail.php?id=<?php echo $g['id']; ?>"
                                   class="btn-sm btn-detail">Detail</a>
                                <a href="guru_edit.php?id=<?php echo $g['id']; ?>"
                                   class="btn-sm btn-edit">Edit</a>
                                <a href="guru_tampil.php?aksi=hapus&id=<?php echo $g['id']; ?>"
                                   class="btn-sm btn-delete"
                                   onclick="return confirm('Yakin hapus <?php echo htmlspecialchars($g['nama'], ENT_QUOTES); ?>?')">
                                   Hapus
                                </a>
                            </div>
                        </td>

                    </tr>
                <?php endforeach; else: ?>
                    <tr>
                        <td colspan="8" style="text-align:center; padding:36px; color:var(--text-muted);">
                            Belum ada data guru.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="tabel-legend">
            <span class="badge badge-edit">✏️ Baru Diedit</span>
            <span>diedit &lt;10 menit</span>
            <span style="opacity:.4;">·</span>
            <span class="badge badge-baru">🆕 Baru</span>
            <span>ditambah &lt;24 jam</span>
        </div>

    </div>

    <!-- Script JavaScript untuk Live Search -->
    <script>
        const searchInput = document.getElementById('liveSearchInput');
        const tableBody = document.getElementById('guruTableBody');

        searchInput.addEventListener('input', function() {
            const query = this.value.toLowerCase().trim();
            const rows = tableBody.getElementsByTagName('tr');

            for (let i = 0; i < rows.length; i++) {
                const row = rows[i];
                // Jangan filter baris "Belum ada data" jika kosong
                if (row.cells.length < 8) continue;

                const nip = row.cells[2].textContent.toLowerCase();
                const nama = row.cells[3].textContent.toLowerCase();
                const mapel = row.cells[4].textContent.toLowerCase();

                if (nip.includes(query) || nama.includes(query) || mapel.includes(query)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            }
        });
    </script>
</body>
</html>
