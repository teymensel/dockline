-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Anamakine: 127.0.0.1
-- Üretim Zamanı: 18 Ara 2025, 00:48:52
-- Sunucu sürümü: 10.4.32-MariaDB-log
-- PHP Sürümü: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Veritabanı: `hacikisla_bambaska`
--

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `admin_settings`
--

CREATE TABLE `admin_settings` (
  `id` int(255) NOT NULL,
  `username` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `create_date` varchar(255) NOT NULL,
  `last_login` varchar(255) NOT NULL,
  `activate_status` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `surname` varchar(255) NOT NULL,
  `admin_role` enum('staff','admin','system_admin','') NOT NULL DEFAULT 'staff',
  `create_ipadress` varchar(255) NOT NULL,
  `last_ipadress` varchar(255) NOT NULL,
  `profile_image` varchar(255) DEFAULT '/system/image/profile.jpg',
  `theme` varchar(255) NOT NULL,
  `api_key` varchar(64) DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `admin_settings`
--

INSERT INTO `admin_settings` (`id`, `username`, `password`, `email`, `create_date`, `last_login`, `activate_status`, `name`, `surname`, `admin_role`, `create_ipadress`, `last_ipadress`, `profile_image`, `theme`, `api_key`) VALUES
(1, 'hacikislakoyu.org', '$2y$10$1XyvL0hpajoMgr4NIP9os.P82cETQBgGPxpSwL4NWQQqLxYb1YoRG', 'systemadmin@teymensel.com', '2025-03-07 10:00:00', '2025-03-07 12:30:00', '1', 'Admin', 'Kullanıcı', 'system_admin', '', '', 'uploads/profiles/profile_hacikislakoyu.org_1743758074.jpg', 'dark', '968b31f9803e7b0cc3ff61b8063fa62e'),
(2, 'teymensel', '$2y$10$Sc6NEpcy9WaNM/YatUPx6eEQsiA57dK4GJ/jmNW9zolPqnE5HdyiS', 'admin@teymensel.com', '2025-02-15 09:20:00', '2025-03-06 18:45:00', '1', 'Ömer', 'Faruk', 'staff', '', '', '/system/image/profile.jpg', '', NULL),
(3, 'neferhost', '$2y$10$Sc6NEpcy9WaNM/YatUPx6eEQsiA57dK4GJ/jmNW9zolPqnE5HdyiS', 'support@neferhost.com', '2025-01-20 14:10:00', '2025-03-05 22:15:00', '1', 'Ahmet', 'Demir', 'staff', '', '', '/system/image/profile.jpg', '', NULL),
(4, 'sakradtelsiz', '$2y$10$Sc6NEpcy9WaNM/YatUPx6eEQsiA57dK4GJ/jmNW9zolPqnE5HdyiS', 'info@sakrad.org', '2024-12-10 16:30:00', '2025-03-04 08:50:00', '1', 'Ali', 'Yılmaz', 'admin', '', '', '/system/image/profile.jpg', '', NULL),
(5, 'playstoreadmi', '$2y$10$Sc6NEpcy9WaNM/YatUPx6eEQsiA57dK4GJ/jmNW9zolPqnE5HdyiS', 'dev@playstore.com', '2024-11-25 11:45:00', '2025-03-03 17:20:00', '1', 'Mehmet', 'Kaya', 'admin', '', '', '/system/image/profile.jpg', '', NULL),
(8, 'hacikislakoyu.orga', '$2y$10$/tx1gLCZ9LNxiF/RkuUPE.A/fbPz1dRH02wiAajVEyyLPjfHDHnmC', 'blgsyr5461@gmail.com', '', '', '', 'dasf', 'Kolbasar', 'staff', '', '', '/system/image/profile.jpg', '', NULL),
(9, 'hacikislakoyu.orgp', '$2y$10$09VwFAGNEbHek/XzWEJizOaF4pT/gtCADgUy.IgG.yhCVwTLmTX5C', 'blgsyr5461@gmail.comp', '', '', '', 'Ömer Farukp', 'Kolbasarp', 'admin', '', '', '/system/image/profile.jpg', '', NULL),
(1, 'hacikislakoyu.org', '$2y$10$1XyvL0hpajoMgr4NIP9os.P82cETQBgGPxpSwL4NWQQqLxYb1YoRG', 'systemadmin@teymensel.com', '2025-03-07 10:00:00', '2025-03-07 12:30:00', '1', 'Admin', 'Kullanıcı', 'system_admin', '', '', 'uploads/profiles/profile_hacikislakoyu.org_1743758074.jpg', 'dark', '968b31f9803e7b0cc3ff61b8063fa62e'),
(2, 'teymensel', '$2y$10$Sc6NEpcy9WaNM/YatUPx6eEQsiA57dK4GJ/jmNW9zolPqnE5HdyiS', 'admin@teymensel.com', '2025-02-15 09:20:00', '2025-03-06 18:45:00', '1', 'Ömer', 'Faruk', 'staff', '', '', '/system/image/profile.jpg', '', NULL),
(3, 'neferhost', '$2y$10$Sc6NEpcy9WaNM/YatUPx6eEQsiA57dK4GJ/jmNW9zolPqnE5HdyiS', 'support@neferhost.com', '2025-01-20 14:10:00', '2025-03-05 22:15:00', '1', 'Ahmet', 'Demir', 'staff', '', '', '/system/image/profile.jpg', '', NULL),
(4, 'sakradtelsiz', '$2y$10$Sc6NEpcy9WaNM/YatUPx6eEQsiA57dK4GJ/jmNW9zolPqnE5HdyiS', 'info@sakrad.org', '2024-12-10 16:30:00', '2025-03-04 08:50:00', '1', 'Ali', 'Yılmaz', 'admin', '', '', '/system/image/profile.jpg', '', NULL),
(5, 'playstoreadmi', '$2y$10$Sc6NEpcy9WaNM/YatUPx6eEQsiA57dK4GJ/jmNW9zolPqnE5HdyiS', 'dev@playstore.com', '2024-11-25 11:45:00', '2025-03-03 17:20:00', '1', 'Mehmet', 'Kaya', 'admin', '', '', '/system/image/profile.jpg', '', NULL),
(8, 'hacikislakoyu.orga', '$2y$10$/tx1gLCZ9LNxiF/RkuUPE.A/fbPz1dRH02wiAajVEyyLPjfHDHnmC', 'blgsyr5461@gmail.com', '', '', '', 'dasf', 'Kolbasar', 'staff', '', '', '/system/image/profile.jpg', '', NULL),
(9, 'hacikislakoyu.orgp', '$2y$10$09VwFAGNEbHek/XzWEJizOaF4pT/gtCADgUy.IgG.yhCVwTLmTX5C', 'blgsyr5461@gmail.comp', '', '', '', 'Ömer Farukp', 'Kolbasarp', 'admin', '', '', '/system/image/profile.jpg', '', NULL);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `advertisement`
--

CREATE TABLE `advertisement` (
  `id` int(11) NOT NULL,
  `bolge` varchar(255) NOT NULL,
  `image` varchar(255) NOT NULL,
  `url` varchar(255) NOT NULL,
  `active` int(255) NOT NULL,
  `priority` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `advertisement`
--

INSERT INTO `advertisement` (`id`, `bolge`, `image`, `url`, `active`, `priority`) VALUES
(1, 'sag_ust_pc', 'https://psp-logos.uptimerobot.com/logos/2741266_501009_remove-bg.ai_1732286682184(1).png', 'https://neferhost.com', 1, 0);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `announcement`
--

CREATE TABLE `announcement` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `status` int(11) NOT NULL,
  `style` varchar(50) DEFAULT 'info',
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `priority` varchar(255) NOT NULL,
  `type` varchar(255) NOT NULL,
  `active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `announcement`
--

INSERT INTO `announcement` (`id`, `title`, `message`, `status`, `style`, `start_date`, `end_date`, `priority`, `type`, `active`) VALUES
(1, 'Başlık', 'ÖNEMLİ DUYURU: Site Bakım Aşamasındadır!', 0, 'info', '2025-03-31', '2025-03-31', '', '', 1),
(1, 'Başlık', 'ÖNEMLİ DUYURU: Site Bakım Aşamasındadır!', 0, 'info', '2025-03-31', '2025-03-31', '', '', 1);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `api_keys`
--

CREATE TABLE `api_keys` (
  `id` int(11) NOT NULL,
  `api_key` varchar(64) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_by` varchar(50) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `description` text DEFAULT NULL,
  `allowed_ips` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`allowed_ips`)),
  `allowed_endpoints` text DEFAULT '*',
  `rate_limit` int(11) DEFAULT 1000,
  `current_usage` int(11) DEFAULT 0,
  `last_used` timestamp NULL DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `api_keys`
--

