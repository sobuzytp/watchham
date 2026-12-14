-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Nov 26, 2026 at 08:30 AM
-- Server version: 11.4.13-MariaDB-cll-lve
-- PHP Version: 8.4.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `lxhytteluf_allsql`
--

-- --------------------------------------------------------

--
-- Table structure for table `adexora`
--

CREATE TABLE `adexora` (
  `ad_id` varchar(255) NOT NULL,
  `ad_amount` decimal(10,4) NOT NULL,
  `add_after` int(11) NOT NULL DEFAULT 1,
  `ad_limit` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `adextra`
--

CREATE TABLE `adextra` (
  `ad_id` varchar(255) NOT NULL,
  `ad_amount` decimal(10,4) NOT NULL,
  `ad_limit` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ads_settings`
--

CREATE TABLE `ads_settings` (
  `id` int(11) NOT NULL,
  `project_id` varchar(50) NOT NULL,
  `ad_amount` decimal(10,3) NOT NULL DEFAULT 0.008
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ad_click_logs`
--

CREATE TABLE `ad_click_logs` (
  `id` int(11) NOT NULL,
  `chat_id` bigint(20) NOT NULL,
  `milestone` int(11) NOT NULL,
  `click_url` varchar(1000) DEFAULT '',
  `time_spent` int(11) DEFAULT 0,
  `is_valid` tinyint(4) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `click_start_time` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ad_logs`
--

CREATE TABLE `ad_logs` (
  `id` int(11) NOT NULL,
  `chat_id` bigint(20) NOT NULL,
  `network_name` varchar(50) NOT NULL,
  `amount_earned` decimal(10,4) NOT NULL,
  `timestamp` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ad_sessions`
--

CREATE TABLE `ad_sessions` (
  `id` int(11) NOT NULL,
  `session_token` varchar(64) NOT NULL,
  `user_id` bigint(20) NOT NULL,
  `network` varchar(50) DEFAULT NULL,
  `status` enum('pending','claimed','expired') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `claimed_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ad_settings_adexora`
--

CREATE TABLE `ad_settings_adexora` (
  `id` int(11) NOT NULL,
  `ad_id` varchar(255) NOT NULL,
  `reward_amount` decimal(10,4) NOT NULL DEFAULT 0.0000,
  `daily_limit` int(11) NOT NULL DEFAULT 20,
  `hourly_limit` int(11) NOT NULL DEFAULT 5,
  `add_after` int(11) NOT NULL DEFAULT 1,
  `status` enum('on','off') NOT NULL DEFAULT 'on',
  `wait_time` int(11) DEFAULT 5
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ad_settings_adsgram`
--

CREATE TABLE `ad_settings_adsgram` (
  `id` int(11) NOT NULL,
  `status` varchar(10) DEFAULT 'off',
  `ad_id` varchar(255) DEFAULT '',
  `reward_amount` decimal(10,2) DEFAULT 0.00,
  `daily_limit` int(11) DEFAULT 0,
  `hourly_limit` int(11) DEFAULT 0,
  `wait_time` int(11) DEFAULT 5
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ad_settings_gigapub`
--

CREATE TABLE `ad_settings_gigapub` (
  `id` int(11) NOT NULL,
  `ad_id` varchar(255) NOT NULL,
  `reward_amount` decimal(10,4) NOT NULL DEFAULT 0.0000,
  `daily_limit` int(11) NOT NULL DEFAULT 20,
  `hourly_limit` int(11) NOT NULL DEFAULT 5,
  `status` enum('on','off') NOT NULL DEFAULT 'on',
  `wait_time` int(11) DEFAULT 5
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ad_settings_monetag`
--

CREATE TABLE `ad_settings_monetag` (
  `id` int(11) NOT NULL,
  `ad_id` varchar(255) NOT NULL,
  `reward_amount` decimal(10,4) NOT NULL DEFAULT 0.0000,
  `daily_limit` int(11) NOT NULL DEFAULT 20,
  `hourly_limit` int(11) NOT NULL DEFAULT 5,
  `status` enum('on','off') NOT NULL DEFAULT 'on',
  `wait_time` int(11) DEFAULT 5
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ad_settings_onclckvd`
--

CREATE TABLE `ad_settings_onclckvd` (
  `id` int(11) NOT NULL,
  `ad_id` varchar(255) NOT NULL,
  `reward_amount` decimal(10,4) NOT NULL DEFAULT 0.0000,
  `daily_limit` int(11) NOT NULL DEFAULT 20,
  `hourly_limit` int(11) NOT NULL DEFAULT 5,
  `status` enum('on','off') NOT NULL DEFAULT 'on',
  `wait_time` int(11) DEFAULT 5
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ad_settings_richads`
--

CREATE TABLE `ad_settings_richads` (
  `id` int(11) NOT NULL,
  `status` varchar(10) DEFAULT 'off',
  `ad_id` varchar(255) DEFAULT '',
  `app_id` varchar(255) NOT NULL DEFAULT '',
  `reward_amount` decimal(10,2) DEFAULT 0.00,
  `daily_limit` int(11) DEFAULT 0,
  `hourly_limit` int(11) DEFAULT 0,
  `wait_time` int(11) DEFAULT 5
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `bottask`
--

CREATE TABLE `bottask` (
  `id` int(11) NOT NULL,
  `task_name` varchar(255) NOT NULL,
  `reward_amount` decimal(10,4) NOT NULL,
  `points_cost` int(11) NOT NULL,
  `redirect_url` varchar(255) NOT NULL,
  `required_time` int(11) NOT NULL COMMENT 'Time in seconds',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `task_type` enum('channel_join','play_game') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `completed_tasks`
--

CREATE TABLE `completed_tasks` (
  `id` int(11) NOT NULL,
  `user_id` bigint(20) NOT NULL,
  `task_id` int(11) NOT NULL,
  `completed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `device_models`
--

CREATE TABLE `device_models` (
  `id` int(11) NOT NULL,
  `model_code` varchar(50) NOT NULL,
  `model_name` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `gigapubcolor`
--

CREATE TABLE `gigapubcolor` (
  `id` int(11) NOT NULL,
  `setting_name` varchar(50) NOT NULL,
  `setting_value` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `home`
--

CREATE TABLE `home` (
  `id` int(11) NOT NULL,
  `channel_id` varchar(255) NOT NULL,
  `bot_token` varchar(255) NOT NULL,
  `channel_link` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `hourly_limits`
--

CREATE TABLE `hourly_limits` (
  `monetag_hourly_limit` int(11) NOT NULL DEFAULT 20,
  `gigapub_hourly_limit` int(11) NOT NULL DEFAULT 20,
  `adexora_hourly_limit` int(11) NOT NULL DEFAULT 20,
  `adextra_hourly_limit` int(11) NOT NULL DEFAULT 20,
  `adnetwork4_hourly_limit` int(11) NOT NULL DEFAULT 20,
  `onclckvd_hourly_limit` int(11) NOT NULL DEFAULT 20
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `indexcolor`
--

CREATE TABLE `indexcolor` (
  `color_name` varchar(50) NOT NULL,
  `hex_code` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job1_ads_completed`
--

CREATE TABLE `job1_ads_completed` (
  `chat_id` bigint(20) NOT NULL,
  `ads_completed` int(11) NOT NULL DEFAULT 0,
  `last_completed_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `languages`
--

CREATE TABLE `languages` (
  `id` int(11) NOT NULL,
  `lang_code` varchar(10) NOT NULL,
  `lang_name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `LN`
--

CREATE TABLE `LN` (
  `id` int(11) NOT NULL,
  `currency` varchar(10) NOT NULL DEFAULT 'BDT',
  `language` varchar(10) NOT NULL DEFAULT 'bn'
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `monitagcolor`
--

CREATE TABLE `monitagcolor` (
  `id` int(11) NOT NULL,
  `setting_name` varchar(50) NOT NULL,
  `setting_value` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `monitagzoneid`
--

CREATE TABLE `monitagzoneid` (
  `id` int(11) NOT NULL,
  `zone_id` varchar(255) NOT NULL,
  `reward_amount` decimal(10,4) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notices`
--

CREATE TABLE `notices` (
  `id` int(11) NOT NULL,
  `notice_title` varchar(255) NOT NULL,
  `notice_body` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `olladsid`
--

CREATE TABLE `olladsid` (
  `id` int(11) NOT NULL,
  `network_name` varchar(50) NOT NULL,
  `ad_id` varchar(255) NOT NULL,
  `ad_amount` decimal(10,4) NOT NULL,
  `ad_limit` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_methods`
--

CREATE TABLE `payment_methods` (
  `id` int(11) NOT NULL,
  `method_name` varchar(50) NOT NULL,
  `method_limit` decimal(10,2) NOT NULL DEFAULT 0.00,
  `image_url` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_settings`
--

CREATE TABLE `payment_settings` (
  `id` int(11) NOT NULL,
  `api_url` varchar(255) NOT NULL,
  `api_key` varchar(255) NOT NULL,
  `success_url` varchar(255) DEFAULT '',
  `cancel_url` varchar(255) DEFAULT '',
  `webhook_url` varchar(255) DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `per_referral_bonus`
--

CREATE TABLE `per_referral_bonus` (
  `id` int(11) NOT NULL,
  `bonus_amount` decimal(10,2) NOT NULL DEFAULT 0.10
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `popup_tasks`
--

CREATE TABLE `popup_tasks` (
  `id` int(11) NOT NULL,
  `frequency` int(11) NOT NULL DEFAULT 10,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `logo_url` varchar(255) DEFAULT NULL,
  `link_url` varchar(255) DEFAULT NULL,
  `reward_points` decimal(10,4) DEFAULT 0.0000,
  `status` enum('on','off') DEFAULT 'on'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `refercolor`
--

CREATE TABLE `refercolor` (
  `id` int(11) NOT NULL,
  `setting_name` varchar(255) NOT NULL,
  `setting_value` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `referlink`
--

CREATE TABLE `referlink` (
  `id` int(11) NOT NULL,
  `bot_username` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `refer_commission`
--

CREATE TABLE `refer_commission` (
  `commission_rate` decimal(5,2) NOT NULL DEFAULT 10.00
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `refer_texts`
--

CREATE TABLE `refer_texts` (
  `id` int(11) NOT NULL,
  `text_key` varchar(255) NOT NULL,
  `text_content` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `setting_name` varchar(100) NOT NULL,
  `setting_value` varchar(255) NOT NULL,
  `payment_api_url` varchar(255) DEFAULT NULL,
  `payment_api_key` varchar(255) DEFAULT NULL,
  `payment_success_url` varchar(255) DEFAULT NULL,
  `payment_cancel_url` varchar(255) DEFAULT NULL,
  `payment_webhook_url` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `shakilbot_settings`
--

CREATE TABLE `shakilbot_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(50) NOT NULL,
  `setting_value` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `shakilvi`
--

CREATE TABLE `shakilvi` (
  `id` int(11) NOT NULL,
  `dev_name` varchar(100) NOT NULL,
  `youtube_url` varchar(255) DEFAULT NULL,
  `whatsapp_url` varchar(255) DEFAULT NULL,
  `telegram_url` varchar(255) DEFAULT NULL,
  `dev_photo_url` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sitelangs`
--

CREATE TABLE `sitelangs` (
  `text_name` varchar(50) NOT NULL,
  `bn` varchar(255) NOT NULL,
  `en` varchar(255) NOT NULL,
  `ar` varchar(255) NOT NULL,
  `es` varchar(255) NOT NULL,
  `hi` varchar(255) NOT NULL,
  `fr` varchar(255) NOT NULL,
  `de` varchar(255) NOT NULL,
  `pt` varchar(255) NOT NULL,
  `ru` varchar(255) NOT NULL,
  `zh` varchar(255) NOT NULL,
  `ja` varchar(255) NOT NULL,
  `ko` varchar(255) NOT NULL,
  `it` varchar(255) NOT NULL,
  `tr` varchar(255) NOT NULL,
  `th` varchar(255) NOT NULL,
  `vi` varchar(255) NOT NULL,
  `id` varchar(255) NOT NULL,
  `ms` varchar(255) NOT NULL,
  `pl` varchar(255) NOT NULL,
  `ur` varchar(255) NOT NULL,
  `pa` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sitetext`
--

CREATE TABLE `sitetext` (
  `text_name` varchar(50) NOT NULL,
  `text_content` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `site_colors`
--

CREATE TABLE `site_colors` (
  `element` varchar(50) NOT NULL,
  `color` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `site_settings`
--

CREATE TABLE `site_settings` (
  `setting_name` varchar(50) NOT NULL,
  `setting_value` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `submissions`
--

CREATE TABLE `submissions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL COMMENT 'এটি আপনার users টেবিলের id কলামকে নির্দেশ করবে',
  `task_id` int(11) NOT NULL COMMENT 'এটি tasks টেবিলের id কলামকে নির্দেশ করবে',
  `screenshot_path` varchar(255) NOT NULL COMMENT 'জমা দেওয়া স্ক্রিনশটের ফাইল পাথ',
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending' COMMENT 'জমার বর্তমান অবস্থা (অপেক্ষমান, অনুমোদিত, বাতিল)',
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `review_notes` varchar(255) DEFAULT NULL COMMENT 'বাতিল করার কারণ (যদি থাকে)'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `support_messages`
--

CREATE TABLE `support_messages` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `user_name` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_admin` tinyint(1) DEFAULT 0,
  `ticket_id` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `support_tickets`
--

CREATE TABLE `support_tickets` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `reply` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tasks`
--

CREATE TABLE `tasks` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL COMMENT 'কাজের শিরোনাম, যেমন: Facebook Page Like',
  `description` text NOT NULL COMMENT 'কাজের বিস্তারিত বিবরণ',
  `task_url` varchar(255) NOT NULL COMMENT 'কাজের লিংক (ফেসবুক পেজ/ইউটিউব চ্যানেল)',
  `reward_amount` decimal(10,2) NOT NULL COMMENT 'এই কাজের জন্য পুরস্কারের পরিমাণ',
  `task_type` varchar(50) NOT NULL DEFAULT 'web' COMMENT 'কাজের ধরন (facebook, youtube, telegram, etc.)',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active' COMMENT 'কাজটি বর্তমানে চালু আছে কিনা',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `task_proofs`
--

CREATE TABLE `task_proofs` (
  `id` int(11) NOT NULL,
  `user_id` varchar(50) NOT NULL,
  `task_id` int(11) NOT NULL,
  `status` int(11) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `task_reset_settings`
--

CREATE TABLE `task_reset_settings` (
  `id` int(11) NOT NULL,
  `reset_time` time NOT NULL DEFAULT '00:00:00',
  `last_reset_date` date DEFAULT NULL,
  `reset_interval` varchar(20) NOT NULL DEFAULT 'daily'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `task_vpn`
--

CREATE TABLE `task_vpn` (
  `id` int(11) NOT NULL,
  `task_name` varchar(255) NOT NULL,
  `vpn_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `required_country_code` varchar(10) NOT NULL DEFAULT 'US'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `telegram_tasks`
--

CREATE TABLE `telegram_tasks` (
  `id` int(11) NOT NULL,
  `channel_username` varchar(255) NOT NULL,
  `channel_id` bigint(20) DEFAULT NULL,
  `reward_amount` decimal(10,2) NOT NULL,
  `task_description` varchar(255) DEFAULT 'Join channel to earn',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tg`
--

CREATE TABLE `tg` (
  `id` int(11) NOT NULL,
  `link` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tg_tasks`
--

CREATE TABLE `tg_tasks` (
  `id` int(11) NOT NULL,
  `task_name` varchar(255) NOT NULL,
  `task_description` varchar(255) NOT NULL,
  `reward_amount` decimal(10,2) NOT NULL,
  `task_link` varchar(255) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `total_task`
--

CREATE TABLE `total_task` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text NOT NULL,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_check_timestamp` bigint(20) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `udro_history`
--

CREATE TABLE `udro_history` (
  `id` int(11) NOT NULL,
  `user_id` bigint(20) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `method` varchar(50) NOT NULL,
  `account_number` varchar(255) NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `udro_limit`
--

CREATE TABLE `udro_limit` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(255) NOT NULL,
  `setting_value` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `chat_id` bigint(20) NOT NULL,
  `first_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `username` varchar(255) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active' COMMENT 'User status: active, inactive, blocked',
  `profile_photo_url` varchar(255) DEFAULT NULL,
  `total_balance` decimal(10,2) DEFAULT 0.00,
  `is_active` tinyint(1) NOT NULL DEFAULT 0 COMMENT '0=Inactive, 1=Active',
  `last_order_id` varchar(50) DEFAULT NULL COMMENT 'Temporary order ID for payment verification',
  `total_referrals` int(11) DEFAULT 0,
  `total_tasks_completed` int(11) DEFAULT 0,
  `total_deposit` decimal(10,2) DEFAULT 0.00,
  `registered_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_seen` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `referrer_id` bigint(20) DEFAULT NULL,
  `referral_link` varchar(255) DEFAULT NULL,
  `total_ads_watched` int(11) DEFAULT 0,
  `total_monetag_ads` int(11) NOT NULL,
  `referred_by` bigint(20) DEFAULT NULL,
  `today_monetag_adstest` int(11) DEFAULT 0,
  `last_monetag_ads_date` date DEFAULT NULL,
  `today_monetag_ads` int(11) DEFAULT 0,
  `today_ads_watched` int(11) NOT NULL DEFAULT 0,
  `last_ad_date` date DEFAULT NULL,
  `points` int(11) DEFAULT 0,
  `today_gigapub_ads` int(11) NOT NULL DEFAULT 0,
  `total_taps` int(11) NOT NULL DEFAULT 0,
  `last_activity` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `tasks_completed` int(11) NOT NULL DEFAULT 0,
  `ads_in_current_task` int(11) NOT NULL DEFAULT 0,
  `device_type` enum('Desktop','Mobile','Other') DEFAULT 'Other',
  `device_id` varchar(255) DEFAULT NULL,
  `device_name` varchar(255) DEFAULT NULL,
  `ip_address` varchar(50) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `mobile_name` varchar(255) DEFAULT NULL,
  `user_photo` varchar(255) DEFAULT NULL,
  `dvid` varchar(255) DEFAULT NULL,
  `today_adexora_ads` int(11) NOT NULL DEFAULT 0,
  `today_monetag_hourly` int(11) NOT NULL DEFAULT 0,
  `today_gigapub_hourly` int(11) NOT NULL DEFAULT 0,
  `today_adexora_hourly` int(11) NOT NULL DEFAULT 0,
  `last_ad_hour_date` datetime DEFAULT NULL,
  `today_adextra_ads` int(11) NOT NULL DEFAULT 0,
  `today_adextra_hourly` int(11) NOT NULL DEFAULT 0,
  `today_adnetwork4_ads` int(11) NOT NULL DEFAULT 0,
  `today_adnetwork4_hourly` int(11) NOT NULL DEFAULT 0,
  `today_onclckvd_ads` int(11) NOT NULL DEFAULT 0,
  `today_onclckvd_hourly` int(11) NOT NULL DEFAULT 0,
  `today_adsgram_ads` int(11) DEFAULT 0,
  `today_richads_ads` int(11) DEFAULT 0,
  `today_adsgram_hourly` int(11) DEFAULT 0,
  `today_richads_hourly` int(11) DEFAULT 0,
  `is_blocked` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_ad_watches`
--

CREATE TABLE `user_ad_watches` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `ad_id` varchar(100) NOT NULL,
  `watched_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_completed_tasks`
--

CREATE TABLE `user_completed_tasks` (
  `user_id` bigint(20) NOT NULL,
  `task_id` int(11) NOT NULL,
  `completion_date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_tasks`
--

CREATE TABLE `user_tasks` (
  `id` int(11) NOT NULL,
  `user_id` bigint(20) NOT NULL,
  `task_id` int(11) NOT NULL,
  `completed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_web_visits`
--

CREATE TABLE `user_web_visits` (
  `id` int(11) NOT NULL,
  `user_id` bigint(20) NOT NULL,
  `visit_id` int(11) NOT NULL,
  `completed_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `vpn_control`
--

CREATE TABLE `vpn_control` (
  `id` int(11) NOT NULL,
  `vpn_required_status` enum('off','on','on_specific') NOT NULL DEFAULT 'off',
  `required_country` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `api_key` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `website_ads`
--

CREATE TABLE `website_ads` (
  `id` int(11) NOT NULL,
  `url` text NOT NULL,
  `view_time` int(11) NOT NULL,
  `amount` decimal(10,3) NOT NULL,
  `total_views` int(11) DEFAULT 0,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `duration_sec` int(11) NOT NULL DEFAULT 10
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `web_visits`
--

CREATE TABLE `web_visits` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `url` text NOT NULL,
  `wait_time` int(11) NOT NULL DEFAULT 60,
  `reward` decimal(10,4) NOT NULL DEFAULT 0.0000,
  `status` enum('active','inactive') DEFAULT 'active',
  `limit_count` int(11) NOT NULL DEFAULT 1,
  `total_limit` int(11) NOT NULL DEFAULT 100,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `withdrawals`
--

CREATE TABLE `withdrawals` (
  `id` int(11) NOT NULL,
  `user_id` bigint(20) NOT NULL,
  `method` varchar(50) NOT NULL,
  `account_number` varchar(50) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `status` enum('pending','completed','rejected') DEFAULT 'pending',
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `adexora`
--
ALTER TABLE `adexora`
  ADD PRIMARY KEY (`ad_id`);

--
-- Indexes for table `adextra`
--
ALTER TABLE `adextra`
  ADD PRIMARY KEY (`ad_id`);

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `ads_settings`
--
ALTER TABLE `ads_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `ad_click_logs`
--
ALTER TABLE `ad_click_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `ad_logs`
--
ALTER TABLE `ad_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `chat_id` (`chat_id`);

--
-- Indexes for table `ad_sessions`
--
ALTER TABLE `ad_sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `session_token` (`session_token`),
  ADD KEY `idx_user_status` (`user_id`,`status`);

--
-- Indexes for table `ad_settings_adexora`
--
ALTER TABLE `ad_settings_adexora`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `ad_settings_adsgram`
--
ALTER TABLE `ad_settings_adsgram`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `ad_settings_gigapub`
--
ALTER TABLE `ad_settings_gigapub`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `ad_settings_monetag`
--
ALTER TABLE `ad_settings_monetag`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `ad_settings_onclckvd`
--
ALTER TABLE `ad_settings_onclckvd`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `ad_settings_richads`
--
ALTER TABLE `ad_settings_richads`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `bottask`
--
ALTER TABLE `bottask`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `completed_tasks`
--
ALTER TABLE `completed_tasks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_task_unique` (`user_id`,`task_id`);

--
-- Indexes for table `device_models`
--
ALTER TABLE `device_models`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `model_code` (`model_code`);

--
-- Indexes for table `gigapubcolor`
--
ALTER TABLE `gigapubcolor`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `home`
--
ALTER TABLE `home`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `indexcolor`
--
ALTER TABLE `indexcolor`
  ADD PRIMARY KEY (`color_name`);

--
-- Indexes for table `job1_ads_completed`
--
ALTER TABLE `job1_ads_completed`
  ADD PRIMARY KEY (`chat_id`);

--
-- Indexes for table `languages`
--
ALTER TABLE `languages`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `lang_code` (`lang_code`);

--
-- Indexes for table `LN`
--
ALTER TABLE `LN`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `monitagcolor`
--
ALTER TABLE `monitagcolor`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `monitagzoneid`
--
ALTER TABLE `monitagzoneid`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notices`
--
ALTER TABLE `notices`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `olladsid`
--
ALTER TABLE `olladsid`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `network_name` (`network_name`);

--
-- Indexes for table `payment_methods`
--
ALTER TABLE `payment_methods`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `method_name` (`method_name`);

--
-- Indexes for table `payment_settings`
--
ALTER TABLE `payment_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `per_referral_bonus`
--
ALTER TABLE `per_referral_bonus`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `popup_tasks`
--
ALTER TABLE `popup_tasks`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `refercolor`
--
ALTER TABLE `refercolor`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_name` (`setting_name`);

--
-- Indexes for table `referlink`
--
ALTER TABLE `referlink`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `refer_texts`
--
ALTER TABLE `refer_texts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `text_key` (`text_key`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_name` (`setting_name`);

--
-- Indexes for table `shakilbot_settings`
--
ALTER TABLE `shakilbot_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `shakilvi`
--
ALTER TABLE `shakilvi`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `sitelangs`
--
ALTER TABLE `sitelangs`
  ADD PRIMARY KEY (`text_name`);

--
-- Indexes for table `sitetext`
--
ALTER TABLE `sitetext`
  ADD PRIMARY KEY (`text_name`);

--
-- Indexes for table `site_colors`
--
ALTER TABLE `site_colors`
  ADD PRIMARY KEY (`element`);

--
-- Indexes for table `site_settings`
--
ALTER TABLE `site_settings`
  ADD PRIMARY KEY (`setting_name`);

--
-- Indexes for table `submissions`
--
ALTER TABLE `submissions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `task_id` (`task_id`);

--
-- Indexes for table `support_messages`
--
ALTER TABLE `support_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `support_tickets`
--
ALTER TABLE `support_tickets`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tasks`
--
ALTER TABLE `tasks`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `task_proofs`
--
ALTER TABLE `task_proofs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `task_reset_settings`
--
ALTER TABLE `task_reset_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `task_vpn`
--
ALTER TABLE `task_vpn`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `task_name` (`task_name`);

--
-- Indexes for table `telegram_tasks`
--
ALTER TABLE `telegram_tasks`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tg`
--
ALTER TABLE `tg`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `link` (`link`);

--
-- Indexes for table `tg_tasks`
--
ALTER TABLE `tg_tasks`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `total_task`
--
ALTER TABLE `total_task`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `udro_history`
--
ALTER TABLE `udro_history`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `udro_limit`
--
ALTER TABLE `udro_limit`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `chat_id` (`chat_id`),
  ADD UNIQUE KEY `dvid` (`dvid`);

--
-- Indexes for table `user_ad_watches`
--
ALTER TABLE `user_ad_watches`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `user_completed_tasks`
--
ALTER TABLE `user_completed_tasks`
  ADD PRIMARY KEY (`user_id`,`task_id`,`completion_date`);

--
-- Indexes for table `user_tasks`
--
ALTER TABLE `user_tasks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_task_unique` (`user_id`,`task_id`);

--
-- Indexes for table `user_web_visits`
--
ALTER TABLE `user_web_visits`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `vpn_control`
--
ALTER TABLE `vpn_control`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `website_ads`
--
ALTER TABLE `website_ads`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `web_visits`
--
ALTER TABLE `web_visits`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `withdrawals`
--
ALTER TABLE `withdrawals`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ad_click_logs`
--
ALTER TABLE `ad_click_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ad_logs`
--
ALTER TABLE `ad_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ad_sessions`
--
ALTER TABLE `ad_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ad_settings_adexora`
--
ALTER TABLE `ad_settings_adexora`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ad_settings_adsgram`
--
ALTER TABLE `ad_settings_adsgram`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ad_settings_gigapub`
--
ALTER TABLE `ad_settings_gigapub`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ad_settings_monetag`
--
ALTER TABLE `ad_settings_monetag`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ad_settings_onclckvd`
--
ALTER TABLE `ad_settings_onclckvd`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ad_settings_richads`
--
ALTER TABLE `ad_settings_richads`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `bottask`
--
ALTER TABLE `bottask`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `completed_tasks`
--
ALTER TABLE `completed_tasks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `device_models`
--
ALTER TABLE `device_models`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `gigapubcolor`
--
ALTER TABLE `gigapubcolor`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `home`
--
ALTER TABLE `home`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `languages`
--
ALTER TABLE `languages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `LN`
--
ALTER TABLE `LN`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `monitagcolor`
--
ALTER TABLE `monitagcolor`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `monitagzoneid`
--
ALTER TABLE `monitagzoneid`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notices`
--
ALTER TABLE `notices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `olladsid`
--
ALTER TABLE `olladsid`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payment_methods`
--
ALTER TABLE `payment_methods`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payment_settings`
--
ALTER TABLE `payment_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `per_referral_bonus`
--
ALTER TABLE `per_referral_bonus`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `popup_tasks`
--
ALTER TABLE `popup_tasks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `refercolor`
--
ALTER TABLE `refercolor`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `referlink`
--
ALTER TABLE `referlink`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `refer_texts`
--
ALTER TABLE `refer_texts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `shakilbot_settings`
--
ALTER TABLE `shakilbot_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `shakilvi`
--
ALTER TABLE `shakilvi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `submissions`
--
ALTER TABLE `submissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `support_messages`
--
ALTER TABLE `support_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `support_tickets`
--
ALTER TABLE `support_tickets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tasks`
--
ALTER TABLE `tasks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `task_proofs`
--
ALTER TABLE `task_proofs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `task_reset_settings`
--
ALTER TABLE `task_reset_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `task_vpn`
--
ALTER TABLE `task_vpn`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `telegram_tasks`
--
ALTER TABLE `telegram_tasks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tg`
--
ALTER TABLE `tg`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tg_tasks`
--
ALTER TABLE `tg_tasks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `total_task`
--
ALTER TABLE `total_task`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `udro_history`
--
ALTER TABLE `udro_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `udro_limit`
--
ALTER TABLE `udro_limit`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user_ad_watches`
--
ALTER TABLE `user_ad_watches`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user_tasks`
--
ALTER TABLE `user_tasks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user_web_visits`
--
ALTER TABLE `user_web_visits`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `vpn_control`
--
ALTER TABLE `vpn_control`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `website_ads`
--
ALTER TABLE `website_ads`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `web_visits`
--
ALTER TABLE `web_visits`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `withdrawals`
--
ALTER TABLE `withdrawals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `ad_logs`
--
ALTER TABLE `ad_logs`
  ADD CONSTRAINT `ad_logs_ibfk_1` FOREIGN KEY (`chat_id`) REFERENCES `users` (`chat_id`);

--
-- Constraints for table `submissions`
--
ALTER TABLE `submissions`
  ADD CONSTRAINT `submissions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `submissions_ibfk_2` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
