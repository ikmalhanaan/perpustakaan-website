<?php
require_once 'koneksi.php';

header('Content-Type: application/json');

// Get POST data
$nama = $_POST['nama'] ?? '';
$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';

if ($nama && $email && $password) {
    // Check if email already exists
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Email sudah terdaftar!']);
    } else {
        // Hash password and insert new user
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $insert = $conn->prepare("INSERT INTO users (nama, email, password) VALUES (?, ?, ?)");
        $insert->bind_param("sss", $nama, $email, $hash);
        
        if ($insert->execute()) {
            echo json_encode(['success' => true, 'message' => 'Registrasi berhasil!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal registrasi!']);
        }
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Data tidak lengkap!']);
}
?>