INSERT INTO `api_keys` (`id`, `api_key`, `created_at`, `expires_at`, `created_by`, `is_active`, `description`, `allowed_ips`, `allowed_endpoints`, `rate_limit`, `current_usage`, `last_used`) VALUES
(1, '3f7fd4e18cf81312d64e0a9b1be63ca167f12d0f8c8333229a9967e207c25117', '2025-12-17 23:46:47', NULL, 'hacikislakoyu.org', 1, 'No description', NULL, '*', 1000, 0, NULL),
(2, 'ebc8e8d553f3ea28cfe18611f202dd09431036a2153acb7edb7fc538eb59d9b1', '2025-12-17 23:46:58', NULL, 'hacikislakoyu.org', 1, 'No description', NULL, '*', 1000, 0, NULL),
(3, '7a13d5b8aeb01b389a8d6fe5ecfcfe63ecbd01ab22dc3e228169517e3e0fd059', '2025-12-17 23:47:03', NULL, 'hacikislakoyu.org', 1, 'No description', NULL, '*', 1000, 0, NULL),
(4, '430c17102dcefc619f6f003addbfd3e5118bfdf63165e2be5da6fa082d86d9e1', '2025-12-17 23:47:09', NULL, 'hacikislakoyu.org', 1, 'No description', NULL, '*', 1000, 0, NULL),
(5, '540bd4f26544c25c232f51775cca99bc8fe93f6518b7c451bdd4a2e44de70aa4', '2025-12-17 23:47:16', NULL, 'hacikislakoyu.org', 1, 'No description', NULL, '*', 1000, 0, NULL);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `api_logs`
--

