-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: sql203.infinityfree.com
-- Generation Time: Dec 14, 2026 at 01:36 AM
-- Server version: 11.8.10-MariaDB
-- PHP Version: 8.4.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `if0_43683585_g01_wad_project`
--

-- --------------------------------------------------------

--
-- Table structure for table `administrator`
--

CREATE TABLE `administrator` (
  `ADMIN_ID` varchar(255) NOT NULL,
  `ADMIN_PASSWORD` varchar(255) NOT NULL,
  `ADMIN_USERNAME` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `administrator`
--

INSERT INTO `administrator` (`ADMIN_ID`, `ADMIN_PASSWORD`, `ADMIN_USERNAME`) VALUES
('104788@siswa.unimas.my', '$2a$12$vhIyAp5/qhBcaVrHa/alSeF1CD/I42agGjcwjNcurMnIGC48BfdnO', 'Yun');

-- --------------------------------------------------------

--
-- Table structure for table `assignment`
--

CREATE TABLE `assignment` (
  `BOOKING_ID` int(11) NOT NULL,
  `WORKER_ID` varchar(20) NOT NULL,
  `ASSIGNMENT_WAGE` float DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `booking`
--

CREATE TABLE `booking` (
  `BOOKING_ID` int(11) NOT NULL,
  `CUSTOMER_ID` varchar(20) DEFAULT NULL,
  `SERVICE_ID` int(11) DEFAULT NULL,
  `PAYMENT_ID` int(11) NOT NULL,
  `BOOKING_STATUS` enum('confirmed','cancelled','completed') NOT NULL DEFAULT 'confirmed',
  `BOOKING_DATE` date DEFAULT NULL,
  `SERVICE_DATE` date DEFAULT NULL,
  `SERVICE_TIME` enum('0800-1200','1300-1700') DEFAULT NULL,
  `SERVICE_ADDRESS` varchar(100) DEFAULT NULL,
  `ADDITIONAL_NOTES` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `booking`
--

INSERT INTO `booking` (`BOOKING_ID`, `CUSTOMER_ID`, `SERVICE_ID`, `PAYMENT_ID`, `BOOKING_STATUS`, `BOOKING_DATE`, `SERVICE_DATE`, `SERVICE_TIME`, `SERVICE_ADDRESS`, `ADDITIONAL_NOTES`) VALUES
(1, 'C7A3F92B81D4E6', 1002, 1, 'confirmed', '2026-12-10', '2026-12-22', '0800-1200', '123, Jalan Banana, Taman Papaya, 90340, Kota Samarahan, Sarawak.', ''),
(2, 'C7A3F92B81D4E6', 1003, 1, 'confirmed', '2026-12-10', '2026-12-14', '1300-1700', '123, Jalan Banana, Taman Papaya, 90340, Kota Samarahan, Sarawak.', 'Service until 4PM'),
(3, 'C7A3F92B81D4E6', 1003, 2, 'confirmed', '2026-12-11', '2026-12-25', '0800-1200', '123, Jalan Banana, Taman Papaya, 90340, Kota Samarahan, Sarawak.', ''),
(4, 'C7A3F92B81D4E6', 1001, 3, 'cancelled', '2026-12-11', '2026-12-16', '0800-1200', '123, Jalan Banana, Taman Papaya, 90340, Kota Samarahan, Sarawak.', 'Please ring the doorbell upon arrival'),
(5, 'C778F820083F1', 1003, 5, 'confirmed', '2026-12-13', '2027-01-14', '1300-1700', 'No.92, Lot 1000, Taman Suria, 93050, Kuching, Sarawak', 'Prefer fragrance-free products'),
(6, 'C778F820083F1', 1003, 5, 'confirmed', '2026-12-13', '2027-01-07', '1300-1700', 'No.92, Lot 1000, Taman Suria, 93050, Kuching, Sarawak', 'Prefer fragrance-free products'),
(7, 'C778F820083F1', 1003, 5, 'confirmed', '2026-12-13', '2026-12-31', '1300-1700', 'No.92, Lot 1000, Taman Suria, 93050, Kuching, Sarawak', 'Prefer fragrance-free products'),
(8, 'C7A3F92B81D4E6', 1001, 6, 'confirmed', '2026-12-13', '2026-12-15', '1300-1700', '123, Jalan Banana, Taman Papaya, 90340, Kota Samarahan, Sarawak.', '');

-- --------------------------------------------------------

--
-- Table structure for table `cleaning_service`
--

CREATE TABLE `cleaning_service` (
  `SERVICE_ID` int(11) NOT NULL,
  `SERVICE_PRICE` float DEFAULT NULL,
  `SERVICE_TYPE` enum('R','D','M','Window cleaning','Carpet Cleaning') DEFAULT NULL,
  `SERVICE_DESCRIPTION` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cleaning_service`
--

INSERT INTO `cleaning_service` (`SERVICE_ID`, `SERVICE_PRICE`, `SERVICE_TYPE`, `SERVICE_DESCRIPTION`) VALUES
(1001, 80, 'R', 'Basic housekeeping services to keep your home clean, tidy and comfortable.'),
(1002, 150, 'D', 'A thorough cleaning service for areas that require extra attention and detailed cleaning.'),
(1003, 200, 'M', 'Cleaning services designed to prepare a property before moving in or after moving out.');

-- --------------------------------------------------------

--
-- Table structure for table `deep_cleaning`
--

CREATE TABLE `deep_cleaning` (
  `SERVICE_ID` int(11) NOT NULL,
  `INTENSITY_LEVEL` enum('Standard','Heavy') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `deep_cleaning`
--

INSERT INTO `deep_cleaning` (`SERVICE_ID`, `INTENSITY_LEVEL`) VALUES
(1002, 'Heavy');

-- --------------------------------------------------------

--
-- Table structure for table `member_cart`
--

CREATE TABLE `member_cart` (
  `ITEM_ID` int(11) NOT NULL,
  `CUSTOMER_ID` varchar(20) NOT NULL,
  `SERVICE_ID` int(11) NOT NULL,
  `TEMP_SERVICE_DATE` date NOT NULL,
  `TEMP_SERVICE_TIME` enum('0800-1200','1300-1700') NOT NULL,
  `TEMP_SERVICE_ADDRESS` varchar(100) NOT NULL,
  `TEMP_ADDITIONAL_NOTES` varchar(200) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `member_cart`
--

INSERT INTO `member_cart` (`ITEM_ID`, `CUSTOMER_ID`, `SERVICE_ID`, `TEMP_SERVICE_DATE`, `TEMP_SERVICE_TIME`, `TEMP_SERVICE_ADDRESS`, `TEMP_ADDITIONAL_NOTES`) VALUES
(16, 'C7A3F92B81D4E6', 1002, '2026-12-24', '0800-1200', '123, Jalan Banana, Taman Papaya, 90340, Kota Samarahan, Sarawak.', 'No cleaning tools provided'),
(17, 'C7A3F92B81D4E6', 1002, '2026-12-31', '0800-1200', '123, Jalan Banana, Taman Papaya, 90340, Kota Samarahan, Sarawak.', 'No cleaning tools provided'),
(19, 'C7A3F92B81D4E6', 1001, '2026-12-22', '1300-1700', '123, Jalan Banana, Taman Papaya, 90340, Kota Samarahan, Sarawak.', '');

-- --------------------------------------------------------

--
-- Table structure for table `member_profile_image`
--

CREATE TABLE `member_profile_image` (
  `CUSTOMER_ID` varchar(20) NOT NULL,
  `FILE_PATH` varchar(255) NOT NULL,
  `FILE_TYPE` varchar(100) NOT NULL,
  `CREATED_AT` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `member_profile_image`
--

INSERT INTO `member_profile_image` (`CUSTOMER_ID`, `FILE_PATH`, `FILE_TYPE`, `CREATED_AT`) VALUES
('C778F820083F1', 'uploads/profile/f5c5201bfa6b58fd5f903e05.jpg', 'image/jpeg', '2026-12-13 18:02:05'),
('C7A3F92B81D4E6', 'uploads/profile/acb0b4143a33e657c478fbb4.jpg', 'image/jpeg', '2026-12-13 16:23:58');

-- --------------------------------------------------------

--
-- Table structure for table `move_in_out_cleaning`
--

CREATE TABLE `move_in_out_cleaning` (
  `SERVICE_ID` int(11) NOT NULL,
  `WORKER_NUMBER` int(2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `move_in_out_cleaning`
--

INSERT INTO `move_in_out_cleaning` (`SERVICE_ID`, `WORKER_NUMBER`) VALUES
(1003, 3);

-- --------------------------------------------------------

--
-- Table structure for table `password_otp`
--

CREATE TABLE `password_otp` (
  `CUSTOMER_ID` varchar(20) NOT NULL,
  `OTP_HASH` varchar(255) NOT NULL,
  `EXPIRES_AT` datetime NOT NULL,
  `ATTEMPTS` tinyint(3) NOT NULL DEFAULT 0,
  `LAST_SENT_AT` datetime NOT NULL,
  `WINDOW_START` datetime NOT NULL,
  `SEND_COUNT` tinyint(3) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment`
--

CREATE TABLE `payment` (
  `PAYMENT_ID` int(11) NOT NULL,
  `REFUND_BOOKING_ID` int(11) DEFAULT NULL,
  `PAYMENT_METHOD` enum('Online Banking','e-Wallet') DEFAULT NULL,
  `PAYMENT_AMOUNT` float DEFAULT NULL,
  `PAYMENT_DATETIME` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment`
--

INSERT INTO `payment` (`PAYMENT_ID`, `REFUND_BOOKING_ID`, `PAYMENT_METHOD`, `PAYMENT_AMOUNT`, `PAYMENT_DATETIME`) VALUES
(1, NULL, 'Online Banking', 350, '2026-12-10 18:02:27'),
(2, NULL, 'Online Banking', 200, '2026-12-11 14:00:18'),
(3, NULL, 'Online Banking', 80, '2026-12-11 14:39:19'),
(4, 4, 'Online Banking', -80, '2026-12-13 08:41:06'),
(5, NULL, 'Online Banking', 600, '2026-12-13 12:56:49'),
(6, NULL, 'e-Wallet', 80, '2026-12-13 23:49:56');

-- --------------------------------------------------------

--
-- Table structure for table `public_user`
--

CREATE TABLE `public_user` (
  `GUEST_ID` varchar(20) NOT NULL,
  `ENTERED_AT` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `public_user`
--

INSERT INTO `public_user` (`GUEST_ID`, `ENTERED_AT`) VALUES
('02bee8cb221827300693', '2026-12-13 05:19:06'),
('05fda6b68a4fd74df625', '2026-12-13 21:02:23'),
('067fb2cde4365e4d2756', '2026-12-13 07:59:17'),
('077dcd19ed1008748a37', '2026-12-13 06:53:08'),
('0797f5c455db0518da93', '2026-12-13 05:45:40'),
('0c08dcfcd43f9261c312', '2026-12-13 20:39:53'),
('16dfaa3ed354ce00594f', '2026-12-13 05:58:47'),
('19da0b31b2ee02f1520d', '2026-12-13 09:15:03'),
('1d1a83d38f764435a036', '2026-12-13 10:40:20'),
('1ee1988c3d3974e837bd', '2026-12-13 16:04:44'),
('25d87b5ac999d90bcc2d', '2026-12-13 08:22:51'),
('2a6668752188a376935a', '2026-12-13 09:48:21'),
('2f1f29a451ebb39eaf97', '2026-12-13 21:24:13'),
('31f429a1f95869cf5caa', '2026-12-13 22:19:42'),
('32694c004e44db000d9f', '2026-12-13 06:06:00'),
('361305afc547033a7c98', '2026-12-13 08:42:18'),
('37892b631f6852b02026', '2026-12-13 04:56:32'),
('39c844e677b0715af4eb', '2026-12-13 05:33:47'),
('4076853b2ef0c9be807f', '2026-12-13 05:17:32'),
('4155fa7649d3a5677014', '2026-12-13 21:30:32'),
('429b47142592ca8f2f8e', '2026-12-13 05:55:17'),
('4aeffc590e7bfdc98a78', '2026-12-13 04:52:22'),
('4f3bfb962bf246edeb5a', '2026-12-13 22:23:54'),
('50b50cea538d233ede7b', '2026-12-13 09:20:26'),
('56c0e508e20af18084ca', '2026-12-13 22:05:14'),
('5cbc458f384f0d7c0455', '2026-12-13 06:29:10'),
('5fd7a730d74f370391a9', '2026-12-13 08:58:24'),
('6643ee8c1aa2bd2d89e8', '2026-12-13 09:23:14'),
('6e4c13d2a3f5336e2107', '2026-12-13 04:54:57'),
('6f30449cc29216b445d8', '2026-12-13 22:24:53'),
('6fbb1e1f5bb193400e91', '2026-12-13 15:52:44'),
('70a2e2808cc8731e4144', '2026-12-13 06:44:38'),
('715871414547c1d2d60f', '2026-12-13 09:16:52'),
('78d0c333d2fd5affac40', '2026-12-13 21:53:26'),
('7a9ca995d1e0b5a20ceb', '2026-12-13 20:26:49'),
('7c7c5f4988dc6a8f85b6', '2026-12-13 22:20:07'),
('7ed3bb9476f3fd79eb0a', '2026-12-13 08:23:07'),
('811b0e9627e19347c6c9', '2026-12-13 10:32:16'),
('82657bac4814276fa9f9', '2026-12-13 05:45:54'),
('85434aae99a8f1722702', '2026-12-13 06:52:00'),
('89308a8ebc0ad06cee13', '2026-12-13 05:39:25'),
('898819c158cb6ccc6d63', '2026-12-13 06:29:04'),
('8c2a5ba5fceff516518b', '2026-12-13 04:51:55'),
('8eef87b25ce0cbf2245b', '2026-12-13 05:30:35'),
('9193c28ca28fc26f4e99', '2026-12-13 06:01:52'),
('92690a0c601820dd7785', '2026-12-13 22:22:44'),
('95b8cc6ea899738c2967', '2026-12-13 21:55:20'),
('9d91146e3149e1df7bf2', '2026-12-13 05:38:10'),
('9fab0a0b641e720367ea', '2026-12-13 19:25:47'),
('a13fafa9acdcf52d2c3e', '2026-12-13 06:22:25'),
('a277cf98d4f52fa9409b', '2026-12-13 07:59:25'),
('a452d85281f50185327d', '2026-12-13 11:11:28'),
('aa6026d1f83d8c243f7a', '2026-12-13 18:04:59'),
('b15a23f2c9436ca9d283', '2026-12-13 04:56:21'),
('b27e09cae732d1d0ac65', '2026-12-13 05:36:52'),
('b7b91c1bbd5642839c1c', '2026-12-13 05:49:25'),
('ba41efdbc8d99e47fd49', '2026-12-13 16:14:57'),
('bcbb55c4a4b1f84b8673', '2026-12-13 10:43:12'),
('bf58e0cf6fab93cfb4a3', '2026-12-13 19:25:18'),
('c3978a93b24dc6dc0a69', '2026-12-13 04:54:09'),
('c5dea950c0c07fa92ec9', '2026-12-13 05:33:41'),
('cb9dd490a47c7841eb41', '2026-12-13 08:12:29'),
('cc0af8d265aa9d5ef10a', '2026-12-13 06:22:16'),
('d1cd2b37439a15d132a3', '2026-12-13 22:22:44'),
('d234e558cb8b60ae3001', '2026-12-13 06:29:10'),
('d6e83b25f0f6ca79e745', '2026-12-13 19:25:47'),
('d758c6e8111585ff881c', '2026-12-13 22:20:10'),
('dc0f11040862948d00c7', '2026-12-13 08:12:39'),
('dc45dfb54defa2c5f21a', '2026-12-13 05:23:32'),
('df6e7a8a31bb88b3ecd1', '2026-12-13 10:04:11'),
('e83654dd02836eccca66', '2026-12-13 07:38:34'),
('e90fe5611a1e3535d800', '2026-12-13 09:51:43'),
('e94bd06d3d9b2a73b324', '2026-12-13 06:06:56'),
('ee293f1f1760d9325322', '2026-12-13 22:37:27'),
('eec247e9a088e0d52c5f', '2026-12-13 04:54:31'),
('f0b797fd4ec39cc6680d', '2026-12-13 21:47:31'),
('f4ab1530e3fe82c24fd1', '2026-12-13 20:45:52'),
('f61be29bed1ab18c54c2', '2026-12-13 18:03:49'),
('f97e1fcf081a16795c58', '2026-12-13 10:20:46'),
('fc31af15de254c7d80b1', '2026-12-13 20:57:27');

-- --------------------------------------------------------

--
-- Table structure for table `receipt`
--

CREATE TABLE `receipt` (
  `RECEIPT_ID` int(11) NOT NULL,
  `PAYMENT_ID` int(11) DEFAULT NULL,
  `COMPANY_NAME` varchar(26) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `receipt`
--

INSERT INTO `receipt` (`RECEIPT_ID`, `PAYMENT_ID`, `COMPANY_NAME`) VALUES
(1, 1, 'Madam Housekeeping Company'),
(2, 2, 'Madam Housekeeping Company'),
(3, 3, 'Madam Housekeeping Company'),
(4, 4, 'Madam Housekeeping Company'),
(5, 5, 'Madam Housekeeping Company'),
(6, 6, 'Madam Housekeeping Company');

-- --------------------------------------------------------

--
-- Table structure for table `registered_member`
--

CREATE TABLE `registered_member` (
  `CUSTOMER_ID` varchar(20) NOT NULL,
  `CUSTOMER_NAME` varchar(100) NOT NULL,
  `CUSTOMER_PHONE` varchar(15) NOT NULL,
  `CUSTOMER_ADDRESS` varchar(100) DEFAULT NULL,
  `CUSTOMER_EMAIL` varchar(50) NOT NULL,
  `CUSTOMER_PASSWORD` varchar(255) NOT NULL,
  `CUSTOMER_GENDER` enum('Male','Female') DEFAULT NULL,
  `CUSTOMER_DOB` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `registered_member`
--

INSERT INTO `registered_member` (`CUSTOMER_ID`, `CUSTOMER_NAME`, `CUSTOMER_PHONE`, `CUSTOMER_ADDRESS`, `CUSTOMER_EMAIL`, `CUSTOMER_PASSWORD`, `CUSTOMER_GENDER`, `CUSTOMER_DOB`) VALUES
('C4D8A61F92B7E5', 'Leong Jao Yuan', '0172024712', '777, Jalan UNIMAS, Bandar UNIMAS, 52000 UNIMAS', '104742@siswa.unimas.my', '$2y$10$3WYxhF7heyIGwIHOLoMS6.ih/CTiW56/abfykRn6.mSe3NUSwvsGm', 'Female', '2004-07-19'),
('C778F820083F1', 'Charlotte Wang', '01941200777', 'No.92, Lot 1000, Taman Suria, 93050, Kuching, Sarawak', 'm-6146737@moe-dl.edu.my', '$2y$12$EQEs/a8rI5oSRrMAlOIAv.4gVLKPBwKrMtGYa98kh5gHoh.qPUZ/C', 'Female', '2003-06-03'),
('C7A3F92B81D4E6', 'Jee Hui Ying', '0123456789', '123, Jalan Banana, Taman Papaya, 90340, Kota Samarahan, Sarawak.', '104511@siswa.unimas.my', '$2y$10$94UuxU.Yz9ctSQnaK3tMsuEhhy0ENlqDm8hfa7wBoz/ZuoVRfeXty', 'Female', '2005-03-11'),
('C9B2E71A45F8D3', 'Lim Gek Hong', '0124567893', '321, Jalan Papaya, Taman Banana, 90450 Kuching, Sarawak. ', '104763@siswa.unimas.my', '$2y$10$SMzX./72uoq8UDJ0EzGzVO3XJ.O/8nZBdw6kIbK.zEDclPK0wyxky', 'Female', NULL),
('C9E1E441B5213', 'Kelly Huang Yee Ying', '0135255888', 'Lot 32, Jalan Nanas, 93100, Kuching ,Sarawak', 'ponghiang77@gmail.com', '$2y$12$NsuWH3GB9Z62.7mNnFTBr.bPe6pEukrqXvuAve3qnK47p88pINRk.', 'Male', '2000-12-22'),
('CCB749747625B', 'Daniel', '0123456789', 'Somewhere', 'm.d4n1el727@gmail.com', '$2y$12$I0/d.Aey6sGjOJHTqp8ne.qq1J2rUG4007Y4JKwiny2Rg4esVz8BK', 'Male', '2026-12-14');

-- --------------------------------------------------------

--
-- Table structure for table `regular_cleaning`
--

CREATE TABLE `regular_cleaning` (
  `SERVICE_ID` int(11) NOT NULL,
  `SPECIAL_REQUEST` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `regular_cleaning`
--

INSERT INTO `regular_cleaning` (`SERVICE_ID`, `SPECIAL_REQUEST`) VALUES
(1001, 'Dusting, sweeping, mopping and general household cleaning.');

-- --------------------------------------------------------

--
-- Table structure for table `worker`
--

CREATE TABLE `worker` (
  `WORKER_ID` varchar(20) NOT NULL,
  `WORKER_NAME` varchar(100) DEFAULT NULL,
  `WORKER_PHONE` varchar(15) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `worker`
--

INSERT INTO `worker` (`WORKER_ID`, `WORKER_NAME`, `WORKER_PHONE`) VALUES
('W001', 'Tina', '011-5558 3131'),
('W002', 'Slyvia', '014-7440 6387'),
('W003', 'Daisy', '012-1363 0555'),
('W004', 'Quennie', '019-2121 6876'),
('W005', 'Flora', '017-9450 7114'),
('W006', 'Lumi', '011-1277 6301');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `administrator`
--
ALTER TABLE `administrator`
  ADD PRIMARY KEY (`ADMIN_ID`);

--
-- Indexes for table `assignment`
--
ALTER TABLE `assignment`
  ADD PRIMARY KEY (`BOOKING_ID`,`WORKER_ID`),
  ADD KEY `FK_ASSIGNMENT_WORKER` (`WORKER_ID`);

--
-- Indexes for table `booking`
--
ALTER TABLE `booking`
  ADD PRIMARY KEY (`BOOKING_ID`),
  ADD KEY `FK_BOOKING_CUSTOMER` (`CUSTOMER_ID`),
  ADD KEY `FK_BOOKING_SERVICE` (`SERVICE_ID`),
  ADD KEY `FK_BOOKING_PAYMENT` (`PAYMENT_ID`);

--
-- Indexes for table `cleaning_service`
--
ALTER TABLE `cleaning_service`
  ADD PRIMARY KEY (`SERVICE_ID`);

--
-- Indexes for table `deep_cleaning`
--
ALTER TABLE `deep_cleaning`
  ADD PRIMARY KEY (`SERVICE_ID`);

--
-- Indexes for table `member_cart`
--
ALTER TABLE `member_cart`
  ADD PRIMARY KEY (`ITEM_ID`),
  ADD KEY `mmb_cart_fk` (`CUSTOMER_ID`),
  ADD KEY `mm_cart_fk2` (`SERVICE_ID`);

--
-- Indexes for table `member_profile_image`
--
ALTER TABLE `member_profile_image`
  ADD PRIMARY KEY (`CUSTOMER_ID`);

--
-- Indexes for table `move_in_out_cleaning`
--
ALTER TABLE `move_in_out_cleaning`
  ADD PRIMARY KEY (`SERVICE_ID`);

--
-- Indexes for table `password_otp`
--
ALTER TABLE `password_otp`
  ADD PRIMARY KEY (`CUSTOMER_ID`),
  ADD UNIQUE KEY `CUSTOMER_ID` (`CUSTOMER_ID`);

--
-- Indexes for table `payment`
--
ALTER TABLE `payment`
  ADD PRIMARY KEY (`PAYMENT_ID`),
  ADD KEY `FK_PAYMENT_REFUND_BOOKING` (`REFUND_BOOKING_ID`);

--
-- Indexes for table `public_user`
--
ALTER TABLE `public_user`
  ADD PRIMARY KEY (`GUEST_ID`);

--
-- Indexes for table `receipt`
--
ALTER TABLE `receipt`
  ADD PRIMARY KEY (`RECEIPT_ID`),
  ADD KEY `FK_RECEIPT_PAYMENT` (`PAYMENT_ID`);

--
-- Indexes for table `registered_member`
--
ALTER TABLE `registered_member`
  ADD PRIMARY KEY (`CUSTOMER_ID`);

--
-- Indexes for table `regular_cleaning`
--
ALTER TABLE `regular_cleaning`
  ADD PRIMARY KEY (`SERVICE_ID`);

--
-- Indexes for table `worker`
--
ALTER TABLE `worker`
  ADD PRIMARY KEY (`WORKER_ID`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `member_cart`
--
ALTER TABLE `member_cart`
  MODIFY `ITEM_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `assignment`
--
ALTER TABLE `assignment`
  ADD CONSTRAINT `FK_ASSIGNMENT_BOOKING` FOREIGN KEY (`BOOKING_ID`) REFERENCES `booking` (`BOOKING_ID`),
  ADD CONSTRAINT `FK_ASSIGNMENT_WORKER` FOREIGN KEY (`WORKER_ID`) REFERENCES `worker` (`WORKER_ID`);

--
-- Constraints for table `booking`
--
ALTER TABLE `booking`
  ADD CONSTRAINT `FK_BOOKING_PAYMENT` FOREIGN KEY (`PAYMENT_ID`) REFERENCES `payment` (`PAYMENT_ID`),
  ADD CONSTRAINT `FK_BOOKING_SERVICE` FOREIGN KEY (`SERVICE_ID`) REFERENCES `cleaning_service` (`SERVICE_ID`),
  ADD CONSTRAINT `fk_booking_customer` FOREIGN KEY (`CUSTOMER_ID`) REFERENCES `registered_member` (`CUSTOMER_ID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `deep_cleaning`
--
ALTER TABLE `deep_cleaning`
  ADD CONSTRAINT `FK_DEEP_SERVICE` FOREIGN KEY (`SERVICE_ID`) REFERENCES `cleaning_service` (`SERVICE_ID`);

--
-- Constraints for table `member_cart`
--
ALTER TABLE `member_cart`
  ADD CONSTRAINT `fk_cart_customer` FOREIGN KEY (`CUSTOMER_ID`) REFERENCES `registered_member` (`CUSTOMER_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `mm_cart_fk2` FOREIGN KEY (`SERVICE_ID`) REFERENCES `cleaning_service` (`SERVICE_ID`);

--
-- Constraints for table `member_profile_image`
--
ALTER TABLE `member_profile_image`
  ADD CONSTRAINT `member_profile_image_ibfk_1` FOREIGN KEY (`CUSTOMER_ID`) REFERENCES `registered_member` (`CUSTOMER_ID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `move_in_out_cleaning`
--
ALTER TABLE `move_in_out_cleaning`
  ADD CONSTRAINT `FK_MOVE_SERVICE` FOREIGN KEY (`SERVICE_ID`) REFERENCES `cleaning_service` (`SERVICE_ID`);

--
-- Constraints for table `payment`
--
ALTER TABLE `payment`
  ADD CONSTRAINT `FK_PAYMENT_REFUND_BOOKING` FOREIGN KEY (`REFUND_BOOKING_ID`) REFERENCES `booking` (`BOOKING_ID`);

--
-- Constraints for table `receipt`
--
ALTER TABLE `receipt`
  ADD CONSTRAINT `FK_RECEIPT_PAYMENT` FOREIGN KEY (`PAYMENT_ID`) REFERENCES `payment` (`PAYMENT_ID`);

--
-- Constraints for table `regular_cleaning`
--
ALTER TABLE `regular_cleaning`
  ADD CONSTRAINT `FK_REGULAR_SERVICE` FOREIGN KEY (`SERVICE_ID`) REFERENCES `cleaning_service` (`SERVICE_ID`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
