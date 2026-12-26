<?php
require 'config.php';
require 'auth.php';

$error = '';

// Simpan / Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_obat = trim($_POST['nama_obat']);
    $harga      = trim($_POST['harga']);
    $stok        = trim($_POST['stok']);
    $mode        = $_POST['mode'];

    try {
        if ($mode === 'edit') {
            $kode_obat = trim($_POST['kode_obat']);
            $stmt = $conn->prepare("UPDATE obat SET nama_obat=?, harga=?, stok=? WHERE kode_obat=?");
            $stmt->bind_param("ssss", $nama_obat, $harga, $stok, $kode_obat);
        } else {
            $kode_obat = generateKodeMaster($conn, 'obat', 'kode_obat', 'Obt-');
            $stmt = $conn->prepare("INSERT INTO obat (kode_obat, nama_obat, harga, stok) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $kode_obat, $nama_obat, $harga, $stok);
        }
        $stmt->execute();
        header("Location: obat.php");
        exit;
    } catch (mysqli_sql_exception $e) {
        $error = "Gagal menyimpan data: " . $e->getMessage();
    }
}

// Hapus
if (isset($_GET['hapus'])) {
    try {
        $stmt = $conn->prepare("DELETE FROM obat WHERE kode_obat = ?");
        $stmt->bind_param("s", $_GET['hapus']);
        $stmt->execute();
        header("Location: obat.php");
        exit;
    } catch (mysqli_sql_exception $e) {
        $error = "obat tidak dapat dihapus karena sudah memiliki riwayat kwitansi.";
    }
}

// Ambil data untuk mode Edit
$editData = null;
if (isset($_GET['edit'])) {
    $stmt = $conn->prepare("SELECT * FROM obat WHERE kode_obat = ?");
    $stmt->bind_param("s", $_GET['edit']);
    $stmt->execute();
    $editData = $stmt->get_result()->fetch_assoc();
}

// Pencarian Nama obat
$cari = isset($_GET['cari']) ? trim($_GET['cari']) : '';
if ($cari !== '') {
    $stmtList = $conn->prepare("SELECT * FROM obat WHERE nama_obat LIKE ? ORDER BY kode_obat ASC");
    $like = "%$cari%";
    $stmtList->bind_param("s", $like);
    $stmtList->execute();
    $obatList = $stmtList->get_result();
} else {
    $obatList = $conn->query("SELECT * FROM obat ORDER BY kode_obat ASC");
}

$nextNoobat = generateKodeMaster($conn, 'obat', 'kode_obat', 'Obt-');
require 'header.php';
?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<!-- Form di Atas -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-bold">
        <?= $editData ? 'Edit Data obat' : 'Tambah Data obat' ?>
    </div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="mode" value="<?= $editData ? 'edit' : 'tambah' ?>">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Kode obat (Otomatis)</label>
                    <input type="text" name="kode_obat" class="form-control bg-light fw-bold" readonly
                           value="<?= htmlspecialchars($editData['kode_obat'] ?? $nextNoobat) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Nama obat</label>
                    <input type="text" name="nama_obat" class="form-control" required
                           value="<?= htmlspecialchars($editData['nama_obat'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Stok</label>
                    <input type="text" name="stok" class="form-control" required
                           value="<?= htmlspecialchars($editData['stok'] ?? '') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">harga</label>
                    <textarea name="harga" class="form-control" rows="2" required><?= htmlspecialchars($editData['harga'] ?? '') ?></textarea>
                </div>
            </div>
            <div class="mt-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary">Simpan</button>
                <?php if ($editData): ?>
                    <a href="obat.php" class="btn btn-secondary">Batal</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Tabel di Bawah -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
        <span class="fw-bold">Daftar obat</span>
        <form method="GET" class="d-flex gap-2">
            <input type="text" name="cari" class="form-control form-control-sm" placeholder="Cari nama obat..."
                   value="<?= htmlspecialchars($cari) ?>">
            <button type="submit" class="btn btn-sm btn-outline-primary">Cari</button>
            <?php if ($cari !== ''): ?>
                <a href="obat.php" class="btn btn-sm btn-outline-secondary">Reset</a>
            <?php endif; ?>
        </form>
    </div>
    <div class="card-body table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Kode obat</th>
                    <th>Nama obat</th>
                    <th>harga</th>
                    <th>stok</th>
                    <th class="text-center" style="width: 150px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($obatList->num_rows > 0): ?>
                    <?php while ($row = $obatList->fetch_assoc()): ?>
                        <tr>
                            <td class="fw-bold"><?= htmlspecialchars($row['kode_obat']) ?></td>
                            <td><?= htmlspecialchars($row['nama_obat']) ?></td>
                            <td><?= htmlspecialchars($row['harga']) ?></td>
                            <td><?= htmlspecialchars($row['stok']) ?></td>
                            <td class="text-center">
                                <a href="obat.php?edit=<?= urlencode($row['kode_obat']) ?>" class="btn btn-sm btn-warning">Edit</a>
                                <a href="obat.php?hapus=<?= urlencode($row['kode_obat']) ?>" class="btn btn-sm btn-danger"
                                   onclick="return confirm('Hapus obat ini?')">Hapus</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted py-3">
                            <?= $cari !== '' ? 'obat dengan nama ' . htmlspecialchars($cari) . ' tidak ditemukan.' : 'Belum ada data obat.' ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require 'footer.php'; ?>