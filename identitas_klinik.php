<?php
require 'config.php';
require 'auth.php';

$error = '';

// Simpan / Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_klinik = trim($_POST['nama_klinik']);
    $alamat      = trim($_POST['alamat']);
    $telp        = trim($_POST['telp']);
    $mode        = $_POST['mode'];

    try {
        if ($mode === 'edit') {
            $id_klinik = trim($_POST['id_klinik']);
            $stmt = $conn->prepare("UPDATE identitas_klinik SET nama_klinik=?, alamat=?, telp=? WHERE id_klinik=?");
            $stmt->bind_param("ssss", $nama_klinik, $alamat, $telp, $id_klinik);
        } else {
            $id_klinik = generateKodeMaster($conn, 'identitas_klinik', 'id_klinik', 'Ps-');
            $stmt = $conn->prepare("INSERT INTO identitas_klinik (id_klinik, nama_klinik, alamat, telp) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $id_klinik, $nama_klinik, $alamat, $telp);
        }
        $stmt->execute();
        header("Location: identitas_klinik.php");
        exit;
    } catch (mysqli_sql_exception $e) {
        $error = "Gagal menyimpan data: " . $e->getMessage();
    }
}

// Hapus
if (isset($_GET['hapus'])) {
    try {
        $stmt = $conn->prepare("DELETE FROM identitas_klinik WHERE id_klinik = ?");
        $stmt->bind_param("s", $_GET['hapus']);
        $stmt->execute();
        header("Location: identitas_klinik.php");
        exit;
    } catch (mysqli_sql_exception $e) {
        $error = "identitas_klinik tidak dapat dihapus karena sudah memiliki riwayat kwitansi.";
    }
}

// Ambil data untuk mode Edit
$editData = null;
if (isset($_GET['edit'])) {
    $stmt = $conn->prepare("SELECT * FROM identitas_klinik WHERE id_klinik = ?");
    $stmt->bind_param("s", $_GET['edit']);
    $stmt->execute();
    $editData = $stmt->get_result()->fetch_assoc();
}

// Pencarian Nama Klinik
$cari = isset($_GET['cari']) ? trim($_GET['cari']) : '';
if ($cari !== '') {
    $stmtList = $conn->prepare("SELECT * FROM identitas_klinik WHERE nama_klinik LIKE ? ORDER BY id_klinik ASC");
    $like = "%$cari%";
    $stmtList->bind_param("s", $like);
    $stmtList->execute();
    $identitas_klinikList = $stmtList->get_result();
} else {
    $identitas_klinikList = $conn->query("SELECT * FROM identitas_klinik ORDER BY id_klinik ASC");
}

$nextNoidentitas_klinik = generateKodeMaster($conn, 'identitas_klinik', 'id_klinik', 'Ps-');
require 'header.php';
?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<!-- Form di Atas -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-bold">
        <?= $editData ? 'Edit Data Klinik' : 'Tambah Data Klinik' ?>
    </div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="mode" value="<?= $editData ? 'edit' : 'tambah' ?>">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">ID Klinik (Otomatis)</label>
                    <input type="text" name="id_klinik" class="form-control bg-light fw-bold" readonly
                           value="<?= htmlspecialchars($editData['id_klinik'] ?? $nextNoidentitas_klinik) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Nama Klinik</label>
                    <input type="text" name="nama_klinik" class="form-control" required
                           value="<?= htmlspecialchars($editData['nama_klinik'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">No. Telepon</label>
                    <input type="text" name="telp" class="form-control" required
                           value="<?= htmlspecialchars($editData['telp'] ?? '') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Alamat</label>
                    <textarea name="alamat" class="form-control" rows="2" required><?= htmlspecialchars($editData['alamat'] ?? '') ?></textarea>
                </div>
            </div>
            <div class="mt-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary">Simpan</button>
                <?php if ($editData): ?>
                    <a href="identitas_klinik.php" class="btn btn-secondary">Batal</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Tabel di Bawah -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
        <span class="fw-bold">Daftar Klinik</span>
        <form method="GET" class="d-flex gap-2">
            <input type="text" name="cari" class="form-control form-control-sm" placeholder="Cari Nama Klinik..."
                   value="<?= htmlspecialchars($cari) ?>">
            <button type="submit" class="btn btn-sm btn-outline-primary">Cari</button>
            <?php if ($cari !== ''): ?>
                <a href="identitas_klinik.php" class="btn btn-sm btn-outline-secondary">Reset</a>
            <?php endif; ?>
        </form>
    </div>
    <div class="card-body table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>ID Klinik</th>
                    <th>Nama Klinik</th>
                    <th>Alamat</th>
                    <th>Telp</th>
                    <th class="text-center" style="width: 150px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($identitas_klinikList->num_rows > 0): ?>
                    <?php while ($row = $identitas_klinikList->fetch_assoc()): ?>
                        <tr>
                            <td class="fw-bold"><?= htmlspecialchars($row['id_klinik']) ?></td>
                            <td><?= htmlspecialchars($row['nama_klinik']) ?></td>
                            <td><?= htmlspecialchars($row['alamat']) ?></td>
                            <td><?= htmlspecialchars($row['telp']) ?></td>
                            <td class="text-center">
                                <a href="identitas_klinik.php?edit=<?= urlencode($row['id_klinik']) ?>" class="btn btn-sm btn-warning">Edit</a>
                                <a href="identitas_klinik.php?hapus=<?= urlencode($row['id_klinik']) ?>" class="btn btn-sm btn-danger"
                                   onclick="return confirm('Hapus identitas_klinik ini?')">Hapus</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted py-3">
                            <?= $cari !== '' ? 'identitas_klinik dengan nama ' . htmlspecialchars($cari) . ' tidak ditemukan.' : 'Belum ada Data Klinik.' ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require 'footer.php'; ?>