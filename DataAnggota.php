<?php
require_once 'koneksi.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $nama = mysqli_real_escape_string($conn, $_POST['nama']);
                $email = mysqli_real_escape_string($conn, $_POST['email']);
                $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $telepon = mysqli_real_escape_string($conn, $_POST['telepon']);
                $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
                $tanggal_daftar = mysqli_real_escape_string($conn, $_POST['tanggal_daftar']);

                // Check if email already exists
                $check_email = mysqli_query($conn, "SELECT id FROM users WHERE email = '$email'");
                if (mysqli_num_rows($check_email) > 0) {
                    $_SESSION['error'] = "Email sudah terdaftar!";
                } else {
                    $query = "INSERT INTO users (nama, email, password, telepon, alamat, tanggal_daftar)
                             VALUES ('$nama', '$email', '$password', '$telepon', '$alamat', '$tanggal_daftar')";

                    if (mysqli_query($conn, $query)) {
                        $_SESSION['success'] = "Anggota berhasil ditambahkan!";
                    } else {
                        $_SESSION['error'] = "Error: " . mysqli_error($conn);
                    }
                }
                break;

            case 'edit':
                $id = intval($_POST['id']);
                $nama = mysqli_real_escape_string($conn, $_POST['nama']);
                $email = mysqli_real_escape_string($conn, $_POST['email']);
                $telepon = mysqli_real_escape_string($conn, $_POST['telepon']);
                $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
                $tanggal_daftar = mysqli_real_escape_string($conn, $_POST['tanggal_daftar']);

                // Check if email already exists for other users
                $check_email = mysqli_query($conn, "SELECT id FROM users WHERE email = '$email' AND id != $id");
                if (mysqli_num_rows($check_email) > 0) {
                    $_SESSION['error'] = "Email sudah digunakan oleh anggota lain!";
                } else {
                    $query = "UPDATE users SET nama='$nama', email='$email', telepon='$telepon',
                             alamat='$alamat', tanggal_daftar='$tanggal_daftar' WHERE id=$id";

                    if (mysqli_query($conn, $query)) {
                        $_SESSION['success'] = "Data anggota berhasil diupdate!";
                    } else {
                        $_SESSION['error'] = "Error: " . mysqli_error($conn);
                    }
                }
                break;

            case 'delete':
                $id = intval($_POST['id']);

                // Check if user has active borrowings
                $check_borrowing = mysqli_query($conn, "SELECT id_peminjaman FROM peminjaman WHERE id_anggota = $id AND status = 'dipinjam'");
                if (mysqli_num_rows($check_borrowing) > 0) {
                    $_SESSION['error'] = "Tidak dapat menghapus anggota yang masih memiliki peminjaman aktif!";
                } else {
                    $query = "DELETE FROM users WHERE id=$id";

                    if (mysqli_query($conn, $query)) {
                        $_SESSION['success'] = "Anggota berhasil dihapus!";
                    } else {
                        $_SESSION['error'] = "Error: " . mysqli_error($conn);
                    }
                }
                break;

            case 'reset_password':
                $id = intval($_POST['id']);
                $new_password = password_hash('123456', PASSWORD_DEFAULT); // Default password

                $query = "UPDATE users SET password='$new_password' WHERE id=$id";

                if (mysqli_query($conn, $query)) {
                    $_SESSION['success'] = "Password berhasil direset ke '123456'!";
                } else {
                    $_SESSION['error'] = "Error: " . mysqli_error($conn);
                }
                break;
        }
        header("Location: DataAnggota.php");
        exit;
    }
}

// Add columns to users table if they don't exist
$columns_to_add = [
    'telepon' => "ALTER TABLE users ADD COLUMN telepon VARCHAR(20) DEFAULT NULL",
    'alamat' => "ALTER TABLE users ADD COLUMN alamat TEXT DEFAULT NULL",
    'tanggal_daftar' => "ALTER TABLE users ADD COLUMN tanggal_daftar DATE DEFAULT NULL"
];

foreach ($columns_to_add as $column => $sql) {
    $check_column = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE '$column'");
    if (mysqli_num_rows($check_column) == 0) {
        mysqli_query($conn, $sql);
    }
}

