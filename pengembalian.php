<?php
require_once 'koneksi.php';

// Handle return book action
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'return_book') {
        $id_peminjaman = intval($_POST['id_peminjaman']);
        $tanggal_kembali = date('Y-m-d');
        $denda = intval($_POST['denda'] ?? 0);

        $query = "UPDATE peminjaman SET
                  status = 'dikembalikan',
                  tanggal_kembali = '$tanggal_kembali',
                  denda = $denda
                  WHERE id_peminjaman = $id_peminjaman";

        if (mysqli_query($conn, $query)) {
            // Update book status to available
            $book_query = "UPDATE buku b
                          JOIN peminjaman p ON b.id_buku = p.id_buku
                          SET b.status = 'tersedia'
                          WHERE p.id_peminjaman = $id_peminjaman";
            mysqli_query($conn, $book_query);

            $_SESSION['success'] = "Buku berhasil dikembalikan!";
        } else {
            $_SESSION['error'] = "Error: " . mysqli_error($conn);
        }
        header("Location: pengembalian.php");
        exit;
    }

    if ($_POST['action'] == 'mark_lost') {
        $id_peminjaman = intval($_POST['id_peminjaman']);
        $denda_hilang = intval($_POST['denda_hilang'] ?? 0);
        $tanggal_kembali = date('Y-m-d');

        $query = "UPDATE peminjaman SET
                  status = 'hilang',
                  tanggal_kembali = '$tanggal_kembali',
                  denda = $denda_hilang
                  WHERE id_peminjaman = $id_peminjaman";

        if (mysqli_query($conn, $query)) {
            // Update book status to lost
            $book_query = "UPDATE buku b
                          JOIN peminjaman p ON b.id_buku = p.id_buku
                          SET b.status = 'hilang'
                          WHERE p.id_peminjaman = $id_peminjaman";
            mysqli_query($conn, $book_query);

            $_SESSION['success'] = "Buku telah ditandai sebagai hilang!";
        } else {
            $_SESSION['error'] = "Error: " . mysqli_error($conn);
        }
        header("Location: pengembalian.php");
        exit;
    }
}

// Get filter parameters
$filter_status = $_GET['status'] ?? 'all';
$filter_month = $_GET['month'] ?? date('Y-m');
$search = $_GET['search'] ?? '';

// Build WHERE clause for filters
$where_conditions = [];
if ($filter_status != 'all') {
    $where_conditions[] = "p.status = '$filter_status'";
}
if ($filter_month) {
    $where_conditions[] = "DATE_FORMAT(p.tanggal_pinjam, '%Y-%m') = '$filter_month'";
}
if ($search) {
    $search_escaped = mysqli_real_escape_string($conn, $search);
    $where_conditions[] = "(b.judul LIKE '%$search_escaped%' OR u.nama LIKE '%$search_escaped%')";
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get return statistics
$stats_query = "SELECT
    COUNT(*) as total_peminjaman,
    COUNT(CASE WHEN status = 'dikembalikan' THEN 1 END) as total_dikembalikan,
    COUNT(CASE WHEN status = 'dipinjam' THEN 1 END) as masih_dipinjam,
    COUNT(CASE WHEN status = 'telat' THEN 1 END) as telat,
    COUNT(CASE WHEN status = 'hilang' THEN 1 END) as hilang,
    SUM(CASE WHEN status IN ('dikembalikan', 'hilang') THEN denda ELSE 0 END) as total_denda,
    AVG(DATEDIFF(tanggal_kembali, tanggal_pinjam)) as rata_hari_pinjam
    FROM peminjaman p
    JOIN buku b ON p.id_buku = b.id_buku
    JOIN users u ON p.id_anggota = u.id";

$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);

// Get detailed return data
$query = "SELECT p.*, b.judul, b.cover, u.nama as nama_anggota,
          DATEDIFF(COALESCE(p.tanggal_kembali, CURDATE()), p.tanggal_pinjam) as lama_pinjam,
          CASE
            WHEN p.status = 'dipinjam' AND DATEDIFF(CURDATE(), p.tanggal_pinjam) > 7 THEN 'Telat Melakukan Pengembalian'
            WHEN p.status = 'dipinjam' THEN 'Masih Dipinjam'
            WHEN p.status = 'dikembalikan' AND DATEDIFF(p.tanggal_kembali, p.tanggal_pinjam) > 7 THEN 'Dikembalikan Terlambat'
            WHEN p.status = 'dikembalikan' THEN 'Tepat Waktu'
            WHEN p.status = 'hilang' THEN 'Buku Hilang'
            WHEN p.status = 'telat' THEN 'Telat Melakukan Pengembalian'
            ELSE 'Status Lain'
          END as keterangan
          FROM peminjaman p
          JOIN buku b ON p.id_buku = b.id_buku
          JOIN users u ON p.id_anggota = u.id
          $where_clause
          ORDER BY p.tanggal_pinjam DESC";

