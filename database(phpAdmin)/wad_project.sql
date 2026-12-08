-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- 主机： 127.0.0.1
-- 生成日期： 2026-12-08 04:45:09
-- 服务器版本： 10.11.19-MariaDB
-- PHP 版本： 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- 数据库： `wad_project`
--

-- --------------------------------------------------------

--
-- 表的结构 `administrator`
--

CREATE TABLE `administrator` (
  `ADMIN_ID` int(20) NOT NULL,
  `ADMIN_PASSWORD` varchar(20) NOT NULL,
  `ADMIN_USERNAME` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- 转存表中的数据 `administrator`
--

INSERT INTO `administrator` (`ADMIN_ID`, `ADMIN_PASSWORD`, `ADMIN_USERNAME`) VALUES
(104788, '12345678', 'Yun');

-- --------------------------------------------------------

--
-- 表的结构 `assignment`
--

CREATE TABLE `assignment` (
  `BOOKING_ID` int(11) NOT NULL,
  `WORKER_ID` varchar(20) NOT NULL,
  `ASSIGNMENT_WAGE` float DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- 表的结构 `booking`
--

CREATE TABLE `booking` (
  `BOOKING_ID` int(11) NOT NULL,
  `CUSTOMER_ID` varchar(20) DEFAULT NULL,
  `SERVICE_ID` int(11) DEFAULT NULL,
  `BOOKING_DATE` date DEFAULT NULL,
  `SERVICE_DATE` date DEFAULT NULL,
  `SERVICE_TIME` time DEFAULT NULL,
  `SERVICE_ADDRESS` varchar(100) DEFAULT NULL,
  `SERVICE_DURATION` enum('4 hours','8hours') DEFAULT NULL,
  `ADDITIONAL_NOTES` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- 表的结构 `cleaning_service`
--

CREATE TABLE `cleaning_service` (
  `SERVICE_ID` int(11) NOT NULL,
  `SERVICE_PRICE` float DEFAULT NULL,
  `SERVICE_TYPE` enum('R','D','M','C') DEFAULT NULL,
  `SERVICE_DESCRIPTION` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- 表的结构 `customize_cleaning`
--

CREATE TABLE `customize_cleaning` (
  `SERVICE_ID` int(11) NOT NULL,
  `CLEANING_AREA` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- 表的结构 `deep_cleaning`
--

CREATE TABLE `deep_cleaning` (
  `SERVICE_ID` int(11) NOT NULL,
  `INTENSITY_LEVEL` enum('Standard','Heavy') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- 表的结构 `move_in_out_cleaning`
--

CREATE TABLE `move_in_out_cleaning` (
  `SERVICE_ID` int(11) NOT NULL,
  `WORKER_NUMBER` int(2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- 表的结构 `payment`
--

CREATE TABLE `payment` (
  `PAYMENT_ID` int(11) NOT NULL,
  `BOOKING_ID` int(11) DEFAULT NULL,
  `PAYMENT_METHOD` enum('Online Banking','e-Wallet') DEFAULT NULL,
  `PAYMENT_AMOUNT` float DEFAULT NULL,
  `PAYMENT_DATETIME` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- 表的结构 `public_user`
--

CREATE TABLE `public_user` (
  `GUEST_ID` varchar(20) NOT NULL,
  `ENTERED_AT` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- 表的结构 `receipt`
--

CREATE TABLE `receipt` (
  `RECEIPT_ID` int(11) NOT NULL,
  `PAYMENT_ID` int(11) DEFAULT NULL,
  `COMPANY_NAME` varchar(26) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- 表的结构 `registered_member`
--

CREATE TABLE `registered_member` (
  `CUSTOMER_ID` varchar(20) NOT NULL,
  `CUSTOMER_NAME` varchar(100) NOT NULL,
  `CUSTOMER_PHONE` varchar(15) NOT NULL,
  `CUSTOMER_ADDRESS` varchar(100) NOT NULL,
  `CUSTOMER_EMAIL` varchar(50) NOT NULL,
  `CUSTOMER_PASSWORD` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- 转存表中的数据 `registered_member`
--

INSERT INTO `registered_member` (`CUSTOMER_ID`, `CUSTOMER_NAME`, `CUSTOMER_PHONE`, `CUSTOMER_ADDRESS`, `CUSTOMER_EMAIL`, `CUSTOMER_PASSWORD`) VALUES
('1', 'Jee Hui Ying', '012-3456789', '123, Jalan Banana, Taman Papaya, 90340, Kota Samarahan, Sarawak. ', '104511@siswa.unimas.my', 'Ying@311'),
('2', 'Lim Gek Hong', '012-4567893', '321, Jalan Papaya, Taman Banana, 90450 Kuching, Sarawak. ', '104763@siswa.unimas.my', 'Hong@427');

-- --------------------------------------------------------

--
-- 表的结构 `regular_cleaning`
--

CREATE TABLE `regular_cleaning` (
  `SERVICE_ID` int(11) NOT NULL,
  `SPECIAL_REQUEST` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- 表的结构 `worker`
--

CREATE TABLE `worker` (
  `WORKER_ID` varchar(20) NOT NULL,
  `WORKER_NAME` varchar(100) DEFAULT NULL,
  `WORKER_PHONE` varchar(15) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- 转储表的索引
--

--
-- 表的索引 `administrator`
--
ALTER TABLE `administrator`
  ADD PRIMARY KEY (`ADMIN_ID`);

--
-- 表的索引 `assignment`
--
ALTER TABLE `assignment`
  ADD PRIMARY KEY (`BOOKING_ID`,`WORKER_ID`),
  ADD KEY `FK_ASSIGNMENT_WORKER` (`WORKER_ID`);

--
-- 表的索引 `booking`
--
ALTER TABLE `booking`
  ADD PRIMARY KEY (`BOOKING_ID`),
  ADD KEY `FK_BOOKING_CUSTOMER` (`CUSTOMER_ID`),
  ADD KEY `FK_BOOKING_SERVICE` (`SERVICE_ID`);

--
-- 表的索引 `cleaning_service`
--
ALTER TABLE `cleaning_service`
  ADD PRIMARY KEY (`SERVICE_ID`);

--
-- 表的索引 `customize_cleaning`
--
ALTER TABLE `customize_cleaning`
  ADD PRIMARY KEY (`SERVICE_ID`);

--
-- 表的索引 `deep_cleaning`
--
ALTER TABLE `deep_cleaning`
  ADD PRIMARY KEY (`SERVICE_ID`);

--
-- 表的索引 `move_in_out_cleaning`
--
ALTER TABLE `move_in_out_cleaning`
  ADD PRIMARY KEY (`SERVICE_ID`);

--
-- 表的索引 `payment`
--
ALTER TABLE `payment`
  ADD PRIMARY KEY (`PAYMENT_ID`),
  ADD KEY `FK_PAYMENT_BOOKING` (`BOOKING_ID`);

--
-- 表的索引 `public_user`
--
ALTER TABLE `public_user`
  ADD PRIMARY KEY (`GUEST_ID`);

--
-- 表的索引 `receipt`
--
ALTER TABLE `receipt`
  ADD PRIMARY KEY (`RECEIPT_ID`),
  ADD KEY `FK_RECEIPT_PAYMENT` (`PAYMENT_ID`);

--
-- 表的索引 `registered_member`
--
ALTER TABLE `registered_member`
  ADD PRIMARY KEY (`CUSTOMER_ID`);

--
-- 表的索引 `regular_cleaning`
--
ALTER TABLE `regular_cleaning`
  ADD PRIMARY KEY (`SERVICE_ID`);

--
-- 表的索引 `worker`
--
ALTER TABLE `worker`
  ADD PRIMARY KEY (`WORKER_ID`);

--
-- 限制导出的表
--

--
-- 限制表 `assignment`
--
ALTER TABLE `assignment`
  ADD CONSTRAINT `FK_ASSIGNMENT_BOOKING` FOREIGN KEY (`BOOKING_ID`) REFERENCES `booking` (`BOOKING_ID`),
  ADD CONSTRAINT `FK_ASSIGNMENT_WORKER` FOREIGN KEY (`WORKER_ID`) REFERENCES `worker` (`WORKER_ID`);

--
-- 限制表 `booking`
--
ALTER TABLE `booking`
  ADD CONSTRAINT `FK_BOOKING_CUSTOMER` FOREIGN KEY (`CUSTOMER_ID`) REFERENCES `registered_member` (`CUSTOMER_ID`),
  ADD CONSTRAINT `FK_BOOKING_SERVICE` FOREIGN KEY (`SERVICE_ID`) REFERENCES `cleaning_service` (`SERVICE_ID`);

--
-- 限制表 `customize_cleaning`
--
ALTER TABLE `customize_cleaning`
  ADD CONSTRAINT `FK_CUSTOMIZE_SERVICE` FOREIGN KEY (`SERVICE_ID`) REFERENCES `cleaning_service` (`SERVICE_ID`);

--
-- 限制表 `deep_cleaning`
--
ALTER TABLE `deep_cleaning`
  ADD CONSTRAINT `FK_DEEP_SERVICE` FOREIGN KEY (`SERVICE_ID`) REFERENCES `cleaning_service` (`SERVICE_ID`);

--
-- 限制表 `move_in_out_cleaning`
--
ALTER TABLE `move_in_out_cleaning`
  ADD CONSTRAINT `FK_MOVE_SERVICE` FOREIGN KEY (`SERVICE_ID`) REFERENCES `cleaning_service` (`SERVICE_ID`);

--
-- 限制表 `payment`
--
ALTER TABLE `payment`
  ADD CONSTRAINT `FK_PAYMENT_BOOKING` FOREIGN KEY (`BOOKING_ID`) REFERENCES `booking` (`BOOKING_ID`);

--
-- 限制表 `receipt`
--
ALTER TABLE `receipt`
  ADD CONSTRAINT `FK_RECEIPT_PAYMENT` FOREIGN KEY (`PAYMENT_ID`) REFERENCES `payment` (`PAYMENT_ID`);

--
-- 限制表 `regular_cleaning`
--
ALTER TABLE `regular_cleaning`
  ADD CONSTRAINT `FK_REGULAR_SERVICE` FOREIGN KEY (`SERVICE_ID`) REFERENCES `cleaning_service` (`SERVICE_ID`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
