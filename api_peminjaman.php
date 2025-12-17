<?php
header('Content-Type: application/json');
require_once 'koneksi.php';

// Ambil id_anggota dari parameter GET (atau POST)
$id_anggota = isset($_GET['id_anggota']) ? intval($_GET['id_anggota']) : 0;

$query = "SELECT p.id_peminjaman, b.judul as judul_buku, b.cover, 
                 u.nama as nama_anggota, p.tanggal_pinjam, p.tanggal_kembali, 
                 p.status, p.denda
          FROM peminjaman p
          JOIN buku b ON p.id_buku = b.id_buku
          JOIN users u ON p.id_anggota = u.id
          WHERE p.id_anggota = ?
          ORDER BY p.tanggal_pinjam DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $id_anggota);
$stmt->execute();
$result = $stmt->get_result();

$data = [];
$base_url = "http://192.168.1.9/TugasAkhir_Android_IkmalHanaanZikri/";

while ($row = $result->fetch_assoc()) {
    if (!empty($row['cover'])) {
        if (strpos($row['cover'], 'http') !== 0) {
            $row['cover'] = $base_url . $row['cover'];
        }
    } else {
        $row['cover'] = "";
    }
    $data[] = $row;
}

echo json_encode([
    "success" => true,
    "data" => $data
]);