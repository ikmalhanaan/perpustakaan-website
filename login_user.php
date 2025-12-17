<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

require_once 'koneksi.php';

// Baca input
$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    $data = $_POST;
}

file_put_contents('debug_login.log', date('Y-m-d H:i:s') . " Received: " . print_r($data, true) . "\n", FILE_APPEND);

$email = isset($data['email']) ? trim($data['email']) : '';
$password = isset($data['password']) ? $data['password'] : ''; // Jangan di trim untuk password

if (empty($email) || empty($password)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Email dan password harus diisi',
        'received' => $data
    ]);
    exit;
}

try {
    $stmt = $conn->prepare("SELECT id, nama, email, password FROM users WHERE email = ? LIMIT 1");
    if (!$stmt) {
        throw new Exception("Prepare statement failed: " . $conn->error);
    }
    
    $stmt->bind_param("s", $email);
    if (!$stmt->execute()) {
        throw new Exception("Execute failed: " . $stmt->error);
    }
    
    $result = $stmt->get_result();
    
    // Jika user tidak ditemukan
    if ($result->num_rows === 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Email tidak ditemukan'
        ]);
        exit;
    }
    
    $user = $result->fetch_assoc();
    $storedHash = $user['password'];
    
    file_put_contents('debug_login.log', 
        "Password Check:\n" .
        "Input: [" . $password . "] (length: " . strlen($password) . ")\n" .
        "Hash from DB: " . $storedHash . "\n" .
        "Hash length: " . strlen($storedHash) . "\n",
        FILE_APPEND);
    
    $verificationResult = password_verify($password, $storedHash);
    

    if (!$verificationResult) {
        if (md5($password) === $storedHash) {
            // Jika cocok dengan MD5, update ke bcrypt
            $newHash = password_hash($password, PASSWORD_BCRYPT);
            $updateStmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
            $updateStmt->bind_param("ss", $newHash, $email);
            $updateStmt->execute();
            $verificationResult = true;
            
            file_put_contents('debug_login.log', 
                "MD5 match detected. Password updated to bcrypt.\n",
                FILE_APPEND);
        }
    }
    
    if (!$verificationResult) {
        echo json_encode([
            'success' => false,
            'message' => 'Password salah',
            'debug' => [
                'input_length' => strlen($password),
                'hash_type' => (strlen($storedHash) === 32) ? 'MD5' : 'BCrypt',
                'verification_result' => $verificationResult
            ]
        ]);
        exit;
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Login berhasil',
        'redirect' => 'index.php', // Tambahkan informasi redirect
        'user' => [
            'id' => $user['id'],
            'nama' => $user['nama'],
            'email' => $user['email']
        ]
    ]);

    // Simpan session jika diperlukan
    session_start();
    $_SESSION['user'] = [
        'id' => $user['id'],
        'nama' => $user['nama'],
        'email' => $user['email']
    ];
    
    // Tutup statement
    $stmt->close();
    
} catch (Exception $e) {
    file_put_contents('debug_login.log', "Error: " . $e->getMessage() . "\n", FILE_APPEND);
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Terjadi kesalahan server',
        'error' => $e->getMessage()
    ]);
}

$conn->close();
?>