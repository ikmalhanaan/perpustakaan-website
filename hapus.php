<?php
// Koneksi database
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'library';

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// Cek apakah ada parameter ID
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);

    // Ambil data untuk hapus file cover juga
    $result = mysqli_query($conn, "SELECT cover FROM buku WHERE id = $id");
    $data = mysqli_fetch_assoc($result);
    if ($data && !empty($data['cover']) && file_exists($data['cover'])) {
        unlink($data['cover']); // Hapus file cover
    }

    // Hapus dari database
    $query = "DELETE FROM buku WHERE id = $id";
    if (mysqli_query($conn, $query)) {
        header("Location: DataBuku.php"); // Ganti dengan file utama kamu
        exit();
    } else {
        echo "Gagal menghapus data: " . mysqli_error($conn);
    }
} else {
    echo "ID tidak ditemukan.";
}
?>
