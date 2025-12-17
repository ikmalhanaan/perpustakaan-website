<?php
require_once 'koneksi.php'; // Tambahkan baris ini agar $conn tersedia

$query = "SELECT p.*, b.judul AS judul_buku, a.nama AS nama_anggota
          FROM peminjaman p
          JOIN buku b ON p.id_buku = b.id_buku
          JOIN anggota a ON p.id_anggota = a.id_anggota
          ORDER BY p.id_peminjaman DESC";
$result = $conn->query($query);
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

              <!-- Menu Koleksi Buku -->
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

              <!-- Menu Transaksi (Active) -->
              <li class="nav-item active">
                <a data-bs-toggle="collapse" href="#sidebarLayouts" aria-expanded="true">
                  <i class="fas fa-exchange-alt"></i>
                  <p>Transaksi</p>
                  <span class="caret"></span>
                </a>
                <div class="collapse show" id="sidebarLayouts">
                  <ul class="nav nav-collapse">
                    <li>
                      <a href="peminjaman.php" class="active">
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
              <a href="index.html" class="logo">
                <img
                  src="assets/img/kaiadmin/logo_light.svg"
                  alt="navbar brand"
                  class="navbar-brand"
                  height="20"
                />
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
          <nav
            class="navbar navbar-header navbar-header-transparent navbar-expand-lg border-bottom">
            <div class="container-fluid">
              <nav
                class="navbar navbar-header-left navbar-expand-lg navbar-form nav-search p-0 d-none d-lg-flex">
                <div class="input-group">
                  <div class="input-group-prepend">
                    <button type="submit" class="btn btn-search pe-1">
                      <i class="fa fa-search search-icon"></i>
                    </button>
                  </div>
                  <input
                    type="text"
                    placeholder="Search ..."
                    class="form-control"
                  />
                </div>
              </nav>

              <ul class="navbar-nav topbar-nav ms-md-auto align-items-center">
                <li
                  class="nav-item topbar-icon dropdown hidden-caret d-flex d-lg-none">
                  <a
                    class="nav-link dropdown-toggle"
                    data-bs-toggle="dropdown"
                    href="#"
                    role="button"
                    aria-expanded="false"
                    aria-haspopup="true">
                    <i class="fa fa-search"></i>
                  </a>
                  <ul class="dropdown-menu dropdown-search animated fadeIn">
                    <form class="navbar-left navbar-form nav-search">
                      <div class="input-group">
                        <input
                          type="text"
                          placeholder="Search ..."
                          class="form-control"
                        />
                      </div>
                    </form>
                  </ul>
                </li>
                <li class="nav-item topbar-user dropdown hidden-caret">
                  <a
                    class="dropdown-toggle profile-pic"
                    data-bs-toggle="dropdown"
                    href="#"
                    aria-expanded="false"
                  >
                    <div class="avatar-sm">
                      <img
                        src="assets/img/profile.jpg"
                        alt="..."
                        class="avatar-img rounded-circle"
                      />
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
                            <img
                              src="assets/img/profile.jpg"
                              alt="image profile"
                              class="avatar-img rounded"
                            />
                          </div>
                          <div class="u-text">
                            <h4>Admin</h4>
                            <p class="text-muted">Admin@gmail.com</p>
                            <a
                              href="profile.html"
                              class="btn btn-xs btn-secondary btn-sm"
                              >View Profile</a
                            >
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
            <title>Daftar Peminjaman</title>
            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
            <style>
                .book-cover {
                    width: 50px;
                    height: 70px;
                    object-fit: cover;
                    cursor: pointer;
                }
                #previewModal {
                    display: none;
                    position: fixed;
                    top: 0;
                    left: 0;
                    width: 100%;
                    height: 100%;
                    background: rgba(0,0,0,0.8);
                    z-index: 9999;
                    justify-content: center;
                    align-items: center;
                }
                #previewImage {
                    max-width: 90%;
                    max-height: 90%;
                    border-radius: 10px;
                }
                .close-preview {
                    position: absolute;
                    top: 20px;
                    right: 30px;
                    font-size: 30px;
                    color: white;
                    cursor: pointer;
                }
            </style>
        </head>
        <body>
          <div class="container">
            <div class="page-inner">
                <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
                    <div>
                        <h3 class="fw-bold mb-3">Daftar Peminjaman Buku</h3>
                        <h6 class="op-7 mb-2">Kelola data peminjaman perpustakaan digital</h6>
                    </div>
                    <div class="ms-md-auto py-2 py-md-0">
                        <button class="btn btn-primary btn-round" data-bs-toggle="modal" data-bs-target="#tambahPeminjaman">
                            <i class="fa fa-plus"></i> Tambah Peminjaman
                        </button>
                    </div>
                </div>

                <table class="table table-bordered">
                    <thead class="table-dark">
                        <tr>
                            <th>No</th>
                            <th>Buku</th>
                            <th>Anggota</th>
                            <th>Tanggal Pinjam</th>
                            <th>Tanggal Kembali</th>
                            <th>Status</th>
                            <th>Denda</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                          <?php
                          require_once 'koneksi.php';

                          $query = "SELECT p.id_peminjaman, b.judul as judul_buku, b.cover,
                                    u.nama as nama_anggota, p.tanggal_pinjam, p.tanggal_kembali,
                                    p.status, p.denda
                                    FROM peminjaman p
                                    JOIN buku b ON p.id_buku = b.id_buku
                                    JOIN users u ON p.id_anggota = u.id
                                    ORDER BY p.tanggal_pinjam DESC";

                          $result = $conn->query($query);
                          $no = 1;

                          while ($row = $result->fetch_assoc()):
                          ?>
                          <tr>
                              <td><?= $no++ ?></td>
                              <td>
                                  <div class="d-flex align-items-center">
                                      <img src="<?= $row['cover'] ?: 'https://via.placeholder.com/50x70?text=No+Cover' ?>"
                                          class="book-cover me-2"
                                          alt="Cover Buku"
                                          onclick="showPreview('<?= $row['cover'] ?: 'https://via.placeholder.com/500x700?text=No+Cover' ?>')">
                                      <span><?= htmlspecialchars($row['judul_buku']) ?></span>
                                  </div>
                              </td>
                              <td><?= htmlspecialchars($row['nama_anggota']) ?></td>
                              <td><?= date('d M Y', strtotime($row['tanggal_pinjam'])) ?></td>
                              <td><?= $row['tanggal_kembali'] ? date('d M Y', strtotime($row['tanggal_kembali'])) : '-' ?></td>
                              <td>
                                  <?php
                                  $badgeClass = [
                                      'dipinjam' => 'bg-warning text-dark',
                                      'dikembalikan' => 'bg-success',
                                      'telat' => 'bg-danger',
                                      'hilang' => 'bg-dark'
                                  ];
                                  ?>
                                  <span class="badge <?= $badgeClass[$row['status']] ?>">
                                      <?= ucfirst($row['status']) ?>
                                  </span>
                              </td>
                              <td><?= $row['denda'] ? 'Rp ' . number_format($row['denda'], 0, ',', '.') : '-' ?></td>
                              <td>
                                  <div class="btn-group">
                                      <a href="edit_peminjaman.php?id=<?= $row['id_peminjaman'] ?>" class="btn btn-sm btn-info">Edit</a>
                                      <a href="hapus_peminjaman.php?id=<?= $row['id_peminjaman'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin hapus?')">Hapus</a>
                                      <?php if ($row['status'] == 'dipinjam'): ?>
                                          <button class="btn btn-sm btn-success" onclick="kembalikanBuku(<?= $row['id_peminjaman'] ?>)">Kembalikan</button>
                                      <?php endif; ?>
                                  </div>
                              </td>
                          </tr>
                          <?php endwhile; ?>
                      </tbody>
                  </table>

                  <!-- Pagination -->
                  <nav aria-label="Page navigation">
                      <ul class="pagination justify-content-center mt-4">
                          <li class="page-item disabled">
                              <a class="page-link" href="#" tabindex="-1">Previous</a>
                          </li>
                          <li class="page-item active"><a class="page-link" href="#">1</a></li>
                          <li class="page-item"><a class="page-link" href="#">2</a></li>
                          <li class="page-item"><a class="page-link" href="#">3</a></li>
                          <li class="page-item">
                              <a class="page-link" href="#">Next</a>
                          </li>
                      </ul>
                  </nav>
              </div>

              <!-- Modal Preview Cover Buku -->
              <div id="previewModal">
                  <span class="close-preview" onclick="closePreview()">&times;</span>
                  <img id="previewImage" src="">
              </div>

              <!-- Modal Tambah Peminjaman -->
              <div class="modal fade" id="tambahPeminjaman" tabindex="-1" aria-labelledby="tambahPeminjamanLabel" aria-hidden="true">
                  <div class="modal-dialog">
                      <div class="modal-content">
                          <div class="modal-header">
                              <h5 class="modal-title" id="tambahPeminjamanLabel">Tambah Peminjaman</h5>
                              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                          </div>
                          <form action="proses_peminjaman.php" method="POST">
                              <div class="modal-body">
                                  <div class="mb-3">
                                      <label for="id_anggota" class="form-label">Anggota</label>
                                      <select class="form-select" id="id_anggota" name="id_anggota" required>
                                          <option value="" selected disabled>Pilih Anggota</option>
                                          <?php
                                          $anggota = $conn->query("SELECT id, nama FROM users ORDER BY nama");
                                          while ($row = $anggota->fetch_assoc()):
                                          ?>
                                          <option value="<?= $row['id'] ?>"><?= htmlspecialchars($row['nama']) ?></option>
                                          <?php endwhile; ?>
                                      </select>
                                  </div>
                                  <div class="mb-3">
                                      <label for="id_buku" class="form-label">Buku</label>
                                      <select class="form-select" id="id_buku" name="id_buku" required>
                                          <option value="" selected disabled>Pilih Buku</option>
                                          <?php
                                          $buku = $conn->query("SELECT id_buku, judul FROM buku WHERE status = 'tersedia' ORDER BY judul");
                                          while ($row = $buku->fetch_assoc()):
                                          ?>
                                          <option value="<?= $row['id_buku'] ?>"><?= htmlspecialchars($row['judul']) ?></option>
                                          <?php endwhile; ?>
                                      </select>
                                  </div>
                                  <div class="mb-3">
                                      <label for="tanggal_pinjam" class="form-label">Tanggal Pinjam</label>
                                      <input type="date" class="form-control" id="tanggal_pinjam" name="tanggal_pinjam"
                                            value="<?= date('Y-m-d') ?>" required>
                                  </div>
                                  <div class="mb-3">
                                      <label for="tanggal_kembali" class="form-label">Tanggal Kembali</label>
                                      <input type="date" class="form-control" id="tanggal_kembali" name="tanggal_kembali"
                                            value="<?= date('Y-m-d', strtotime('+7 days')) ?>" required>
                                  </div>
                              </div>
                              <div class="modal-footer">
                                  <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                  <button type="submit" class="btn btn-primary" name="submit">Simpan</button>
                              </div>
                          </form>
                      </div>
                  </div>
              </div>

              <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
              <script>
                  function showPreview(src) {
                      document.getElementById("previewImage").src = src;
                      document.getElementById("previewModal").style.display = "flex";
                  }

                  function closePreview() {
                      document.getElementById("previewModal").style.display = "none";
                  }

                  function kembalikanBuku(id_peminjaman) {
                      if (confirm('Apakah Anda yakin ingin mengembalikan buku ini?')) {
                          window.location.href = 'proses_pengembalian.php?id=' + id_peminjaman;
                      }
                  }

                  // Close modal when clicking outside the image
                  document.getElementById('previewModal').addEventListener('click', function(e) {
                      if (e.target === this) {
                          closePreview();
                      }
                  });
              </script>
          </body>
          </html>
        </div>
        <!-- End Main Panel -->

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
