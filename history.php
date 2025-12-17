<?php
require_once 'koneksi.php';

// Get filter parameters
$filter_status = $_GET['status'] ?? 'all';
$filter_period = $_GET['period'] ?? 'all';
$filter_member = $_GET['member'] ?? '';
$filter_book = $_GET['book'] ?? '';
$search = $_GET['search'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Build WHERE clause for filters
$where_conditions = [];

if ($filter_status != 'all') {
    $where_conditions[] = "p.status = '$filter_status'";
}

if ($filter_period != 'all') {
    switch ($filter_period) {
        case 'today':
            $where_conditions[] = "DATE(p.tanggal_pinjam) = CURDATE()";
            break;
        case 'week':
            $where_conditions[] = "p.tanggal_pinjam >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
            break;
        case 'month':
            $where_conditions[] = "p.tanggal_pinjam >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
            break;
        case 'year':
            $where_conditions[] = "p.tanggal_pinjam >= DATE_SUB(CURDATE(), INTERVAL 365 DAY)";
            break;
    }
}

if ($date_from && $date_to) {
    $where_conditions[] = "DATE(p.tanggal_pinjam) BETWEEN '$date_from' AND '$date_to'";
}

if ($filter_member) {
    $member_escaped = mysqli_real_escape_string($conn, $filter_member);
    $where_conditions[] = "u.nama LIKE '%$member_escaped%'";
}

if ($filter_book) {
    $book_escaped = mysqli_real_escape_string($conn, $filter_book);
    $where_conditions[] = "b.judul LIKE '%$book_escaped%'";
}

if ($search) {
    $search_escaped = mysqli_real_escape_string($conn, $search);
    $where_conditions[] = "(b.judul LIKE '%$search_escaped%' OR u.nama LIKE '%$search_escaped%' OR b.penulis LIKE '%$search_escaped%')";
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get overall statistics
$stats_query = "SELECT
    COUNT(*) as total_transaksi,
    COUNT(CASE WHEN status = 'dikembalikan' THEN 1 END) as total_selesai,
    COUNT(CASE WHEN status = 'dipinjam' THEN 1 END) as masih_aktif,
    COUNT(CASE WHEN status = 'telat' THEN 1 END) as terlambat,
    SUM(CASE WHEN status IN ('dikembalikan', 'telat') THEN denda ELSE 0 END) as total_denda,
    COUNT(DISTINCT id_anggota) as total_peminjam_unik,
    COUNT(DISTINCT id_buku) as total_buku_dipinjam,
    AVG(CASE WHEN status = 'dikembalikan' THEN DATEDIFF(tanggal_kembali, tanggal_pinjam) END) as rata_hari_pinjam
    FROM peminjaman p
    JOIN buku b ON p.id_buku = b.id_buku
    JOIN users u ON p.id_anggota = u.id
    $where_clause";

$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);

// Get detailed transaction history
$query = "SELECT p.*, b.judul, b.penulis, b.cover, u.nama as nama_anggota,
          CASE
            WHEN p.status = 'dikembalikan' THEN DATEDIFF(p.tanggal_kembali, p.tanggal_pinjam)
            ELSE DATEDIFF(CURDATE(), p.tanggal_pinjam)
          END as lama_pinjam,
          CASE
            WHEN p.status = 'dipinjam' AND DATEDIFF(CURDATE(), p.tanggal_pinjam) > 7 THEN 'Terlambat'
            WHEN p.status = 'dikembalikan' AND DATEDIFF(p.tanggal_kembali, p.tanggal_pinjam) > 7 THEN 'Dikembalikan Terlambat'
            WHEN p.status = 'dikembalikan' THEN 'Tepat Waktu'
            WHEN p.status = 'dipinjam' THEN 'Masih Dipinjam'
            ELSE 'Status Lain'
          END as keterangan_waktu
          FROM peminjaman p
          JOIN buku b ON p.id_buku = b.id_buku
          JOIN users u ON p.id_anggota = u.id
          $where_clause
          ORDER BY p.tanggal_pinjam DESC";

$result = mysqli_query($conn, $query);

// Get monthly transaction statistics for chart
$monthly_stats = [];
for ($i = 11; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $month_query = "SELECT
        COUNT(*) as total,
        COUNT(CASE WHEN status = 'dikembalikan' THEN 1 END) as dikembalikan,
        COUNT(CASE WHEN status = 'dipinjam' THEN 1 END) as dipinjam,
        COUNT(CASE WHEN status = 'telat' THEN 1 END) as telat
        FROM peminjaman
        WHERE DATE_FORMAT(tanggal_pinjam, '%Y-%m') = '$month'";

    $month_result = mysqli_query($conn, $month_query);
    $month_data = mysqli_fetch_assoc($month_result);

    $monthly_stats[] = [
        'month' => date('M Y', strtotime("-$i months")),
        'total' => $month_data['total'] ?? 0,
        'dikembalikan' => $month_data['dikembalikan'] ?? 0,
        'dipinjam' => $month_data['dipinjam'] ?? 0,
        'telat' => $month_data['telat'] ?? 0
    ];
}

// Get top borrowers
$top_borrowers_query = "SELECT u.nama, COUNT(*) as total_pinjam,
                       COUNT(CASE WHEN p.status = 'dikembalikan' THEN 1 END) as selesai,
                       COUNT(CASE WHEN p.status = 'dipinjam' THEN 1 END) as aktif
                       FROM peminjaman p
                       JOIN users u ON p.id_anggota = u.id
                       GROUP BY u.id, u.nama
                       ORDER BY total_pinjam DESC
                       LIMIT 5";
$top_borrowers = mysqli_query($conn, $top_borrowers_query);

// Get most borrowed books
$top_books_query = "SELECT b.judul, b.penulis, COUNT(*) as total_dipinjam,
                   COUNT(CASE WHEN p.status = 'dikembalikan' THEN 1 END) as selesai
                   FROM peminjaman p
                   JOIN buku b ON p.id_buku = b.id_buku
                   GROUP BY b.id_buku, b.judul, b.penulis
                   ORDER BY total_dipinjam DESC
                   LIMIT 5";
$top_books = mysqli_query($conn, $top_books_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Riwayat Transaksi - Perpustakaan Digital</title>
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
                      <a href="pengembalian.php">
                        <i class="fas fa-undo-alt"></i>
                        <span class="sub-item">Pengembalian</span>
                      </a>
                    </li>
                    <li>
                      <a href="history.php" class="active">
                        <i class="fas fa-history"></i>
                        <span class="sub-item">Riwayat Transaksi</span>
                      </a>
                    </li>
                  </ul>
                </div>
              </li>

              <!-- Menu Laporan -->
              <li class="nav-item">
                <a data-bs-toggle="collapse" href="#reports">
                  <i class="fas fa-chart-bar"></i>
                  <p>Laporan</p>
                  <span class="caret"></span>
                </a>
                <div class="collapse" id="reports">
                  <ul class="nav nav-collapse">
                    <li>
                      <a href="books.php">
                        <i class="fas fa-book"></i>
                        <span class="sub-item">Laporan Buku</span>
                      </a>
                    </li>
                    <li>
                      <a href="transactions.php">
                        <i class="fas fa-exchange-alt"></i>
                        <span class="sub-item">Laporan Transaksi</span>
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
                <h3 class="fw-bold mb-3">Riwayat Transaksi</h3>
                <h6 class="op-7 mb-2">Riwayat lengkap semua transaksi peminjaman dan pengembalian buku</h6>
              </div>
              <div class="ms-md-auto py-2 py-md-0">
                <button class="btn btn-success btn-round" onclick="exportHistory()">
                  <i class="fa fa-download"></i> Export Riwayat
                </button>
                <button class="btn btn-info btn-round ms-2" onclick="printHistory()">
                  <i class="fa fa-print"></i> Cetak Laporan
                </button>
              </div>
            </div>

            <!-- Statistics Cards -->
            <div class="row">
              <div class="col-sm-6 col-lg-3">
                <div class="card card-stats card-round">
                  <div class="card-body">
                    <div class="row align-items-center">
                      <div class="col-icon">
                        <div class="icon-big text-center icon-primary bubble-shadow-small">
                          <i class="fas fa-exchange-alt"></i>
                        </div>
                      </div>
                      <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                          <p class="card-category">Total Transaksi</p>
                          <h4 class="card-title"><?= number_format($stats['total_transaksi'] ?? 0) ?></h4>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-sm-6 col-lg-3">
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
                          <p class="card-category">Transaksi Selesai</p>
                          <h4 class="card-title"><?= number_format($stats['total_selesai'] ?? 0) ?></h4>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-sm-6 col-lg-3">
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
                          <p class="card-category">Masih Aktif</p>
                          <h4 class="card-title"><?= number_format($stats['masih_aktif'] ?? 0) ?></h4>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-sm-6 col-lg-3">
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

            <!-- Chart and Analytics Section -->
            <div class="row mt-4">
              <div class="col-md-8">
                <div class="card">
                  <div class="card-header">
                    <div class="card-title">Trend Transaksi (12 Bulan Terakhir)</div>
                  </div>
                  <div class="card-body">
                    <canvas id="transactionTrendChart" width="400" height="150"></canvas>
                  </div>
                </div>
              </div>
              <div class="col-md-4">
                <div class="card">
                  <div class="card-header">
                    <div class="card-title">Statistik Tambahan</div>
                  </div>
                  <div class="card-body">
                    <div class="d-flex justify-content-between mb-3">
                      <span>Peminjam Unik:</span>
                      <strong><?= number_format($stats['total_peminjam_unik'] ?? 0) ?></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-3">
                      <span>Buku Dipinjam:</span>
                      <strong><?= number_format($stats['total_buku_dipinjam'] ?? 0) ?></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-3">
                      <span>Rata-rata Hari Pinjam:</span>
                      <strong><?= round($stats['rata_hari_pinjam'] ?? 0, 1) ?> hari</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                      <span>Tingkat Pengembalian:</span>
                      <strong>
                        <?php
                        $return_rate = $stats['total_transaksi'] > 0 ?
                                      ($stats['total_selesai'] / $stats['total_transaksi']) * 100 : 0;
                        echo round($return_rate, 1) . '%';
                        ?>
                      </strong>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Top Lists Section -->
            <div class="row mt-4">
              <div class="col-md-6">
                <div class="card">
                  <div class="card-header">
                    <div class="card-title">Top 5 Peminjam Aktif</div>
                  </div>
                  <div class="card-body">
                    <div class="table-responsive">
                      <table class="table table-sm">
                        <thead>
                          <tr>
                            <th>Nama</th>
                            <th>Total</th>
                            <th>Selesai</th>
                            <th>Aktif</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php if ($top_borrowers && mysqli_num_rows($top_borrowers) > 0): ?>
                            <?php while ($borrower = mysqli_fetch_assoc($top_borrowers)): ?>
                            <tr>
                              <td><?= htmlspecialchars($borrower['nama']) ?></td>
                              <td><span class="badge badge-primary"><?= $borrower['total_pinjam'] ?></span></td>
                              <td><span class="badge badge-success"><?= $borrower['selesai'] ?></span></td>
                              <td><span class="badge badge-warning"><?= $borrower['aktif'] ?></span></td>
                            </tr>
                            <?php endwhile; ?>
                          <?php else: ?>
                            <tr>
                              <td colspan="4" class="text-center">Tidak ada data</td>
                            </tr>
                          <?php endif; ?>
                        </tbody>
                      </table>
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="card">
                  <div class="card-header">
                    <div class="card-title">Top 5 Buku Terpopuler</div>
                  </div>
                  <div class="card-body">
                    <div class="table-responsive">
                      <table class="table table-sm">
                        <thead>
                          <tr>
                            <th>Judul Buku</th>
                            <th>Penulis</th>
                            <th>Dipinjam</th>
                            <th>Selesai</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php if ($top_books && mysqli_num_rows($top_books) > 0): ?>
                            <?php while ($book = mysqli_fetch_assoc($top_books)): ?>
                            <tr>
                              <td>
                                <div style="max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"
                                     title="<?= htmlspecialchars($book['judul']) ?>">
                                  <?= htmlspecialchars($book['judul']) ?>
                                </div>
                              </td>
                              <td>
                                <small><?= htmlspecialchars($book['penulis']) ?></small>
                              </td>
                              <td><span class="badge badge-info"><?= $book['total_dipinjam'] ?></span></td>
                              <td><span class="badge badge-success"><?= $book['selesai'] ?></span></td>
                            </tr>
                            <?php endwhile; ?>
                          <?php else: ?>
                            <tr>
                              <td colspan="4" class="text-center">Tidak ada data</td>
                            </tr>
                          <?php endif; ?>
                        </tbody>
                      </table>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Advanced Filters -->
            <div class="row mt-4">
              <div class="col-md-12">
                <div class="card">
                  <div class="card-header">
                    <div class="card-title">Filter Riwayat Transaksi</div>
                  </div>
                  <div class="card-body">
                    <form method="GET" class="row g-3">
                      <div class="col-md-2">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
                          <option value="all" <?= $filter_status == 'all' ? 'selected' : '' ?>>Semua Status</option>
                          <option value="dikembalikan" <?= $filter_status == 'dikembalikan' ? 'selected' : '' ?>>Dikembalikan</option>
                          <option value="dipinjam" <?= $filter_status == 'dipinjam' ? 'selected' : '' ?>>Dipinjam</option>
                          <option value="telat" <?= $filter_status == 'telat' ? 'selected' : '' ?>>Terlambat</option>
                        </select>
                      </div>
                      <div class="col-md-2">
                        <label for="period" class="form-label">Periode</label>
                        <select class="form-select" id="period" name="period">
                          <option value="all" <?= $filter_period == 'all' ? 'selected' : '' ?>>Semua Periode</option>
                          <option value="today" <?= $filter_period == 'today' ? 'selected' : '' ?>>Hari Ini</option>
                          <option value="week" <?= $filter_period == 'week' ? 'selected' : '' ?>>7 Hari Terakhir</option>
                          <option value="month" <?= $filter_period == 'month' ? 'selected' : '' ?>>30 Hari Terakhir</option>
                          <option value="year" <?= $filter_period == 'year' ? 'selected' : '' ?>>1 Tahun Terakhir</option>
                        </select>
                      </div>
                      <div class="col-md-2">
                        <label for="date_from" class="form-label">Dari Tanggal</label>
                        <input type="date" class="form-control" id="date_from" name="date_from" value="<?= $date_from ?>">
                      </div>
                      <div class="col-md-2">
                        <label for="date_to" class="form-label">Sampai Tanggal</label>
                        <input type="date" class="form-control" id="date_to" name="date_to" value="<?= $date_to ?>">
                      </div>
                      <div class="col-md-3">
                        <label for="search" class="form-label">Cari</label>
                        <input type="text" class="form-control" id="search" name="search"
                               placeholder="Judul buku, nama anggota, atau penulis..." value="<?= htmlspecialchars($search) ?>">
                      </div>
                      <div class="col-md-1">
                        <label class="form-label">&nbsp;</label>
                        <div class="d-grid">
                          <button type="submit" class="btn btn-primary">
                            <i class="fa fa-search"></i>
                          </button>
                        </div>
                      </div>
                    </form>
                    <?php if ($filter_status != 'all' || $filter_period != 'all' || $search || $date_from || $date_to): ?>
                    <div class="mt-3">
                      <a href="history.php" class="btn btn-secondary btn-sm">
                        <i class="fa fa-times"></i> Reset Filter
                      </a>
                      <span class="ms-2 text-muted">
                        Menampilkan hasil filter:
                        <?php if ($result): ?>
                          <?= mysqli_num_rows($result) ?> transaksi ditemukan
                        <?php endif; ?>
                      </span>
                    </div>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            </div>

            <!-- Transaction History Table -->
            <div class="row mt-4">
              <div class="col-md-12">
                <div class="card">
                  <div class="card-header">
                    <h4 class="card-title">Detail Riwayat Transaksi</h4>
                  </div>
                  <div class="card-body">
                    <div class="table-responsive">
                      <table id="historyTable" class="display table table-striped table-hover">
                        <thead>
                          <tr>
                            <th>No</th>
                            <th>ID Transaksi</th>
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
                                <span class="badge badge-secondary">#<?= str_pad($row['id_peminjaman'], 4, '0', STR_PAD_LEFT) ?></span>
                              </td>
                              <td>
                                <div class="d-flex align-items-center">
                                  <img src="<?= $row['cover'] ?: 'https://via.placeholder.com/40x60?text=No+Cover' ?>"
                                       class="me-2" style="width: 30px; height: 40px; object-fit: cover;">
                                  <div>
                                    <div style="max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"
                                         title="<?= htmlspecialchars($row['judul']) ?>">
                                      <strong><?= htmlspecialchars($row['judul']) ?></strong>
                                    </div>
                                    <small class="text-muted"><?= htmlspecialchars($row['penulis']) ?></small>
                                  </div>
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
                                    'telat' => 'badge-danger'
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
                                    'Terlambat' => 'text-danger',
                                    'Masih Dipinjam' => 'text-info'
                                ];
                                ?>
                                <span class="<?= $keteranganClass[$row['keterangan_waktu']] ?? '' ?>">
                                  <?= $row['keterangan_waktu'] ?>
                                </span>
                              </td>
                              <td>
                                <?= $row['denda'] ? 'Rp ' . number_format($row['denda'], 0, ',', '.') : '-' ?>
                              </td>
                              <td>
                                <div class="form-button-action">
                                  <button type="button" class="btn btn-link btn-info btn-lg"
                                          onclick="viewTransactionDetail(<?= $row['id_peminjaman'] ?>)"
                                          title="Lihat Detail">
                                    <i class="fa fa-eye"></i>
                                  </button>
                                  <button type="button" class="btn btn-link btn-primary btn-lg"
                                          onclick="printTransaction(<?= $row['id_peminjaman'] ?>)"
                                          title="Cetak">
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
                              <td colspan="11" class="text-center">Tidak ada data riwayat transaksi</td>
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
        $("#historyTable").DataTable({
          pageLength: 15,
          responsive: true,
          order: [[0, 'desc']], // Sort by transaction ID descending
          language: {
            url: "//cdn.datatables.net/plug-ins/1.10.25/i18n/Indonesian.json"
          },
          columnDefs: [
            { orderable: false, targets: [10] } // Disable sorting for action column
          ]
        });

        // Initialize Transaction Trend Chart
        const ctx = document.getElementById('transactionTrendChart').getContext('2d');
        const transactionChart = new Chart(ctx, {
          type: 'line',
          data: {
            labels: [<?php foreach($monthly_stats as $stat) echo "'".$stat['month']."',"; ?>],
            datasets: [{
              label: 'Total Transaksi',
              data: [<?php foreach($monthly_stats as $stat) echo $stat['total'].","; ?>],
              borderColor: '#177dff',
              backgroundColor: 'rgba(23, 125, 255, 0.1)',
              borderWidth: 2,
              fill: true,
              tension: 0.4
            }, {
              label: 'Dikembalikan',
              data: [<?php foreach($monthly_stats as $stat) echo $stat['dikembalikan'].","; ?>],
              borderColor: '#28a745',
              backgroundColor: 'rgba(40, 167, 69, 0.1)',
              borderWidth: 2,
              fill: false,
              tension: 0.4
            }, {
              label: 'Masih Dipinjam',
              data: [<?php foreach($monthly_stats as $stat) echo $stat['dipinjam'].","; ?>],
              borderColor: '#ffc107',
              backgroundColor: 'rgba(255, 193, 7, 0.1)',
              borderWidth: 2,
              fill: false,
              tension: 0.4
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: false,
            scales: {
              y: {
                beginAtZero: true,
                grid: {
                  display: true,
                  color: 'rgba(0,0,0,0.1)'
                }
              },
              x: {
                grid: {
                  display: false
                }
              }
            },
            plugins: {
              legend: {
                position: 'top'
              },
              tooltip: {
                mode: 'index',
                intersect: false
              }
            },
            interaction: {
              mode: 'nearest',
              axis: 'x',
              intersect: false
            }
          }
        });

        // Auto-fill date range when period is selected
        $('#period').change(function() {
          const period = $(this).val();
          const today = new Date();
          let fromDate = '';
          let toDate = today.toISOString().split('T')[0];

          switch(period) {
            case 'today':
              fromDate = toDate;
              break;
            case 'week':
              fromDate = new Date(today.getTime() - 7 * 24 * 60 * 60 * 1000).toISOString().split('T')[0];
              break;
            case 'month':
              fromDate = new Date(today.getTime() - 30 * 24 * 60 * 60 * 1000).toISOString().split('T')[0];
              break;
            case 'year':
              fromDate = new Date(today.getTime() - 365 * 24 * 60 * 60 * 1000).toISOString().split('T')[0];
              break;
            default:
              fromDate = '';
              toDate = '';
          }

          $('#date_from').val(fromDate);
          $('#date_to').val(toDate);
        });
      });

      function viewTransactionDetail(id) {
        // You can implement a detailed transaction view modal here
        swal({
          title: "Detail Transaksi",
          text: "Fitur detail transaksi akan segera tersedia",
          type: "info",
          buttons: {
            confirm: {
              text: "OK",
              className: "btn btn-info"
            }
          }
        });
      }

      function printTransaction(id) {
        // Open print transaction in new window
        window.open('print_transaction.php?id=' + id, '_blank', 'width=800,height=600');
      }

      function exportHistory() {
        // Get current filter parameters
        const params = new URLSearchParams(window.location.search);
        params.set('export', 'excel');

        // Create download link
        const link = document.createElement('a');
        link.href = 'export_history.php?' + params.toString();
        link.download = 'riwayat_transaksi.xlsx';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);

        swal("Export", "File riwayat transaksi sedang diunduh...", "success");
      }

      function printHistory() {
        // Get current filter parameters for print
        const params = new URLSearchParams(window.location.search);
        params.set('print', '1');

        // Open print view in new window
        window.open('print_history.php?' + params.toString(), '_blank', 'width=1000,height=700');
      }

      // Auto-refresh data every 5 minutes
      setInterval(function() {
        if (!document.hidden) {
          location.reload();
        }
      }, 300000); // 5 minutes
    </script>
  </body>
</html>