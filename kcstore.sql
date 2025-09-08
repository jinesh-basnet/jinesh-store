-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 25, 2025 at 02:19 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `kcstore`
--

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cart`
--

INSERT INTO `cart` (`id`, `user_id`, `product_id`, `quantity`, `created_at`, `updated_at`) VALUES
(8, 1, 3, 1, '2025-05-15 02:30:47', '2025-05-15 02:30:47');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `description`) VALUES
(1, 'Vegetables', 'Fresh vegetables from local farms'),
(2, 'Fruits', 'Seasonal fruits from quality sources'),
(3, 'Dairy', 'Milk and dairy products'),
(4, 'Bakery', 'Fresh bread and bakery items'),
(5, 'Beverages', 'Drinks and refreshments'),
(6, 'MOMO', 'FRESH MOMO ');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `payment_method` enum('cash','esewa') NOT NULL,
  `payment_status` enum('pending','completed','failed') DEFAULT 'pending',
  `transaction_id` varchar(100) DEFAULT NULL,
  `order_status` enum('pending','processing','shipped','delivered','canceled') DEFAULT 'pending',
  `shipping_address` text NOT NULL,
  `contact_phone` varchar(20) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `total_amount`, `payment_method`, `payment_status`, `transaction_id`, `order_status`, `shipping_address`, `contact_phone`, `created_at`, `updated_at`) VALUES
(1, 2, 150.00, 'esewa', 'completed', '20250513-055717-7758 | 000AM1V', 'delivered', 'BABARMAHAL', '9841785440', '2025-05-13 03:57:17', '2025-05-13 04:07:35'),
(2, 4, 240.00, 'cash', 'pending', '20250513-151521-8566', 'delivered', 'Kumaripati', '123456789', '2025-05-13 13:15:21', '2025-05-13 13:16:01'),
(3, 4, 200.00, 'esewa', 'completed', '20250513-151754-2779 | 000AMAM', 'delivered', 'Kumaripati', '1234512345', '2025-05-13 13:17:54', '2025-05-13 13:20:46'),
(4, 4, 170.00, 'esewa', 'completed', '20250514-025057-1543 | 000AMCZ', 'delivered', 'Kumaripati', '9841785440', '2025-05-14 00:50:57', '2025-05-14 00:52:28'),
(5, 4, 90.00, 'esewa', 'completed', '20250515-172032-3678 | 000AN05', 'delivered', 'Kumaripati', '12345', '2025-05-15 15:20:32', '2025-05-15 15:29:17'),
(6, 4, 90.00, 'esewa', 'completed', '20250518-034338-3468 | 000ANOK', 'processing', 'Kumaripati', '12345', '2025-05-18 01:43:38', '2025-05-18 01:43:58'),
(7, 4, 370.00, 'esewa', 'completed', '20250520-025958-3649 | 000AOFN', 'processing', 'Kumaripati', '1234512345', '2025-05-20 00:59:58', '2025-05-20 01:00:26'),
(8, 4, 380.00, 'esewa', 'completed', '20250520-030222-7634 | 000AOFP', 'delivered', 'Kumaripati', '9841785440', '2025-05-20 01:02:22', '2025-05-20 01:05:43');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `quantity`, `price`) VALUES
(1, 1, 2, 1, 150.00),
(2, 2, 2, 1, 150.00),
(3, 2, 3, 1, 90.00),
(4, 3, 3, 1, 90.00),
(5, 3, 5, 1, 110.00),
(6, 4, 3, 1, 90.00),
(7, 4, 4, 1, 80.00),
(8, 5, 3, 1, 90.00),
(9, 6, 3, 1, 90.00),
(10, 7, 2, 1, 150.00),
(11, 7, 3, 1, 90.00),
(12, 7, 6, 1, 130.00),
(13, 8, 7, 1, 250.00),
(14, 8, 6, 1, 130.00);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock_quantity` int(11) NOT NULL DEFAULT 0,
  `image_url` varchar(255) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `description`, `price`, `stock_quantity`, `image_url`, `category_id`, `created_at`, `updated_at`) VALUES
(2, 'Red Apples', 'Sweet and juicy red apples', 150.00, 37, 'images/products/product_1747142615_6822.webp', 2, '2025-05-13 03:50:36', '2025-05-20 00:59:58'),
(3, 'Whole Milk', 'Fresh whole milk', 90.00, 24, 'images/products/product_1747142697_5914.png', 3, '2025-05-13 03:50:36', '2025-05-20 00:59:58'),
(4, 'Whole Wheat Bread', 'Freshly baked whole wheat bread', 80.00, 24, 'images/products/product_1747142749_3406.png', 4, '2025-05-13 03:50:36', '2025-05-14 00:50:57'),
(5, 'Orange Juice', 'Natural orange juice without preservatives', 110.00, 34, 'images/products/product_1747142555_9670.jpg', 5, '2025-05-13 03:50:36', '2025-05-13 13:22:35'),
(6, 'Coca-Cola', '1 Liter', 130.00, 98, 'images/products/product_1747616333_8174.jpg', 5, '2025-05-19 00:58:53', '2025-05-20 01:02:22'),
(7, 'Chicken Momo', '500gm', 250.00, 49, 'images/products/product_1747620753_2080.jpg', 6, '2025-05-19 02:12:33', '2025-05-20 01:02:22');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `address` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` enum('user','admin') DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `full_name`, `address`, `phone`, `role`, `created_at`) VALUES
(1, 'admin', 'admin@kcstore.com', '$2y$10$.E3WmjRh0v9sxgf/eQfxzOJ9qB5YjB42PJHgY64kKnh5ElWu0AGSS', 'Admin User', NULL, NULL, 'admin', '2025-05-13 03:50:36'),
(2, 'bivashkc', 'bivashkc@gmail.com', '$2y$10$/dyX62Qohm8lZWrlNckMBuWuvLi5f5Cpt9Hk/bb.rt218yj5L6vSa', 'BIVASH KC', 'BABARMAHAL', '9841785440', 'user', '2025-05-13 03:56:29'),
(3, 'bilal', 'bilalsekh945@gmail.com', '$2y$10$Z.QxtaIbz6aRjdHJS8ziP.n9DPAvcVw5sTj7/07NJ0JwbegsyKhi.', 'Bilal Sekh', '', '', 'user', '2025-05-13 12:40:16'),
(4, 'Sujal', 'sujal@gmail.com', '$2y$10$r9bZpD/m/LPC1ubnCAlvN.ZTU5QGAk0gYSbzv.RhnGA2E0GDHx4eC', 'Sujal Chaudhary', 'Kumaripati', '', '', '2025-05-13 13:08:33');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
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
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cart`
--
ALTER TABLE `cart`
  ADD CONSTRAINT `cart_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cart_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
