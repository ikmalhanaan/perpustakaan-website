<?php
// filepath: c:\xampp_Real\htdocs\TugasAkhir_Android_IkmalHanaanZikri\input_peminjaman.php
require_once 'koneksi.php';

// Ambil notifikasi (misal notifikasi peminjaman baru)
$notif = mysqli_query($conn, "SELECT * FROM notifications WHERE is_read = 0 LIMIT 1");
$notif_data = mysqli_fetch_assoc($notif);
$notif_id = $notif_data['id'] ?? '';
$judul_buku = $notif_data['judul_buku'] ?? '';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Input Data Peminjaman</title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css" />
    <script>
    function updateBukuInfo() {
        var select = document.getElementById('id_buku');
        var selected = select.options[select.selectedIndex];
        document.getElementById('isbn').value = selected.getAttribute('data-isbn') || '';
        document.getElementById('cover').src = selected.getAttribute('data-cover') || 'https://via.placeholder.com/100x150?text=No+Cover';
    }
    </script>
</head>
<body>
<div class="container mt-5">
    <h3>Input Data Peminjaman</h3>
    <form action="proses_input_peminjaman.php" method="post">
        <input type="hidden" name="notif_id" value="<?= htmlspecialchars($notif_id) ?>">
        <div class="mb-3">
            <label class="form-label">Judul Buku</label>
            <select class="form-select" name="id_buku" id="id_buku" onchange="updateBukuInfo()" required>
                <option value="" selected disabled>Pilih Buku...</option>
                <?php
                $buku = mysqli_query($conn, "SELECT * FROM buku");
                while ($row = mysqli_fetch_assoc($buku)) {
                    $selected = ($row['judul'] == $judul_buku) ? 'selected' : '';
                    echo "<option value='{$row['id_buku']}' data-isbn='{$row['isbn']}' data-cover='{$row['cover']}' $selected>{$row['judul']}</option>";
                }
                ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">ISBN</label>
            <input type="text" class="form-control" id="isbn" readonly>
        </div>
        <div class="mb-3">
            <label class="form-label">Cover Buku</label><br>
            <img id="cover" src="https://via.placeholder.com/100x150?text=No+Cover" alt="Cover Buku" style="max-width:100px;max-height:150px;">
        </div>
        <div class="mb-3">
            <label class="form-label">Nama Peminjam</label>
            <select class="form-select" name="id_anggota" required>
                <option value="" selected disabled>Pilih User...</option>
                <?php
                $users = mysqli_query($conn, "SELECT id, nama FROM users");
                while ($row = mysqli_fetch_assoc($users)) {
                    echo "<option value='{$row['id']}'>{$row['nama']}</option>";
                }
                ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Tanggal Pinjam</label>
            <input type="date" class="form-control" name="tanggal_pinjam" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Tanggal Kembali</label>
            <input type="date" class="form-control" name="tanggal_kembali" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Status</label>
            <select class="form-select" name="status" required>
                <option value="dipinjam">Dipinjam</option>
                <option value="dikembalikan">Dikembalikan</option>
                <option value="hilang">Hilang</option>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Denda</label>
            <input type="number" class="form-control" name="denda" min="0" value="0" required>
        </div>
        <button type="submit" class="btn btn-primary">Simpan</button>
    </form>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    updateBukuInfo();
});
</script>
</body>
</html>