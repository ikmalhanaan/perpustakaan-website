<?php
require_once 'koneksi.php';

$password = password_hash('admin', PASSWORD_DEFAULT);
$email = 'admin@perpustakaan.com';

$cek = mysqli_query($conn, "SELECT * FROM admin WHERE email='$email'");
if (mysqli_num_rows($cek) == 0) {
    $nama = 'Administrator';
    $sql = "INSERT INTO admin (nama, email, password) VALUES ('$nama', '$email', '$password')";
    if (mysqli_query($conn, $sql)) {
        echo "Admin berhasil dibuat!";
    } else {
        echo "Gagal membuat admin: " . mysqli_error($conn);
    }
} else {
    echo "Admin sudah ada!";
}
?>