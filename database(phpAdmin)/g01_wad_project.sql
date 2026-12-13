-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 12, 2026 at 06:46 PM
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
-- Database: `if0_43680641_g01_wad_project`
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
(1, '1', 1002, 1, 'confirmed', '2026-12-10', '2026-12-22', '0800-1200', '123, Jalan Banana, Taman Papaya, 90340, Kota Samarahan, Sarawak.', ''),
(2, '1', 1003, 1, 'confirmed', '2026-12-10', '2026-12-14', '1300-1700', '123, Jalan Banana, Taman Papaya, 90340, Kota Samarahan, Sarawak.', 'Service until 4PM'),
(3, '1', 1003, 2, 'confirmed', '2026-12-11', '2026-12-25', '0800-1200', '123, Jalan Banana, Taman Papaya, 90340, Kota Samarahan, Sarawak.', ''),
(4, '1', 1001, 3, 'confirmed', '2026-12-11', '2026-12-16', '0800-1200', '123, Jalan Banana, Taman Papaya, 90340, Kota Samarahan, Sarawak.', 'Please ring the doorbell upon arrival');

-- --------------------------------------------------------

--
-- Table structure for table `cleaning_service`
--

CREATE TABLE `cleaning_service` (
  `SERVICE_ID` int(11) NOT NULL,
  `SERVICE_PRICE` float DEFAULT NULL,
  `SERVICE_TYPE` enum('R','D','M') DEFAULT NULL,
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
(16, '1', 1002, '2026-12-24', '0800-1200', '123, Jalan Banana, Taman Papaya, 90340, Kota Samarahan, Sarawak.', 'No cleaning tools provided'),
(17, '1', 1002, '2026-12-31', '0800-1200', '123, Jalan Banana, Taman Papaya, 90340, Kota Samarahan, Sarawak.', 'No cleaning tools provided'),
(18, '1', 1001, '2026-12-15', '1300-1700', '123, Jalan Banana, Taman Papaya, 90340, Kota Samarahan, Sarawak.', '');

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
('1', 'uploads/profile/b53dbb7ed913ac920c2053d2.jpg', 'image/jpeg', '2026-12-11 12:57:38');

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
(3, NULL, 'Online Banking', 80, '2026-12-11 14:39:19');

-- --------------------------------------------------------

--
-- Table structure for table `public_user`
--

CREATE TABLE `public_user` (
  `GUEST_ID` varchar(20) NOT NULL,
  `ENTERED_AT` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
(3, 3, 'Madam Housekeeping Company');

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
('1', 'Jee Hui Ying', '012-3456789', '123, Jalan Banana, Taman Papaya, 90340, Kota Samarahan, Sarawak.', '104511@siswa.unimas.my', '$2y$10$94UuxU.Yz9ctSQnaK3tMsuEhhy0ENlqDm8hfa7wBoz/ZuoVRfeXty', 'Female', '2005-03-11'),
('2', 'Lim Gek Hong', '012-4567893', '321, Jalan Papaya, Taman Banana, 90450 Kuching, Sarawak. ', '104763@siswa.unimas.my', '$2y$10$SMzX./72uoq8UDJ0EzGzVO3XJ.O/8nZBdw6kIbK.zEDclPK0wyxky', 'Female', NULL),
('3', 'Leong Jao Yuan', '017-2024 712', '777, Jalan UNIMAS, Bandar UNIMAS, 52000 UNIMAS', '104742@siswa.unimas.my', '$2y$10$3WYxhF7heyIGwIHOLoMS6.ih/CTiW56/abfykRn6.mSe3NUSwvsGm', 'Female', '2004-07-19');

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
('W002', 'Slyvia', '014-7440 6387');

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
  ADD PRIMARY KEY (`CUSTOMER_ID`),
  ADD UNIQUE KEY `FOREIGN KEY` (`CUSTOMER_ID`) USING BTREE;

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
  MODIFY `ITEM_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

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
  ADD CONSTRAINT `FK_BOOKING_CUSTOMER` FOREIGN KEY (`CUSTOMER_ID`) REFERENCES `registered_member` (`CUSTOMER_ID`),
  ADD CONSTRAINT `FK_BOOKING_PAYMENT` FOREIGN KEY (`PAYMENT_ID`) REFERENCES `payment` (`PAYMENT_ID`),
  ADD CONSTRAINT `FK_BOOKING_SERVICE` FOREIGN KEY (`SERVICE_ID`) REFERENCES `cleaning_service` (`SERVICE_ID`);

--
-- Constraints for table `deep_cleaning`
--
ALTER TABLE `deep_cleaning`
  ADD CONSTRAINT `FK_DEEP_SERVICE` FOREIGN KEY (`SERVICE_ID`) REFERENCES `cleaning_service` (`SERVICE_ID`);

--
-- Constraints for table `member_cart`
--
ALTER TABLE `member_cart`
  ADD CONSTRAINT `mm_cart_fk2` FOREIGN KEY (`SERVICE_ID`) REFERENCES `cleaning_service` (`SERVICE_ID`),
  ADD CONSTRAINT `mmb_cart_fk` FOREIGN KEY (`CUSTOMER_ID`) REFERENCES `registered_member` (`CUSTOMER_ID`);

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
