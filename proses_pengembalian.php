<?php
require_once 'koneksi.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id > 0) {
    $tanggal_kembali = date('Y-m-d');
    // Update status dan tanggal kembali
    $stmt = $conn->prepare("UPDATE peminjaman SET status='dikembalikan', tanggal_kembali=? WHERE id_peminjaman=?");
    $stmt->bind_param("si", $tanggal_kembali, $id);
    $stmt->execute();
}
header("Location: peminjaman.php");
exit;
?>