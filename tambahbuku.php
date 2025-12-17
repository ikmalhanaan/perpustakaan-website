<?php
// Koneksi ke database
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'Library';

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// Proses form tambah buku
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $pengarang = mysqli_real_escape_string($conn, $_POST['pengarang']);
    $penerbit = mysqli_real_escape_string($conn, $_POST['penerbit']);
    $tahun_terbit = mysqli_real_escape_string($conn, $_POST['tahun_terbit']);
    $isbn = mysqli_real_escape_string($conn, $_POST['isbn']);
    $jumlah = mysqli_real_escape_string($conn, $_POST['jumlah']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    
    // Handle file upload
    $cover = '';
    if (isset($_FILES['cover']) && $_FILES['cover']['error'] == 0) {
        $target_dir = "uploads/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $target_file = $target_dir . basename($_FILES["cover"]["name"]);
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        
        // Check if image file is a actual image
        $check = getimagesize($_FILES["cover"]["tmp_name"]);
        if ($check !== false) {
            // Generate unique filename
            $new_filename = uniqid() . '.' . $imageFileType;
            $target_file = $target_dir . $new_filename;
            
            if (move_uploaded_file($_FILES["cover"]["tmp_name"], $target_file)) {
                $cover = $target_file;
            }
        }
    }
    
    $query = "INSERT INTO buku (judul, pengarang, penerbit, tahun_terbit, isbn, jumlah, deskripsi, cover) 
              VALUES ('$judul', '$pengarang', '$penerbit', '$tahun_terbit', '$isbn', '$jumlah', '$deskripsi', '$cover')";
    
    if (mysqli_query($conn, $query)) {
        $success = "Buku berhasil ditambahkan!";
        // Reset form values
        $_POST = array();
    } else {
        $error = "Error: " . $query . "<br>" . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Buku Baru</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .body {
            padding: 20px;
            background-color: #f5f5f5;
        }
        
        .button-container {
            margin-bottom: 30px;
        }
        
        .add-book-btn {
            display: inline-block;
            padding: 10px 20px;
            background-color: #4a6fa5;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            transition: background-color 0.3s;
        }
        
        .add-book-btn:hover {
            background-color: #3a5a80;
        }
        
        .form-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        
        h1 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #555;
        }
        
        input[type="text"],
        input[type="number"],
        textarea,
        select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        
        textarea {
            height: 120px;
            resize: vertical;
        }
        
        .file-upload {
            display: flex;
            align-items: center;
        }
        
        .file-upload-btn {
            background-color: #4a6fa5;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-right: 10px;
        }
        
        .file-name {
            color: #666;
        }
        
        button[type="submit"] {
            background-color: #4a6fa5;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            width: 100%;
            transition: background-color 0.3s;
        }
        
        button[type="submit"]:hover {
            background-color: #3a5a80;
        }
        
        .success {
            color: #28a745;
            background-color: #d4edda;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .error {
            color: #dc3545;
            background-color: #f8d7da;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .two-columns {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
    </style>
</head>
<body>
    <div class="body">
        <div class="button-container">
            <a href="index.php" class="add-book-btn">Kembali ke Daftar Buku</a>
        </div>
        
        <div class="form-container">
            <h1>Tambah Buku Baru</h1>
            
            <?php if (isset($success)): ?>
                <div class="success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form action="tambahbuku.php" method="POST" enctype="multipart/form-data">
                <div class="two-columns">
                    <div class="form-group">
                        <label for="judul">Judul Buku:</label>
                        <input type="text" id="judul" name="judul" required value="<?php echo isset($_POST['judul']) ? $_POST['judul'] : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="pengarang">Pengarang:</label>
                        <input type="text" id="pengarang" name="pengarang" required value="<?php echo isset($_POST['pengarang']) ? $_POST['pengarang'] : ''; ?>">
                    </div>
                </div>
                
                <div class="two-columns">
                    <div class="form-group">
                        <label for="penerbit">Penerbit:</label>
                        <input type="text" id="penerbit" name="penerbit" required value="<?php echo isset($_POST['penerbit']) ? $_POST['penerbit'] : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="tahun_terbit">Tahun Terbit:</label>
                        <input type="number" id="tahun_terbit" name="tahun_terbit" required min="1900" max="<?php echo date('Y'); ?>" value="<?php echo isset($_POST['tahun_terbit']) ? $_POST['tahun_terbit'] : ''; ?>">
                    </div>
                </div>
                
                <div class="two-columns">
                    <div class="form-group">
                        <label for="isbn">ISBN:</label>
                        <input type="text" id="isbn" name="isbn" required value="<?php echo isset($_POST['isbn']) ? $_POST['isbn'] : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="jumlah">Jumlah Stok:</label>
                        <input type="number" id="jumlah" name="jumlah" required min="1" value="<?php echo isset($_POST['jumlah']) ? $_POST['jumlah'] : ''; ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="cover">Cover Buku:</label>
                    <div class="file-upload">
                        <input type="file" id="cover" name="cover" accept="image/*" style="display: none;">
                        <button type="button" class="file-upload-btn" onclick="document.getElementById('cover').click()">Pilih Gambar</button>
                        <span class="file-name" id="file-name">Belum ada file dipilih</span>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="deskripsi">Deskripsi Buku:</label>
                    <textarea id="deskripsi" name="deskripsi" required><?php echo isset($_POST['deskripsi']) ? $_POST['deskripsi'] : ''; ?></textarea>
                </div>
                
                <button type="submit">Simpan Buku</button>
            </form>
        </div>
    </div>

    <script>
        // Menampilkan nama file yang dipilih
        document.getElementById('cover').addEventListener('change', function() {
            var fileName = this.files[0] ? this.files[0].name : "Belum ada file dipilih";
            document.getElementById('file-name').textContent = fileName;
        });
    </script>
</body>
</html>