  <?php
      require_once 'koneksi.php'; // Memanggil file koneksi
    

      // PROSES HAPUS BUKU
      if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
          $id = (int)$_GET['id'];
          
          // Ganti 'id' dengan nama kolom primary key yang benar di tabel Anda
          $query = "SELECT cover FROM buku WHERE id_buku = $id"; // SESUAIKAN NAMA KOLOM

          
          
          $result = mysqli_query($conn, $query);
          
          if ($result && mysqli_num_rows($result) > 0) {
              $row = mysqli_fetch_assoc($result);
              
              if (!empty($row['cover']) && file_exists($row['cover'])) {
                  unlink($row['cover']);
              }
              
              // Ganti juga di query DELETE
              $delete_query = "DELETE FROM buku WHERE id_buku = $id"; // SESUAIKAN NAMA KOLOM
              if (mysqli_query($conn, $delete_query)) {
                  $_SESSION['success'] = "Buku berhasil dihapus!";
              } else {
                  $_SESSION['error'] = "Gagal menghapus: ".mysqli_error($conn);
              }
          } else {
              $_SESSION['error'] = "Buku tidak ditemukan!";
          }
          header("Location: ".$_SERVER['PHP_SELF']);
          exit();
      }
      // Inisialisasi variabel
      $judul = $pengarang = $penerbit = $tahun_terbit = $isbn = $jumlah = $deskripsi = $cover = '';

      // Proses form tambah buku
      if ($_SERVER['REQUEST_METHOD'] == 'POST') {
          $judul = mysqli_real_escape_string($conn, $_POST['judul'] ?? '');
          $pengarang = mysqli_real_escape_string($conn, $_POST['pengarang'] ?? '');
          $penerbit = mysqli_real_escape_string($conn, $_POST['penerbit'] ?? '');
          $tahun_terbit = mysqli_real_escape_string($conn, $_POST['tahun_terbit'] ?? '');
          $isbn = mysqli_real_escape_string($conn, $_POST['isbn'] ?? '');
          $jumlah = (int)($_POST['jumlah'] ?? 0);
          $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi'] ?? '');
          
          // Validasi input
          if (empty($isbn)) {
              $_SESSION['error'] = "ISBN tidak boleh kosong!";
          } else {
              // Handle file upload
              if (isset($_FILES['cover']) && $_FILES['cover']['error'] == 0) {
                  $target_dir = "uploads/";
                  if (!file_exists($target_dir)) {
                      mkdir($target_dir, 0777, true);
                  }
                  
                  $imageFileType = strtolower(pathinfo($_FILES["cover"]["name"], PATHINFO_EXTENSION));
                  $new_filename = uniqid() . '.' . $imageFileType;
                  $target_file = $target_dir . $new_filename;
                  
                  $check = getimagesize($_FILES["cover"]["tmp_name"]);
                  if ($check !== false) {
                      if (move_uploaded_file($_FILES["cover"]["tmp_name"], $target_file)) {
                          $cover = $target_file;
                      }
                  }
              }
              
              $query = "INSERT INTO buku (judul, pengarang, penerbit, tahun_terbit, isbn, jumlah, deskripsi, cover) 
                        VALUES ('$judul', '$pengarang', '$penerbit', '$tahun_terbit', '$isbn', $jumlah, '$deskripsi', '$cover')";
              
              if (mysqli_query($conn, $query)) {
                  $_SESSION['success'] = "Buku berhasil ditambahkan!";
                  $_POST = array(); // Reset form
              } else {
                  $_SESSION['error'] = "Error: " . mysqli_error($conn);
              }
          }
      }

      // Ambil data buku menggunakan fungsi dari koneksi.php
      $books = getBooks($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Perpustakaan Digital</title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <link rel="icon" href="assets/img/kaiadmin/Logo.png" type="image/x-icon" />

    <!-- Fonts and icons -->
    <script src="assets/js/plugin/webfont/webfont.min.js"></script>
    <script>
      WebFont.load({
        google: { families: ["Public Sans:300,400,500,600,700"] },
        custom: {
          families: [
            "Font Awesome 5 Solid",
            "Font Awesome 5 Regular",
            "Font Awesome 5 Brands",
            "simple-line-icons",
          ],
          urls: ["assets/css/fonts.min.css"],
        },
        active: function () {
          sessionStorage.fonts = true;
        },
      });
    </script>

    <!-- CSS Files -->
    <link rel="stylesheet" href="assets/css/bootstrap.min.css" />
    <link rel="stylesheet" href="assets/css/plugins.min.css" />
    <link rel="stylesheet" href="assets/css/kaiadmin.min.css" />

    <!-- CSS Just for demo purpose, don't include it in your project -->
    <link rel="stylesheet" href="assets/css/demo.css" />
</head>
<body>
    <div class="wrapper">
      <!-- Sidebar -->
      <div class="sidebar" data-background-color="dark">
        <div class="sidebar-logo">
          <!-- Logo Header -->
          <div class="logo-header" data-background-color="white">
            <a href="index.php" class="logo">
              <img src="assets/img/kaiadmin/Logo.png" alt="navbar brand" class="navbar-brand" height="190" />
            </a>
            <div class="nav-toggle">
              <button class="btn btn-toggle toggle-sidebar">
                <i class="gg-menu-right"></i>
              </button>
              <button class="btn btn-toggle sidenav-toggler">
                <i class="gg-menu-left"></i>
              </button>
            </div>
            <button class="topbar-toggler more">
              <i class="gg-more-vertical-alt"></i>
            </button>
          </div>
          <!-- End Logo Header -->
        </div>
        <div class="sidebar-wrapper scrollbar scrollbar-inner">
          <div class="sidebar-content">
            <ul class="nav nav-secondary">
              <li class="nav-item active">
                <a data-bs-toggle="collapse" href="#dashboard" class="collapsed" aria-expanded="false">
                  <i class="fas fa-tachometer-alt"></i>
                  <p>Dashboard</p>
                  <span class="caret"></span>
                </a>
              </li>
              
              <li class="nav-section">
                <span class="sidebar-mini-icon">
                  <i class="fa fa-book"></i>
                </span>
                <h4 class="text-section">Perpustakaan Digital</h4>
              </li>
              
              <!-- Menu Buku -->
              <li class="nav-item">
                <a data-bs-toggle="collapse" href="#base">
                  <i class="fas fa-book-open"></i>
                  <p>Koleksi Buku</p>
                  <span class="caret"></span>
                </a>
                <div class="collapse" id="base">
                  <ul class="nav nav-collapse">
                    <li>
                      <a href="DataBuku.php">
                        <i class="fas fa-list-ul"></i>
                        <span class="sub-item">Data Buku</span>
                      </a>
                    </li>
                    <li>
                      <a href="DataAnggota.php">
                        <i class="fas fa-user-friends"></i>
                        <span class="sub-item">Data Anggota</span>
                      </a>
                    </li>
                    <li>
                      <a href="pustakawan.php">
                        <i class="fas fa-user-shield"></i>
                        <span class="sub-item">Pustakawan</span>
                      </a>
                    </li>
                  </ul>
                </div>
              </li>
              
              <!-- Menu Peminjaman -->
              <li class="nav-item">
                <a data-bs-toggle="collapse" href="#sidebarLayouts">
                  <i class="fas fa-exchange-alt"></i>
                  <p>Transaksi</p>
                  <span class="caret"></span>
                </a>
                <div class="collapse" id="sidebarLayouts">
                  <ul class="nav nav-collapse">
                    <li>
                      <a href="peminjaman.php">
                        <i class="fas fa-hand-holding"></i>
                        <span class="sub-item">Peminjaman</span>
                      </a>
                    </li>
                    <li>
                      <a href="pengembalian.php">
                        <i class="fas fa-undo-alt"></i>
                        <span class="sub-item">Pengembalian</span>
                      </a>
                    </li>
                  </ul>
                </div>
              </li>
            </ul>
          </div>
        </div>
      </div>
      <!-- End Sidebar -->

      <div class="main-panel">
        <div class="main-header">
          <div class="main-header-logo">
            <!-- Logo Header -->
            <div class="logo-header" data-background-color="dark">
              <a href="index.php" class="logo">
                <img src="assets/img/kaiadmin/logo_light.svg" alt="navbar brand" class="navbar-brand" height="20" />
              </a>
              <div class="nav-toggle">
                <button class="btn btn-toggle toggle-sidebar">
                  <i class="gg-menu-right"></i>
                </button>
                <button class="btn btn-toggle sidenav-toggler">
                  <i class="gg-menu-left"></i>
                </button>
              </div>
              <button class="topbar-toggler more">
                <i class="gg-more-vertical-alt"></i>
              </button>
            </div>
            <!-- End Logo Header -->
          </div>
          <!-- Navbar Header -->
          <nav class="navbar navbar-header navbar-header-transparent navbar-expand-lg border-bottom">
            <div class="container-fluid">
              <nav class="navbar navbar-header-left navbar-expand-lg navbar-form nav-search p-0 d-none d-lg-flex">
                <div class="input-group">
                  <div class="input-group-prepend">
                    <button type="submit" class="btn btn-search pe-1">
                      <i class="fa fa-search search-icon"></i>
                    </button>
                  </div>
                  <input type="text" placeholder="Search ..." class="form-control" />
                </div>
              </nav>

              <ul class="navbar-nav topbar-nav ms-md-auto align-items-center">
                <li class="nav-item topbar-icon dropdown hidden-caret d-flex d-lg-none">
                  <a class="nav-link dropdown-toggle" data-bs-toggle="dropdown" href="#" role="button" aria-expanded="false" aria-haspopup="true">
                    <i class="fa fa-search"></i>
                  </a>
                  <ul class="dropdown-menu dropdown-search animated fadeIn">
                    <form class="navbar-left navbar-form nav-search">
                      <div class="input-group">
                        <input type="text" placeholder="Search ..." class="form-control" />
                      </div>
                    </form>
                  </ul>
                </li>
                

                <li class="nav-item topbar-user dropdown hidden-caret">
                  <a class="dropdown-toggle profile-pic" data-bs-toggle="dropdown" href="#" aria-expanded="false">
                    <div class="avatar-sm">
                      <img src="assets/img/profile.jpg" alt="..." class="avatar-img rounded-circle" />
                    </div>
                    <span class="profile-username">
                      <span class="op-7">Hi,</span>
                      <span class="fw-bold">Admin</span>
                    </span>
                  </a>
                  <ul class="dropdown-menu dropdown-user animated fadeIn">
                    <div class="dropdown-user-scroll scrollbar-outer">
                      <li>
                        <div class="user-box">
                          <div class="avatar-lg">
                            <img src="assets/img/profile.jpg" alt="image profile" class="avatar-img rounded" />
                          </div>
                          <div class="u-text">
                            <h4>Admin</h4>
                            <p class="text-muted">Admin@gmail.com</p>
                            <a href="profile.php" class="btn btn-xs btn-secondary btn-sm">View Profile</a>
                          </div>
                        </div>
                      </li>
                      <li>
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item" href="#">My Profile</a>
                        <a class="dropdown-item" href="logout.php">Logout</a>
                      </li>
                    </div>
                  </ul>
                </li>
              </ul>
            </div>
          </nav>
          <!-- End Navbar -->
        </div>
            <!DOCTYPE html>
            <html lang="en">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>Data Buku Perpustakaan</title>
                <style>
                    .body {
                        font-family: 'Abel', sans-serif;
                        background-color: #f5f5f5;
                        margin: 0;
                        padding: 20px;
                    }
                    
                    .container {
                        max-width: 1200px;
                        margin: 0 auto;
                    }
                    
                    .page-inner {
                        background: white;
                        padding: 20px;
                        border-radius: 10px;
                        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                    }
                    
                    .books-container {
                        display: grid;
                        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
                        gap: 20px;
                        margin-top: 20px;
                    }
                    
                    .book-card {
                        background-color: white;
                        border-radius: 12px;
                        padding: 15px;
                        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
                        display: flex;
                        gap: 15px;
                        transition: transform 0.3s ease;
                        position: relative;
                    }
                    
                    .book-card:hover {
                        transform: translateY(-5px);
                        box-shadow: 0 6px 12px rgba(0,0,0,0.15);
                    }
                    
                    .book-cover {
                        border-radius: 8px;
                        width: 100px;
                        height: 150px;
                        object-fit: cover;
                        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
                    }
                    
                    .book-info {
                        flex: 1;
                    }
                    
                    .book-title {
                        font-family: 'League Spartan', sans-serif;
                        font-weight: 700;
                        font-size: 18px;
                        margin-bottom: 6px;
                        color: #333;
                    }
                    
                    .book-meta {
                        margin-bottom: 8px;
                        font-size: 13px;
                        color: #555;
                    }
                    
                    .book-description {
                        font-size: 13px;
                        line-height: 1.4;
                        color: #555;
                        display: -webkit-box;
                        -webkit-line-clamp: 3;
                        -webkit-box-orient: vertical;
                        overflow: hidden;
                    }
                    
                    .delete-btn {
                        background-color: #ff3b30;
                        color: white;
                        padding: 5px 10px;
                        border-radius: 4px;
                        text-decoration: none;
                        font-size: 12px;
                        transition: all 0.3s;
                        display: inline-block;
                        margin-top: 8px;
                    }
                    
                    .delete-btn:hover {
                        background-color: #d32f2f;
                        transform: translateY(-1px);
                    }
                    
                    .add-book-btn {
                        background-color: #177dff;
                        color: white;
                        padding: 10px 20px;
                        border-radius: 8px;
                        text-decoration: none;
                        font-weight: 600;
                        display: inline-block;
                        transition: all 0.3s;
                    }
                    
                    .add-book-btn:hover {
                        background-color: #1269d1;
                        transform: translateY(-2px);
                    }
                    
                    .button-container {
                        text-align: right;
                        margin-bottom: 20px;
                    }
                    
                    .alert {
                        padding: 10px 15px;
                        border-radius: 5px;
                        margin-bottom: 20px;
                    }
                    
                    .alert-success {
                        background-color: #d4edda;
                        color: #155724;
                    }
                    
                    .alert-error {
                        background-color: #f8d7da;
                        color: #721c24;
                    }
                </style>
            </head>
            <body>
                <div class="container">
                    <div class="page-inner">
                        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
                            <div>
                                <h3 class="fw-bold mb-3">Data Buku</h3>
                                <h6 class="op-7 mb-2">Data Second Library</h6>
                            </div>
                        </div>
                        
                        <!-- Tampilkan pesan sukses/error -->
                        <?php if (isset($_SESSION['success'])): ?>
                            <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                        <?php endif; ?>
                        
                        <?php if (isset($_SESSION['error'])): ?>
                            <div class="alert alert-error"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                        <?php endif; ?>
                        
                        <div class="button-container">
                            <a href="tambahbuku.php" class="add-book-btn">Tambah Buku</a>
                        </div>
                        
                        <div class="books-container">
                            <?php if (!empty($books)): ?>
                                <?php foreach ($books as $book): ?>
                                    <div class="book-card">
                                        <img src="<?php echo !empty($book['cover']) ? $book['cover'] : 'https://via.placeholder.com/100x150?text=No+Cover'; ?>" 
                                            alt="Book Cover" 
                                            class="book-cover">
                                        <div class="book-info">
                                            <h2 class="book-title"><?php echo htmlspecialchars($book['judul']); ?></h2>
                                            <div class="book-meta">
                                                <div><strong>Pengarang:</strong> <?php echo htmlspecialchars($book['pengarang']); ?></div>
                                                <div><strong>Penerbit:</strong> <?php echo htmlspecialchars($book['penerbit']); ?></div>
                                                <div><strong>Tahun:</strong> <?php echo htmlspecialchars($book['tahun_terbit']); ?></div>
                                                <div><strong>ISBN:</strong> <?php echo htmlspecialchars($book['isbn']); ?></div>
                                                <div><strong>Stok:</strong> <?php echo htmlspecialchars($book['jumlah']); ?></div>
                                            </div>
                                            <p class="book-description">
                                                <?php echo htmlspecialchars($book['deskripsi']); ?>
                                            </p>
                                            <a href="?action=delete&id=<?php echo $book['id_buku']; ?>" 
                                              class="delete-btn"
                                              onclick="return confirm('Yakin ingin menghapus buku <?php echo addslashes($book['judul']); ?>?')">
                                              Hapus
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </body>
            </html>

      <!-- Custom template | don't include it in your project! -->
      <div class="custom-template">
        <div class="title">Settings</div>
        <div class="custom-content">
          <div class="switcher">
            <div class="switch-block">
              <h4>Logo Header</h4>
              <div class="btnSwitch">
                <button type="button" class="selected changeLogoHeaderColor" data-color="dark"></button>
                <button type="button" class="changeLogoHeaderColor" data-color="blue"></button>
                <button type="button" class="changeLogoHeaderColor" data-color="purple"></button>
                <button type="button" class="changeLogoHeaderColor" data-color="light-blue"></button>
                <button type="button" class="changeLogoHeaderColor" data-color="green"></button>
                <button type="button" class="changeLogoHeaderColor" data-color="orange"></button>
                <button type="button" class="changeLogoHeaderColor" data-color="red"></button>
                <button type="button" class="changeLogoHeaderColor" data-color="white"></button>
                <br />
                <button type="button" class="changeLogoHeaderColor" data-color="dark2"></button>
                <button type="button" class="changeLogoHeaderColor" data-color="blue2"></button>
                <button type="button" class="changeLogoHeaderColor" data-color="purple2"></button>
                <button type="button" class="changeLogoHeaderColor" data-color="light-blue2"></button>
                <button type="button" class="changeLogoHeaderColor" data-color="green2"></button>
                <button type="button" class="changeLogoHeaderColor" data-color="orange2"></button>
                <button type="button" class="changeLogoHeaderColor" data-color="red2"></button>
              </div>
            </div>
            <div class="switch-block">
              <h4>Navbar Header</h4>
              <div class="btnSwitch">
                <button type="button" class="changeTopBarColor" data-color="dark"></button>
                <button type="button" class="changeTopBarColor" data-color="blue"></button>
                <button type="button" class="changeTopBarColor" data-color="purple"></button>
                <button type="button" class="changeTopBarColor" data-color="light-blue"></button>
                <button type="button" class="changeTopBarColor" data-color="green"></button>
                <button type="button" class="changeTopBarColor" data-color="orange"></button>
                <button type="button" class="changeTopBarColor" data-color="red"></button>
                <button type="button" class="selected changeTopBarColor" data-color="white"></button>
                <br />
                <button type="button" class="changeTopBarColor" data-color="dark2"></button>
                <button type="button" class="changeTopBarColor" data-color="blue2"></button>
                <button type="button" class="changeTopBarColor" data-color="purple2"></button>
                <button type="button" class="changeTopBarColor" data-color="light-blue2"></button>
                <button type="button" class="changeTopBarColor" data-color="green2"></button>
                <button type="button" class="changeTopBarColor" data-color="orange2"></button>
                <button type="button" class="changeTopBarColor" data-color="red2"></button>
              </div>
            </div>
            <div class="switch-block">
              <h4>Sidebar</h4>
              <div class="btnSwitch">
                <button type="button" class="changeSideBarColor" data-color="white"></button>
                <button type="button" class="selected changeSideBarColor" data-color="dark"></button>
                <button type="button" class="changeSideBarColor" data-color="dark2"></button>
              </div>
            </div>
          </div>
        </div>
        <div class="custom-toggle">
          <i class="icon-settings"></i>
        </div>
      </div>
      <!-- End Custom template -->
    </div>
    <!--   Core JS Files   -->
    <script src="assets/js/core/jquery-3.7.1.min.js"></script>
    <script src="assets/js/core/popper.min.js"></script>
    <script src="assets/js/core/bootstrap.min.js"></script>

    <!-- jQuery Scrollbar -->
    <script src="assets/js/plugin/jquery-scrollbar/jquery.scrollbar.min.js"></script>

    <!-- Chart JS -->
    <script src="assets/js/plugin/chart.js/chart.min.js"></script>

    <!-- jQuery Sparkline -->
    <script src="assets/js/plugin/jquery.sparkline/jquery.sparkline.min.js"></script>

    <!-- Chart Circle -->
    <script src="assets/js/plugin/chart-circle/circles.min.js"></script>

    <!-- Datatables -->
    <script src="assets/js/plugin/datatables/datatables.min.js"></script>

    <!-- Bootstrap Notify -->
    <script src="assets/js/plugin/bootstrap-notify/bootstrap-notify.min.js"></script>

    <!-- jQuery Vector Maps -->
    <script src="assets/js/plugin/jsvectormap/jsvectormap.min.js"></script>
    <script src="assets/js/plugin/jsvectormap/world.js"></script>

    <!-- Sweet Alert -->
    <script src="assets/js/plugin/sweetalert/sweetalert.min.js"></script>

    <!-- Kaiadmin JS -->
    <script src="assets/js/kaiadmin.min.js"></script>

    <!-- Kaiadmin DEMO methods, don't include it in your project! -->
    <script src="assets/js/setting-demo.js"></script>
    <script src="assets/js/demo.js"></script>
    <script>
      $("#lineChart").sparkline([102, 109, 120, 99, 110, 105, 115], {
        type: "line",
        height: "70",
        width: "100%",
        lineWidth: "2",
        lineColor: "#177dff",
        fillColor: "rgba(23, 125, 255, 0.14)",
      });

      $("#lineChart2").sparkline([99, 125, 122, 105, 110, 124, 115], {
        type: "line",
        height: "70",
        width: "100%",
        lineWidth: "2",
        lineColor: "#f3545d",
        fillColor: "rgba(243, 84, 93, .14)",
      });

      $("#lineChart3").sparkline([105, 103, 123, 100, 95, 105, 115], {
        type: "line",
        height: "70",
        width: "100%",
        lineWidth: "2",
        lineColor: "#ffa534",
        fillColor: "rgba(255, 165, 52, .14)",
      });
    </script>
  </body>
</html>