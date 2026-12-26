<?php
require 'config.php';
require 'auth.php';

$error = '';

// Simpan / Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_dokter = trim($_POST['nama_dokter']);
    $spesialis      = trim($_POST['spesialis']);
    $tarif        = trim($_POST['tarif']);
    $mode        = $_POST['mode'];

    try {
        if ($mode === 'edit') {
            $kode_dokter = trim($_POST['kode_dokter']);
            $stmt = $conn->prepare("UPDATE dokter SET nama_dokter=?, spesialis=?, tarif=? WHERE kode_dokter=?");
            $stmt->bind_param("ssss", $nama_dokter, $spesialis, $tarif, $kode_dokter);
        } else {
            $kode_dokter = generateKodeMaster($conn, 'dokter', 'kode_dokter', 'Dr-');
            $stmt = $conn->prepare("INSERT INTO dokter (kode_dokter, nama_dokter, spesialis, tarif) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $kode_dokter, $nama_dokter, $spesialis, $tarif);
        }
        $stmt->execute();
        header("Location: dokter.php");
        exit;
    } catch (mysqli_sql_exception $e) {
        $error = "Gagal menyimpan data: " . $e->getMessage();
    }
}

// Hapus
if (isset($_GET['hapus'])) {
    try {
        $stmt = $conn->prepare("DELETE FROM dokter WHERE kode_dokter = ?");
        $stmt->bind_param("s", $_GET['hapus']);
        $stmt->execute();
        header("Location: dokter.php");
        exit;
    } catch (mysqli_sql_exception $e) {
        $error = "dokter tidak dapat dihapus karena sudah memiliki riwayat kwitansi.";
    }
}

// Ambil data untuk mode Edit
$editData = null;
if (isset($_GET['edit'])) {
    $stmt = $conn->prepare("SELECT * FROM dokter WHERE kode_dokter = ?");
    $stmt->bind_param("s", $_GET['edit']);
    $stmt->execute();
    $editData = $stmt->get_result()->fetch_assoc();
}

// Pencarian Nama dokter
$cari = isset($_GET['cari']) ? trim($_GET['cari']) : '';
if ($cari !== '') {
    $stmtList = $conn->prepare("SELECT * FROM dokter WHERE nama_dokter LIKE ? ORDER BY kode_dokter ASC");
    $like = "%$cari%";
    $stmtList->bind_param("s", $like);
    $stmtList->execute();
    $dokterList = $stmtList->get_result();
} else {
    $dokterList = $conn->query("SELECT * FROM dokter ORDER BY kode_dokter ASC");
}

$nextNodokter = generateKodeMaster($conn, 'dokter', 'kode_dokter', 'Dr-');
require 'header.php';
?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<!-- Form di Atas -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-bold">
        <?= $editData ? 'Edit Data dokter' : 'Tambah Data dokter' ?>
    </div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="mode" value="<?= $editData ? 'edit' : 'tambah' ?>">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Kode Dokter (Otomatis)</label>
                    <input type="text" name="kode_dokter" class="form-control bg-light fw-bold" readonly
                           value="<?= htmlspecialchars($editData['kode_dokter'] ?? $nextNodokter) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Nama dokter</label>
                    <input type="text" name="nama_dokter" class="form-control" required
                           value="<?= htmlspecialchars($editData['nama_dokter'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Tarif</label>
                    <input type="text" name="tarif" class="form-control" required
                           value="<?= htmlspecialchars($editData['tarif'] ?? '') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">spesialis</label>
                    <textarea name="spesialis" class="form-control" rows="2" required><?= htmlspecialchars($editData['spesialis'] ?? '') ?></textarea>
                </div>
            </div>
            <div class="mt-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary">Simpan</button>
                <?php if ($editData): ?>
                    <a href="dokter.php" class="btn btn-secondary">Batal</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Tabel di Bawah -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
        <span class="fw-bold">Daftar dokter</span>
        <form method="GET" class="d-flex gap-2">
            <input type="text" name="cari" class="form-control form-control-sm" placeholder="Cari nama dokter..."
                   value="<?= htmlspecialchars($cari) ?>">
            <button type="submit" class="btn btn-sm btn-outline-primary">Cari</button>
            <?php if ($cari !== ''): ?>
                <a href="dokter.php" class="btn btn-sm btn-outline-secondary">Reset</a>
            <?php endif; ?>
        </form>
    </div>
    <div class="card-body table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Kode Dokter</th>
                    <th>Nama dokter</th>
                    <th>spesialis</th>
                    <th>tarif</th>
                    <th class="text-center" style="width: 150px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($dokterList->num_rows > 0): ?>
                    <?php while ($row = $dokterList->fetch_assoc()): ?>
                        <tr>
                            <td class="fw-bold"><?= htmlspecialchars($row['kode_dokter']) ?></td>
                            <td><?= htmlspecialchars($row['nama_dokter']) ?></td>
                            <td><?= htmlspecialchars($row['spesialis']) ?></td>
                            <td><?= htmlspecialchars($row['tarif']) ?></td>
                            <td class="text-center">
                                <a href="dokter.php?edit=<?= urlencode($row['kode_dokter']) ?>" class="btn btn-sm btn-warning">Edit</a>
                                <a href="dokter.php?hapus=<?= urlencode($row['kode_dokter']) ?>" class="btn btn-sm btn-danger"
                                   onclick="return confirm('Hapus dokter ini?')">Hapus</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted py-3">
                            <?= $cari !== '' ? 'dokter dengan nama ' . htmlspecialchars($cari) . ' tidak ditemukan.' : 'Belum ada data dokter.' ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require 'footer.php'; ?>