CREATE TABLE `api_logs` (
  `id` int(11) NOT NULL,
  `api_key_id` int(11) NOT NULL,
  `endpoint` varchar(255) NOT NULL,
  `request_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `request_ip` varchar(45) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `bank_accounts`
--

CREATE TABLE `bank_accounts` (
  `id` int(11) NOT NULL,
  `bank_name` varchar(100) NOT NULL,
  `account_name` varchar(100) NOT NULL,
  `iban` varchar(50) NOT NULL,
  `branch_code` varchar(20) NOT NULL,
  `account_number` varchar(20) NOT NULL,
  `currency` varchar(5) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `display_order` int(11) DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `bank_accounts`
--

INSERT INTO `bank_accounts` (`id`, `bank_name`, `account_name`, `iban`, `branch_code`, `account_number`, `currency`, `is_active`, `created_at`, `updated_at`, `display_order`) VALUES
(1, 'Ziraat Bankası', 'Hacıkışla Köyü Derneği', 'TR12 3456 7890 1234 5678 9012 34', '123', '12345678', 'TRY', 1, '2025-03-29 22:47:10', '2025-03-29 22:48:09', 1),
(2, 'İş Bankası', 'Hacıkışla Köyü Derneği', 'TR98 7654 3210 9876 5432 1098 76', '456', '87654321', 'TRY', 1, '2025-03-29 22:47:10', '2025-03-29 22:48:09', 2),
(3, 'Garanti Bankası', 'Hacıkışla Köyü Derneği', 'TR45 6789 0123 4567 8901 2345 67', '789', '56781234', 'TRY', 1, '2025-03-29 22:47:10', '2025-03-29 22:48:09', 3),
(1, 'Ziraat Bankası', 'Hacıkışla Köyü Derneği', 'TR12 3456 7890 1234 5678 9012 34', '123', '12345678', 'TRY', 1, '2025-03-29 22:47:10', '2025-03-29 22:48:09', 1),
(2, 'İş Bankası', 'Hacıkışla Köyü Derneği', 'TR98 7654 3210 9876 5432 1098 76', '456', '87654321', 'TRY', 1, '2025-03-29 22:47:10', '2025-03-29 22:48:09', 2),
(3, 'Garanti Bankası', 'Hacıkışla Köyü Derneği', 'TR45 6789 0123 4567 8901 2345 67', '789', '56781234', 'TRY', 1, '2025-03-29 22:47:10', '2025-03-29 22:48:09', 3);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `blood_bank_applications`
--

CREATE TABLE `blood_bank_applications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `blood_type` varchar(10) NOT NULL,
  `application_date` date DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `burs_applications`
--

CREATE TABLE `burs_applications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `application_date` date DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `color` varchar(7) DEFAULT '#007bff',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `comments`
--

CREATE TABLE `comments` (
  `id` int(11) NOT NULL,
  `news_id` int(11) DEFAULT NULL,
  `event_id` int(11) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `comment` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `comments`
--

INSERT INTO `comments` (`id`, `news_id`, `event_id`, `user_id`, `comment`, `created_at`) VALUES
(1, 1, NULL, 1, 'Harika bir proje, tebrikler!', '2025-03-06 12:29:52'),
(1, 1, NULL, 1, 'Harika bir proje, tebrikler!', '2025-03-06 12:29:52');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `contact`
--

CREATE TABLE `contact` (
  `id` int(11) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `email` varchar(255) NOT NULL,
  `address` varchar(255) NOT NULL,
  `iframe` text NOT NULL,
  `map_activate` int(11) NOT NULL,
  `form_email` varchar(255) NOT NULL,
  `form_subject` varchar(255) NOT NULL,
  `enable_captcha` int(11) NOT NULL,
  `address_short` varchar(255) DEFAULT NULL,
  `hours` varchar(255) DEFAULT 'Pazartesi-Cuma: 09:00-17:00'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `contact`
--

INSERT INTO `contact` (`id`, `phone`, `email`, `address`, `iframe`, `map_activate`, `form_email`, `form_subject`, `enable_captcha`, `address_short`, `hours`) VALUES
(1, '+90 555 706 76 81', 'info@hacikisladernegi.org', 'Hacıkışla Köyü / Hendek Sakarya', 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d24209.13423782247!2d30.7344!3d40.8347!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x14ccb7b8b8b8b8b9%3A0x0!2zSGFjxLFrxLHFn2xhIEvDtnl1LCBIZW5kZWsvU2FrYXJ5YQ!5e0!3m2!1str!2str!4v1234567890', 1, 'info@hacikisladernegi.org', 'Hacıkışla Köyü Derneği - İletişim Formu', 1, 'Hacıkışla Köyü ', 'Pazartesi-Cuma: 09:00-17:00'),
(1, '+90 555 706 76 81', 'info@hacikisladernegi.org', 'Hacıkışla Köyü / Hendek Sakarya', 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d24209.13423782247!2d30.7344!3d40.8347!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x14ccb7b8b8b8b8b9%3A0x0!2zSGFjxLFrxLHFn2xhIEvDtnl1LCBIZW5kZWsvU2FrYXJ5YQ!5e0!3m2!1str!2str!4v1234567890', 1, 'info@hacikisladernegi.org', 'Hacıkışla Köyü Derneği - İletişim Formu', 1, 'Hacıkışla Köyü ', 'Pazartesi-Cuma: 09:00-17:00');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `content`
--

CREATE TABLE `content` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text DEFAULT NULL,
  `type` enum('news','announcement','page','event') DEFAULT 'news',
  `status` enum('draft','published','archived') DEFAULT 'draft',
  `featured` tinyint(1) DEFAULT 0,
  `image` varchar(500) DEFAULT NULL,
  `author` varchar(100) DEFAULT NULL,
  `publish_date` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `content_management`
--

CREATE TABLE `content_management` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `category` varchar(100) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `cron_jobs`
--

CREATE TABLE `cron_jobs` (
  `id` int(11) NOT NULL,
  `job_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `command` varchar(255) NOT NULL,
  `schedule` varchar(50) NOT NULL,
  `last_run` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `next_run` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `developed`
--

CREATE TABLE `developed` (
  `custom_css` text DEFAULT NULL,
  `custom_js` text DEFAULT NULL,
  `header_code` text DEFAULT NULL,
  `footer_code` text DEFAULT NULL,
  `robots_txt` text NOT NULL DEFAULT 'User-agent: *\\nDisallow: /wtm',
  `cache_time` int(11) NOT NULL DEFAULT 60,
  `debug_mode` int(11) NOT NULL DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `developed`
--

INSERT INTO `developed` (`custom_css`, `custom_js`, `header_code`, `footer_code`, `robots_txt`, `cache_time`, `debug_mode`) VALUES
(NULL, NULL, NULL, NULL, 'User-agent: *\\nDisallow: /wtm', 60, 0),
(NULL, NULL, NULL, NULL, 'User-agent: *\\nDisallow: /wtm', 60, 0);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `donations`
--

CREATE TABLE `donations` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `donor_name` varchar(100) NOT NULL,
  `donor_email` varchar(100) DEFAULT NULL,
  `donor_phone` varchar(20) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `payment_gateway` varchar(50) DEFAULT NULL,
  `donation_date` date NOT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('pending','approved','completed','cancelled','refunded') NOT NULL DEFAULT 'pending',
  `payment_status` enum('pending','paid','failed','refunded') DEFAULT 'pending',
  `transaction_id` varchar(100) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `donation_categories`
--

CREATE TABLE `donation_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `target_amount` decimal(10,2) DEFAULT 0.00,
  `collected_amount` decimal(10,2) DEFAULT 0.00,
  `active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `donation_notifications`
--

CREATE TABLE `donation_notifications` (
  `id` int(11) NOT NULL,
  `donation_id` int(11) NOT NULL,
  `notification_type` enum('new_donation','payment_received','status_change','admin_note') NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `events`
--

CREATE TABLE `events` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `event_date` datetime NOT NULL,
  `end_date` datetime DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `capacity` int(11) DEFAULT 0,
  `registered_count` int(11) DEFAULT 0,
  `price` decimal(10,2) DEFAULT 0.00,
  `status` enum('upcoming','ongoing','completed','cancelled') DEFAULT 'upcoming',
  `image` varchar(500) DEFAULT NULL,
  `organizer` varchar(100) DEFAULT NULL,
  `contact_info` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `event_participants`
--

CREATE TABLE `event_participants` (
  `id` int(11) NOT NULL,
  `event_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `status` enum('attending','not_attending','pending') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `gallery`
--

CREATE TABLE `gallery` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(500) DEFAULT NULL,
  `thumb` varchar(255) NOT NULL,
  `full` varchar(255) NOT NULL,
  `type` enum('image','video') NOT NULL DEFAULT 'image',
  `category` varchar(100) NOT NULL,
  `category_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `display_order` int(11) DEFAULT 0,
  `active` tinyint(1) DEFAULT 1,
  `priority` int(11) DEFAULT 0,
  `is_project` tinyint(1) DEFAULT 0,
  `is_video` tinyint(1) DEFAULT 0,
  `video_url` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `gallery`
--

INSERT INTO `gallery` (`id`, `title`, `description`, `image`, `thumb`, `full`, `type`, `category`, `category_id`, `date`, `display_order`, `active`, `priority`, `is_project`, `is_video`, `video_url`) VALUES
(1, 'Köy Meydanı', 'Köyümüzün yeni düzenlenen meydanı', NULL, '/system/image/ustarkaplan.jpg', '/system/image/ustarkaplan.jpg', 'image', 'fotograflar', 0, '2023-06-15', 1, 1, 0, 0, 0, NULL),
(2, 'Köy Camii', 'Tarihi camimizin restorasyonu sonrası görünümü', NULL, 'https://cdn.kulturenvanteri.com/wp-content/uploads/2023/06/IMG_20230629_163108_3yUybZRn4I-scaled.jpeg', 'https://cdn.kulturenvanteri.com/wp-content/uploads/2023/06/IMG_20230629_163108_3yUybZRn4I-scaled.jpeg', 'image', 'fotograflar', 0, '2023-05-20', 2, 1, 0, 0, 0, NULL),
(3, 'Köy Okulu', 'Yenilenen köy okulumuz', NULL, 'https://hendekhabercomtr.teimg.com/crop/860x504/hendekhaber-com-tr/uploads/2025/02/hendekte-miniklere-agiz-ve-dis-sagligi-egitimi-1.jpg', 'https://hendekhabercomtr.teimg.com/crop/860x504/hendekhaber-com-tr/uploads/2025/02/hendekte-miniklere-agiz-ve-dis-sagligi-egitimi-1.jpg', 'image', 'fotograflar', 0, '2023-04-10', 3, 1, 0, 0, 0, NULL),
(4, 'Köy Tanıtım Videosu', 'Köyümüzün tanıtım videosu', NULL, 'https://i.ytimg.com/vi/RCI_7m8L_fI/maxresdefault.jpg', 'https://i.ytimg.com/vi/RCI_7m8L_fI/maxresdefault.jpg', 'video', 'videolar', 0, '2023-07-01', 1, 1, 0, 0, 0, 'https://youtu.be/OwqieqVO9Ow?si=Fen2V-K5tXiqlE08'),
(5, 'Köy Festivali', '2023 Köy Festivali görüntüleri', NULL, 'https://www.hendekgundem.com/images/upload/DSC_9672-Ci%C4%9Fdem.jpg', 'https://www.hendekgundem.com/images/upload/DSC_9672-Ci%C4%9Fdem.jpg', 'video', 'videolar', 0, '2023-08-15', 2, 1, 0, 0, 1, '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/OwqieqVO9Ow?si=Fen2V-K5tXiqlE08\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" r'),
(10, 'Köy evi', NULL, NULL, 'https://galeri.netfotograf.com/images/medium/4B3301244B31810E.jpg', 'https://galeri.netfotograf.com/images/medium/4B3301244B31810E.jpg', 'image', 'fotograflar', 0, '0000-00-00', 3, 1, 0, 0, 0, ''),
(11, 'Köyümüzün Deresi', NULL, NULL, 'https://media.istockphoto.com/id/1021703630/tr/foto%C4%9Fraf/orman-tennessee-%C3%BCzerinden-akan-dere.jpg?s=612x612&w=0&k=20&c=SnvJa66oL68zu3k-0u0IhLqM7RNpxIiALlYUXkhwVts=', 'https://media.istockphoto.com/id/1021703630/tr/foto%C4%9Fraf/orman-tennessee-%C3%BCzerinden-akan-dere.jpg?s=612x612&w=0&k=20&c=SnvJa66oL68zu3k-0u0IhLqM7RNpxIiALlYUXkhwVts=', 'image', 'fotograflar', 0, '2025-04-03', 4, 1, 0, 0, 0, NULL),
(12, 'Köyümüzün ormanı', NULL, NULL, 'https://media.istockphoto.com/id/1446199740/tr/foto%C4%9Fraf/path-through-a-sunlit-forest.jpg?s=612x612&w=0&k=20&c=q0fKE91osII9Ye2id4RI40k2uB6fAEudFX4vnkU_1bA=', 'https://media.istockphoto.com/id/1446199740/tr/foto%C4%9Fraf/path-through-a-sunlit-forest.jpg?s=612x612&w=0&k=20&c=q0fKE91osII9Ye2id4RI40k2uB6fAEudFX4vnkU_1bA=', 'image', 'fotograflar', 0, '2025-04-03', 0, 1, 0, 0, 0, NULL),
(1, 'Köy Meydanı', 'Köyümüzün yeni düzenlenen meydanı', NULL, '/system/image/ustarkaplan.jpg', '/system/image/ustarkaplan.jpg', 'image', 'fotograflar', 0, '2023-06-15', 1, 1, 0, 0, 0, NULL),
(2, 'Köy Camii', 'Tarihi camimizin restorasyonu sonrası görünümü', NULL, 'https://cdn.kulturenvanteri.com/wp-content/uploads/2023/06/IMG_20230629_163108_3yUybZRn4I-scaled.jpeg', 'https://cdn.kulturenvanteri.com/wp-content/uploads/2023/06/IMG_20230629_163108_3yUybZRn4I-scaled.jpeg', 'image', 'fotograflar', 0, '2023-05-20', 2, 1, 0, 0, 0, NULL),
(3, 'Köy Okulu', 'Yenilenen köy okulumuz', NULL, 'https://hendekhabercomtr.teimg.com/crop/860x504/hendekhaber-com-tr/uploads/2025/02/hendekte-miniklere-agiz-ve-dis-sagligi-egitimi-1.jpg', 'https://hendekhabercomtr.teimg.com/crop/860x504/hendekhaber-com-tr/uploads/2025/02/hendekte-miniklere-agiz-ve-dis-sagligi-egitimi-1.jpg', 'image', 'fotograflar', 0, '2023-04-10', 3, 1, 0, 0, 0, NULL),
(4, 'Köy Tanıtım Videosu', 'Köyümüzün tanıtım videosu', NULL, 'https://i.ytimg.com/vi/RCI_7m8L_fI/maxresdefault.jpg', 'https://i.ytimg.com/vi/RCI_7m8L_fI/maxresdefault.jpg', 'video', 'videolar', 0, '2023-07-01', 1, 1, 0, 0, 0, 'https://youtu.be/OwqieqVO9Ow?si=Fen2V-K5tXiqlE08'),
(5, 'Köy Festivali', '2023 Köy Festivali görüntüleri', NULL, 'https://www.hendekgundem.com/images/upload/DSC_9672-Ci%C4%9Fdem.jpg', 'https://www.hendekgundem.com/images/upload/DSC_9672-Ci%C4%9Fdem.jpg', 'video', 'videolar', 0, '2023-08-15', 2, 1, 0, 0, 1, '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/OwqieqVO9Ow?si=Fen2V-K5tXiqlE08\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" r'),
(10, 'Köy evi', NULL, NULL, 'https://galeri.netfotograf.com/images/medium/4B3301244B31810E.jpg', 'https://galeri.netfotograf.com/images/medium/4B3301244B31810E.jpg', 'image', 'fotograflar', 0, '0000-00-00', 3, 1, 0, 0, 0, ''),
(11, 'Köyümüzün Deresi', NULL, NULL, 'https://media.istockphoto.com/id/1021703630/tr/foto%C4%9Fraf/orman-tennessee-%C3%BCzerinden-akan-dere.jpg?s=612x612&w=0&k=20&c=SnvJa66oL68zu3k-0u0IhLqM7RNpxIiALlYUXkhwVts=', 'https://media.istockphoto.com/id/1021703630/tr/foto%C4%9Fraf/orman-tennessee-%C3%BCzerinden-akan-dere.jpg?s=612x612&w=0&k=20&c=SnvJa66oL68zu3k-0u0IhLqM7RNpxIiALlYUXkhwVts=', 'image', 'fotograflar', 0, '2025-04-03', 4, 1, 0, 0, 0, NULL),
(12, 'Köyümüzün ormanı', NULL, NULL, 'https://media.istockphoto.com/id/1446199740/tr/foto%C4%9Fraf/path-through-a-sunlit-forest.jpg?s=612x612&w=0&k=20&c=q0fKE91osII9Ye2id4RI40k2uB6fAEudFX4vnkU_1bA=', 'https://media.istockphoto.com/id/1446199740/tr/foto%C4%9Fraf/path-through-a-sunlit-forest.jpg?s=612x612&w=0&k=20&c=q0fKE91osII9Ye2id4RI40k2uB6fAEudFX4vnkU_1bA=', 'image', 'fotograflar', 0, '2025-04-03', 0, 1, 0, 0, 0, NULL),
(13, 'Köyden Bir Kare', NULL, NULL, 'https://avatars.mds.yandex.net/i?id=af678eb39b7d83731d92070ef25e0733ba01ba91-12932221-images-thumbs&n=13', 'https://avatars.mds.yandex.net/i?id=af678eb39b7d83731d92070ef25e0733ba01ba91-12932221-images-thumbs&n=13', 'image', 'Genel', 1, '2025-12-17', 0, 1, 10, 0, 0, NULL);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `gallery_categories`
--

CREATE TABLE `gallery_categories` (
  `id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `display_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `gallery_categories`
--

INSERT INTO `gallery_categories` (`id`, `category_name`, `description`, `display_order`, `created_at`) VALUES
(1, 'Fotoğraflar', 'Köyümüzden çeşitli fotoğraflar', 1, '2025-03-13 13:57:00'),
(2, 'Genel', 'Genel galeri kategorisi', 0, '2025-11-21 22:28:19'),
(3, 'Videolar', 'Köyümüzden çeşitli videolar', 2, '2025-03-13 13:57:00'),
(4, 'Etkinlikler', 'Köyümüzde düzenlenen etkinliklerden görüntüler', 3, '2025-03-13 13:57:00'),
(5, 'Projeler', 'Köyümüzde gerçekleştirilen projelerden görüntüler', 4, '2025-03-13 13:57:00'),
(6, 'Tarihi Yerler', 'Köyümüzdeki tarihi yerlerden görüntüler', 5, '2025-03-13 13:57:00'),
(7, 'Doğa', 'Köyümüzün doğal güzelliklerinden görüntüler', 6, '2025-03-13 13:57:00');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `gallery_categories_backup`
--

CREATE TABLE `gallery_categories_backup` (
  `id` int(11) NOT NULL,
  `category_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `display_order` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `gallery_categories_backup`
--

INSERT INTO `gallery_categories_backup` (`id`, `category_name`, `description`, `created_at`, `updated_at`, `display_order`) VALUES
(1, 'Fotoğraflar', 'Köyümüzden çeşitli fotoğraflar', '2025-03-13 13:57:00', '2025-03-13 13:57:00', 1),
(2, 'Videolar', 'Köyümüzden çeşitli videolar', '2025-03-13 13:57:00', '2025-03-13 13:57:00', 2),
(3, 'Etkinlikler', 'Köyümüzde düzenlenen etkinliklerden görüntüler', '2025-03-13 13:57:00', '2025-03-13 13:57:00', 3),
(4, 'Projeler', 'Köyümüzde gerçekleştirilen projelerden görüntüler', '2025-03-13 13:57:00', '2025-03-13 13:57:00', 4),
(5, 'Tarihi Yerler', 'Köyümüzdeki tarihi yerlerden görüntüler', '2025-03-13 13:57:00', '2025-03-13 13:57:00', 5),
(6, 'Doğa', 'Köyümüzün doğal güzelliklerinden görüntüler', '2025-03-13 13:57:00', '2025-03-13 13:57:00', 6),
(1, 'Fotoğraflar', 'Köyümüzden çeşitli fotoğraflar', '2025-03-13 13:57:00', '2025-03-13 13:57:00', 1),
(2, 'Videolar', 'Köyümüzden çeşitli videolar', '2025-03-13 13:57:00', '2025-03-13 13:57:00', 2),
(3, 'Etkinlikler', 'Köyümüzde düzenlenen etkinliklerden görüntüler', '2025-03-13 13:57:00', '2025-03-13 13:57:00', 3),
(4, 'Projeler', 'Köyümüzde gerçekleştirilen projelerden görüntüler', '2025-03-13 13:57:00', '2025-03-13 13:57:00', 4),
(5, 'Tarihi Yerler', 'Köyümüzdeki tarihi yerlerden görüntüler', '2025-03-13 13:57:00', '2025-03-13 13:57:00', 5),
(6, 'Doğa', 'Köyümüzün doğal güzelliklerinden görüntüler', '2025-03-13 13:57:00', '2025-03-13 13:57:00', 6),
(1, 'Genel', 'Genel galeri kategorisi', '2025-11-21 22:28:19', '2025-11-21 22:28:19', 0),
(1, 'Genel', 'Genel galeri kategorisi', '2025-11-21 22:30:32', '2025-11-21 22:30:32', 0),
(1, 'Genel', 'Genel galeri kategorisi', '2025-11-21 22:33:28', '2025-11-21 22:33:28', 0),
(1, 'Genel', 'Genel galeri kategorisi', '2025-11-21 22:33:31', '2025-11-21 22:33:31', 0),
(1, 'Genel', 'Genel galeri kategorisi', '2025-11-21 22:34:37', '2025-11-21 22:34:37', 0),
(1, 'Genel', 'Genel galeri kategorisi', '2025-11-21 22:34:40', '2025-11-21 22:34:40', 0),
(1, 'Genel', 'Genel galeri kategorisi', '2025-11-21 22:34:42', '2025-11-21 22:34:42', 0),
(1, 'Genel', 'Genel galeri kategorisi', '2025-11-21 22:35:12', '2025-11-21 22:35:12', 0),
(1, 'Genel', 'Genel galeri kategorisi', '2025-11-21 22:35:58', '2025-11-21 22:35:58', 0),
(1, 'Genel', 'Genel galeri kategorisi', '2025-11-21 22:38:39', '2025-11-21 22:38:39', 0),
(1, 'Genel', 'Genel galeri kategorisi', '2025-11-21 22:38:47', '2025-11-21 22:38:47', 0),
(1, 'Genel', 'Genel galeri kategorisi', '2025-11-21 22:38:47', '2025-11-21 22:38:47', 0),
(1, 'Genel', 'Genel galeri kategorisi', '2025-11-21 22:38:47', '2025-11-21 22:38:47', 0),
(1, 'Genel', 'Genel galeri kategorisi', '2025-11-21 22:38:47', '2025-11-21 22:38:47', 0),
(1, 'Genel', 'Genel galeri kategorisi', '2025-11-21 22:38:48', '2025-11-21 22:38:48', 0),
(1, 'Genel', 'Genel galeri kategorisi', '2025-11-21 22:38:48', '2025-11-21 22:38:48', 0),
(1, 'Genel', 'Genel galeri kategorisi', '2025-11-21 22:38:48', '2025-11-21 22:38:48', 0),
(1, 'Genel', 'Genel galeri kategorisi', '2025-11-21 22:38:48', '2025-11-21 22:38:48', 0),
(1, 'Genel', 'Genel galeri kategorisi', '2025-11-21 22:38:48', '2025-11-21 22:38:48', 0),
(1, 'Genel', 'Genel galeri kategorisi', '2025-11-21 22:38:49', '2025-11-21 22:38:49', 0),
(1, 'Genel', 'Genel galeri kategorisi', '2025-11-21 22:38:49', '2025-11-21 22:38:49', 0),
(1, 'Genel', 'Genel galeri kategorisi', '2025-11-21 22:40:19', '2025-11-21 22:40:19', 0),
(1, 'Genel', 'Genel galeri kategorisi', '2025-11-21 22:40:23', '2025-11-21 22:40:23', 0),
(1, 'Genel', 'Genel galeri kategorisi', '2025-11-21 22:43:24', '2025-11-21 22:43:24', 0),
(1, 'Genel', 'Genel galeri kategorisi', '2025-11-21 22:48:39', '2025-11-21 22:48:39', 0),
(1, 'Genel', 'Genel galeri kategorisi', '2025-11-21 22:51:34', '2025-11-21 22:51:34', 0),
(1, 'Genel', 'Genel galeri kategorisi', '2025-11-21 22:51:38', '2025-11-21 22:51:38', 0),
(1, 'Genel', 'Genel galeri kategorisi', '2025-11-21 22:51:58', '2025-11-21 22:51:58', 0),
(1, 'Genel', 'Genel galeri kategorisi', '2025-11-21 22:51:59', '2025-11-21 22:51:59', 0);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `gallery_images`
--

CREATE TABLE `gallery_images` (
  `id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `image_path` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `uploaded_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `guests`
--

CREATE TABLE `guests` (
  `id` int(11) NOT NULL,
  `ip_address` varchar(50) NOT NULL,
  `user_agent` varchar(255) NOT NULL,
  `visit_time` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `guests`
--

INSERT INTO `guests` (`id`, `ip_address`, `user_agent`, `visit_time`) VALUES
(1, '192.168.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/58.0.3029.110 Safari/537.36', '2025-03-06 12:29:52'),
(1, '192.168.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/58.0.3029.110 Safari/537.36', '2025-03-06 12:29:52');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `logs`
--

CREATE TABLE `logs` (
  `id` int(11) NOT NULL,
  `action_type` varchar(50) NOT NULL,
  `action_description` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `logs`
--

INSERT INTO `logs` (`id`, `action_type`, `action_description`, `created_at`) VALUES
(1, 'uye_kaydi', 'Yeni üye kaydı', '2025-03-06 12:29:52'),
(2, 'icerik_düzenleme', 'İçerik güncellendi', '2025-03-07 06:14:15'),
(3, 'bagis_notification', 'Yeni bağış bilgisi', '2025-03-07 06:14:57'),
(4, 'create_admin', 'İçerik Oluşturuldu', '2025-03-07 06:15:44'),
(5, 'create_admin', 'Yeni resim eklendi', '2025-03-07 06:16:06'),
(6, 'create_admin', 'Bildirim Gönderildi', '2025-03-07 06:16:54'),
(7, 'hata', 'Veritabanı bağlantı sorunu, ekleme yapılamadı', '2025-03-07 06:17:27'),
(8, 'create_admin', 'Yeni etkinlik oluşturuldu', '2025-03-07 06:18:14'),
(9, 'create_admin', 'Yeni Proje oluşturuldu', '2025-03-07 06:18:31'),
(1, 'uye_kaydi', 'Yeni üye kaydı', '2025-03-06 12:29:52'),
(2, 'icerik_düzenleme', 'İçerik güncellendi', '2025-03-07 06:14:15'),
(3, 'bagis_notification', 'Yeni bağış bilgisi', '2025-03-07 06:14:57'),
(4, 'create_admin', 'İçerik Oluşturuldu', '2025-03-07 06:15:44'),
(5, 'create_admin', 'Yeni resim eklendi', '2025-03-07 06:16:06'),
(6, 'create_admin', 'Bildirim Gönderildi', '2025-03-07 06:16:54'),
(7, 'hata', 'Veritabanı bağlantı sorunu, ekleme yapılamadı', '2025-03-07 06:17:27'),
(8, 'create_admin', 'Yeni etkinlik oluşturuldu', '2025-03-07 06:18:14'),
(9, 'create_admin', 'Yeni Proje oluşturuldu', '2025-03-07 06:18:31');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `members`
--

CREATE TABLE `members` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `membership_applications`
--

CREATE TABLE `membership_applications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `application_date` date DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `navigation`
--

CREATE TABLE `navigation` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `icon` varchar(50) NOT NULL,
  `url` varchar(255) NOT NULL,
  `display_order` int(11) DEFAULT 0,
  `active` tinyint(1) DEFAULT 1,
  `priority` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `navigation`
--

INSERT INTO `navigation` (`id`, `title`, `icon`, `url`, `display_order`, `active`, `priority`) VALUES
(1, 'Ana Sayfa', 'fas fa-home', 'index.php', 0, 1, 0),
(2, 'Tarihçemiz', 'fas fa-info-circle', 'tarihce.php', 0, 1, 0),
(3, 'Tüzük', 'fas fa-newspaper', 'tuzuk.php', 0, 1, 0),
(4, 'Projeler', 'fas fa-project-diagram', 'projeler.php', 0, 1, 0),
(5, 'Etkinlikler', 'fas fa-calendar-alt', 'etkinlikler.php', 0, 1, 0),
(6, 'İletişim', 'fas fa-phone', 'iletisim.php', 0, 1, 0),
(1, 'Ana Sayfa', 'fas fa-home', 'index.php', 0, 1, 0),
(2, 'Tarihçemiz', 'fas fa-info-circle', 'tarihce.php', 0, 1, 0),
(3, 'Tüzük', 'fas fa-newspaper', 'tuzuk.php', 0, 1, 0),
(4, 'Projeler', 'fas fa-project-diagram', 'projeler.php', 0, 1, 0),
(5, 'Etkinlikler', 'fas fa-calendar-alt', 'etkinlikler.php', 0, 1, 0),
(6, 'İletişim', 'fas fa-phone', 'iletisim.php', 0, 1, 0);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `news`
--

CREATE TABLE `news` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `description` text NOT NULL,
  `image` varchar(255) NOT NULL,
  `category_id` int(11) NOT NULL,
  `author_id` int(11) DEFAULT NULL,
  `tags` varchar(255) DEFAULT NULL,
  `view_count` int(11) DEFAULT 0,
  `date` datetime NOT NULL,
  `badge` varchar(50) NOT NULL,
  `status` int(11) NOT NULL,
  `featured` tinyint(1) DEFAULT 0,
  `active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `news`
--

INSERT INTO `news` (`id`, `title`, `content`, `description`, `image`, `category_id`, `author_id`, `tags`, `view_count`, `date`, `badge`, `status`, `featured`, `active`) VALUES
(1, 'Yeni Proje Başlattık', '', 'Köyümüzün altyapı çalışmaları için yeni bir proje başlattık.', 'https://www.hendekgercekhaber.com/images/haberler/2023/06/sakarya-nin-guclu-altyapi-agi-yeni-projelerle-genislemeye-devam-ediyor-6239.jpg', 0, NULL, NULL, 2, '2025-03-06 15:29:52', 'Yeni', 2, 0, 1),
(2, 'Burs Töreni', '', 'Bu yıl 50 öğrencimize daha burs imkanı sağladık.', 'https://sivashizmetvakfi.org.tr/wp-content/uploads/2023/10/kapak_172433.jpg', 0, NULL, NULL, 7, '2025-03-05 15:29:52', 'Duyuru', 2, 0, 1),
(3, 'Köy Şenliği', '', 'Geleneksel köy şenliğimizin tarihi belli oldu.', 'https://serdivan.meb.gov.tr/meb_iys_dosyalar/2023_10/25173615_cumhuriyet_YenliYi_10.jpg', 0, NULL, NULL, 6, '2025-03-04 15:29:52', 'Etkinlik', 2, 0, 1),
(4, 'Derneğimizin Yıllık Genel Kurulu Yapıldı', '', '', '', 0, NULL, NULL, 0, '0000-00-00 00:00:00', '', 1, 0, 0),
(5, 'Köy Meydanı Yenileme Projesi Tamamlandı', '', '', '', 0, NULL, NULL, 0, '0000-00-00 00:00:00', '', 1, 0, 0),
(6, 'Yaz Şenliği Tarihi Belli Oldu', '', '', '', 0, NULL, NULL, 0, '0000-00-00 00:00:00', '', 1, 0, 0),
(7, 'Köy Okulumuz İçin Kitap Bağışı Kampanyası', '', '', '', 0, NULL, NULL, 0, '0000-00-00 00:00:00', '', 1, 0, 0),
(8, 'Köyümüz Ulusal Televizyonda Tanıtıldı', '', '', '', 0, NULL, NULL, 0, '0000-00-00 00:00:00', '', 1, 0, 0),
(1, 'Yeni Proje Başlattık', '', 'Köyümüzün altyapı çalışmaları için yeni bir proje başlattık.', 'https://www.hendekgercekhaber.com/images/haberler/2023/06/sakarya-nin-guclu-altyapi-agi-yeni-projelerle-genislemeye-devam-ediyor-6239.jpg', 0, NULL, NULL, 2, '2025-03-06 15:29:52', 'Yeni', 2, 0, 1),
(2, 'Burs Töreni', '', 'Bu yıl 50 öğrencimize daha burs imkanı sağladık.', 'https://sivashizmetvakfi.org.tr/wp-content/uploads/2023/10/kapak_172433.jpg', 0, NULL, NULL, 7, '2025-03-05 15:29:52', 'Duyuru', 2, 0, 1),
(3, 'Köy Şenliği', '', 'Geleneksel köy şenliğimizin tarihi belli oldu.', 'https://serdivan.meb.gov.tr/meb_iys_dosyalar/2023_10/25173615_cumhuriyet_YenliYi_10.jpg', 0, NULL, NULL, 6, '2025-03-04 15:29:52', 'Etkinlik', 2, 0, 1),
(4, 'Derneğimizin Yıllık Genel Kurulu Yapıldı', '', '', '', 0, NULL, NULL, 0, '0000-00-00 00:00:00', '', 1, 0, 0),
(5, 'Köy Meydanı Yenileme Projesi Tamamlandı', '', '', '', 0, NULL, NULL, 0, '0000-00-00 00:00:00', '', 1, 0, 0),
(6, 'Yaz Şenliği Tarihi Belli Oldu', '', '', '', 0, NULL, NULL, 0, '0000-00-00 00:00:00', '', 1, 0, 0),
(7, 'Köy Okulumuz İçin Kitap Bağışı Kampanyası', '', '', '', 0, NULL, NULL, 0, '0000-00-00 00:00:00', '', 1, 0, 0),
(8, 'Köyümüz Ulusal Televizyonda Tanıtıldı', '', '', '', 0, NULL, NULL, 0, '0000-00-00 00:00:00', '', 1, 0, 0),
(9, 'Cami Bakımı Yapılıyor Bağışlarınızı Bekliyoruz', '<p>Köyümüz camisinin genel bakım ve onarım çalışmaları başlamıştır. Çatının onarılması, boya badana işleri ve halıların yenilenmesi planlanmaktadır.</p><p>Bu hayırlı hizmetin en kısa sürede tamamlanması için siz değerli hemşehrilerimizin maddi ve manevi desteklerini bekliyoruz. Bağış yapmak isteyenler dernek yönetimi ile iletişime geçebilir veya bağış sayfamızdan detaylı bilgi alabilirler.</p><p>Allah yapacağınız hayırları kabul etsin.</p>', 'Köyümüz camisinin bakım ve onarım çalışmaları başlamıştır. Desteklerinizi bekliyoruz.', '/assets/images/placeholder.svg', 1, NULL, NULL, 2, '2025-12-11 10:00:00', 'Yeni', 2, 0, 1);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `news_categories`
--

CREATE TABLE `news_categories` (
  `id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `display_order` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `news_categories`
--

INSERT INTO `news_categories` (`id`, `category_name`, `description`, `created_at`, `updated_at`, `display_order`) VALUES
(1, 'Duyurular', 'Dernek duyuruları', '2025-03-13 14:12:05', '2025-03-13 14:12:05', 1),
(2, 'Etkinlikler', 'Dernek etkinlikleri', '2025-03-13 14:12:05', '2025-03-13 14:12:05', 2),
(3, 'Projeler', 'Dernek projeleri', '2025-03-13 14:12:05', '2025-03-13 14:12:05', 3),
(4, 'Basında Biz', 'Basında çıkan haberler', '2025-03-13 14:12:05', '2025-03-13 14:12:05', 4),
(5, 'Köy Haberleri', 'Köyümüzle ilgili haberler', '2025-03-13 14:12:05', '2025-03-13 14:12:05', 5),
(1, 'Duyurular', 'Dernek duyuruları', '2025-03-13 14:12:05', '2025-03-13 14:12:05', 1),
(2, 'Etkinlikler', 'Dernek etkinlikleri', '2025-03-13 14:12:05', '2025-03-13 14:12:05', 2),
(3, 'Projeler', 'Dernek projeleri', '2025-03-13 14:12:05', '2025-03-13 14:12:05', 3),
(4, 'Basında Biz', 'Basında çıkan haberler', '2025-03-13 14:12:05', '2025-03-13 14:12:05', 4),
(5, 'Köy Haberleri', 'Köyümüzle ilgili haberler', '2025-03-13 14:12:05', '2025-03-13 14:12:05', 5);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` enum('info','warning','error','success') DEFAULT 'info',
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `payment_gateways`
--

CREATE TABLE `payment_gateways` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `display_name` varchar(100) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 0,
  `credentials` text DEFAULT NULL COMMENT 'JSON formatında ayarlar',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `display_order` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `payment_gateways`
--

INSERT INTO `payment_gateways` (`id`, `name`, `display_name`, `is_active`, `credentials`, `created_at`, `updated_at`, `display_order`) VALUES
(1, 'paytr', 'Kredi Kartı (PayTR)', 0, '{\"merchant_id\":\"XXXXXX\",\"merchant_key\":\"XXXXXX\",\"merchant_salt\":\"XXXXXX\"}', '2025-03-29 21:51:24', '2025-03-29 22:37:36', 0),
(2, 'iyzico', 'Kredi Kartı (Iyzico)', 0, '{\"api_key\":\"XXXXXX\",\"secret_key\":\"XXXXXX\"}', '2025-03-29 21:51:24', '2025-03-29 21:51:24', 0),
(3, 'bank_transfer', 'Banka Havalesi', 1, '{\"bank_name\":\"XXXXXX\",\"account_name\":\"XXXXXX\",\"iban\":\"XXXXXX\"}', '2025-03-29 21:51:24', '2025-03-29 21:51:24', 0),
(4, 'cash', 'Nakit Bağış', 0, NULL, '2025-03-29 21:51:24', '2025-03-29 22:37:36', 0);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `payment_logs`
--

CREATE TABLE `payment_logs` (
  `id` int(11) NOT NULL,
  `donation_id` int(11) NOT NULL,
  `payment_gateway` enum('paytr','iyzico','bank','manual') NOT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `status` enum('pending','completed','failed','refunded') NOT NULL,
  `log_data` text DEFAULT NULL COMMENT 'JSON formatında ödeme detayları',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `president`
--

CREATE TABLE `president` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `title` varchar(255) NOT NULL,
  `image` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `btn_1` varchar(255) NOT NULL,
  `btn_2` varchar(255) NOT NULL,
  `btn_1_message` varchar(255) NOT NULL,
  `btn_2_message` varchar(255) NOT NULL,
  `active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `president`
--

INSERT INTO `president` (`id`, `name`, `title`, `image`, `message`, `btn_1`, `btn_2`, `btn_1_message`, `btn_2_message`, `active`) VALUES
(1, 'Mahmut Cihan', 'Dernek Başkanı', '/system/image/mahmut_cihan.png', 'Köyümüzün gelişimi ve refahı için çalışmaya devam ediyoruz.', '#', 'iletisim.php', 'Detaylı Bilgi', 'İletişim', 1);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `projects`
--

CREATE TABLE `projects` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `content` longtext DEFAULT NULL,
  `image` varchar(255) NOT NULL,
  `gallery` text DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `status` enum('planning','active','completed','cancelled','paused','ongoing') DEFAULT 'planning',
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `budget` decimal(15,2) DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `coordinator` varchar(255) DEFAULT NULL,
  `coordinator_contact` varchar(255) DEFAULT NULL,
  `partners` text DEFAULT NULL,
  `goals` text DEFAULT NULL,
  `results` text DEFAULT NULL,
  `featured` tinyint(1) DEFAULT 0,
  `priority` int(11) DEFAULT 0,
  `active` tinyint(1) DEFAULT 1,
  `meta_title` varchar(255) DEFAULT NULL,
  `meta_description` text DEFAULT NULL,
  `meta_keywords` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `projects`
--

INSERT INTO `projects` (`id`, `title`, `slug`, `description`, `content`, `image`, `gallery`, `category`, `status`, `start_date`, `end_date`, `budget`, `location`, `coordinator`, `coordinator_contact`, `partners`, `goals`, `results`, `featured`, `priority`, `active`, `meta_title`, `meta_description`, `meta_keywords`, `created_at`, `updated_at`) VALUES
(1, 'Köy Meydanı Yenileme Projesi', 'koy-meydani-yenileme-projesi', 'Köyümüzün merkez meydanının modern bir görünüme kavuşturulması ve sosyal alanların iyileştirilmesi projesi.', '<p>Köyümüzün merkez meydanı, köy sakinlerinin bir araya geldiği, etkinliklerin düzenlendiği önemli bir alandır. Bu projeyle meydanımızı yenileyerek daha modern, kullanışlı ve estetik bir görünüme kavuşturmayı hedefliyoruz.</p><p>Proje kapsamında:</p><ul><li>Meydan zemini yenilenecek</li><li>Oturma alanları artırılacak</li><li>Yeşil alanlar düzenlenecek</li><li>Aydınlatma sistemleri modernize edilecek</li><li>Çocuk oyun alanı eklenecek</li></ul><p>Projenin tamamlanmasıyla köyümüzün merkezi daha canlı ve kullanışlı bir hale gelecek, köy sakinleri için sosyal etkileşim imkanları artacaktır.</p>', 'https://gundemgazetesi.com/resimler/kucuk/a8767c06e30aed31932a48b5db3a442cbvjpeg', 'https://gundemgazetesi.com/resimler/kucuk/a8767c06e30aed31932a48b5db3a442cbvjpeg', 'Altyapı', 'ongoing', '2023-06-15', '2023-12-30', 250000.00, 'Köy Merkezi', 'Ahmet Yılmaz', 'ahmet.yilmaz@example.com', 'Belediye, Kaymakamlık', 'Köy meydanını modernize etmek, Sosyal alanları artırmak, Köy estetiğini iyileştirmek', 'Henüz tamamlanmadı', 1, 10, 1, NULL, NULL, NULL, '2025-04-01 10:42:19', '2025-04-03 17:14:10'),
(2, 'İçme Suyu Şebekesi İyileştirme', 'icme-suyu-sebekesi-iyilestirme', 'Köyümüzün içme suyu şebekesinin yenilenmesi ve su kalitesinin artırılması projesi.', '<p>Köyümüzün mevcut içme suyu şebekesi eskimiş durumda ve sık sık arızalar yaşanmaktadır. Bu proje ile tüm şebeke yenilenecek, su depoları modernize edilecek ve su kalitesi artırılacaktır.</p><p>Proje kapsamında:</p><ul><li>Eski borular değiştirilecek</li><li>Su depoları temizlenecek ve yenilenecek</li><li>Su arıtma sistemi kurulacak</li><li>Su basıncı dengelenecek</li><li>Sayaç sistemi modernize edilecek</li></ul><p>Projenin tamamlanmasıyla köyümüzde daha temiz, sağlıklı ve kesintisiz su kullanımı sağlanacaktır.</p>', 'https://galiparduc.com/wp-content/uploads/2022/01/iyon_kristalli_su_nedir.webp', '/assets/images/projects/su-1.jpg,/assets/images/projects/su-2.jpghttps://galiparduc.com/wp-content/uploads/2022/01/iyon_kristalli_su_nedir.webp', 'Altyapı', 'completed', '2022-03-10', '2023-02-28', 180000.00, 'Tüm Köy', 'Mehmet Demir', 'mehmet.demir@example.com', 'İl Özel İdaresi, DSİ', 'Su kalitesini artırmak, Kesintileri önlemek, Altyapıyı modernize etmek', 'Köyün tamamında su kesintileri %90 oranında azaldı, Su kalitesi standartlara uygun hale getirildi', 1, 9, 1, NULL, NULL, NULL, '2025-04-01 10:42:19', '2025-04-03 17:14:41'),
(3, 'Köy Okulu Tadilatı', 'koy-okulu-tadilati', 'Köyümüzdeki ilkokulun tadilatı ve modern eğitim imkanlarıyla donatılması projesi.', '<p>Köyümüzdeki ilkokul binası uzun yıllardır tadilat görmemiş ve eğitim için gerekli modern imkanlardan yoksundur. Bu proje ile okulumuz tamamen yenilenecek ve çağdaş eğitim imkanlarına kavuşturulacaktır.</p><p>Proje kapsamında:</p><ul><li>Bina dış cephesi yenilenecek</li><li>Sınıflar modernize edilecek</li><li>Bilgisayar laboratuvarı kurulacak</li><li>Kütüphane yenilenecek</li><li>Spor salonu tadilatı yapılacak</li><li>Okul bahçesi düzenlenecek</li></ul><p>Projenin tamamlanmasıyla köyümüzdeki çocuklar daha iyi şartlarda eğitim görme imkanına kavuşacaktır.</p>', 'https://webdosya.csb.gov.tr/db/bartin/haberler/hidirlar-koyu--8230-20220310172957.jpg', 'https://webdosya.csb.gov.tr/db/bartin/haberler/hidirlar-koyu--8230-20220310172957.jpg', 'Eğitim', 'planning', '2024-01-15', '2024-08-30', 350000.00, 'Köy İlkokulu', 'Ayşe Kaya', 'ayse.kaya@example.com', 'Milli Eğitim Müdürlüğü, Hayırseverler', 'Eğitim kalitesini artırmak, Okul binasını yenilemek, Modern eğitim imkanları sunmak', 'Henüz başlamadı', 0, 8, 1, NULL, NULL, NULL, '2025-04-01 10:42:19', '2025-04-03 17:15:09');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `project_tasks`
--

CREATE TABLE `project_tasks` (
  `id` int(11) NOT NULL,
  `project_id` int(11) DEFAULT NULL,
  `task_name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `assigned_to` int(11) DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `status` enum('pending','in_progress','completed') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `quick_links`
--

CREATE TABLE `quick_links` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `icon` varchar(50) NOT NULL,
  `url` varchar(255) NOT NULL,
  `display_order` int(11) DEFAULT 0,
  `active` tinyint(1) DEFAULT 1,
  `priority` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `quick_links`
--

INSERT INTO `quick_links` (`id`, `title`, `icon`, `url`, `display_order`, `active`, `priority`) VALUES
(1, 'Bağış Yap', 'fas fa-hand-holding-heart', '#', 0, 1, 0),
(2, 'Kan Bankası', 'fas fa-tint', '#', 0, 1, 0),
(3, 'Burs Başvuru', 'fas fa-graduation-cap', '#', 0, 1, 0),
(4, 'Üyelik', 'fas fa-users', '#', 0, 1, 0);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `site`
--

CREATE TABLE `site` (
  `id` int(11) NOT NULL,
  `domain_prefix` varchar(255) NOT NULL,
  `domain` varchar(255) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `keywords` text NOT NULL,
  `author` varchar(255) NOT NULL,
  `copyright` varchar(255) NOT NULL,
  `logo` varchar(255) NOT NULL,
  `favicon` varchar(255) NOT NULL,
  `meta_title` varchar(255) NOT NULL,
  `meta_description` varchar(255) NOT NULL,
  `homepage_layout` int(255) NOT NULL,
  `homepage_news_number` int(255) NOT NULL,
  `social_media` int(1) NOT NULL,
  `header_code` varchar(255) NOT NULL,
  `footer` varchar(255) NOT NULL,
  `registration_enabled` tinyint(1) DEFAULT 1,
  `comments_enabled` tinyint(1) DEFAULT 1,
  `primary_color` varchar(7) NOT NULL DEFAULT '#000000',
  `secondary_color` varchar(7) NOT NULL DEFAULT '#FFFFFF',
  `accent_color` varchar(7) NOT NULL DEFAULT '#FF0000',
  `home_layout` enum('standard','sidebar','fullwidth') NOT NULL DEFAULT 'standard',
  `news_count` int(11) NOT NULL DEFAULT 5,
  `description_short` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `site`
--

INSERT INTO `site` (`id`, `domain_prefix`, `domain`, `title`, `description`, `keywords`, `author`, `copyright`, `logo`, `favicon`, `meta_title`, `meta_description`, `homepage_layout`, `homepage_news_number`, `social_media`, `header_code`, `footer`, `registration_enabled`, `comments_enabled`, `primary_color`, `secondary_color`, `accent_color`, `home_layout`, `news_count`, `description_short`) VALUES
(1, 'https://www.', 'hacikislakoyu.org', 'Hacıkışla Köyü Derneği', 'Hacıkışla Köyü Derneği resmi web sitesi.', 'Hacıkışla, Köy Derneği, Hendek, Sakarya, Köy Gelişimi', 'Hacıkışla Köyü Derneği', '© 2025 Hacıkışla Köyü Derneği. Tüm hakları saklıdır.', '/system/image/logo-png.png', '/uploads/hacikislakoyu.png', 'Hacıkışla Köyü Derneği - Resmi Web Sitesi', 'Hacıkışla Köyü Derneği resmi web sitesi. Köyümüzün gelişimi, etkinlikler, projeler ve daha fazlası.', 0, 5, 1, '', '', 1, 1, '#000000', '#FFFFFF', '#FF0000', 'fullwidth', 5, NULL);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `social_media`
--

CREATE TABLE `social_media` (
  `id` int(11) NOT NULL,
  `platform` varchar(50) NOT NULL,
  `url` varchar(255) NOT NULL,
  `status` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `social_media`
--

INSERT INTO `social_media` (`id`, `platform`, `url`, `status`) VALUES
(1, 'Facebook', 'https://facebook.com/hacikisladernegi', 0),
(2, 'Twitter', 'https://twitter.com/hacikisladernegi', 0),
(3, 'Instagram', 'https://instagram.com/hacikisladernegi', 0),
(4, 'YouTube', 'https://youtube.com/hacikisladernegi', 0);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `stats`
--

CREATE TABLE `stats` (
  `id` int(11) NOT NULL,
  `value` varchar(50) NOT NULL,
  `label` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `stats`
--

INSERT INTO `stats` (`id`, `value`, `label`) VALUES
(1, '1250+', 'Üye Sayısı'),
(2, '45+', 'Tamamlanan Proje'),
(3, '150+', 'Burslu Öğrenci'),
(4, '25+', 'Yıllık Tecrübe');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `subscriptions`
--

CREATE TABLE `subscriptions` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `subscribed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `subscriptions`
--

INSERT INTO `subscriptions` (`id`, `email`, `subscribed_at`) VALUES
(1, 'ornek@email.com', '2025-03-06 12:29:52');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `testimonials`
--

CREATE TABLE `testimonials` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `category` varchar(100) NOT NULL,
  `priority` int(11) DEFAULT 0,
  `active` tinyint(1) DEFAULT 1,
  `title` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `testimonials`
--

INSERT INTO `testimonials` (`id`, `name`, `message`, `category`, `priority`, `active`, `title`, `image`, `content`, `created_at`, `updated_at`) VALUES
(1, 'Ahmet Yılmaz', 'Derneğimizin çalışmaları sayesinde köyümüz her geçen gün daha yaşanabilir bir yer haline geliyor. Özellikle içme suyu projesi hayatımızı çok kolaylaştırdı.', '', 10, 1, 'Köy Sakini', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcR-u03zjD6n-gREHAvMDxsJW2Ny_JThJJX1GA&s', 'Hacıkışla köyünde doğup büyüdüm ve 50 yıldır burada yaşıyorum. Derneğimizin son yıllardaki çalışmalarını takdirle izliyorum. Özellikle içme suyu şebekesinin yenilenmesi projesi, yıllardır yaşadığımız su kesintisi sorunlarını tamamen çözdü. Ayrıca köy meydanının düzenlenmesi de sosyal hayatımıza büyük katkı sağladı. Dernek yönetimine ve tüm emeği geçenlere teşekkür ediyorum.', '2025-04-01 11:05:46', '2025-04-02 16:04:10'),
(2, 'Ayşe Kaya', 'Köy okulumuzun yenilenmesi için derneğimizin yaptığı çalışmalar, çocuklarımızın eğitim kalitesini artırdı. Artık modern bir ortamda eğitim görüyorlar.', '', 9, 1, 'Öğretmen', 'https://www.fortuneturkey.com/wp-content/uploads/2019/04/1.jpg', 'Köy okulumuzda 15 yıldır öğretmenlik yapıyorum. Derneğimizin okul tadilatı projesi sayesinde artık çok daha modern bir ortamda eğitim verebiliyoruz. Yeni bilgisayar laboratuvarımız, zenginleştirilmiş kütüphanemiz ve yenilenen sınıflarımız öğrencilerimizin motivasyonunu artırdı. Eğitime verdiği değer için dernek yönetimine minnettarım.', '2025-04-01 11:05:46', '2025-04-02 16:04:50'),
(3, 'Mehmet Demir', 'Derneğimizin düzenlediği kültürel etkinlikler sayesinde köyümüzde birlik ve beraberlik duygusu güçlendi. Geleneksel değerlerimizi yaşatmaya devam ediyoruz.', '', 8, 1, 'Emekli', 'https://m.media-amazon.com/images/I/61egQw+LwVL._AC_UF1000,1000_QL80_.jpg', 'Emekli olduktan sonra köyüme geri döndüm. Derneğimizin düzenlediği kültürel etkinlikler, özellikle yaz şenlikleri, köy halkını bir araya getiriyor ve birlik beraberlik duygusunu güçlendiriyor. Gençlerimizin de bu etkinliklere katılması, geleneklerimizin yaşatılması açısından çok değerli. Derneğimizin bu tür faaliyetleri artırarak devam ettirmesini diliyorum.', '2025-04-01 11:05:46', '2025-04-02 16:03:41'),
(4, 'Zeynep Şahin', 'Derneğimizin burs desteği sayesinde eğitimime devam edebiliyorum. Bu destek olmasaydı üniversite hayalim gerçekleşemezdi.', '', 7, 1, 'Üniversite Öğrencisi', 'https://st.depositphotos.com/71469978/60694/i/450/depositphotos_606946348-stock-photo-happy-cheerful-young-woman-hijab.jpg', 'Hacıkışla köyünde doğdum ve büyüdüm. Ekonomik imkansızlıklar nedeniyle üniversite eğitimim risk altındaydı. Derneğimizin sağladığı burs desteği sayesinde İstanbul\'da iyi bir üniversitede okuyabiliyorum. Bu destek sadece maddi değil, aynı zamanda manevi bir motivasyon kaynağı. Mezun olduktan sonra köyüme dönerek katkıda bulunmak en büyük hedefim. Derneğimize ve tüm bağışçılara sonsuz teşekkürler.', '2025-04-01 11:05:46', '2025-04-02 16:03:07');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `surname` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `role` enum('admin','editor','member') DEFAULT 'member',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` varchar(255) NOT NULL,
  `ipadress` varchar(255) NOT NULL,
  `last_ipadress` varchar(255) NOT NULL,
  `theme` enum('dark','blue','red','pink','light') NOT NULL DEFAULT 'light'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `name`, `surname`, `email`, `role`, `created_at`, `last_login`, `ipadress`, `last_ipadress`, `theme`) VALUES
(1, 'admin', '240be518fabd2724ddb6f04eeb1da5967448d7e831c08c8fa822809f74c720a9', 'System', 'Admin', 'admin@hacikisladernegi.org', 'admin', '2025-03-06 12:29:52', '', '', '', 'light');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `user_activities`
--

CREATE TABLE `user_activities` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `activity_type` varchar(100) NOT NULL,
  `activity_details` text DEFAULT NULL,
  `ip_address` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `whatsapp`
--

CREATE TABLE `whatsapp` (
  `id` int(11) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `message` text NOT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'çevrimiçi',
  `profile_image` varchar(255) DEFAULT '/assets/images/profile.jpg',
  `name` varchar(100) DEFAULT 'Dernek Yönetimi',
  `greeting` varchar(255) DEFAULT 'Merhaba, size nasıl yardımcı olabiliriz?',
  `default_message` varchar(255) DEFAULT 'Merhaba, bilgi almak istiyorum.',
  `active` int(255) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `whatsapp`
--

INSERT INTO `whatsapp` (`id`, `phone`, `message`, `status`, `profile_image`, `name`, `greeting`, `default_message`, `active`) VALUES
(1, '+905557067681', 'Merhaba 👋 Size nasıl yardımcı olabiliriz?', 'çevrimiçi', 'system/image/logo.jpg', 'Dernek Yönetimi', 'Merhaba, size nasıl yardımcı olabiliriz?', 'Merhaba, bilgi almak istiyorum.', 1);

--
-- Dökümü yapılmış tablolar için indeksler
--

--
-- Tablo için indeksler `advertisement`
--
ALTER TABLE `advertisement`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `api_keys`
--
ALTER TABLE `api_keys`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `content`
--
ALTER TABLE `content`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `donation_categories`
--
ALTER TABLE `donation_categories`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `gallery_categories`
--
ALTER TABLE `gallery_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_category_name` (`category_name`),
  ADD UNIQUE KEY `unique_category_order` (`category_name`,`display_order`);

--
-- Tablo için indeksler `members`
--
ALTER TABLE `members`
  ADD PRIMARY KEY (`id`);

--
-- Dökümü yapılmış tablolar için AUTO_INCREMENT değeri
--

--
-- Tablo için AUTO_INCREMENT değeri `api_keys`
--
ALTER TABLE `api_keys`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Tablo için AUTO_INCREMENT değeri `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Tablo için AUTO_INCREMENT değeri `content`
--
ALTER TABLE `content`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Tablo için AUTO_INCREMENT değeri `donation_categories`
--
ALTER TABLE `donation_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Tablo için AUTO_INCREMENT değeri `events`
--
ALTER TABLE `events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Tablo için AUTO_INCREMENT değeri `gallery_categories`
--
ALTER TABLE `gallery_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- Tablo için AUTO_INCREMENT değeri `members`
--
ALTER TABLE `members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
