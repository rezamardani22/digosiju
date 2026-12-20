-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 15, 2026 at 01:18 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_digosiju`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(80) NOT NULL,
  `image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `image`) VALUES
(1, 'Dimsum', NULL),
(3, 'MINUMAN', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `contacts`
--

CREATE TABLE `contacts` (
  `id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `email` varchar(120) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `expenses`
--

CREATE TABLE `expenses` (
  `id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `note` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `total` decimal(12,2) NOT NULL,
  `status` enum('pending','confirmed','processing','ready','shipped','completed','cancelled') DEFAULT 'pending',
  `payment_method` varchar(50) DEFAULT NULL,
  `payment_status` enum('unpaid','paid') DEFAULT 'unpaid',
  `delivery_method` varchar(50) DEFAULT NULL,
  `delivery_cost` decimal(12,2) DEFAULT 0.00,
  `address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `note` text DEFAULT NULL,
  `discount` decimal(12,2) DEFAULT 0.00,
  `voucher_code` varchar(30) DEFAULT NULL,
  `dest_lat` decimal(10,7) DEFAULT NULL,
  `dest_lng` decimal(10,7) DEFAULT NULL,
  `payment_proof` varchar(255) DEFAULT NULL,
  `payment_proof_at` datetime DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `courier_name` varchar(80) DEFAULT NULL,
  `courier_phone` varchar(30) DEFAULT NULL,
  `courier_token` varchar(64) DEFAULT NULL,
  `courier_lat` decimal(10,7) DEFAULT NULL,
  `courier_lng` decimal(10,7) DEFAULT NULL,
  `courier_updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `total`, `status`, `payment_method`, `payment_status`, `delivery_method`, `delivery_cost`, `address`, `created_at`, `note`, `discount`, `voucher_code`, `dest_lat`, `dest_lng`, `payment_proof`, `payment_proof_at`, `paid_at`, `courier_name`, `courier_phone`, `courier_token`, `courier_lat`, `courier_lng`, `courier_updated_at`) VALUES
(2, 2, 20500.00, 'completed', 'DANA', 'paid', 'COD', 10000.00, '333', '2026-10-13 15:48:31', NULL, 0.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(3, 2, 24000.00, 'completed', 'Transfer Bank', 'paid', 'Pickup', 0.00, 'JL BANDUNG 2', '2026-11-23 02:43:06', NULL, 0.00, NULL, NULL, NULL, NULL, NULL, '2026-11-24 09:35:40', NULL, NULL, NULL, NULL, NULL, NULL),
(4, 2, 12000.00, 'cancelled', 'COD', 'unpaid', 'Pickup', 0.00, 'Ambil sendiri (pickup)', '2026-11-24 02:31:09', 'bayakin saus nya', 0.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(5, 2, 28000.00, 'confirmed', 'DANA', 'paid', 'Antar', 10000.00, 'Jl bumur 2,bekasi', '2026-11-24 04:38:06', '', 0.00, NULL, NULL, NULL, 'proof_5_244d7ff963e91549.png', '2026-11-24 11:43:27', '2026-11-29 21:27:15', NULL, NULL, NULL, NULL, NULL, NULL),
(6, 2, 24300.00, 'ready', 'DANA', 'paid', 'Pickup', 0.00, 'Ambil sendiri (pickup)', '2026-11-29 14:22:38', 'extra saus plis', 2700.00, 'DIGO10', NULL, NULL, 'proof_6_f70ff9e3a0bcd298.png', '2026-11-29 21:23:17', '2026-11-29 21:25:14', NULL, NULL, NULL, NULL, NULL, NULL),
(7, 3, 25000.00, 'confirmed', 'QRIS', 'unpaid', 'Antar', 10000.00, 'jl mmm mmm mmm', '2026-11-29 14:31:14', 'lebih kering sampai dalam', 0.00, NULL, NULL, NULL, 'proof_7_74d9890c63198b2e.png', '2026-11-29 21:31:30', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(8, 3, 31600.00, 'cancelled', 'QRIS', 'unpaid', 'Antar', 10000.00, 'LONDON EESDSDSDS', '2026-11-30 02:29:25', 'GG', 2400.00, 'DIGO10', -6.2949844, 106.8617394, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(9, 3, 28000.00, 'cancelled', 'DANA', 'unpaid', 'Antar', 10000.00, 'jl mmm mmm mmm', '2026-11-30 02:34:13', 'bayakin saus nya', 0.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(10, 3, 28000.00, 'pending', 'QRIS', 'unpaid', 'Antar', 10000.00, 'jl mmm mmm mmm', '2026-11-30 02:37:26', 'extra saus plis', 0.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(11, 3, 22000.00, 'completed', 'QRIS', 'paid', 'Antar', 10000.00, 'jl mmm mmm mmm', '2026-11-30 02:37:52', 'bayakin saus nya', 0.00, NULL, NULL, NULL, 'proof_11_d9e96f4253ea63d8.png', '2026-11-30 09:38:15', '2026-11-30 09:39:01', 'alpin', '08808080', '33078019a8a0ca3d277dcd1a3cefdd6a', NULL, NULL, NULL),
(12, 2, 34300.00, 'completed', 'DANA', 'paid', 'Antar', 10000.00, 'Jl bumur 2,bekasi', '2026-12-15 02:44:28', 'extra saus plis', 2700.00, 'DIGO10', NULL, NULL, 'proof_12_9d242863843c2068.png', '2026-12-15 09:45:07', '2026-12-15 09:47:19', NULL, NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `qty` int(11) NOT NULL,
  `price` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `qty`, `price`, `subtotal`) VALUES
(2, 2, 3, 3, 3500.00, 10500.00),
(3, 3, 9, 2, 12000.00, 24000.00),
(4, 4, 9, 1, 12000.00, 12000.00),
(5, 5, 8, 1, 18000.00, 18000.00),
(6, 6, 3, 1, 15000.00, 15000.00),
(7, 6, 9, 1, 12000.00, 12000.00),
(8, 7, 3, 1, 15000.00, 15000.00),
(9, 8, 7, 2, 12000.00, 24000.00),
(10, 9, 8, 1, 18000.00, 18000.00),
(11, 10, 8, 1, 18000.00, 18000.00),
(12, 11, 9, 1, 12000.00, 12000.00),
(13, 12, 3, 1, 15000.00, 15000.00),
(14, 12, 7, 1, 12000.00, 12000.00);

-- --------------------------------------------------------

--
-- Table structure for table `order_status_logs`
--

CREATE TABLE `order_status_logs` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `status` varchar(30) NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_status_logs`
--

INSERT INTO `order_status_logs` (`id`, `order_id`, `status`, `note`, `created_at`) VALUES
(1, 4, 'pending', 'Pesanan dibuat', '2026-11-24 02:31:09'),
(2, 4, 'cancelled', 'Dibatalkan oleh pelanggan', '2026-11-24 02:34:08'),
(3, 3, 'paid', 'Pembayaran diverifikasi admin', '2026-11-24 02:35:40'),
(4, 5, 'pending', 'Pesanan dibuat', '2026-11-24 04:38:07'),
(5, 5, 'proof', 'Bukti pembayaran diunggah, menunggu verifikasi', '2026-11-24 04:43:27'),
(6, 5, 'confirmed', 'Status diubah admin: Dikonfirmasi', '2026-11-24 04:44:20'),
(7, 6, 'pending', 'Pesanan dibuat', '2026-11-29 14:22:41'),
(8, 6, 'proof', 'Bukti pembayaran diunggah, menunggu verifikasi', '2026-11-29 14:23:17'),
(9, 6, 'processing', 'Status diubah admin: Diproses', '2026-11-29 14:25:10'),
(10, 6, 'paid', 'Pembayaran diverifikasi admin', '2026-11-29 14:25:14'),
(11, 6, 'ready', 'Status diubah admin: Siap diambil', '2026-11-29 14:25:35'),
(12, 5, 'paid', 'Pembayaran diverifikasi admin', '2026-11-29 14:27:15'),
(13, 7, 'pending', 'Pesanan dibuat', '2026-11-29 14:31:14'),
(14, 7, 'proof', 'Bukti pembayaran diunggah, menunggu verifikasi', '2026-11-29 14:31:30'),
(15, 7, 'confirmed', 'Status diubah admin: Dikonfirmasi', '2026-11-29 14:32:24'),
(16, 8, 'pending', 'Pesanan dibuat', '2026-11-30 02:29:25'),
(17, 8, 'cancelled', 'Dibatalkan oleh pelanggan', '2026-11-30 02:33:48'),
(18, 9, 'pending', 'Pesanan dibuat', '2026-11-30 02:34:13'),
(19, 9, 'cancelled', 'Dibatalkan oleh pelanggan', '2026-11-30 02:37:12'),
(20, 10, 'pending', 'Pesanan dibuat', '2026-11-30 02:37:26'),
(21, 11, 'pending', 'Pesanan dibuat', '2026-11-30 02:37:52'),
(22, 11, 'proof', 'Bukti pembayaran diunggah, menunggu verifikasi', '2026-11-30 02:38:15'),
(23, 11, 'confirmed', 'Status diubah admin: Dikonfirmasi', '2026-11-30 02:38:46'),
(24, 11, 'completed', 'Status diubah admin: Selesai', '2026-11-30 02:38:54'),
(25, 11, 'paid', 'Pembayaran diverifikasi admin', '2026-11-30 02:39:01'),
(26, 11, 'courier', 'Kurir ditugaskan: alpin', '2026-11-30 02:39:22'),
(27, 12, 'pending', 'Pesanan dibuat', '2026-12-15 02:44:28'),
(28, 12, 'proof', 'Bukti pembayaran diunggah, menunggu verifikasi', '2026-12-15 02:45:07'),
(29, 12, 'paid', 'Pembayaran diverifikasi admin', '2026-12-15 02:47:19'),
(30, 12, 'confirmed', 'Pesanan dikonfirmasi', '2026-12-15 02:47:19'),
(31, 12, 'completed', 'Status diubah admin: Selesai', '2026-12-15 02:47:26');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `method` varchar(50) DEFAULT NULL,
  `amount` decimal(12,2) DEFAULT NULL,
  `status` enum('pending','paid','failed') DEFAULT 'pending',
  `paid_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `order_id`, `method`, `amount`, `status`, `paid_at`) VALUES
(2, 2, 'DANA', 20500.00, 'paid', '2026-10-13 22:53:34'),
(3, 3, 'Transfer Bank', 24000.00, 'paid', '2026-11-24 09:35:40'),
(4, 4, 'COD', 12000.00, 'failed', NULL),
(5, 5, 'DANA', 28000.00, 'paid', '2026-11-29 21:27:15'),
(6, 6, 'DANA', 24300.00, 'paid', '2026-11-29 21:25:14'),
(7, 7, 'QRIS', 25000.00, 'pending', NULL),
(8, 8, 'QRIS', 31600.00, 'failed', NULL),
(9, 9, 'DANA', 28000.00, 'failed', NULL),
(10, 10, 'QRIS', 28000.00, 'pending', NULL),
(11, 11, 'QRIS', 22000.00, 'paid', '2026-11-30 09:39:01'),
(12, 12, 'DANA', 34300.00, 'paid', '2026-12-15 09:47:19');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `name` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(12,2) NOT NULL,
  `stock` int(11) DEFAULT 0,
  `min_stock` int(11) DEFAULT 5,
  `image` varchar(255) DEFAULT NULL,
  `active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `category_id`, `name`, `description`, `price`, `stock`, `min_stock`, `image`, `active`, `created_at`) VALUES
(3, 1, 'Dimsum Goreng Isi Keju', 'Dimsum goreng renyah di luar dengan isian keju yang lumer di dalam. Gurih dan creamy, cocok jadi camilan favorit semua usia.', 15000.00, 19, 5, 'dimsum.jpg', 1, '2026-10-07 13:49:57'),
(7, 1, 'Dimsun OG', 'Dimsum klasik dengan isian gurih dan bumbu seimbang, digoreng sampai keemasan. Pilihan aman untuk yang suka rasa sederhana.', 12000.00, 9, 5, 'dimsum-original.jpeg', 1, '2026-10-14 04:15:52'),
(8, 1, 'Dimsum Udang', 'Isian udang yang kenyal dan manis alami, dengan kulit renyah saat digoreng. Rasa seafood yang ringan tapi terasa.', 18000.00, 8, 5, 'dimsum-udang.jpeg', 1, '2026-10-14 04:16:43'),
(9, 1, 'Dimsum Ayam', 'Isian ayam cincang yang juicy dan berbumbu gurih, dibungkus kulit tipis yang digoreng garing. Pas untuk teman santai atau lauk praktis.', 12000.00, 8, 5, 'dimsum-ayam.jpeg', 1, '2026-10-14 04:23:17');

-- --------------------------------------------------------

--
-- Table structure for table `stock_logs`
--

CREATE TABLE `stock_logs` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `type` enum('in','out','adjustment') NOT NULL,
  `qty` int(11) NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `stock_logs`
--

INSERT INTO `stock_logs` (`id`, `product_id`, `type`, `qty`, `note`, `created_at`) VALUES
(2, 3, 'out', 3, 'Penjualan #2', '2026-10-13 15:48:31'),
(3, 9, 'out', 2, 'Penjualan #3', '2026-11-23 02:43:06'),
(4, 9, 'out', 1, 'Penjualan #4', '2026-11-24 02:31:09'),
(5, 9, 'in', 1, 'Pembatalan #4', '2026-11-24 02:34:08'),
(6, 8, 'out', 1, 'Penjualan #5', '2026-11-24 04:38:07'),
(7, 3, 'out', 1, 'Penjualan #6', '2026-11-29 14:22:38'),
(8, 9, 'out', 1, 'Penjualan #6', '2026-11-29 14:22:38'),
(9, 3, 'out', 1, 'Penjualan #7', '2026-11-29 14:31:14'),
(10, 7, 'out', 2, 'Penjualan #8', '2026-11-30 02:29:25'),
(11, 7, 'in', 2, 'Pembatalan #8', '2026-11-30 02:33:48'),
(12, 8, 'out', 1, 'Penjualan #9', '2026-11-30 02:34:13'),
(13, 8, 'in', 1, 'Pembatalan #9', '2026-11-30 02:37:12'),
(14, 8, 'out', 1, 'Penjualan #10', '2026-11-30 02:37:26'),
(15, 9, 'out', 1, 'Penjualan #11', '2026-11-30 02:37:52'),
(16, 9, 'adjustment', -9995, 'Penyesuaian dari form produk', '2026-11-30 03:18:01'),
(17, 9, 'in', 4, 'Penambahan stok manual', '2026-12-15 02:15:30'),
(18, 3, 'out', 1, 'Penjualan #12', '2026-12-15 02:44:28'),
(19, 7, 'out', 1, 'Penjualan #12', '2026-12-15 02:44:28'),
(20, 9, 'in', 3, 'Penambahan stok manual', '2026-12-15 02:52:48');

-- --------------------------------------------------------

--
-- Table structure for table `testimonials`
--

CREATE TABLE `testimonials` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `rating` tinyint(4) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `testimonials`
--

INSERT INTO `testimonials` (`id`, `user_id`, `rating`, `message`, `active`, `created_at`) VALUES
(1, 2, 5, 'PENGALAMAN KU BAGUS', 1, '2026-10-14 03:40:56'),
(2, 3, 4, 'Enak juga', 1, '2026-11-29 14:29:37');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(120) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','customer') DEFAULT 'customer',
  `phone` varchar(30) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `phone`, `address`, `created_at`) VALUES
(1, 'Administrator', 'admin@digosiju.test', '$2y$12$znLzICVZazBAS6iXm.HsUO9Fv2A8IHFz/CYBF7bk0Kgw/wTUtUgNG', 'admin', NULL, NULL, '2026-10-05 12:50:09'),
(2, 'Reza Mardani', 'rezasamlekom@gmail.com', '$2y$10$I/E5eALGj3FVyiDpZMygqutmVomZJZghzZDbsEceaaipxbv1CwJHm', 'customer', '081539248370', 'Jl bumur 2,bekasi', '2026-10-12 13:12:30'),
(3, 'king', 'kingkong@gmaill.com', '$2y$10$w8SFS3EvsZriCYv.WCzfYulq32O4n5Ed3Diu/w4XEWwMLxEsNKS0K', 'customer', '0808080808', 'jl mmm mmm mmm', '2026-11-29 14:29:11');

-- --------------------------------------------------------

--
-- Table structure for table `vouchers`
--

CREATE TABLE `vouchers` (
  `id` int(11) NOT NULL,
  `code` varchar(30) NOT NULL,
  `type` enum('percent','fixed') NOT NULL DEFAULT 'percent',
  `value` decimal(12,2) NOT NULL,
  `min_order` decimal(12,2) DEFAULT 0.00,
  `max_discount` decimal(12,2) DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `vouchers`
--

INSERT INTO `vouchers` (`id`, `code`, `type`, `value`, `min_order`, `max_discount`, `expires_at`, `active`) VALUES
(1, 'DIGO10', 'percent', 10.00, 20000.00, 15000.00, NULL, 1),
(2, 'HEMAT5K', 'fixed', 5000.00, 30000.00, NULL, NULL, 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `contacts`
--
ALTER TABLE `contacts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `expenses`
--
ALTER TABLE `expenses`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `order_status_logs`
--
ALTER TABLE `order_status_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `stock_logs`
--
ALTER TABLE `stock_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `testimonials`
--
ALTER TABLE `testimonials`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `vouchers`
--
ALTER TABLE `vouchers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `contacts`
--
ALTER TABLE `contacts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `expenses`
--
ALTER TABLE `expenses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `order_status_logs`
--
ALTER TABLE `order_status_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `stock_logs`
--
ALTER TABLE `stock_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `testimonials`
--
ALTER TABLE `testimonials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `vouchers`
--
ALTER TABLE `vouchers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Constraints for table `order_status_logs`
--
ALTER TABLE `order_status_logs`
  ADD CONSTRAINT `order_status_logs_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `stock_logs`
--
ALTER TABLE `stock_logs`
  ADD CONSTRAINT `stock_logs_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `testimonials`
--
ALTER TABLE `testimonials`
  ADD CONSTRAINT `testimonials_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
