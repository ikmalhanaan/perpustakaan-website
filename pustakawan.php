<?php
require_once 'koneksi.php';

// Check if pustakawan table exists, if not create it
$table_check = mysqli_query($conn, "SHOW TABLES LIKE 'pustakawan'");
if (mysqli_num_rows($table_check) == 0) {
    // Create table
    $create_table_query = "
    CREATE TABLE IF NOT EXISTS `pustakawan` (
      `id_pustakawan` int(11) NOT NULL AUTO_INCREMENT,
      `nama` varchar(100) NOT NULL,
      `email` varchar(100) NOT NULL UNIQUE,
      `telepon` varchar(20) DEFAULT NULL,
      `alamat` text DEFAULT NULL,
      `tanggal_bergabung` date NOT NULL,
      `status` enum('aktif','nonaktif') DEFAULT 'aktif',
      `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
      `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (`id_pustakawan`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ";
    mysqli_query($conn, $create_table_query);

    // Insert sample data
    $sample_data = "
    INSERT INTO `pustakawan` (`nama`, `email`, `telepon`, `alamat`, `tanggal_bergabung`, `status`) VALUES
    ('Ahmad Pustakawan', 'ahmad@perpustakaan.com', '081234567890', 'Jl. Perpustakaan No. 1', '2023-01-15', 'aktif'),
    ('Siti Librarian', 'siti@perpustakaan.com', '081234567891', 'Jl. Buku Raya No. 2', '2023-03-20', 'aktif'),
    ('Budi Pengelola', 'budi@perpustakaan.com', '081234567892', 'Jl. Ilmu Pengetahuan No. 3', '2023-06-10', 'aktif')
    ";
    mysqli_query($conn, $sample_data);
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $nama = mysqli_real_escape_string($conn, $_POST['nama']);
                $email = mysqli_real_escape_string($conn, $_POST['email']);
                $telepon = mysqli_real_escape_string($conn, $_POST['telepon']);
                $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
                $tanggal_bergabung = mysqli_real_escape_string($conn, $_POST['tanggal_bergabung']);

                $query = "INSERT INTO pustakawan (nama, email, telepon, alamat, tanggal_bergabung)
                         VALUES ('$nama', '$email', '$telepon', '$alamat', '$tanggal_bergabung')";

                if (mysqli_query($conn, $query)) {
                    $_SESSION['success'] = "Pustakawan berhasil ditambahkan!";
                } else {
                    $_SESSION['error'] = "Error: " . mysqli_error($conn);
                }
                break;

            case 'edit':
                $id = intval($_POST['id']);
                $nama = mysqli_real_escape_string($conn, $_POST['nama']);
                $email = mysqli_real_escape_string($conn, $_POST['email']);
                $telepon = mysqli_real_escape_string($conn, $_POST['telepon']);
                $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
                $tanggal_bergabung = mysqli_real_escape_string($conn, $_POST['tanggal_bergabung']);

                $query = "UPDATE pustakawan SET nama='$nama', email='$email', telepon='$telepon',
                         alamat='$alamat', tanggal_bergabung='$tanggal_bergabung' WHERE id_pustakawan=$id";

                if (mysqli_query($conn, $query)) {
                    $_SESSION['success'] = "Data pustakawan berhasil diupdate!";
                } else {
                    $_SESSION['error'] = "Error: " . mysqli_error($conn);
                }
                break;

            case 'delete':
                $id = intval($_POST['id']);
                $query = "DELETE FROM pustakawan WHERE id_pustakawan=$id";

                if (mysqli_query($conn, $query)) {
                    $_SESSION['success'] = "Pustakawan berhasil dihapus!";
                } else {
                    $_SESSION['error'] = "Error: " . mysqli_error($conn);
                }
                break;
        }
        header("Location: pustakawan.php");
        exit;
    }
}

// Get all pustakawan
$query = "SELECT * FROM pustakawan ORDER BY nama ASC";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Data Pustakawan - Perpustakaan Digital</title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <link rel="icon" href="assets/img/kaiadmin/Logo.png" type="image/x-icon" />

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
    <link rel="stylesheet" href="assets/css/demo.css" />
