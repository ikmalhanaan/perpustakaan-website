<?php
require_once 'koneksi.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id > 0) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $status = $_POST['status'];
        // Hanya update status, denda tetap sesuai database
        $stmt = $conn->prepare("UPDATE peminjaman SET status=? WHERE id_peminjaman=?");
        $stmt->bind_param("si", $status, $id);
        $stmt->execute();
        header("Location: peminjaman.php");
        exit;
    }

    $result = $conn->query("SELECT * FROM peminjaman WHERE id_peminjaman=$id");
    $row = $result->fetch_assoc();
} else {
    // Jika tidak ada id, redirect ke halaman utama
    header("Location: peminjaman.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Status Peminjaman</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
<div class="container mt-5">
    <h3>Edit Status Peminjaman</h3>
    <form method="POST">
        <div class="mb-3">
            <label>Status</label>
            <select name="status" class="form-select" required>
                <option value="dipinjam" <?= $row['status']=='dipinjam'?'selected':'' ?>>Dipinjam</option>
                <option value="dikembalikan" <?= $row['status']=='dikembalikan'?'selected':'' ?>>Dikembalikan</option>
                <option value="telat" <?= $row['status']=='telat'?'selected':'' ?>>Telat</option>
                <option value="hilang" <?= $row['status']=='hilang'?'selected':'' ?>>Hilang</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Simpan</button>
        <a href="peminjaman.php" class="btn btn-secondary">Batal</a>
    </form>
</div>
</body>
</html>