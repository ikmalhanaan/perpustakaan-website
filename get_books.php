<?php
require_once 'koneksi.php';
header('Content-Type: application/json');

$result = mysqli_query($conn, "SELECT * FROM buku");
$buku = [];

while ($row = mysqli_fetch_assoc($result)) {
    $buku[] = [
        'id_buku' => $row['id_buku'],
        'judul' => $row['judul'],
        'pengarang' => $row['pengarang'],
        'penerbit' => $row['penerbit'],
        'tahun_terbit' => $row['tahun_terbit'],
        'isbn' => $row['isbn'],
        'jumlah' => $row['jumlah'],
        'deskripsi' => $row['deskripsi'],
        'cover' => $row['cover']
    ];
}

echo json_encode(['success' => true, 'books' => $buku]);
?>
