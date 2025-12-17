<?php
session_start();
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'library';

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// Fungsi bantuan untuk query
function getBooks($conn) {
    $query = "SELECT * FROM buku ORDER BY judul ASC";
    $result = mysqli_query($conn, $query);
    $books = [];
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $books[] = $row;
        }
    }
    return $books;
}
?>