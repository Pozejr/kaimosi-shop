-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 02, 2025 at 05:06 PM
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
-- Database: `kaimosi_shop`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `description`, `created_at`) VALUES
(1, 'Electronics', NULL, '2025-09-29 09:46:37'),
(2, 'clothings', NULL, '2025-09-29 09:46:41'),
(3, 'groceries', NULL, '2025-09-29 09:46:44'),
(4, 'shoes', NULL, '2025-09-29 09:46:48');

-- --------------------------------------------------------

--
-- Table structure for table `chat_messages`
--

CREATE TABLE `chat_messages` (
  `id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `total` decimal(10,2) NOT NULL,
  `status` enum('Pending','Processing','Completed','Cancelled') DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `handled_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `total`, `status`, `created_at`, `handled_by`) VALUES
(1, 3, 4000.00, '', '2025-09-29 09:52:08', NULL),
(2, 3, 2300.00, '', '2025-09-29 10:00:43', NULL),
(3, 3, 500.00, '', '2025-09-29 13:45:31', NULL),
(4, 3, 500.00, 'Pending', '2025-09-30 06:00:58', NULL),
(5, 3, 500.00, 'Pending', '2025-09-30 06:05:21', NULL),
(6, 3, 500.00, 'Pending', '2025-09-30 06:08:16', NULL),
(7, 4, 500.00, 'Pending', '2025-09-30 06:10:44', NULL),
(8, 8, 500.00, 'Pending', '2025-09-30 06:11:20', NULL),
(9, 8, 500.00, 'Pending', '2025-09-30 06:11:42', NULL),
(10, 4, 6000.00, '', '2025-09-30 06:12:58', NULL),
(11, 4, 6000.00, '', '2025-10-01 08:07:17', NULL),
(12, 4, 500.00, 'Pending', '2025-10-01 09:03:31', NULL);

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
(1, 1, 2, 2, 2000.00),
(3, 2, 2, 1, 2000.00),
(4, 3, 5, 1, 500.00),
(5, 4, 5, 1, 500.00),
(6, 5, 5, 1, 500.00),
(7, 6, 5, 1, 500.00),
(8, 7, 5, 1, 500.00),
(9, 8, 5, 1, 500.00),
(10, 9, 5, 1, 500.00),
(11, 10, 4, 1, 5000.00),
(12, 10, 5, 2, 500.00),
(13, 11, 4, 1, 5000.00),
(14, 11, 5, 2, 500.00),
(15, 12, 5, 1, 500.00);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `category_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `image` varchar(255) DEFAULT NULL,
  `quantity` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `description`, `price`, `stock`, `category_id`, `created_at`, `image`, `quantity`) VALUES
(2, 'Suits Blazers Men', 'High-quality men&apos;s business suit three-piece suit jacket vest trousers groom best man leisure suit', 2000.00, -3, 2, '2025-09-29 09:49:12', '1759139352_suit.webp', 0),
(3, 'Apple', 'fresh fruit', 50.00, 0, 3, '2025-09-29 12:10:39', '1759147839_apple.jpeg', 20),
(4, 'Samsung Galaxy A35', 'RAM: 8GB\r\nInternal Storage: 128GB, 256GB\r\nMain camera: 50MP + 8MP + 5MP\r\nFront camera: 13MP\r\nDisplay: 6.6 inches, 120 Hz\r\nProcessor: Exynos 1380 SoC\r\nOS: Android 14, One UI 6.1,\r\nConnectivity: Dual SIM, 2G, 3G, 4G, 5G, Wi-Fi\r\nColors: Iceblue, Lilac, Navy\r\nBattery: 5,000 mAh\r\n ', 5000.00, -2, 1, '2025-09-29 12:12:08', '1759147928_Samsung-Galaxy-A35.jpg', 10),
(5, 'men shoes', '【GOOD FITTING】:Using standard US size which is ergonomically designed reduces the worry of grinding your feet.Kkyc SIZE GUIDE help you to choose the right size.\r\n【CLASSIC DESIGN】: A blend of stylish dress shoes with sneaker bottoms let\'s these shoes never out of time.Bronze metal fastener with wonderful weave detail lace highlights nobility and elegance to create an eye catching effect.\r\n【COMFORTABLE】: Removable shock absorbing insole and breathable fashion plaid pattern lining lets these casual shoes so comfortable even after standing or walking for hours.\r\n【DURABLE】:Premium synthetic leather,fine stitching,flexible rubber outsole enhance stability support these shoes keep long time.\r\n【WIDE USEAGE 】: No age limit ,no matter big boy or old person all fit well.These stylish shoes with current designer details are a perfect accompaniment to jeans or other pants.', 500.00, -12, 4, '2025-09-29 12:14:10', '1759148050_casual shoes.jpeg', 10);

-- --------------------------------------------------------

--
-- Table structure for table `reports`
--

CREATE TABLE `reports` (
  `id` int(11) NOT NULL,
  `report_type` varchar(100) DEFAULT NULL,
  `report_data` text DEFAULT NULL,
  `generated_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `site_name` varchar(100) DEFAULT 'Kaimosi Shop',
  `currency` varchar(10) DEFAULT 'KES',
  `contact_email` varchar(100) DEFAULT NULL,
  `contact_phone` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `stock`
