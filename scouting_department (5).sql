-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Хост: 127.0.0.1
-- Час створення: Гру 18 2025 р., 15:28
-- Версія сервера: 10.4.32-MariaDB
-- Версія PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База даних: `scouting_department`
--

-- --------------------------------------------------------

--
-- Структура таблиці `characteristics`
--

CREATE TABLE `characteristics` (
  `characteristic_id` int(2) UNSIGNED ZEROFILL NOT NULL,
  `characteristic` varchar(32) NOT NULL,
  `category` enum('technical','tactical','physical','mental') NOT NULL,
  `data_type` enum('quantitive','qualitive') NOT NULL,
  `characteristic_position` enum('Goalkeeper','Defensive','Offensive','General') NOT NULL DEFAULT 'General'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп даних таблиці `characteristics`
--

INSERT INTO `characteristics` (`characteristic_id`, `characteristic`, `category`, `data_type`, `characteristic_position`) VALUES
(01, 'Удари', 'technical', 'quantitive', 'Offensive'),
(02, 'Паси', 'technical', 'quantitive', 'Offensive'),
(03, 'Дриблінг', 'technical', 'quantitive', 'Offensive'),
(04, 'Контроль м\'яча', 'technical', 'quantitive', 'Offensive'),
(05, 'Гра головою', 'technical', 'quantitive', 'Offensive'),
(06, 'Дуелі', 'technical', 'quantitive', 'Offensive'),
(07, 'Швидкість', 'physical', 'quantitive', 'General'),
(08, 'Витривалість', 'physical', 'quantitive', 'General'),
(09, 'Координація', 'physical', 'quantitive', 'General'),
(10, 'Сила', 'physical', 'quantitive', 'General'),
(11, 'Стрибки', 'physical', 'quantitive', 'General'),
(12, 'Рухливість', 'physical', 'quantitive', 'General'),
(13, 'Футбольний IQ', 'tactical', 'qualitive', 'General'),
(14, 'Позиціонування', 'tactical', 'qualitive', 'General'),
(15, 'Гра без м\'яча', 'tactical', 'qualitive', 'General'),
(16, 'Прийняття рішень', 'tactical', 'qualitive', 'General'),
(17, 'Пресинг', 'tactical', 'qualitive', 'General'),
(18, 'Бачення', 'tactical', 'qualitive', 'General'),
(19, 'Лідерські якості', 'mental', 'qualitive', 'General'),
(20, 'Працездатність', 'mental', 'qualitive', 'General'),
(21, 'Стресостійкість', 'mental', 'qualitive', 'General'),
(22, 'Концентрація', 'mental', 'qualitive', 'General'),
(23, 'Командна гра', 'mental', 'qualitive', 'General'),
(24, 'Мотивація', 'mental', 'qualitive', 'General'),
(25, 'Сейви', 'technical', 'quantitive', 'Goalkeeper'),
(26, 'Рефлекси', 'technical', 'quantitive', 'Goalkeeper'),
(27, 'Гра на виході', 'technical', 'quantitive', 'Goalkeeper'),
(28, 'Гра ногами', 'technical', 'quantitive', 'Goalkeeper'),
(29, 'Вибір позиції', 'technical', 'quantitive', 'Goalkeeper'),
(30, 'Гра 1 на 1', 'technical', 'quantitive', 'Goalkeeper'),
(31, 'Перехоплення', 'technical', 'quantitive', 'Defensive'),
(32, 'Підкати', 'technical', 'quantitive', 'Defensive'),
(33, 'Опіка', 'technical', 'quantitive', 'Defensive'),
(34, 'Блокування', 'technical', 'quantitive', 'Defensive'),
(35, 'Персональна опіка', 'technical', 'quantitive', 'Defensive'),
(36, 'Вихід з оборони', 'technical', 'quantitive', 'Defensive');

-- --------------------------------------------------------

--
-- Структура таблиці `clubs`
--

CREATE TABLE `clubs` (
  `club_id` int(7) UNSIGNED ZEROFILL NOT NULL,
  `club_name` varchar(64) NOT NULL,
  `club_country` varchar(32) DEFAULT NULL,
  `club_league` varchar(32) DEFAULT NULL,
  `club_logo` varchar(64) DEFAULT NULL,
  `club_contacts` varchar(128) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп даних таблиці `clubs`
--

INSERT INTO `clubs` (`club_id`, `club_name`, `club_country`, `club_league`, `club_logo`, `club_contacts`) VALUES
(0000001, 'Karpaty Lviv', 'Україна', 'УПЛ', 'Karpaty.png', 'karpaty@gmail.com'),
(0000002, 'Shakhtar Donetsk', 'Україна', 'УПЛ', 'Shakhtar_Donetsk.png', 'shakhtar@gmail.com'),
(0000003, 'Dynamo Kyiv', 'Україна', 'УПЛ', 'Dynamo_Kyiv.png', 'dynamokyiv@gmail.com'),
(0000004, 'Rukh', 'Україна', 'УПЛ', 'Rukh.png', 'rukh@gmail.com');

-- --------------------------------------------------------

--
-- Структура таблиці `financial_data`
--

CREATE TABLE `financial_data` (
  `fin_data_id` int(7) UNSIGNED ZEROFILL NOT NULL,
  `player_id` int(7) UNSIGNED ZEROFILL NOT NULL,
  `market_value` decimal(10,2) DEFAULT 0.00,
  `contract_expires` date DEFAULT NULL,
  `player_agency` varchar(32) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп даних таблиці `financial_data`
--

INSERT INTO `financial_data` (`fin_data_id`, `player_id`, `market_value`, `contract_expires`, `player_agency`) VALUES
(0000001, 0000001, 400000.00, '2027-06-30', NULL),
(0000002, 0000002, 1000000.00, '2027-06-30', 'ProStar'),
(0000003, 0000003, 700000.00, '2026-06-30', NULL),
(0000004, 0000004, 1200000.00, '2028-06-30', 'Fabio Mello Sports'),
(0000005, 0000005, 1000000.00, '2029-06-30', 'ProStar'),
(0000006, 0000006, 800000.00, '2026-12-31', 'Trident Consulting'),
(0000007, 0000007, 400000.00, '2029-06-30', 'MSM Group'),
(0000008, 0000008, 700000.00, '2028-12-31', 'FAMK Group'),
(0000009, 0000009, 100000.00, '2027-06-30', NULL),
(0000010, 0000010, 100000.00, '2027-06-30', NULL),
(0000011, 0000011, 2000000.00, '2027-06-30', 'ProStar'),
(0000023, 0000015, 800000.00, '2027-06-30', 'Talented Birds'),
(0000096, 0000026, 800000.00, '2026-06-30', 'BM SOCCER'),
(0000097, 0000027, 900000.00, '2028-06-30', 'ProStar'),
(0000098, 0000028, 1200000.00, '2026-06-30', 'Galka Scouting ...'),
(0000099, 0000034, 150000.00, '2026-06-30', NULL),
(0000116, 0000035, 100000.00, '2027-08-30', 'MSB Sports'),
(0000134, 0000036, 500000.00, '2027-06-30', 'MSM Group');

-- --------------------------------------------------------

--
-- Структура таблиці `injury_data`
--

CREATE TABLE `injury_data` (
  `injury_id` int(7) UNSIGNED ZEROFILL NOT NULL,
  `player_id` int(7) UNSIGNED ZEROFILL NOT NULL,
  `injury_type` varchar(32) DEFAULT NULL,
  `injury_date` date DEFAULT NULL,
  `return_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп даних таблиці `injury_data`
--

INSERT INTO `injury_data` (`injury_id`, `player_id`, `injury_type`, `injury_date`, `return_date`) VALUES
(0000001, 0000002, 'Corona virus', '2020-10-04', '2020-10-15'),
(0000002, 0000006, 'muscular problems', '2024-05-25', '2024-06-17'),
(0000003, 0000006, 'Head injury', '2023-04-19', '2023-04-25'),
(0000004, 0000006, 'Nose injury', '2022-11-19', '2022-12-01'),
(0000005, 0000008, 'Torn ankle ligaments', '2024-08-11', '2024-09-28'),
(0000011, 0000010, 'unknown injury', '2025-10-27', '2025-11-06'),
(0000012, 0000011, 'Hip flexor problems', '2025-07-17', '2025-08-15'),
(0000013, 0000011, 'unknown injury', '2024-05-27', '2024-07-15'),
(0000022, 0000015, 'unknown injury', '2025-03-05', '2025-04-03'),
(0000023, 0000015, 'unknown injury', '2023-08-06', '2023-08-22'),
(0000024, 0000015, 'Muscle injury', '2020-09-30', '2020-12-25'),
(0000025, 0000027, 'Inner ligament injury', '2025-03-20', '2025-10-24'),
(0000026, 0000027, 'chickenpox', '2024-08-17', '2024-08-22'),
(0000027, 0000027, 'unknown injury', '2024-05-27', '2024-06-17'),
(0000028, 0000027, 'Inner ligament injury', '2023-01-15', '2023-04-11'),
(0000029, 0000028, 'strain', '2023-09-26', '2023-10-20');

-- --------------------------------------------------------

--
-- Структура таблиці `players`
--

CREATE TABLE `players` (
  `player_id` int(7) UNSIGNED ZEROFILL NOT NULL,
  `player_surname` varchar(32) NOT NULL,
  `player_name` varchar(32) NOT NULL,
  `player_photo` varchar(128) DEFAULT NULL,
  `birth_date` date DEFAULT NULL,
  `nationality` varchar(64) DEFAULT NULL,
  `position_id` int(2) UNSIGNED ZEROFILL DEFAULT NULL,
  `height` int(3) DEFAULT NULL,
  `foot` enum('Права','Ліва','Обидві') DEFAULT NULL,
  `transfermarkt` varchar(256) NOT NULL,
  `club_id` int(7) UNSIGNED ZEROFILL DEFAULT NULL,
  `player_status` enum('Основний гравець','Гравець юнацької команди','Резервний гравець','Запасний гравець','В оренді','Присутній у БД') DEFAULT 'Присутній у БД',
  `scouting_status` enum('На перегляді','Пріоритетний трансфер','Оренда','На стадії переговорів','Гравець команди','У оренді') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп даних таблиці `players`
--

INSERT INTO `players` (`player_id`, `player_surname`, `player_name`, `player_photo`, `birth_date`, `nationality`, `position_id`, `height`, `foot`, `transfermarkt`, `club_id`, `player_status`, `scouting_status`) VALUES
(0000001, 'Domchak', 'Nazar', 'https://img.a.transfermarkt.technology/portrait/header/1161403-1693494304.png?lm=1', '2007-04-06', 'Ukraine', 01, 190, 'Права', 'https://www.transfermarkt.com/nazar-domchak/profil/spieler/1161403', 0000001, 'Основний гравець', 'Гравець команди'),
(0000002, 'Baboglo', 'Vladyslav', 'https://img.a.transfermarkt.technology/portrait/header/567873-1723703553.png?lm=1', '1998-11-14', 'MoldovaUkraine', 02, 188, 'Права', 'https://www.transfermarkt.com/vladyslav-baboglo/profil/spieler/567873', 0000001, 'Основний гравець', 'Гравець команди'),
(0000003, 'Chachua', 'Ambrosiy', 'https://img.a.transfermarkt.technology/portrait/header/212232-1693493466.png?lm=1', '1994-04-02', 'UkraineGeorgia', 07, 171, 'Права', 'https://www.transfermarkt.com/ambrosiy-chachua/profil/spieler/212232', 0000001, 'Основний гравець', 'Гравець команди'),
(0000004, 'Bruninho', '', 'https://img.a.transfermarkt.technology/portrait/header/584083-1725532383.png?lm=1', '2000-04-27', 'Brazil', 07, 175, 'Права', 'https://www.transfermarkt.com/bruninho/profil/spieler/584083', 0000001, 'Основний гравець', 'Гравець команди'),
(0000005, 'Krasnopir', 'Ihor', 'https://img.a.transfermarkt.technology/portrait/header/1045187-1723575120.png?lm=1', '2002-12-01', 'Ukraine', 12, 187, 'Права', 'https://www.transfermarkt.com/igor-krasnopir/profil/spieler/1045187', 0000001, 'Основний гравець', 'Гравець команди'),
(0000006, 'Roman', 'Vitaliy', 'https://img.a.transfermarkt.technology/portrait/header/726038-1723574528.png?lm=1', '2003-04-14', 'Ukraine', 04, 178, 'Права', 'https://www.transfermarkt.com/vitaliy-roman/profil/spieler/726038', 0000004, 'Основний гравець', 'Пріоритетний трансфер'),
(0000007, 'Faryna', 'Marian', 'https://img.a.transfermarkt.technology/portrait/header/935039-1723486587.png?lm=1', '2003-08-28', 'Ukraine', 02, 180, 'Ліва', 'https://www.transfermarkt.com/maryan-faryna/profil/spieler/935039', 0000002, 'Резервний гравець', 'Оренда'),
(0000008, 'Ponomarenko', 'Matvii', 'https://img.a.transfermarkt.technology/portrait/header/1074053-1726135667.png?lm=1', '2006-01-11', 'Ukraine', 12, 188, 'Права', 'https://www.transfermarkt.com/matviy-ponomarenko/profil/spieler/1074053', 0000003, 'Резервний гравець', 'На перегляді'),
(0000009, 'Kokodynyak', 'Yuriy', 'https://img.a.transfermarkt.technology/portrait/header/1290890-1722601064.png?lm=1', '2007-07-14', 'Ukraine', 04, 181, 'Ліва', 'https://www.transfermarkt.com/yuriy-kokodynyak/profil/spieler/1290890', 0000001, 'Гравець юнацької команди', 'На перегляді'),
(0000010, 'Chaban', 'Ivan', 'https://img.a.transfermarkt.technology/portrait/header/1073028-1669384756.png?lm=1', '2006-07-24', 'Ukraine', 06, 174, 'Ліва', 'https://www.transfermarkt.com/ivan-chaban/profil/spieler/1073028', 0000001, 'Гравець юнацької команди', 'Гравець команди'),
(0000011, 'Kvasnytsya', 'Ilya', 'https://img.a.transfermarkt.technology/portrait/header/936825-1723574977.png?lm=1', '2003-03-20', 'Ukraine', 11, 174, 'Права', 'https://www.transfermarkt.com/ilya-kvasnytsya/profil/spieler/936825', 0000004, 'Основний гравець', 'У оренді'),
(0000015, 'Miroshnichenko', 'Denys', 'https://img.a.transfermarkt.technology/portrait/header/244262-1723703512.png?lm=1', '1994-10-11', 'Ukraine', 03, 178, 'Ліва', 'https://www.transfermarkt.com/denys-miroshnichenko/profil/spieler/244262', 0000001, 'Основний гравець', 'Гравець команди'),
(0000026, 'Neves', 'Igor', 'https://img.a.transfermarkt.technology/portrait/header/804264-1693493802.png?lm=1', '1999-03-13', 'Brazil', 10, 178, '', 'https://www.transfermarkt.com/igor-neves/profil/spieler/804264', 0000001, 'Основний гравець', 'Гравець команди'),
(0000027, 'Sych', 'Oleksiy', 'https://img.a.transfermarkt.technology/portrait/header/748939-1723574459.png?lm=1', '2001-04-01', 'Ukraine', 04, 185, 'Права', 'https://www.transfermarkt.com/oleksiy-sych/profil/spieler/748939', 0000001, 'Основний гравець', 'Гравець команди'),
(0000028, 'Álvarez', 'Pablo', 'https://img.a.transfermarkt.technology/portrait/header/527968-1723703666.png?lm=1', '1997-04-23', 'Spain', 05, 187, 'Ліва', 'https://www.transfermarkt.com/pablo-alvarez/profil/spieler/527968', 0000001, 'Основний гравець', 'Гравець команди'),
(0000034, 'Burtnyk', 'Vasyl', 'https://img.a.transfermarkt.technology/portrait/header/1292610-1724261528.png?lm=1', '2002-07-23', 'Ukraine', 02, 189, 'Права', 'https://www.transfermarkt.com/vasyl-burtnyk/profil/spieler/1292610', 0000003, 'Присутній у БД', NULL),
(0000035, 'Fabiano', '', 'https://img.a.transfermarkt.technology/portrait/header/1093843-1741708985.png?lm=1', '2006-04-15', 'Brazil', 10, 184, 'Права', 'https://www.transfermarkt.com/fabiano/profil/spieler/1093843', 0000001, 'Присутній у БД', NULL),
(0000036, 'Shakh', 'Artur', 'https://img.a.transfermarkt.technology/portrait/header/1052373-1693493619.png?lm=1', '2005-05-11', 'Ukraine', 06, 175, 'Права', 'https://www.transfermarkt.com/artur-shakh/profil/spieler/1052373', 0000001, 'Запасний гравець', 'Гравець команди');

-- --------------------------------------------------------

--
-- Структура таблиці `player_characteristics`
--

CREATE TABLE `player_characteristics` (
  `pc_id` int(7) UNSIGNED ZEROFILL NOT NULL,
  `player_id` int(7) UNSIGNED ZEROFILL NOT NULL,
  `characteristic_id` int(4) UNSIGNED ZEROFILL NOT NULL,
  `score` int(3) DEFAULT NULL,
  `level` enum('Низький','Нижче середнього','Середній','Вище середнього','Високий') DEFAULT NULL,
  `report_id` int(7) UNSIGNED ZEROFILL NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп даних таблиці `player_characteristics`
--

INSERT INTO `player_characteristics` (`pc_id`, `player_id`, `characteristic_id`, `score`, `level`, `report_id`) VALUES
(0000001, 0000004, 0005, 56, 'Низький', 0000001),
(0000002, 0000004, 0003, 84, 'Низький', 0000001),
(0000003, 0000004, 0006, 78, 'Низький', 0000001),
(0000004, 0000004, 0004, 81, 'Низький', 0000001),
(0000005, 0000004, 0002, 78, 'Низький', 0000001),
(0000006, 0000004, 0001, 77, 'Низький', 0000001),
(0000007, 0000004, 0008, 73, 'Низький', 0000001),
(0000008, 0000004, 0009, 77, 'Низький', 0000001),
(0000009, 0000004, 0012, 77, 'Низький', 0000001),
(0000010, 0000004, 0010, 70, 'Низький', 0000001),
(0000011, 0000004, 0011, 67, 'Низький', 0000001),
(0000012, 0000004, 0007, 79, 'Низький', 0000001),
(0000013, 0000004, 0018, 0, 'Високий', 0000001),
(0000014, 0000004, 0015, 0, 'Середній', 0000001),
(0000015, 0000004, 0014, 0, 'Вище середнього', 0000001),
(0000016, 0000004, 0017, 0, 'Середній', 0000001),
(0000017, 0000004, 0016, 0, 'Вище середнього', 0000001),
(0000018, 0000004, 0013, 0, 'Високий', 0000001),
(0000019, 0000004, 0023, 0, 'Вище середнього', 0000001),
(0000020, 0000004, 0022, 0, 'Середній', 0000001),
(0000021, 0000004, 0019, 0, 'Середній', 0000001),
(0000022, 0000004, 0024, 0, 'Середній', 0000001),
(0000023, 0000004, 0020, 0, 'Вище середнього', 0000001),
(0000024, 0000004, 0021, 0, 'Середній', 0000001),
(0000025, 0000003, 0005, 65, 'Низький', 0000002),
(0000026, 0000003, 0003, 73, 'Низький', 0000002),
(0000027, 0000003, 0006, 73, 'Низький', 0000002),
(0000028, 0000003, 0004, 76, 'Низький', 0000002),
(0000029, 0000003, 0002, 81, 'Низький', 0000002),
(0000030, 0000003, 0001, 76, 'Низький', 0000002),
(0000031, 0000003, 0008, 67, 'Низький', 0000002),
(0000032, 0000003, 0009, 72, 'Низький', 0000002),
(0000033, 0000003, 0012, 76, 'Низький', 0000002),
(0000034, 0000003, 0010, 66, 'Низький', 0000002),
(0000035, 0000003, 0011, 71, 'Низький', 0000002),
(0000036, 0000003, 0007, 70, 'Низький', 0000002),
(0000037, 0000003, 0018, 0, 'Вище середнього', 0000002),
(0000038, 0000003, 0015, 0, 'Середній', 0000002),
(0000039, 0000003, 0014, 0, 'Вище середнього', 0000002),
(0000040, 0000003, 0017, 0, 'Середній', 0000002),
(0000041, 0000003, 0016, 0, 'Вище середнього', 0000002),
(0000042, 0000003, 0013, 0, 'Вище середнього', 0000002),
(0000043, 0000003, 0023, 0, 'Вище середнього', 0000002),
(0000044, 0000003, 0022, 0, 'Вище середнього', 0000002),
(0000045, 0000003, 0019, 0, 'Високий', 0000002),
(0000046, 0000003, 0024, 0, 'Вище середнього', 0000002),
(0000047, 0000003, 0020, 0, 'Середній', 0000002),
(0000048, 0000003, 0021, 0, 'Вище середнього', 0000002),
(0000049, 0000008, 0005, 71, 'Низький', 0000003),
(0000050, 0000008, 0003, 62, 'Низький', 0000003),
(0000051, 0000008, 0006, 66, 'Низький', 0000003),
(0000052, 0000008, 0004, 65, 'Низький', 0000003),
(0000053, 0000008, 0002, 61, 'Низький', 0000003),
(0000054, 0000008, 0001, 73, 'Низький', 0000003),
(0000055, 0000008, 0008, 74, 'Низький', 0000003),
(0000056, 0000008, 0009, 71, 'Низький', 0000003),
(0000057, 0000008, 0012, 72, 'Низький', 0000003),
(0000058, 0000008, 0010, 76, 'Низький', 0000003),
(0000059, 0000008, 0011, 79, 'Низький', 0000003),
(0000060, 0000008, 0007, 70, 'Низький', 0000003),
(0000061, 0000008, 0018, 0, 'Середній', 0000003),
(0000062, 0000008, 0015, 0, 'Середній', 0000003),
(0000063, 0000008, 0014, 0, 'Вище середнього', 0000003),
(0000064, 0000008, 0017, 0, 'Середній', 0000003),
(0000065, 0000008, 0016, 0, 'Вище середнього', 0000003),
(0000066, 0000008, 0013, 0, 'Середній', 0000003),
(0000067, 0000008, 0023, 0, 'Середній', 0000003),
(0000068, 0000008, 0022, 0, 'Вище середнього', 0000003),
(0000069, 0000008, 0019, 0, 'Нижче середнього', 0000003),
(0000070, 0000008, 0024, 0, 'Середній', 0000003),
(0000071, 0000008, 0020, 0, 'Середній', 0000003),
(0000072, 0000008, 0021, 0, 'Нижче середнього', 0000003),
(0000073, 0000001, 0029, 64, NULL, 0000004),
(0000074, 0000001, 0030, 62, NULL, 0000004),
(0000075, 0000001, 0027, 58, NULL, 0000004),
(0000076, 0000001, 0028, 68, NULL, 0000004),
(0000077, 0000001, 0026, 72, NULL, 0000004),
(0000078, 0000001, 0025, 73, NULL, 0000004),
(0000079, 0000001, 0008, 45, NULL, 0000004),
(0000080, 0000001, 0009, 66, NULL, 0000004),
(0000081, 0000001, 0012, 69, NULL, 0000004),
(0000082, 0000001, 0010, 63, NULL, 0000004),
(0000083, 0000001, 0011, 75, NULL, 0000004),
(0000084, 0000001, 0007, 42, NULL, 0000004),
(0000085, 0000001, 0018, NULL, 'Середній', 0000004),
(0000086, 0000001, 0015, NULL, 'Низький', 0000004),
(0000087, 0000001, 0014, NULL, 'Нижче середнього', 0000004),
(0000088, 0000001, 0017, NULL, 'Нижче середнього', 0000004),
(0000089, 0000001, 0016, NULL, 'Середній', 0000004),
(0000090, 0000001, 0013, NULL, 'Середній', 0000004),
(0000091, 0000001, 0023, NULL, 'Середній', 0000004),
(0000092, 0000001, 0022, NULL, 'Нижче середнього', 0000004),
(0000093, 0000001, 0019, NULL, 'Середній', 0000004),
(0000094, 0000001, 0024, NULL, 'Вище середнього', 0000004),
(0000095, 0000001, 0020, NULL, 'Середній', 0000004),
(0000096, 0000001, 0021, NULL, 'Нижче середнього', 0000004),
(0000121, 0000005, 0005, 72, NULL, 0000006),
(0000122, 0000005, 0003, 64, NULL, 0000006),
(0000123, 0000005, 0006, 68, NULL, 0000006),
(0000124, 0000005, 0004, 64, NULL, 0000006),
(0000125, 0000005, 0002, 68, NULL, 0000006),
(0000126, 0000005, 0001, 74, NULL, 0000006),
(0000127, 0000005, 0008, 72, NULL, 0000006),
(0000128, 0000005, 0009, 66, NULL, 0000006),
(0000129, 0000005, 0012, 64, NULL, 0000006),
(0000130, 0000005, 0010, 74, NULL, 0000006),
(0000131, 0000005, 0011, 72, NULL, 0000006),
(0000132, 0000005, 0007, 67, NULL, 0000006),
(0000133, 0000005, 0018, NULL, 'Нижче середнього', 0000006),
(0000134, 0000005, 0015, NULL, 'Середній', 0000006),
(0000135, 0000005, 0014, NULL, 'Вище середнього', 0000006),
(0000136, 0000005, 0017, NULL, 'Середній', 0000006),
(0000137, 0000005, 0016, NULL, 'Середній', 0000006),
(0000138, 0000005, 0013, NULL, 'Середній', 0000006),
(0000139, 0000005, 0023, NULL, 'Середній', 0000006),
(0000140, 0000005, 0022, NULL, 'Нижче середнього', 0000006),
(0000141, 0000005, 0019, NULL, 'Нижче середнього', 0000006),
(0000142, 0000005, 0024, NULL, 'Середній', 0000006),
(0000143, 0000005, 0020, NULL, 'Середній', 0000006),
(0000144, 0000005, 0021, NULL, 'Вище середнього', 0000006);

-- --------------------------------------------------------

--
-- Дублююча структура для представлення `player_details`
-- (Див. нижче для фактичного подання)
--
CREATE TABLE `player_details` (
`player_id` int(7) unsigned zerofill
,`full_name` varchar(65)
,`player_photo` varchar(128)
,`birth_date` date
,`position_code` varchar(3)
,`club_name` varchar(64)
,`market_value` decimal(10,2)
,`player_status` enum('Основний гравець','Гравець юнацької команди','Резервний гравець','Запасний гравець','В оренді','Присутній у БД')
,`scouting_status` enum('На перегляді','Пріоритетний трансфер','Оренда','На стадії переговорів','Гравець команди','У оренді')
);

-- --------------------------------------------------------

--
-- Структура таблиці `player_statistics`
--

CREATE TABLE `player_statistics` (
  `statistics_id` int(7) UNSIGNED ZEROFILL NOT NULL,
  `player_id` int(7) UNSIGNED ZEROFILL NOT NULL,
  `season` varchar(10) NOT NULL,
  `matches_played` int(3) UNSIGNED NOT NULL DEFAULT 0,
  `minutes_played` int(4) UNSIGNED NOT NULL DEFAULT 0,
  `goals` int(3) UNSIGNED NOT NULL DEFAULT 0,
  `assists` int(3) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Дамп даних таблиці `player_statistics`
--

INSERT INTO `player_statistics` (`statistics_id`, `player_id`, `season`, `matches_played`, `minutes_played`, `goals`, `assists`) VALUES
(0000019, 0000002, '25/26', 15, 1286, 1, 1),
(0000020, 0000004, '25/26', 16, 1304, 6, 2),
(0000021, 0000005, '25/26', 18, 1061, 5, 1),
(0000022, 0000006, '25/26', 9, 712, 2, 1),
(0000023, 0000007, '25/26', 2, 91, 0, 0),
(0000024, 0000008, '25/26', 18, 926, 10, 2),
(0000025, 0000001, '25/26', 15, 1350, 0, 1),
(0000027, 0000003, '25/26', 17, 1318, 0, 2),
(0000041, 0000009, '25/26', 9, 621, 0, 1),
(0000042, 0000010, '25/26', 14, 1039, 1, 4),
(0000043, 0000011, '25/26', 16, 954, 1, 3),
(0000055, 0000015, '25/26', 15, 1266, 1, 4),
(0000149, 0000026, '25/26', 15, 611, 2, 1),
(0000150, 0000027, '25/26', 7, 546, 0, 0),
(0000151, 0000028, '25/26', 13, 1010, 2, 1),
(0000152, 0000034, '25/26', 5, 450, 0, 1),
(0000169, 0000035, '25/26', 13, 237, 1, 2),
(0000187, 0000036, '25/26', 10, 405, 0, 0);

-- --------------------------------------------------------

--
-- Структура таблиці `positions`
--

CREATE TABLE `positions` (
  `position_id` int(2) UNSIGNED NOT NULL,
  `position_code` varchar(3) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `position_name` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `position_category` enum('Голкіпер','Захист','Півзахист','Напад') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Дамп даних таблиці `positions`
--

INSERT INTO `positions` (`position_id`, `position_code`, `position_name`, `position_category`) VALUES
(1, 'ВРТ', 'Воротар', 'Голкіпер'),
(2, 'ЦЗ', 'Центральний захисник', 'Захист'),
(3, 'ЛЗ', 'Лівий захисник', 'Захист'),
(4, 'ПЗ', 'Правий захисник', 'Захист'),
(5, 'ОПЗ', 'Опорний півзахисник', 'Півзахист'),
(6, 'ЦПЗ', 'Центральний півзахисник', 'Півзахист'),
(7, 'АПЗ', 'Атакувальний півзахисник', 'Півзахист'),
(8, 'ЛПЗ', 'Лівий півзахисник', 'Півзахист'),
(9, 'ППЗ', 'Правий півзахисник', 'Півзахист'),
(10, 'ЛВ', 'Лівий вінгер', 'Напад'),
(11, 'ПВ', 'Правий вінгер', 'Напад'),
(12, 'ФРВ', 'Форвард', 'Напад');

-- --------------------------------------------------------

--
-- Структура таблиці `scouting_requests`
--

CREATE TABLE `scouting_requests` (
  `assignment_id` int(7) UNSIGNED ZEROFILL NOT NULL,
  `created_by` int(2) UNSIGNED ZEROFILL NOT NULL,
  `scout_id` int(4) UNSIGNED ZEROFILL NOT NULL,
  `player_id` int(7) UNSIGNED ZEROFILL NOT NULL,
  `message` varchar(128) DEFAULT NULL,
  `request_status` enum('active','completed') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп даних таблиці `scouting_requests`
--

INSERT INTO `scouting_requests` (`assignment_id`, `created_by`, `scout_id`, `player_id`, `message`, `request_status`, `created_at`) VALUES
(0000001, 01, 0001, 0000015, 'переглянути гру в захисті', 'completed', '2025-12-15 19:03:58');

-- --------------------------------------------------------

--
-- Структура таблиці `scouts`
--

CREATE TABLE `scouts` (
  `scout_id` int(4) UNSIGNED ZEROFILL NOT NULL,
  `scout_name` varchar(64) NOT NULL,
  `scout_surname` varchar(64) NOT NULL,
  `scout_email` varchar(64) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп даних таблиці `scouts`
--

INSERT INTO `scouts` (`scout_id`, `scout_name`, `scout_surname`, `scout_email`) VALUES
(0001, 'Fabricio', 'Roman', 'fromano@karpaty.com'),
(0002, 'Scout', 'Scout', '');

-- --------------------------------------------------------

--
-- Структура таблиці `scout_reports`
--

CREATE TABLE `scout_reports` (
  `report_id` int(7) UNSIGNED ZEROFILL NOT NULL,
  `player_id` int(7) UNSIGNED ZEROFILL NOT NULL,
  `scout_id` int(3) UNSIGNED ZEROFILL NOT NULL,
  `report_summary` varchar(256) NOT NULL,
  `report_date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп даних таблиці `scout_reports`
--

INSERT INTO `scout_reports` (`report_id`, `player_id`, `scout_id`, `report_summary`, `report_date`) VALUES
(0000001, 0000004, 001, 'Універсальний футболіст. Може зіграти як у півзахисті, так і на фланзі атаки. Часто грає під форвардом. Висока технічність. Працьовитий', '2025-12-05'),
(0000002, 0000003, 001, 'Солідний, універсальний гравець. Може зіграти як в центрі півзахисту, так і на правому фланзі атаки. Гарне бачення поля, здатен активно підключатись як до атаки, так і до оборони. Справжній лідер та душа команди', '2025-12-05'),
(0000003, 0000008, 002, 'Перспективний форвард. Хороші задатки форварда...', '2025-12-05'),
(0000004, 0000001, 001, 'Вирізняється хорошою реакцією, впевненими діями на лінії та стабільною грою після ударів з близької дистанції. Добре читає епізоди, активно працює ногами й не боїться виходити з воріт, що дозволяє команді вище тримати оборону. Потребує подальшого розвитку ', '2025-12-15'),
(0000006, 0000005, 001, 'Хороший форвард', '2025-12-15');

-- --------------------------------------------------------

--
-- Дублююча структура для представлення `scout_reports_view`
-- (Див. нижче для фактичного подання)
--
CREATE TABLE `scout_reports_view` (
);

-- --------------------------------------------------------

--
-- Структура таблиці `users`
--

CREATE TABLE `users` (
  `user_id` int(2) UNSIGNED ZEROFILL NOT NULL,
  `username` varchar(32) NOT NULL,
  `user_email` varchar(128) NOT NULL,
  `password_hash` varchar(128) NOT NULL,
  `role` enum('admin','manager','scout','head_coach') NOT NULL,
  `is_active` tinyint(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп даних таблиці `users`
--

INSERT INTO `users` (`user_id`, `username`, `user_email`, `password_hash`, `role`, `is_active`) VALUES
(01, 'АДМІН', 'admin@karpaty.com', '$2y$10$t8TeopQI5s8opHjGSzC8Me1fH0jY7e6mXna9IOSfgpM1LxbRRhxZ6', 'admin', 1),
(02, 'Владислав Лупашко', 'vlupashko@karpaty.com', '$2y$10$ljg4tKHws56lXBtMwhOT5eNYrRXIxPt7ZcdBFdGAgfFwELCsg0aOK', 'head_coach', 1),
(03, 'Rusol Andriy', 'arusol@gmail.com', '$2y$10$zrUoqkwbp94fycnzoGqnj.hzffOt4SKRdluIYGR.QkezDslMprCC.', 'manager', 1),
(06, 'Fabricio Roman', 'fromano@karpaty.com', '$2y$10$5/wbh8HdHMkuFPDqA3xJmOq/RZJaYWrp2X1CDH8AaTH3IBMcPl0Je', 'scout', 1),
(07, 'Scout Scout', 'scout@karpaty.com', '$2y$10$MbXcCI86V/6Fc12aixUjQOk/azEytkKfo/IL24s/RydOHYG7sms52', 'scout', 1);

-- --------------------------------------------------------

--
-- Структура таблиці `videomaterials`
--

CREATE TABLE `videomaterials` (
  `material_id` int(7) UNSIGNED ZEROFILL NOT NULL,
  `player_id` int(7) UNSIGNED ZEROFILL NOT NULL,
  `material_link` varchar(128) NOT NULL,
  `material_notes` varchar(256) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп даних таблиці `videomaterials`
--

INSERT INTO `videomaterials` (`material_id`, `player_id`, `material_link`, `material_notes`) VALUES
(0000001, 0000005, 'https://www.youtube.com/embed/o3yYiw4Fbqc', 'Ранні роки дорослого футболу');

-- --------------------------------------------------------

--
-- Структура для представлення `player_details`
--
DROP TABLE IF EXISTS `player_details`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `player_details`  AS SELECT `p`.`player_id` AS `player_id`, concat(`p`.`player_name`,' ',`p`.`player_surname`) AS `full_name`, `p`.`player_photo` AS `player_photo`, `p`.`birth_date` AS `birth_date`, `pos`.`position_code` AS `position_code`, `c`.`club_name` AS `club_name`, `f`.`market_value` AS `market_value`, `p`.`player_status` AS `player_status`, `p`.`scouting_status` AS `scouting_status` FROM (((`players` `p` left join `positions` `pos` on(`p`.`position_id` = `pos`.`position_id`)) left join `clubs` `c` on(`p`.`club_id` = `c`.`club_id`)) left join `financial_data` `f` on(`p`.`player_id` = `f`.`player_id`)) ;

-- --------------------------------------------------------

--
-- Структура для представлення `scout_reports_view`
--
DROP TABLE IF EXISTS `scout_reports_view`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `scout_reports_view`  AS SELECT `r`.`report_id` AS `report_id`, `r`.`report_date` AS `report_date`, `r`.`report_summary` AS `report_summary`, `r`.`scout_id` AS `scout_id`, concat(`s`.`scout_name`,' ',`s`.`scout_surname`) AS `scout_fullname`, `s`.`scout_region` AS `scout_region`, `r`.`player_id` AS `player_id`, `p`.`full_name` AS `full_name`, `p`.`player_photo` AS `player_photo`, `p`.`club_name` AS `club_name`, `p`.`position_code` AS `position_code`, `p`.`scouting_status` AS `scouting_status` FROM ((`scout_reports` `r` join `scouts` `s` on(`r`.`scout_id` = `s`.`scout_id`)) join `player_details` `p` on(`r`.`player_id` = `p`.`player_id`)) ;

--
-- Індекси збережених таблиць
--

--
-- Індекси таблиці `characteristics`
--
ALTER TABLE `characteristics`
  ADD PRIMARY KEY (`characteristic_id`);

--
-- Індекси таблиці `clubs`
--
ALTER TABLE `clubs`
  ADD PRIMARY KEY (`club_id`);

--
-- Індекси таблиці `financial_data`
--
ALTER TABLE `financial_data`
  ADD PRIMARY KEY (`fin_data_id`),
  ADD UNIQUE KEY `player_id` (`player_id`);

--
-- Індекси таблиці `injury_data`
--
ALTER TABLE `injury_data`
  ADD PRIMARY KEY (`injury_id`),
  ADD UNIQUE KEY `player_id` (`player_id`,`injury_date`);

--
-- Індекси таблиці `players`
--
ALTER TABLE `players`
  ADD PRIMARY KEY (`player_id`),
  ADD KEY `club_id` (`club_id`),
  ADD KEY `position_id` (`position_id`);

--
-- Індекси таблиці `player_characteristics`
--
ALTER TABLE `player_characteristics`
  ADD PRIMARY KEY (`pc_id`),
  ADD KEY `characteristic_id` (`characteristic_id`),
  ADD KEY `player_id` (`player_id`),
  ADD KEY `report_id` (`report_id`);

--
-- Індекси таблиці `player_statistics`
--
ALTER TABLE `player_statistics`
  ADD PRIMARY KEY (`statistics_id`),
  ADD UNIQUE KEY `player_id` (`player_id`,`season`);

--
-- Індекси таблиці `positions`
--
ALTER TABLE `positions`
  ADD PRIMARY KEY (`position_id`);

--
-- Індекси таблиці `scouting_requests`
--
ALTER TABLE `scouting_requests`
  ADD PRIMARY KEY (`assignment_id`),
  ADD KEY `scout_id` (`scout_id`),
  ADD KEY `player_id` (`player_id`);

--
-- Індекси таблиці `scouts`
--
ALTER TABLE `scouts`
  ADD PRIMARY KEY (`scout_id`);

--
-- Індекси таблиці `scout_reports`
--
ALTER TABLE `scout_reports`
  ADD PRIMARY KEY (`report_id`),
  ADD KEY `player_id` (`player_id`),
  ADD KEY `scout_id` (`scout_id`);

--
-- Індекси таблиці `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`);

--
-- Індекси таблиці `videomaterials`
--
ALTER TABLE `videomaterials`
  ADD PRIMARY KEY (`material_id`),
  ADD KEY `player_id` (`player_id`);

--
-- AUTO_INCREMENT для збережених таблиць
--

--
-- AUTO_INCREMENT для таблиці `characteristics`
--
ALTER TABLE `characteristics`
  MODIFY `characteristic_id` int(2) UNSIGNED ZEROFILL NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT для таблиці `clubs`
--
ALTER TABLE `clubs`
  MODIFY `club_id` int(7) UNSIGNED ZEROFILL NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT для таблиці `financial_data`
--
ALTER TABLE `financial_data`
  MODIFY `fin_data_id` int(7) UNSIGNED ZEROFILL NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=135;

--
-- AUTO_INCREMENT для таблиці `injury_data`
--
ALTER TABLE `injury_data`
  MODIFY `injury_id` int(7) UNSIGNED ZEROFILL NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=62;

--
-- AUTO_INCREMENT для таблиці `players`
--
ALTER TABLE `players`
  MODIFY `player_id` int(7) UNSIGNED ZEROFILL NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT для таблиці `player_characteristics`
--
ALTER TABLE `player_characteristics`
  MODIFY `pc_id` int(7) UNSIGNED ZEROFILL NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=241;

--
-- AUTO_INCREMENT для таблиці `player_statistics`
--
ALTER TABLE `player_statistics`
  MODIFY `statistics_id` int(7) UNSIGNED ZEROFILL NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=188;

--
-- AUTO_INCREMENT для таблиці `positions`
--
ALTER TABLE `positions`
  MODIFY `position_id` int(2) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT для таблиці `scouting_requests`
--
ALTER TABLE `scouting_requests`
  MODIFY `assignment_id` int(7) UNSIGNED ZEROFILL NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT для таблиці `scouts`
--
ALTER TABLE `scouts`
  MODIFY `scout_id` int(4) UNSIGNED ZEROFILL NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT для таблиці `scout_reports`
--
ALTER TABLE `scout_reports`
  MODIFY `report_id` int(7) UNSIGNED ZEROFILL NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT для таблиці `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(2) UNSIGNED ZEROFILL NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT для таблиці `videomaterials`
--
ALTER TABLE `videomaterials`
  MODIFY `material_id` int(7) UNSIGNED ZEROFILL NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Обмеження зовнішнього ключа збережених таблиць
--

--
-- Обмеження зовнішнього ключа таблиці `financial_data`
--
ALTER TABLE `financial_data`
  ADD CONSTRAINT `financial_data_ibfk_1` FOREIGN KEY (`player_id`) REFERENCES `players` (`player_id`);

--
-- Обмеження зовнішнього ключа таблиці `players`
--
ALTER TABLE `players`
  ADD CONSTRAINT `players_ibfk_1` FOREIGN KEY (`club_id`) REFERENCES `clubs` (`club_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `players_ibfk_2` FOREIGN KEY (`position_id`) REFERENCES `positions` (`position_id`);

--
-- Обмеження зовнішнього ключа таблиці `player_characteristics`
--
ALTER TABLE `player_characteristics`
  ADD CONSTRAINT `player_characteristics_ibfk_1` FOREIGN KEY (`characteristic_id`) REFERENCES `characteristics` (`characteristic_id`),
  ADD CONSTRAINT `player_characteristics_ibfk_2` FOREIGN KEY (`player_id`) REFERENCES `players` (`player_id`),
  ADD CONSTRAINT `player_characteristics_ibfk_3` FOREIGN KEY (`report_id`) REFERENCES `scout_reports` (`report_id`);

--
-- Обмеження зовнішнього ключа таблиці `player_statistics`
--
ALTER TABLE `player_statistics`
  ADD CONSTRAINT `player_statistics_ibfk_1` FOREIGN KEY (`player_id`) REFERENCES `players` (`player_id`) ON UPDATE CASCADE;

--
-- Обмеження зовнішнього ключа таблиці `scouting_requests`
--
ALTER TABLE `scouting_requests`
  ADD CONSTRAINT `scouting_requests_ibfk_1` FOREIGN KEY (`scout_id`) REFERENCES `scouts` (`scout_id`),
  ADD CONSTRAINT `scouting_requests_ibfk_2` FOREIGN KEY (`player_id`) REFERENCES `players` (`player_id`);

--
-- Обмеження зовнішнього ключа таблиці `scout_reports`
--
ALTER TABLE `scout_reports`
  ADD CONSTRAINT `scout_reports_ibfk_1` FOREIGN KEY (`player_id`) REFERENCES `players` (`player_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `scout_reports_ibfk_2` FOREIGN KEY (`scout_id`) REFERENCES `scouts` (`scout_id`) ON UPDATE CASCADE;

--
-- Обмеження зовнішнього ключа таблиці `videomaterials`
--
ALTER TABLE `videomaterials`
  ADD CONSTRAINT `videomaterials_ibfk_1` FOREIGN KEY (`player_id`) REFERENCES `players` (`player_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
