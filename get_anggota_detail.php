<?php
require_once 'koneksi.php';

$id = intval($_GET['id'] ?? 0);

if ($id > 0) {
    // Get member details with borrowing statistics
    $query = "SELECT u.*, 
              COUNT(p.id_peminjaman) as total_peminjaman,
              COUNT(CASE WHEN p.status = 'dipinjam' THEN 1 END) as peminjaman_aktif,
              COUNT(CASE WHEN p.status = 'dikembalikan' THEN 1 END) as peminjaman_selesai,
              MAX(p.tanggal_pinjam) as peminjaman_terakhir
              FROM users u 
              LEFT JOIN peminjaman p ON u.id = p.id_anggota 
              WHERE u.id = $id
              GROUP BY u.id";
    
    $result = mysqli_query($conn, $query);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $member = mysqli_fetch_assoc($result);
        
        // Get recent borrowing history
        $history_query = "SELECT p.*, b.judul, b.cover 
                         FROM peminjaman p 
                         JOIN buku b ON p.id_buku = b.id_buku 
                         WHERE p.id_anggota = $id 
                         ORDER BY p.tanggal_pinjam DESC 
                         LIMIT 5";
        $history_result = mysqli_query($conn, $history_query);
        ?>
        
        <div class="row">
            <div class="col-md-4">
                <div class="text-center mb-4">
                    <div class="avatar avatar-xxl">
                        <img src="assets/img/profile.jpg" alt="Profile" class="avatar-img rounded-circle">
                    </div>
                    <h4 class="mt-3"><?= htmlspecialchars($member['nama']) ?></h4>
                    <p class="text-muted"><?= htmlspecialchars($member['email']) ?></p>
                </div>
            </div>
            <div class="col-md-8">
                <h5>Informasi Anggota</h5>
                <table class="table table-borderless">
                    <tr>
                        <td width="30%"><strong>ID Anggota</strong></td>
                        <td>: <?= $member['id'] ?></td>
                    </tr>
                    <tr>
                        <td><strong>Nama Lengkap</strong></td>
                        <td>: <?= htmlspecialchars($member['nama']) ?></td>
                    </tr>
                    <tr>
                        <td><strong>Email</strong></td>
                        <td>: <?= htmlspecialchars($member['email']) ?></td>
                    </tr>
                    <tr>
                        <td><strong>Telepon</strong></td>
                        <td>: <?= htmlspecialchars($member['telepon'] ?? '-') ?></td>
                    </tr>
                    <tr>
                        <td><strong>Alamat</strong></td>
                        <td>: <?= htmlspecialchars($member['alamat'] ?? '-') ?></td>
                    </tr>
                    <tr>
                        <td><strong>Tanggal Daftar</strong></td>
                        <td>: <?= $member['tanggal_daftar'] ? date('d F Y', strtotime($member['tanggal_daftar'])) : '-' ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <hr>

        <div class="row">
            <div class="col-md-3">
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
                                    <h4 class="card-title"><?= $member['total_peminjaman'] ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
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
                                    <p class="card-category">Peminjaman Aktif</p>
                                    <h4 class="card-title"><?= $member['peminjaman_aktif'] ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card card-stats card-round">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-success bubble-shadow-small">
                                    <i class="fas fa-check"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Selesai</p>
                                    <h4 class="card-title"><?= $member['peminjaman_selesai'] ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card card-stats card-round">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-info bubble-shadow-small">
                                    <i class="fas fa-calendar"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Terakhir Pinjam</p>
                                    <h6 class="card-title"><?= $member['peminjaman_terakhir'] ? date('d/m/Y', strtotime($member['peminjaman_terakhir'])) : '-' ?></h6>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($history_result && mysqli_num_rows($history_result) > 0): ?>
        <hr>
        <h5>Riwayat Peminjaman Terbaru</h5>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Buku</th>
                        <th>Tanggal Pinjam</th>
                        <th>Tanggal Kembali</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($history = mysqli_fetch_assoc($history_result)): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <img src="<?= $history['cover'] ?: 'https://via.placeholder.com/40x60?text=No+Cover' ?>" 
                                     class="me-2" style="width: 30px; height: 40px; object-fit: cover;">
                                <span><?= htmlspecialchars($history['judul']) ?></span>
                            </div>
                        </td>
                        <td><?= date('d/m/Y', strtotime($history['tanggal_pinjam'])) ?></td>
                        <td><?= $history['tanggal_kembali'] ? date('d/m/Y', strtotime($history['tanggal_kembali'])) : '-' ?></td>
                        <td>
                            <?php 
                            $badgeClass = [
                                'dipinjam' => 'badge-warning',
                                'dikembalikan' => 'badge-success',
                                'telat' => 'badge-danger'
                            ];
                            ?>
                            <span class="badge <?= $badgeClass[$history['status']] ?? 'badge-secondary' ?>">
                                <?= ucfirst($history['status']) ?>
                            </span>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <hr>
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> Anggota ini belum pernah melakukan peminjaman.
        </div>
        <?php endif; ?>
        
        <?php
    } else {
        echo '<div class="alert alert-danger">Data anggota tidak ditemukan.</div>';
    }
} else {
    echo '<div class="alert alert-danger">ID anggota tidak valid.</div>';
}
?>
