<?php
require_once 'koneksi.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id > 0) {
    $stmt = $conn->prepare("DELETE FROM peminjaman WHERE id_peminjaman=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
}
header("Location: peminjaman.php");
exit;
?>