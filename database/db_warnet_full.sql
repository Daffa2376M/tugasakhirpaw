-- Database: `db_warnet` (Struktur + Data Awal Lengkap)
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+07:00";

CREATE DATABASE IF NOT EXISTS `db_warnet` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `db_warnet`;

CREATE TABLE IF NOT EXISTS `user` (
  `id_user` varchar(20) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','member') NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ruangan` (
  `nama_ruangan` varchar(30) NOT NULL,
  `harga_per_jam` int(11) NOT NULL,
  PRIMARY KEY (`nama_ruangan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `komputer` (
  `no_pc` int(11) NOT NULL,
  `nama_ruangan` varchar(30) NOT NULL,
  `status` enum('digunakan','kosong') NOT NULL DEFAULT 'kosong',
  `kondisi` enum('baik','rusak') NOT NULL DEFAULT 'baik',
  PRIMARY KEY (`no_pc`),
  KEY `fk_komputer_ruangan` (`nama_ruangan`),
  CONSTRAINT `fk_komputer_ruangan` FOREIGN KEY (`nama_ruangan`) REFERENCES `ruangan` (`nama_ruangan`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `menu_makanan` (
  `id_makanan` varchar(10) NOT NULL,
  `nama_makanan` varchar(50) NOT NULL,
  `harga` int(11) NOT NULL,
  PRIMARY KEY (`id_makanan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `transaksi_sesi` (
  `id_sesi` int(11) NOT NULL AUTO_INCREMENT,
  `tipe_pelanggan` enum('member','non-member') NOT NULL,
  `id_user` varchar(20) DEFAULT NULL,
  `nama_tamu` varchar(100) DEFAULT NULL,
  `no_pc` int(11) NOT NULL,
  `jam_mulai_main` datetime NOT NULL,
  `total_jam` decimal(5,2) NOT NULL,
  `total_harga` int(11) NOT NULL,
  `status_sesi` enum('aktif','selesai') NOT NULL DEFAULT 'aktif',
  PRIMARY KEY (`id_sesi`),
  KEY `fk_sesi_user` (`id_user`),
  KEY `fk_sesi_komputer` (`no_pc`),
  CONSTRAINT `fk_sesi_komputer` FOREIGN KEY (`no_pc`) REFERENCES `komputer` (`no_pc`) ON UPDATE CASCADE,
  CONSTRAINT `fk_sesi_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pembayaran` (
  `id_pembayaran` int(11) NOT NULL AUTO_INCREMENT,
  `jenis` enum('Billing PC','Makanan') NOT NULL,
  `id_sesi` int(11) DEFAULT NULL,
  `no_pc` int(11) DEFAULT NULL,
  `nominal_makanan` int(11) DEFAULT NULL,
  `waktu_bayar` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_pembayaran`),
  KEY `fk_pembayaran_sesi` (`id_sesi`),
  KEY `fk_pembayaran_komputer` (`no_pc`),
  CONSTRAINT `fk_pembayaran_komputer` FOREIGN KEY (`no_pc`) REFERENCES `komputer` (`no_pc`) ON UPDATE CASCADE,
  CONSTRAINT `fk_pembayaran_sesi` FOREIGN KEY (`id_sesi`) REFERENCES `transaksi_sesi` (`id_sesi`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `user` (`id_user`, `nama`, `password`, `role`) VALUES
('ADM01', 'Admin Warnet', 'admin123', 'admin'),
('MBR01', 'Teq Dusit Anggoro', 'member123', 'member'),
('MBR02', 'Mochammad Daffa', 'member456', 'member');

INSERT IGNORE INTO `ruangan` (`nama_ruangan`, `harga_per_jam`) VALUES
('VIP', 10000),
('Non-VIP', 5000);

INSERT IGNORE INTO `komputer` (`no_pc`, `nama_ruangan`, `status`, `kondisi`) VALUES
(1, 'VIP', 'kosong', 'baik'),
(2, 'VIP', 'kosong', 'baik'),
(3, 'Non-VIP', 'kosong', 'baik'),
(4, 'Non-VIP', 'kosong', 'baik'),
(5, 'Non-VIP', 'kosong', 'baik');

INSERT IGNORE INTO `menu_makanan` (`id_makanan`, `nama_makanan`, `harga`) VALUES
('MK01', 'Indomie Goreng', 8000),
('MK02', 'Nasi Goreng', 12000),
('MK03', 'Es Teh', 3000),
('MK04', 'Kopi', 5000);

COMMIT;
