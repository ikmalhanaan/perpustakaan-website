-- SQL script to create pustakawan table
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

-- Insert some sample data
INSERT INTO `pustakawan` (`nama`, `email`, `telepon`, `alamat`, `tanggal_bergabung`, `status`) VALUES
('Ahmad Pustakawan', 'ahmad@perpustakaan.com', '081234567890', 'Jl. Perpustakaan No. 1', '2023-01-15', 'aktif'),
('Siti Librarian', 'siti@perpustakaan.com', '081234567891', 'Jl. Buku Raya No. 2', '2023-03-20', 'aktif'),
('Budi Pengelola', 'budi@perpustakaan.com', '081234567892', 'Jl. Ilmu Pengetahuan No. 3', '2023-06-10', 'aktif');
