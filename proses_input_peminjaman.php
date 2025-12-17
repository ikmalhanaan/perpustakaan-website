<?php
// filepath: c:\xampp_Real\htdocs\TugasAkhir_Android_IkmalHanaanZikri\proses_input_peminjaman.php
require_once 'koneksi.php';

$id_buku         = $_POST['id_buku'] ?? '';
$id_anggota      = $_POST['id_anggota'] ?? '';
$tanggal_pinjam  = $_POST['tanggal_pinjam'] ?? '';
$tanggal_kembali = $_POST['tanggal_kembali'] ?? '';
$status          = $_POST['status'] ?? 'dipinjam';
$denda           = $_POST['denda'] ?? 0;
$notif_id        = $_POST['notif_id'] ?? '';

// Validasi sederhana
if ($id_buku && $id_anggota && $tanggal_pinjam && $tanggal_kembali && $status !== '') {
    $stmt = $conn->prepare("INSERT INTO peminjaman (id_buku, id_anggota, tanggal_pinjam, tanggal_kembali, status, denda) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iisssd", $id_buku, $id_anggota, $tanggal_pinjam, $tanggal_kembali, $status, $denda);
    $stmt->execute();
    $stmt->close();

    // Kurangi notifikasi (set is_read = 1)
    if ($notif_id) {
        $conn->query("UPDATE notifications SET is_read = 1 WHERE id = " . intval($notif_id));
    }

    header("Location: index.php");
    exit;
} else {
    header("Location: input_peminjaman.php?error=1");
    exit;
}
?>