// Get all members with borrowing statistics
$query = "SELECT u.*,
          COUNT(p.id_peminjaman) as total_peminjaman,
          COUNT(CASE WHEN p.status = 'dipinjam' THEN 1 END) as peminjaman_aktif
          FROM users u
          LEFT JOIN peminjaman p ON u.id = p.id_anggota
          GROUP BY u.id
          ORDER BY u.nama ASC";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Data Anggota - Perpustakaan Digital</title>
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
                <div class="collapse show" id="base">
                  <ul class="nav nav-collapse">
                    <li>
                      <a href="DataBuku.php">
                        <i class="fas fa-list-ul"></i>
                        <span class="sub-item">Data Buku</span>
                      </a>
                    </li>
                    <li>
                      <a href="DataAnggota.php" class="active">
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
                <h3 class="fw-bold mb-3">Data Anggota</h3>
                <h6 class="op-7 mb-2">Kelola data anggota perpustakaan digital</h6>
              </div>
              <div class="ms-md-auto py-2 py-md-0">
                <button class="btn btn-primary btn-round" data-bs-toggle="modal" data-bs-target="#addAnggotaModal">
                  <i class="fa fa-plus"></i> Tambah Anggota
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
                    <h4 class="card-title">Daftar Anggota Perpustakaan</h4>
                  </div>
                  <div class="card-body">
                    <div class="table-responsive">
                      <table id="anggotaTable" class="display table table-striped table-hover">
                        <thead>
                          <tr>
                            <th>No</th>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Telepon</th>
                            <th>Alamat</th>
                            <th>Tanggal Daftar</th>
                            <th>Total Peminjaman</th>
                            <th>Peminjaman Aktif</th>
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
                              <td>
                                <div class="d-flex align-items-center">
                                  <div class="avatar avatar-sm me-2">
                                    <img src="assets/img/profile.jpg" alt="..." class="avatar-img rounded-circle">
                                  </div>
                                  <div>
                                    <strong><?= htmlspecialchars($row['nama']) ?></strong>
                                  </div>
                                </div>
                              </td>
                              <td><?= htmlspecialchars($row['email']) ?></td>
                              <td><?= htmlspecialchars($row['telepon'] ?? '-') ?></td>
                              <td>
                                <span class="text-truncate" style="max-width: 150px; display: inline-block;"
                                      title="<?= htmlspecialchars($row['alamat'] ?? '') ?>">
                                  <?= htmlspecialchars($row['alamat'] ?? '-') ?>
                                </span>
                              </td>
                              <td>
                                <?= $row['tanggal_daftar'] ? date('d/m/Y', strtotime($row['tanggal_daftar'])) : '-' ?>
                              </td>
                              <td>
                                <span class="badge badge-info"><?= $row['total_peminjaman'] ?></span>
                              </td>
                              <td>
                                <?php if ($row['peminjaman_aktif'] > 0): ?>
                                  <span class="badge badge-warning"><?= $row['peminjaman_aktif'] ?></span>
                                <?php else: ?>
                                  <span class="badge badge-success">0</span>
                                <?php endif; ?>
                              </td>
                              <td>
                                <div class="form-button-action">
                                  <button type="button" class="btn btn-link btn-info btn-lg"
                                          onclick="viewAnggota(<?= $row['id'] ?>)" title="Lihat Detail">
                                    <i class="fa fa-eye"></i>
                                  </button>
                                  <button type="button" class="btn btn-link btn-primary btn-lg"
                                          data-bs-toggle="modal" data-bs-target="#editAnggotaModal"
                                          onclick="editAnggota(<?= $row['id'] ?>, '<?= htmlspecialchars($row['nama']) ?>', '<?= htmlspecialchars($row['email']) ?>', '<?= htmlspecialchars($row['telepon'] ?? '') ?>', '<?= htmlspecialchars($row['alamat'] ?? '') ?>', '<?= $row['tanggal_daftar'] ?? '' ?>')"
                                          title="Edit">
                                    <i class="fa fa-edit"></i>
                                  </button>
                                  <button type="button" class="btn btn-link btn-warning btn-lg"
                                          onclick="resetPassword(<?= $row['id'] ?>, '<?= htmlspecialchars($row['nama']) ?>')"
                                          title="Reset Password">
                                    <i class="fa fa-key"></i>
                                  </button>
                                  <button type="button" class="btn btn-link btn-danger btn-lg"
                                          onclick="deleteAnggota(<?= $row['id'] ?>, '<?= htmlspecialchars($row['nama']) ?>', <?= $row['peminjaman_aktif'] ?>)"
                                          title="Hapus">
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
                              <td colspan="9" class="text-center">Tidak ada data anggota</td>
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

    <!-- Add Anggota Modal -->
    <div class="modal fade" id="addAnggotaModal" tabindex="-1" aria-labelledby="addAnggotaModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="addAnggotaModalLabel">Tambah Anggota Baru</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <form method="POST">
            <div class="modal-body">
              <input type="hidden" name="action" value="add">
              <div class="row">
                <div class="col-md-6">
                  <div class="mb-3">
                    <label for="nama" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="nama" name="nama" required>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="mb-3">
                    <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                    <input type="email" class="form-control" id="email" name="email" required>
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-md-6">
                  <div class="mb-3">
                    <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                    <input type="password" class="form-control" id="password" name="password" required>
                    <small class="form-text text-muted">Minimal 6 karakter</small>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="mb-3">
                    <label for="telepon" class="form-label">Telepon</label>
                    <input type="text" class="form-control" id="telepon" name="telepon">
                  </div>
                </div>
              </div>
              <div class="mb-3">
                <label for="alamat" class="form-label">Alamat</label>
                <textarea class="form-control" id="alamat" name="alamat" rows="3"></textarea>
              </div>
              <div class="mb-3">
                <label for="tanggal_daftar" class="form-label">Tanggal Daftar <span class="text-danger">*</span></label>
                <input type="date" class="form-control" id="tanggal_daftar" name="tanggal_daftar" required>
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

    <!-- Edit Anggota Modal -->
    <div class="modal fade" id="editAnggotaModal" tabindex="-1" aria-labelledby="editAnggotaModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="editAnggotaModalLabel">Edit Data Anggota</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <form method="POST">
            <div class="modal-body">
              <input type="hidden" name="action" value="edit">
              <input type="hidden" name="id" id="edit_id">
              <div class="row">
                <div class="col-md-6">
                  <div class="mb-3">
                    <label for="edit_nama" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="edit_nama" name="nama" required>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="mb-3">
                    <label for="edit_email" class="form-label">Email <span class="text-danger">*</span></label>
                    <input type="email" class="form-control" id="edit_email" name="email" required>
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-md-6">
                  <div class="mb-3">
                    <label for="edit_telepon" class="form-label">Telepon</label>
                    <input type="text" class="form-control" id="edit_telepon" name="telepon">
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="mb-3">
                    <label for="edit_tanggal_daftar" class="form-label">Tanggal Daftar</label>
                    <input type="date" class="form-control" id="edit_tanggal_daftar" name="tanggal_daftar">
                  </div>
                </div>
              </div>
              <div class="mb-3">
                <label for="edit_alamat" class="form-label">Alamat</label>
                <textarea class="form-control" id="edit_alamat" name="alamat" rows="3"></textarea>
              </div>
              <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> Password tidak akan berubah. Gunakan tombol "Reset Password" untuk mengubah password.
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

    <!-- View Anggota Modal -->
    <div class="modal fade" id="viewAnggotaModal" tabindex="-1" aria-labelledby="viewAnggotaModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="viewAnggotaModalLabel">Detail Anggota</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <div id="anggotaDetail">
              <!-- Content will be loaded here -->
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Hidden Forms -->
    <form id="deleteForm" method="POST" style="display: none;">
      <input type="hidden" name="action" value="delete">
      <input type="hidden" name="id" id="delete_id">
    </form>

    <form id="resetPasswordForm" method="POST" style="display: none;">
      <input type="hidden" name="action" value="reset_password">
      <input type="hidden" name="id" id="reset_id">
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
        $("#anggotaTable").DataTable({
          pageLength: 10,
          responsive: true,
          language: {
            url: "//cdn.datatables.net/plug-ins/1.10.25/i18n/Indonesian.json"
          }
        });

        // Set default date to today for add form
        document.getElementById('tanggal_daftar').value = new Date().toISOString().split('T')[0];
      });

      function editAnggota(id, nama, email, telepon, alamat, tanggal_daftar) {
        document.getElementById('edit_id').value = id;
        document.getElementById('edit_nama').value = nama;
        document.getElementById('edit_email').value = email;
        document.getElementById('edit_telepon').value = telepon;
        document.getElementById('edit_alamat').value = alamat;
        document.getElementById('edit_tanggal_daftar').value = tanggal_daftar;
      }

      function viewAnggota(id) {
        // Show loading
        document.getElementById('anggotaDetail').innerHTML = '<div class="text-center"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';

        // Show modal
        $('#viewAnggotaModal').modal('show');

        // Fetch member details via AJAX
        fetch('get_anggota_detail.php?id=' + id)
          .then(response => response.text())
          .then(data => {
            document.getElementById('anggotaDetail').innerHTML = data;
          })
          .catch(error => {
            document.getElementById('anggotaDetail').innerHTML = '<div class="alert alert-danger">Error loading data</div>';
          });
      }

      function deleteAnggota(id, nama, peminjaman_aktif) {
        if (peminjaman_aktif > 0) {
          swal({
            title: "Tidak Dapat Menghapus!",
            text: "Anggota " + nama + " masih memiliki " + peminjaman_aktif + " peminjaman aktif.",
            type: "error",
            buttons: {
              confirm: {
                text: "OK",
                className: "btn btn-danger"
              }
            }
          });
          return;
        }

        swal({
          title: "Hapus Anggota?",
          text: "Apakah Anda yakin ingin menghapus anggota " + nama + "?",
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

      function resetPassword(id, nama) {
        swal({
          title: "Reset Password?",
          text: "Password anggota " + nama + " akan direset ke '123456'. Lanjutkan?",
          type: "warning",
          buttons: {
            cancel: {
              visible: true,
              text: "Batal",
              className: "btn btn-danger"
            },
            confirm: {
              text: "Ya, Reset",
              className: "btn btn-warning"
            }
          }
        }).then((willReset) => {
          if (willReset) {
            document.getElementById('reset_id').value = id;
            document.getElementById('resetPasswordForm').submit();
          }
        });
      }
    </script>
  </body>
</html>