--

CREATE TABLE `stock` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` int(11) NOT NULL,
  `password` varchar(255) NOT NULL,
  `user_type` enum('admin','staff','customer') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `id_no` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `phone`, `password`, `user_type`, `created_at`, `status`, `id_no`) VALUES
(1, 'kassamani', 'kasamai@gmail.com', 758882563, '$2y$10$eba592RUuCpnjAI3Jz0L7OwwLgG6FDLkRdENHxGIf5Xa9t2BZB5va', 'customer', '2025-09-29 09:34:44', 'active', 'TEMP2'),
(2, 'Paul Omondi Ogonga', 'paulomondi2025@gmail.com', 0, '$2y$10$mgacfwlmWIQs4xEXuUsGH.AH6zqUiZG8HgggdJzK5hdzLtLIsQge2', 'admin', '2025-09-29 09:37:14', 'active', 'TEMP3'),
(3, 'samuel james', 'sammy@gmail.com', 0, '$2y$10$xbcDfmvfhcru935Lf21PY.5kmi0PSgA7Z5iPGNnGhoBomeDrUDMW.', 'staff', '2025-09-29 09:37:50', 'active', 'TEMP4'),
(4, 'maxwel kassamani', 'maxwel@gmail.com', 2147483647, '$2y$10$omi2MrMxKLDvZBgZorhQIei5U1EFGFlaloKB1dNbCWkTRgZzd./bS', 'customer', '2025-09-29 09:51:10', 'active', 'TEMP5'),
(5, 'eugene', 'eugene@gmail', 102543171, '$2y$10$60PBHkOzp57WktFZ/iYkKu22u6ve99AGG5WyiLQekPIwNZKQKPoTW', 'customer', '2025-09-29 12:01:53', 'active', '30234567'),
(6, 'eugeen', 'willy@gmail.com', 789765324, '$2y$10$W//1YPevGd7mQvGbMoThr.GSgKyAJTHNjMxaa2sv4wJPDBEsSggNC', 'customer', '2025-09-29 12:05:21', 'Active', '40784576'),
(7, 'stephen mwangi', 'stephen@gmail.com', 767543234, '$2y$10$aWKZWnb0tPdtumq2ok2aQORR3406xVp02gBxoPCnYilu3aBLQn52q', 'customer', '2025-09-29 13:43:51', 'active', '23654678'),
(8, 'gene sala', 'genesala12@gmail.com', 790712, '$2y$10$b53OHUnL4Fx0zP7j/kcENOT8M2vslNIb2b1mk0W/fEkf34i3X8o22', 'customer', '2025-09-30 05:54:57', 'active', '6924789'),
(9, 'Brighton', 'brightonkerengelu@gmail.com', 2147483647, '$2y$10$AEWJUzdrEWmRXOgHEcwcKuveQ9YiTYGWuP6VhvQ4H9Y5BRuPfY0P.', 'customer', '2025-09-30 06:20:55', 'active', '393138440');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `chat_messages`
--
ALTER TABLE `chat_messages`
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
-- Indexes for table `reports`
--
ALTER TABLE `reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `generated_by` (`generated_by`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `stock`
--
ALTER TABLE `stock`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `id_no` (`id_no`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `chat_messages`
--
ALTER TABLE `chat_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `reports`
--
ALTER TABLE `reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `stock`
--
ALTER TABLE `stock`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Constraints for dumped tables
--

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

--
-- Constraints for table `reports`
--
ALTER TABLE `reports`
  ADD CONSTRAINT `reports_ibfk_1` FOREIGN KEY (`generated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `stock`
--
ALTER TABLE `stock`
  ADD CONSTRAINT `stock_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