$result = mysqli_query($conn, $query);

// Get monthly return statistics for chart
$monthly_stats = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $month_query = "SELECT
        COUNT(CASE WHEN status = 'dikembalikan' THEN 1 END) as dikembalikan,
        COUNT(CASE WHEN status = 'dipinjam' THEN 1 END) as belum_kembali,
        COUNT(CASE WHEN status = 'hilang' THEN 1 END) as hilang
        FROM peminjaman
        WHERE DATE_FORMAT(tanggal_pinjam, '%Y-%m') = '$month'";

    $month_result = mysqli_query($conn, $month_query);
    $month_data = mysqli_fetch_assoc($month_result);

    $monthly_stats[] = [
        'month' => date('M Y', strtotime("-$i months")),
        'dikembalikan' => $month_data['dikembalikan'] ?? 0,
        'belum_kembali' => $month_data['belum_kembali'] ?? 0,
        'hilang' => $month_data['hilang'] ?? 0
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Laporan Pengembalian - Perpustakaan Digital</title>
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
                      <a href="peminjaman.php">
                        <i class="fas fa-hand-holding"></i>
                        <span class="sub-item">Peminjaman</span>
                      </a>
                    </li>
                    <li>
                      <a href="pengembalian.php" class="active">
                        <i class="fas fa-undo-alt"></i>
                        <span class="sub-item">Pengembalian</span>
                      </a>
                    </li>
                  </ul>
                </div>
              </li><!--  -->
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
                <h3 class="fw-bold mb-3">Laporan Pengembalian Buku</h3>
                <h6 class="op-7 mb-2">Laporan dan statistik pengembalian buku perpustakaan</h6>
              </div>
              <div class="ms-md-auto py-2 py-md-0">
                <button class="btn btn-success btn-round" onclick="exportReport()">
                  <i class="fa fa-download"></i> Export Laporan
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

            <!-- Statistics Cards -->
            <div class="row">
              <div class="col-sm-6 col-lg-2-4">
                <div class="card card-stats card-round">
                  <div class="card-body">
                    <div class="row align-items-center">
                      <div class="col-icon">
                        <div class="icon-big text-center icon-primary bubble-shadow-small">
                          <i class="fas fa-book"></i>
                        </div>
                      </div>
                      <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                          <p class="card-category">Total Peminjaman</p>
                          <h4 class="card-title"><?= number_format($stats['total_peminjaman'] ?? 0) ?></h4>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-sm-6 col-lg-2-4">
                <div class="card card-stats card-round">
                  <div class="card-body">
                    <div class="row align-items-center">
                      <div class="col-icon">
                        <div class="icon-big text-center icon-success bubble-shadow-small">
                          <i class="fas fa-check-circle"></i>
                        </div>
                      </div>
                      <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                          <p class="card-category">Sudah Dikembalikan</p>
                          <h4 class="card-title"><?= number_format($stats['total_dikembalikan'] ?? 0) ?></h4>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-sm-6 col-lg-2-4">
                <div class="card card-stats card-round">
                  <div class="card-body">
                    <div class="row align-items-center">
                      <div class="col-icon">
                        <div class="icon-big text-center icon-warning bubble-shadow-small">
                          <i class="fas fa-clock"></i>
                        </div>
                      </div>
                      <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                          <p class="card-category">Masih Dipinjam</p>
                          <h4 class="card-title"><?= number_format($stats['masih_dipinjam'] ?? 0) ?></h4>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-sm-6 col-lg-2-4">
                <div class="card card-stats card-round">
                  <div class="card-body">
                    <div class="row align-items-center">
                      <div class="col-icon">
                        <div class="icon-big text-center icon-secondary bubble-shadow-small">
                          <i class="fas fa-exclamation-triangle"></i>
                        </div>
                      </div>
                      <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                          <p class="card-category">Buku Hilang</p>
                          <h4 class="card-title"><?= number_format($stats['hilang'] ?? 0) ?></h4>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-sm-6 col-lg-2-4">
                <div class="card card-stats card-round">
                  <div class="card-body">
                    <div class="row align-items-center">
                      <div class="col-icon">
                        <div class="icon-big text-center icon-danger bubble-shadow-small">
                          <i class="fas fa-money-bill"></i>
                        </div>
                      </div>
                      <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                          <p class="card-category">Total Denda</p>
                          <h4 class="card-title">Rp <?= number_format($stats['total_denda'] ?? 0, 0, ',', '.') ?></h4>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Chart Section -->
            <div class="row mt-4">
              <div class="col-md-12">
                <div class="card">
                  <div class="card-header">
                    <div class="card-title">Statistik Pengembalian (6 Bulan Terakhir)</div>
                  </div>
                  <div class="card-body">
                    <canvas id="returnStatsChart" width="400" height="100"></canvas>
                  </div>
                </div>
              </div>
            </div>

            <!-- Filters -->
            <div class="row mt-4">
              <div class="col-md-12">
                <div class="card">
                  <div class="card-header">
                    <div class="card-title">Filter Laporan</div>
                  </div>
                  <div class="card-body">
                    <form method="GET" class="row g-3">
                      <div class="col-md-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
                          <option value="all" <?= $filter_status == 'all' ? 'selected' : '' ?>>Semua Status</option>
                          <option value="dikembalikan" <?= $filter_status == 'dikembalikan' ? 'selected' : '' ?>>Sudah Dikembalikan</option>
                          <option value="dipinjam" <?= $filter_status == 'dipinjam' ? 'selected' : '' ?>>Masih Dipinjam</option>
                          <option value="telat" <?= $filter_status == 'telat' ? 'selected' : '' ?>>Terlambat</option>
                          <option value="hilang" <?= $filter_status == 'hilang' ? 'selected' : '' ?>>Buku Hilang</option>
                        </select>
                      </div>
                      <div class="col-md-3">
                        <label for="month" class="form-label">Bulan</label>
                        <input type="month" class="form-control" id="month" name="month" value="<?= $filter_month ?>">
                      </div>
                      <div class="col-md-4">
                        <label for="search" class="form-label">Cari Buku/Anggota</label>
                        <input type="text" class="form-control" id="search" name="search"
                               placeholder="Masukkan judul buku atau nama anggota..." value="<?= htmlspecialchars($search) ?>">
                      </div>
                      <div class="col-md-2">
                        <label class="form-label">&nbsp;</label>
                        <div class="d-grid">
                          <button type="submit" class="btn btn-primary">
                            <i class="fa fa-search"></i> Filter
                          </button>
                        </div>
                      </div>
                    </form>
                    <?php if ($filter_status != 'all' || $filter_month != date('Y-m') || $search): ?>
                    <div class="mt-3">
                      <a href="pengembalian.php" class="btn btn-secondary btn-sm">
                        <i class="fa fa-times"></i> Reset Filter
                      </a>
                    </div>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            </div>

            <!-- Data Table -->
            <div class="row mt-4">
              <div class="col-md-12">
                <div class="card">
                  <div class="card-header">
                    <h4 class="card-title">Detail Laporan Pengembalian</h4>
                  </div>
                  <div class="card-body">
                    <div class="table-responsive">
                      <table id="returnTable" class="display table table-striped table-hover">
                        <thead>
                          <tr>
                            <th>No</th>
                            <th>Buku</th>
                            <th>Anggota</th>
                            <th>Tgl Pinjam</th>
                            <th>Tgl Kembali</th>
                            <th>Lama Pinjam</th>
                            <th>Status</th>
                            <th>Keterangan</th>
                            <th>Denda</th>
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
                                  <img src="<?= $row['cover'] ?: 'https://via.placeholder.com/40x60?text=No+Cover' ?>"
                                       class="me-2" style="width: 30px; height: 40px; object-fit: cover;">
                                  <span><?= htmlspecialchars($row['judul']) ?></span>
                                </div>
                              </td>
                              <td><?= htmlspecialchars($row['nama_anggota']) ?></td>
                              <td><?= date('d/m/Y', strtotime($row['tanggal_pinjam'])) ?></td>
                              <td>
                                <?= $row['tanggal_kembali'] ? date('d/m/Y', strtotime($row['tanggal_kembali'])) : '-' ?>
                              </td>
                              <td>
                                <span class="badge badge-info"><?= $row['lama_pinjam'] ?> hari</span>
                              </td>
                              <td>
                                <?php
                                $badgeClass = [
                                    'dipinjam' => 'badge-warning',
                                    'dikembalikan' => 'badge-success',
                                    'telat' => 'badge-danger',
                                    'hilang' => 'badge-dark'
                                ];
                                ?>
                                <span class="badge <?= $badgeClass[$row['status']] ?? 'badge-secondary' ?>">
                                  <?= ucfirst($row['status']) ?>
                                </span>
                              </td>
                              <td>
                                <?php
                                $keteranganClass = [
                                    'Tepat Waktu' => 'text-success',
                                    'Dikembalikan Terlambat' => 'text-warning',
                                    'Telat Melakukan Pengembalian' => 'text-danger',
                                    'Masih Dipinjam' => 'text-info',
                                    'Buku Hilang' => 'text-dark'
                                ];
                                ?>
                                <span class="<?= $keteranganClass[$row['keterangan']] ?? '' ?>">
                                  <?= $row['keterangan'] ?>
                                </span>
                              </td>
                              <td>
                                <?php if ($row['status'] == 'hilang'): ?>
                                  <span class="text-danger">
                                    Rp <?= number_format($row['denda'], 0, ',', '.') ?>
                                    <small>(Denda Hilang)</small>
                                  </span>
                                <?php else: ?>
                                  <?= $row['denda'] ? 'Rp ' . number_format($row['denda'], 0, ',', '.') : '-' ?>
                                <?php endif; ?>
                              </td>
                              <td>
                                <div class="form-button-action">
                                  <?php if ($row['status'] == 'dipinjam'): ?>
                                    <button type="button" class="btn btn-link btn-success btn-lg"
                                            onclick="returnBook(<?= $row['id_peminjaman'] ?>, '<?= htmlspecialchars($row['judul']) ?>', <?= $row['lama_pinjam'] ?>)"
                                            title="Kembalikan Buku">
                                      <i class="fa fa-check"></i>
                                    </button>
                                    <button type="button" class="btn btn-link btn-danger btn-lg"
                                            onclick="markLost(<?= $row['id_peminjaman'] ?>, '<?= htmlspecialchars($row['judul']) ?>')"
                                            title="Tandai Hilang">
                                      <i class="fa fa-exclamation-triangle"></i>
                                    </button>
                                  <?php else: ?>
                                    <button type="button" class="btn btn-link btn-info btn-lg"
                                            onclick="viewDetail(<?= $row['id_peminjaman'] ?>)"
                                            title="Lihat Detail">
                                      <i class="fa fa-eye"></i>
                                    </button>
                                  <?php endif; ?>
                                  <button type="button" class="btn btn-link btn-primary btn-lg"
                                          onclick="printReceipt(<?= $row['id_peminjaman'] ?>)"
                                          title="Cetak Bukti">
                                    <i class="fa fa-print"></i>
                                  </button>
                                </div>
                              </td>
                            </tr>
                          <?php
                            endwhile;
                          else:
                          ?>
                            <tr>
                              <td colspan="10" class="text-center">Tidak ada data pengembalian</td>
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

    <!-- Return Book Modal -->
    <div class="modal fade" id="returnBookModal" tabindex="-1" aria-labelledby="returnBookModalLabel" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="returnBookModalLabel">Kembalikan Buku</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <form method="POST">
            <div class="modal-body">
              <input type="hidden" name="action" value="return_book">
              <input type="hidden" name="id_peminjaman" id="return_id_peminjaman">

              <div class="alert alert-info">
                <i class="fas fa-info-circle"></i>
                <strong>Buku:</strong> <span id="return_book_title"></span><br>
                <strong>Lama Dipinjam:</strong> <span id="return_duration"></span> hari
              </div>

              <div class="mb-3">
                <label for="return_denda" class="form-label">Denda (jika ada)</label>
                <div class="input-group">
                  <span class="input-group-text">Rp</span>
                  <input type="number" class="form-control" id="return_denda" name="denda" value="0" min="0">
                </div>
                <small class="form-text text-muted">Masukkan jumlah denda jika buku dikembalikan terlambat</small>
              </div>

              <div class="mb-3">
                <label for="return_notes" class="form-label">Catatan (opsional)</label>
                <textarea class="form-control" id="return_notes" name="notes" rows="3"
                          placeholder="Catatan kondisi buku atau keterangan lainnya..."></textarea>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-success">Kembalikan Buku</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Mark Lost Modal -->
    <div class="modal fade" id="markLostModal" tabindex="-1" aria-labelledby="markLostModalLabel" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="markLostModalLabel">Tandai Buku Hilang</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <form method="POST">
            <div class="modal-body">
              <input type="hidden" name="action" value="mark_lost">
              <input type="hidden" name="id_peminjaman" id="lost_id_peminjaman">

              <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i>
                <strong>Buku:</strong> <span id="lost_book_title"></span><br>
                <strong>Peringatan:</strong> Buku akan ditandai sebagai hilang dan tidak dapat dikembalikan.
              </div>

              <div class="mb-3">
                <label for="lost_denda" class="form-label">Denda Penggantian Buku <span class="text-danger">*</span></label>
                <div class="input-group">
                  <span class="input-group-text">Rp</span>
                  <input type="number" class="form-control" id="lost_denda" name="denda_hilang" value="50000" min="0" required>
                </div>
                <small class="form-text text-muted">Masukkan jumlah denda penggantian untuk buku yang hilang</small>
              </div>

              <div class="mb-3">
                <label for="lost_notes" class="form-label">Keterangan</label>
                <textarea class="form-control" id="lost_notes" name="notes" rows="3"
                          placeholder="Keterangan mengenai kehilangan buku..."></textarea>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-danger">Tandai Hilang</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!--   Core JS Files   -->
    <script src="assets/js/core/jquery-3.7.1.min.js"></script>
    <script src="assets/js/core/popper.min.js"></script>
    <script src="assets/js/core/bootstrap.min.js"></script>

    <!-- jQuery Scrollbar -->
    <script src="assets/js/plugin/jquery-scrollbar/jquery.scrollbar.min.js"></script>
    <!-- Chart.js -->
    <script src="assets/js/plugin/chart.js/chart.min.js"></script>
    <!-- Datatables -->
    <script src="assets/js/plugin/datatables/datatables.min.js"></script>
    <!-- Sweet Alert -->
    <script src="assets/js/plugin/sweetalert/sweetalert.min.js"></script>
    <!-- Kaiadmin JS -->
    <script src="assets/js/kaiadmin.min.js"></script>

    <script>
      $(document).ready(function () {
        // Initialize DataTable
        $("#returnTable").DataTable({
          pageLength: 10,
          responsive: true,
          language: {
            url: "//cdn.datatables.net/plug-ins/1.10.25/i18n/Indonesian.json"
          }
        });

        // Initialize Chart
        const ctx = document.getElementById('returnStatsChart').getContext('2d');
        const returnChart = new Chart(ctx, {
          type: 'bar',
          data: {
            labels: [<?php foreach($monthly_stats as $stat) echo "'".$stat['month']."',"; ?>],
            datasets: [{
              label: 'Dikembalikan',
              data: [<?php foreach($monthly_stats as $stat) echo $stat['dikembalikan'].","; ?>],
              backgroundColor: '#28a745',
              borderColor: '#28a745',
              borderWidth: 1
            }, {
              label: 'Belum Kembali',
              data: [<?php foreach($monthly_stats as $stat) echo $stat['belum_kembali'].","; ?>],
              backgroundColor: '#ffc107',
              borderColor: '#ffc107',
              borderWidth: 1
            }, {
              label: 'Hilang',
              data: [<?php foreach($monthly_stats as $stat) echo $stat['hilang'].","; ?>],
              backgroundColor: '#6c757d',
              borderColor: '#6c757d',
              borderWidth: 1
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: false,
            scales: {
              y: {
                beginAtZero: true
              }
            },
            plugins: {
              legend: {
                position: 'top'
              }
            }
          }
        });
      });

      function returnBook(id, title, duration) {
        document.getElementById('return_id_peminjaman').value = id;
        document.getElementById('return_book_title').textContent = title;
        document.getElementById('return_duration').textContent = duration;

        // Calculate fine if overdue (more than 7 days)
        if (duration > 7) {
          const overdueDays = duration - 7;
          const fine = overdueDays * 1000; // Rp 1000 per day
          document.getElementById('return_denda').value = fine;
        } else {
          document.getElementById('return_denda').value = 0;
        }

        $('#returnBookModal').modal('show');
      }

      function markLost(id, title) {
        document.getElementById('lost_id_peminjaman').value = id;
        document.getElementById('lost_book_title').textContent = title;

        $('#markLostModal').modal('show');
      }

      function viewDetail(id) {
        // You can implement a detailed view modal here
        swal("Info", "Fitur detail akan segera tersedia", "info");
      }

      function printReceipt(id) {
        // Open print receipt in new window
        window.open('print_receipt.php?id=' + id, '_blank', 'width=800,height=600');
      }

      function exportReport() {
        // Get current filter parameters
        const params = new URLSearchParams(window.location.search);
        params.set('export', 'excel');

        // Create download link
        const link = document.createElement('a');
        link.href = 'export_return_report.php?' + params.toString();
        link.download = 'laporan_pengembalian.xlsx';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
      }
    </script>
  </body>
</html>