</head>
<body>
    <div class="wrapper">
      <!-- Sidebar -->
      <div class="sidebar" data-background-color="dark">
        <div class="sidebar-logo">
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
        </div>
        <div class="sidebar-wrapper scrollbar scrollbar-inner">
          <div class="sidebar-content">
            <ul class="nav nav-secondary">
              <li class="nav-item">
                <a href="index.php">
                  <i class="fas fa-tachometer-alt"></i>
                  <p>Dashboard</p>
                </a>
              </li>

              <li class="nav-section">
                <span class="sidebar-mini-icon">
                  <i class="fa fa-book"></i>
                </span>
                <h4 class="text-section">Perpustakaan Digital</h4>
              </li>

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
                      <a href="pustakawan.php" class="active">
                        <i class="fas fa-user-shield"></i>
                        <span class="sub-item">Pustakawan</span>
                      </a>
                    </li>
                  </ul>
                </div>
              </li>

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

        <div class="container">
          <div class="page-inner">
            <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
              <div>
                <h3 class="fw-bold mb-3">Data Pustakawan</h3>
                <h6 class="op-7 mb-2">Kelola data pustakawan perpustakaan digital</h6>
              </div>
              <div class="ms-md-auto py-2 py-md-0">
                <button class="btn btn-primary btn-round" data-bs-toggle="modal" data-bs-target="#addPustakawanModal">
                  <i class="fa fa-plus"></i> Tambah Pustakawan
                </button>
              </div>
            </div>

            <!-- Alert Messages -->
            <?php if (isset($_SESSION['success'])): ?>
              <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= $_SESSION['success'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
              </div>
              <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
              <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= $_SESSION['error'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
              </div>
              <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <!-- Data Table -->
            <div class="row">
              <div class="col-md-12">
                <div class="card">
                  <div class="card-header">
                    <h4 class="card-title">Daftar Pustakawan</h4>
                  </div>
                  <div class="card-body">
                    <div class="table-responsive">
                      <table id="pustakawanTable" class="display table table-striped table-hover">
                        <thead>
                          <tr>
                            <th>No</th>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Telepon</th>
                            <th>Alamat</th>
                            <th>Tanggal Bergabung</th>
                            <th>Status</th>
                            <th>Aksi</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php
                          $no = 1;
                          if ($result && mysqli_num_rows($result) > 0):
                            while ($row = mysqli_fetch_assoc($result)):
                          ?>
                            <tr>
                              <td><?= $no++ ?></td>
                              <td><?= htmlspecialchars($row['nama']) ?></td>
                              <td><?= htmlspecialchars($row['email']) ?></td>
                              <td><?= htmlspecialchars($row['telepon']) ?></td>
                              <td><?= htmlspecialchars($row['alamat']) ?></td>
                              <td><?= date('d/m/Y', strtotime($row['tanggal_bergabung'])) ?></td>
                              <td>
                                <span class="badge badge-<?= $row['status'] == 'aktif' ? 'success' : 'danger' ?>">
                                  <?= ucfirst($row['status']) ?>
                                </span>
                              </td>
                              <td>
                                <div class="form-button-action">
                                  <button type="button" class="btn btn-link btn-primary btn-lg"
                                          data-bs-toggle="modal" data-bs-target="#editPustakawanModal"
                                          onclick="editPustakawan(<?= $row['id_pustakawan'] ?>, '<?= htmlspecialchars($row['nama']) ?>', '<?= htmlspecialchars($row['email']) ?>', '<?= htmlspecialchars($row['telepon']) ?>', '<?= htmlspecialchars($row['alamat']) ?>', '<?= $row['tanggal_bergabung'] ?>')">
                                    <i class="fa fa-edit"></i>
                                  </button>
                                  <button type="button" class="btn btn-link btn-danger"
                                          onclick="deletePustakawan(<?= $row['id_pustakawan'] ?>, '<?= htmlspecialchars($row['nama']) ?>')">
                                    <i class="fa fa-times"></i>
                                  </button>
                                </div>
                              </td>
                            </tr>
                          <?php
                            endwhile;
                          else:
                          ?>
                            <tr>
                              <td colspan="8" class="text-center">Tidak ada data pustakawan</td>
                            </tr>
                          <?php endif; ?>
                        </tbody>
                      </table>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Add Pustakawan Modal -->
    <div class="modal fade" id="addPustakawanModal" tabindex="-1" aria-labelledby="addPustakawanModalLabel" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="addPustakawanModalLabel">Tambah Pustakawan</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <form method="POST">
            <div class="modal-body">
              <input type="hidden" name="action" value="add">
              <div class="mb-3">
                <label for="nama" class="form-label">Nama Lengkap</label>
                <input type="text" class="form-control" id="nama" name="nama" required>
              </div>
              <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" class="form-control" id="email" name="email" required>
              </div>
              <div class="mb-3">
                <label for="telepon" class="form-label">Telepon</label>
                <input type="text" class="form-control" id="telepon" name="telepon">
              </div>
              <div class="mb-3">
                <label for="alamat" class="form-label">Alamat</label>
                <textarea class="form-control" id="alamat" name="alamat" rows="3"></textarea>
              </div>
              <div class="mb-3">
                <label for="tanggal_bergabung" class="form-label">Tanggal Bergabung</label>
                <input type="date" class="form-control" id="tanggal_bergabung" name="tanggal_bergabung" required>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Edit Pustakawan Modal -->
    <div class="modal fade" id="editPustakawanModal" tabindex="-1" aria-labelledby="editPustakawanModalLabel" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="editPustakawanModalLabel">Edit Pustakawan</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <form method="POST">
            <div class="modal-body">
              <input type="hidden" name="action" value="edit">
              <input type="hidden" name="id" id="edit_id">
              <div class="mb-3">
                <label for="edit_nama" class="form-label">Nama Lengkap</label>
                <input type="text" class="form-control" id="edit_nama" name="nama" required>
              </div>
              <div class="mb-3">
                <label for="edit_email" class="form-label">Email</label>
                <input type="email" class="form-control" id="edit_email" name="email" required>
              </div>
              <div class="mb-3">
                <label for="edit_telepon" class="form-label">Telepon</label>
                <input type="text" class="form-control" id="edit_telepon" name="telepon">
              </div>
              <div class="mb-3">
                <label for="edit_alamat" class="form-label">Alamat</label>
                <textarea class="form-control" id="edit_alamat" name="alamat" rows="3"></textarea>
              </div>
              <div class="mb-3">
                <label for="edit_tanggal_bergabung" class="form-label">Tanggal Bergabung</label>
                <input type="date" class="form-control" id="edit_tanggal_bergabung" name="tanggal_bergabung" required>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-primary">Update</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Delete Form (Hidden) -->
    <form id="deleteForm" method="POST" style="display: none;">
      <input type="hidden" name="action" value="delete">
      <input type="hidden" name="id" id="delete_id">
    </form>

    <!--   Core JS Files   -->
    <script src="assets/js/core/jquery-3.7.1.min.js"></script>
    <script src="assets/js/core/popper.min.js"></script>
    <script src="assets/js/core/bootstrap.min.js"></script>

    <!-- jQuery Scrollbar -->
    <script src="assets/js/plugin/jquery-scrollbar/jquery.scrollbar.min.js"></script>
    <!-- Datatables -->
    <script src="assets/js/plugin/datatables/datatables.min.js"></script>
    <!-- Sweet Alert -->
    <script src="assets/js/plugin/sweetalert/sweetalert.min.js"></script>
    <!-- Kaiadmin JS -->
    <script src="assets/js/kaiadmin.min.js"></script>

    <script>
      $(document).ready(function () {
        $("#pustakawanTable").DataTable({
          pageLength: 10,
          responsive: true,
          language: {
            url: "//cdn.datatables.net/plug-ins/1.10.25/i18n/Indonesian.json"
          }
        });

        // Set default date to today for add form
        document.getElementById('tanggal_bergabung').value = new Date().toISOString().split('T')[0];
      });

      function editPustakawan(id, nama, email, telepon, alamat, tanggal_bergabung) {
        document.getElementById('edit_id').value = id;
        document.getElementById('edit_nama').value = nama;
        document.getElementById('edit_email').value = email;
        document.getElementById('edit_telepon').value = telepon;
        document.getElementById('edit_alamat').value = alamat;
        document.getElementById('edit_tanggal_bergabung').value = tanggal_bergabung;
      }

      function deletePustakawan(id, nama) {
        swal({
          title: "Hapus Pustakawan?",
          text: "Apakah Anda yakin ingin menghapus pustakawan " + nama + "?",
          type: "warning",
          buttons: {
            cancel: {
              visible: true,
              text: "Batal",
              className: "btn btn-danger"
            },
            confirm: {
              text: "Ya, Hapus",
              className: "btn btn-success"
            }
          }
        }).then((willDelete) => {
          if (willDelete) {
            document.getElementById('delete_id').value = id;
            document.getElementById('deleteForm').submit();
          }
        });
      }
    </script>
  </body>
</html>