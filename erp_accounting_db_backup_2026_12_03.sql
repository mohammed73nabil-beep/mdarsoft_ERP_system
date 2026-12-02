-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: 02 ديسمبر 2026 الساعة 22:31
-- إصدار الخادم: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `erp_accounting_db`
--

-- --------------------------------------------------------

--
-- بنية الجدول `accounts`
--

CREATE TABLE `accounts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(255) NOT NULL,
  `name_ar` varchar(255) DEFAULT NULL,
  `name_en` varchar(255) DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `type` enum('asset','liability','equity','revenue','expense') NOT NULL,
  `nature` enum('debit','credit') NOT NULL DEFAULT 'debit',
  `parent_id` bigint(20) UNSIGNED DEFAULT NULL,
  `level` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `is_parent` tinyint(1) NOT NULL DEFAULT 0,
  `is_header` tinyint(1) NOT NULL DEFAULT 0,
  `is_system` tinyint(1) NOT NULL DEFAULT 0,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `accounts`
--

INSERT INTO `accounts` (`id`, `code`, `name_ar`, `name_en`, `name`, `type`, `nature`, `parent_id`, `level`, `is_parent`, `is_header`, `is_system`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(1, '1', 'الأصول', 'Assets', 'الأصول', 'asset', 'debit', NULL, 1, 1, 1, 1, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(2, '11', 'الأصول المتداولة', 'Current Assets', 'الأصول المتداولة', 'asset', 'debit', 1, 2, 1, 1, 1, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(3, '111', 'النقد وما في حكمه', 'Cash & Equivalents', 'النقد وما في حكمه', 'asset', 'debit', 2, 3, 1, 1, 1, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(4, '1111', 'الصندوق الرئيسي', 'Main Cash Box', 'الصندوق الرئيسي (cash)', 'asset', 'debit', 3, 4, 0, 0, 1, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(5, '1121', 'البنك الرئيسي', 'Main Bank', 'البنك الرئيسي (bank)', 'asset', 'debit', 3, 4, 0, 0, 1, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(6, '1131', 'شبكة الدفع', 'Payment Network', 'شبكة الدفع (network)', 'asset', 'debit', 3, 4, 0, 0, 1, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(7, '1130', 'الذمم المدينة AR', 'Accounts Receivable', 'الذمم المدينة AR', 'asset', 'debit', 2, 3, 0, 0, 1, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(8, '1140', 'المخزون', 'Inventory', 'المخزون', 'asset', 'debit', 2, 3, 0, 0, 1, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(9, '1150', 'ضريبة مدخلات', 'Input VAT', 'ضريبة مدخلات', 'asset', 'debit', 2, 3, 0, 0, 1, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(10, '1160', 'أوراق قبض', 'Notes Receivable', 'أوراق قبض (شيكات واردة)', 'asset', 'debit', 2, 3, 0, 0, 1, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(11, '12', 'الأصول غير المتداولة', 'Non-Current Assets', 'الأصول غير المتداولة (الثابتة)', 'asset', 'debit', 1, 2, 1, 1, 0, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(12, '1210', 'أجهزة ومعدات إلكترونية', 'IT & Electronic Equipment', 'أجهزة ومعدات إلكترونية', 'asset', 'debit', 11, 3, 0, 0, 0, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(13, '1220', 'ديكورات المعرض', 'Showroom Decor', 'ديكورات وتحسينات المعرض', 'asset', 'debit', 11, 3, 0, 0, 0, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(14, '2', 'الخصوم والالتزامات', 'Liabilities', 'الخصوم والالتزامات', 'liability', 'credit', NULL, 1, 1, 1, 1, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(15, '21', 'الخصوم المتداولة', 'Current Liabilities', 'الخصوم المتداولة', 'liability', 'credit', 14, 2, 1, 1, 1, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(16, '2100', 'الذمم الدائنة AP', 'Accounts Payable', 'الذمم الدائنة AP', 'liability', 'credit', 15, 3, 0, 0, 1, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(17, '2120', 'أوراق دفع', 'Notes Payable', 'أوراق دفع (شيكات صادرة)', 'liability', 'credit', 15, 3, 0, 0, 1, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(18, '2200', 'ضريبة مخرجات مستحقة', 'Output VAT Payable', 'ضريبة مخرجات مستحقة', 'liability', 'credit', 15, 3, 0, 0, 1, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(19, '22', 'الخصوم غير المتداولة', 'Non-Current Liabilities', 'الخصوم غير المتداولة', 'liability', 'credit', 14, 2, 1, 1, 0, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(20, '2210', 'قروض وتسهيلات بنكية', 'Bank Loans', 'قروض وتسهيلات بنكية', 'liability', 'credit', 19, 3, 0, 0, 0, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(21, '3', 'حقوق الملكية', 'Equity', 'حقوق الملكية', 'equity', 'credit', NULL, 1, 1, 1, 1, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(22, '3100', 'رأس المال المدفوع', 'Capital', 'رأس المال المدفوع', 'equity', 'credit', 21, 2, 0, 0, 0, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(23, '3200', 'الأرباح المبقاة', 'Retained Earnings', 'الأرباح المبقاة', 'equity', 'credit', 21, 2, 0, 0, 0, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(24, '3500', 'أرصدة افتتاحية', 'Opening Balances Equity', 'أرصدة افتتاحية', 'equity', 'credit', 21, 2, 0, 0, 1, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(25, '4', 'الإيرادات', 'Revenues', 'الإيرادات', 'revenue', 'credit', NULL, 1, 1, 1, 1, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(26, '4100', 'إيرادات المبيعات', 'Sales Revenue', 'إيرادات المبيعات', 'revenue', 'credit', 25, 2, 0, 0, 1, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(27, '4200', 'إيرادات أخرى', 'Other Revenue', 'إيرادات أخرى', 'revenue', 'credit', 25, 2, 0, 0, 1, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(28, '5', 'المصروفات والتكاليف', 'Expenses', 'المصروفات والتكاليف', 'expense', 'debit', NULL, 1, 1, 1, 1, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(29, '5100', 'تكلفة البضاعة المباعة', 'Cost of Goods Sold', 'تكلفة البضاعة المباعة (COGS)', 'expense', 'debit', 28, 2, 0, 0, 1, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(30, '5200', 'مصاريف تشغيلية', 'Operating Expenses', 'مصاريف تشغيلية', 'expense', 'debit', 28, 2, 1, 1, 0, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(31, '5210', 'إيجار المقرات والفروع', 'Rent Expense', 'إيجار المقرات والفروع', 'expense', 'debit', 30, 3, 0, 0, 0, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(32, '5220', 'رواتب وأجور الموظفين', 'Salaries Expense', 'رواتب وأجور الموظفين', 'expense', 'debit', 30, 3, 0, 0, 0, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(33, '5230', 'فواتير المرافق والاتصالات', 'Utilities & Comms', 'فواتير المرافق والاتصالات', 'expense', 'debit', 30, 3, 0, 0, 0, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(34, '5300', 'خسارة مخزون تالف/جرد', 'Damaged Inventory Loss', 'خسارة مخزون تالف/جرد', 'expense', 'debit', 28, 2, 0, 0, 1, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(35, '5400', 'مصروف شيكات مرتجعة', 'Bounced Checks Expense', 'مصروف شيكات مرتجعة', 'expense', 'debit', 28, 2, 0, 0, 1, NULL, 1, '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(36, '33666', 'محمد نبيل', 'mohammed nabil', 'محمد نبيل', 'asset', 'debit', NULL, 1, 0, 0, 0, NULL, 1, '2026-10-22 13:45:43', '2026-10-22 13:45:43'),
(37, '5500', 'فروق التقريب', 'Rounding Differences', 'فروق التقريب', 'expense', 'debit', 28, 2, 0, 0, 1, NULL, 1, '2026-10-30 19:44:05', '2026-10-30 19:44:05'),
(38, '2300', 'أوراق دفع', 'Notes Payable Alt', 'أوراق دفع', 'liability', 'credit', 15, 3, 0, 0, 1, NULL, 1, '2026-10-30 19:44:05', '2026-10-30 19:44:05');

-- --------------------------------------------------------

--
-- بنية الجدول `bank_accounts`
--

CREATE TABLE `bank_accounts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `branch_id` bigint(20) UNSIGNED NOT NULL,
  `bank_name` varchar(191) NOT NULL,
  `account_number` varchar(50) NOT NULL,
  `iban` varchar(34) DEFAULT NULL,
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `bank_accounts`
--

INSERT INTO `bank_accounts` (`id`, `branch_id`, `bank_name`, `account_number`, `iban`, `account_id`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'مصرف الراجحي', 'SA0000000000000000000001', 'SA0000000000000000000001', 5, 1, '2026-10-21 21:49:12', '2026-10-21 21:49:12');

-- --------------------------------------------------------

--
-- بنية الجدول `branches`
--

CREATE TABLE `branches` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `code` varchar(20) NOT NULL,
  `address` text DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `branches`
--

INSERT INTO `branches` (`id`, `business_id`, `name`, `code`, `address`, `phone`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'الفرع الرئيسي', 'MAIN', 'الرياض، المملكة العربية السعودية', '0110000000', 1, '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(2, 1, 'الفرع الثاني', 'BR-2', NULL, NULL, 1, '2026-11-25 19:12:36', '2026-11-25 19:12:36');

-- --------------------------------------------------------

--
-- بنية الجدول `brands`
--

CREATE TABLE `brands` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(191) NOT NULL,
  `logo` varchar(500) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `brands`
--

INSERT INTO `brands` (`id`, `name`, `logo`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Samsung', NULL, 1, '2026-10-22 13:01:08', '2026-10-22 13:01:08'),
(2, 'Appeal', NULL, 1, '2026-10-24 17:52:25', '2026-10-24 17:52:25');

-- --------------------------------------------------------

--
-- بنية الجدول `businesses`
--

CREATE TABLE `businesses` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `name_en` varchar(255) DEFAULT NULL,
  `logo` varchar(500) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `tax_number` varchar(50) DEFAULT NULL,
  `commercial_register` varchar(50) DEFAULT NULL,
  `decimal_places` tinyint(3) UNSIGNED NOT NULL DEFAULT 2,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `businesses`
--

INSERT INTO `businesses` (`id`, `name`, `name_en`, `logo`, `address`, `phone`, `email`, `tax_number`, `commercial_register`, `decimal_places`, `created_at`, `updated_at`) VALUES
(1, 'مؤسسة الحلول الذكية للإلكترونيات', 'Smart Solutions Electronics', NULL, NULL, '0500000000', 'info@smartsolutions.com', '300000000000003', '1010000000', 2, '2026-10-21 21:49:12', '2026-10-21 21:49:12');

-- --------------------------------------------------------

--
-- بنية الجدول `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `cache`
--

INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
('laravel-cache-spatie.permission.cache', 'a:3:{s:5:\"alias\";a:4:{s:1:\"a\";s:2:\"id\";s:1:\"b\";s:4:\"name\";s:1:\"c\";s:10:\"guard_name\";s:1:\"r\";s:5:\"roles\";}s:11:\"permissions\";a:205:{i:0;a:4:{s:1:\"a\";i:1;s:1:\"b\";s:14:\"dashboard.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:1;a:4:{s:1:\"a\";i:2;s:1:\"b\";s:13:\"business.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:2;a:4:{s:1:\"a\";i:3;s:1:\"b\";s:13:\"business.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:3;a:4:{s:1:\"a\";i:4;s:1:\"b\";s:13:\"branches.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:4;a:4:{s:1:\"a\";i:5;s:1:\"b\";s:17:\"branches.view_all\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:5;a:4:{s:1:\"a\";i:6;s:1:\"b\";s:15:\"branches.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:6;a:4:{s:1:\"a\";i:7;s:1:\"b\";s:13:\"branches.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:7;a:4:{s:1:\"a\";i:8;s:1:\"b\";s:15:\"branches.delete\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:8;a:4:{s:1:\"a\";i:9;s:1:\"b\";s:15:\"warehouses.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:9;a:4:{s:1:\"a\";i:10;s:1:\"b\";s:17:\"warehouses.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:10;a:4:{s:1:\"a\";i:11;s:1:\"b\";s:15:\"warehouses.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:11;a:4:{s:1:\"a\";i:12;s:1:\"b\";s:17:\"warehouses.delete\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:12;a:4:{s:1:\"a\";i:13;s:1:\"b\";s:17:\"fiscal_years.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:13;a:4:{s:1:\"a\";i:14;s:1:\"b\";s:19:\"fiscal_years.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:14;a:4:{s:1:\"a\";i:15;s:1:\"b\";s:17:\"fiscal_years.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:15;a:4:{s:1:\"a\";i:16;s:1:\"b\";s:18:\"fiscal_years.close\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:16;a:4:{s:1:\"a\";i:17;s:1:\"b\";s:10:\"users.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:17;a:4:{s:1:\"a\";i:18;s:1:\"b\";s:12:\"users.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:18;a:4:{s:1:\"a\";i:19;s:1:\"b\";s:10:\"users.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:19;a:4:{s:1:\"a\";i:20;s:1:\"b\";s:12:\"users.delete\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:20;a:4:{s:1:\"a\";i:21;s:1:\"b\";s:10:\"roles.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:21;a:4:{s:1:\"a\";i:22;s:1:\"b\";s:12:\"roles.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:22;a:4:{s:1:\"a\";i:23;s:1:\"b\";s:10:\"roles.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:23;a:4:{s:1:\"a\";i:24;s:1:\"b\";s:12:\"roles.delete\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:24;a:4:{s:1:\"a\";i:25;s:1:\"b\";s:15:\"currencies.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:25;a:4:{s:1:\"a\";i:26;s:1:\"b\";s:17:\"currencies.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:26;a:4:{s:1:\"a\";i:27;s:1:\"b\";s:15:\"currencies.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:27;a:4:{s:1:\"a\";i:28;s:1:\"b\";s:10:\"taxes.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:28;a:4:{s:1:\"a\";i:29;s:1:\"b\";s:12:\"taxes.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:29;a:4:{s:1:\"a\";i:30;s:1:\"b\";s:10:\"taxes.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:30;a:4:{s:1:\"a\";i:31;s:1:\"b\";s:20:\"payment_methods.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:31;a:4:{s:1:\"a\";i:32;s:1:\"b\";s:22:\"payment_methods.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:32;a:4:{s:1:\"a\";i:33;s:1:\"b\";s:20:\"payment_methods.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:33;a:4:{s:1:\"a\";i:34;s:1:\"b\";s:15:\"treasuries.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:34;a:4:{s:1:\"a\";i:35;s:1:\"b\";s:17:\"treasuries.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:35;a:4:{s:1:\"a\";i:36;s:1:\"b\";s:15:\"treasuries.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:36;a:4:{s:1:\"a\";i:37;s:1:\"b\";s:18:\"bank_accounts.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:37;a:4:{s:1:\"a\";i:38;s:1:\"b\";s:20:\"bank_accounts.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:38;a:4:{s:1:\"a\";i:39;s:1:\"b\";s:18:\"bank_accounts.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:39;a:4:{s:1:\"a\";i:40;s:1:\"b\";s:23:\"shipping_companies.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:40;a:4:{s:1:\"a\";i:41;s:1:\"b\";s:25:\"shipping_companies.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:41;a:4:{s:1:\"a\";i:42;s:1:\"b\";s:23:\"shipping_companies.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:42;a:4:{s:1:\"a\";i:43;s:1:\"b\";s:25:\"selling_price_groups.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:43;a:4:{s:1:\"a\";i:44;s:1:\"b\";s:27:\"selling_price_groups.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:44;a:4:{s:1:\"a\";i:45;s:1:\"b\";s:25:\"selling_price_groups.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:45;a:4:{s:1:\"a\";i:46;s:1:\"b\";s:23:\"document_sequences.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:46;a:4:{s:1:\"a\";i:47;s:1:\"b\";s:23:\"document_sequences.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:47;a:4:{s:1:\"a\";i:48;s:1:\"b\";s:17:\"pos_sessions.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:48;a:4:{s:1:\"a\";i:49;s:1:\"b\";s:19:\"pos_sessions.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:49;a:4:{s:1:\"a\";i:50;s:1:\"b\";s:18:\"pos_sessions.close\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:50;a:4:{s:1:\"a\";i:51;s:1:\"b\";s:20:\"representatives.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:51;a:4:{s:1:\"a\";i:52;s:1:\"b\";s:22:\"representatives.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:52;a:4:{s:1:\"a\";i:53;s:1:\"b\";s:20:\"representatives.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:53;a:4:{s:1:\"a\";i:54;s:1:\"b\";s:13:\"products.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:54;a:4:{s:1:\"a\";i:55;s:1:\"b\";s:15:\"products.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:55;a:4:{s:1:\"a\";i:56;s:1:\"b\";s:13:\"products.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:56;a:4:{s:1:\"a\";i:57;s:1:\"b\";s:15:\"products.delete\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:57;a:4:{s:1:\"a\";i:58;s:1:\"b\";s:12:\"serials.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:58;a:4:{s:1:\"a\";i:59;s:1:\"b\";s:21:\"serials.accept_return\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:59;a:4:{s:1:\"a\";i:60;s:1:\"b\";s:15:\"categories.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:60;a:4:{s:1:\"a\";i:61;s:1:\"b\";s:17:\"categories.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:61;a:4:{s:1:\"a\";i:62;s:1:\"b\";s:15:\"categories.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:62;a:4:{s:1:\"a\";i:63;s:1:\"b\";s:17:\"categories.delete\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:63;a:4:{s:1:\"a\";i:64;s:1:\"b\";s:11:\"brands.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:64;a:4:{s:1:\"a\";i:65;s:1:\"b\";s:13:\"brands.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:65;a:4:{s:1:\"a\";i:66;s:1:\"b\";s:11:\"brands.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:66;a:4:{s:1:\"a\";i:67;s:1:\"b\";s:13:\"brands.delete\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:67;a:4:{s:1:\"a\";i:68;s:1:\"b\";s:10:\"units.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:68;a:4:{s:1:\"a\";i:69;s:1:\"b\";s:12:\"units.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:69;a:4:{s:1:\"a\";i:70;s:1:\"b\";s:10:\"units.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:70;a:4:{s:1:\"a\";i:71;s:1:\"b\";s:12:\"units.delete\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:71;a:4:{s:1:\"a\";i:72;s:1:\"b\";s:15:\"warranties.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:72;a:4:{s:1:\"a\";i:73;s:1:\"b\";s:17:\"warranties.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:73;a:4:{s:1:\"a\";i:74;s:1:\"b\";s:15:\"warranties.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:74;a:4:{s:1:\"a\";i:75;s:1:\"b\";s:17:\"warranties.delete\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:75;a:4:{s:1:\"a\";i:76;s:1:\"b\";s:10:\"sales.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:76;a:4:{s:1:\"a\";i:77;s:1:\"b\";s:14:\"sales.all.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:77;a:4:{s:1:\"a\";i:78;s:1:\"b\";s:17:\"sales.create.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:78;a:4:{s:1:\"a\";i:79;s:1:\"b\";s:19:\"sales.pos_list.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:79;a:4:{s:1:\"a\";i:80;s:1:\"b\";s:14:\"sales.pos.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:80;a:4:{s:1:\"a\";i:81;s:1:\"b\";s:23:\"sales.draft_create.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:81;a:4:{s:1:\"a\";i:82;s:1:\"b\";s:22:\"sales.drafts_list.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:82;a:4:{s:1:\"a\";i:83;s:1:\"b\";s:27:\"sales.quotation_create.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:83;a:4:{s:1:\"a\";i:84;s:1:\"b\";s:26:\"sales.quotations_list.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:84;a:4:{s:1:\"a\";i:85;s:1:\"b\";s:23:\"sales.returns_list.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:85;a:4:{s:1:\"a\";i:86;s:1:\"b\";s:20:\"sales.shipments.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:86;a:4:{s:1:\"a\";i:87;s:1:\"b\";s:20:\"sales.discounts.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:87;a:4:{s:1:\"a\";i:88;s:1:\"b\";s:17:\"sales.import.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:88;a:4:{s:1:\"a\";i:89;s:1:\"b\";s:30:\"sales.purchases_and_sales.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:89;a:4:{s:1:\"a\";i:90;s:1:\"b\";s:17:\"sales.report.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:90;a:4:{s:1:\"a\";i:91;s:1:\"b\";s:29:\"sales.electronic_invoice.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:91;a:4:{s:1:\"a\";i:92;s:1:\"b\";s:32:\"sales.products_sales_report.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:92;a:4:{s:1:\"a\";i:93;s:1:\"b\";s:34:\"sales.products_returns_report.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:93;a:4:{s:1:\"a\";i:94;s:1:\"b\";s:14:\"purchases.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:94;a:4:{s:1:\"a\";i:95;s:1:\"b\";s:28:\"purchases.order_request.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:95;a:4:{s:1:\"a\";i:96;s:1:\"b\";s:19:\"purchases.list.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:96;a:4:{s:1:\"a\";i:97;s:1:\"b\";s:21:\"purchases.create.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:97;a:4:{s:1:\"a\";i:98;s:1:\"b\";s:27:\"purchases.returns_list.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:98;a:4:{s:1:\"a\";i:99;s:1:\"b\";s:27:\"purchases.items_report.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:99;a:4:{s:1:\"a\";i:100;s:1:\"b\";s:30:\"purchases.products_report.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:100;a:4:{s:1:\"a\";i:101;s:1:\"b\";s:38:\"purchases.products_returns_report.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:101;a:4:{s:1:\"a\";i:102;s:1:\"b\";s:21:\"purchases.report.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:102;a:4:{s:1:\"a\";i:103;s:1:\"b\";s:14:\"inventory.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:103;a:4:{s:1:\"a\";i:104;s:1:\"b\";s:31:\"inventory.stocktaking_cost.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:104;a:4:{s:1:\"a\";i:105;s:1:\"b\";s:31:\"inventory.stocktaking_sale.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:105;a:4:{s:1:\"a\";i:106;s:1:\"b\";s:35:\"inventory.stocktaking_no_price.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:106;a:4:{s:1:\"a\";i:107;s:1:\"b\";s:29:\"inventory.summary_report.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:107;a:4:{s:1:\"a\";i:108;s:1:\"b\";s:31:\"inventory.delivery_voucher.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:108;a:4:{s:1:\"a\";i:109;s:1:\"b\";s:32:\"inventory.receiving_voucher.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:109;a:4:{s:1:\"a\";i:110;s:1:\"b\";s:29:\"inventory.transfers_list.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:110;a:4:{s:1:\"a\";i:111;s:1:\"b\";s:30:\"inventory.transfer_create.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:111;a:4:{s:1:\"a\";i:112;s:1:\"b\";s:27:\"inventory.damaged_list.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:112;a:4:{s:1:\"a\";i:113;s:1:\"b\";s:29:\"inventory.damaged_create.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:113;a:4:{s:1:\"a\";i:114;s:1:\"b\";s:15:\"users.list.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:114;a:4:{s:1:\"a\";i:115;s:1:\"b\";s:16:\"users.roles.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:115;a:4:{s:1:\"a\";i:116;s:1:\"b\";s:26:\"users.representatives.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:116;a:4:{s:1:\"a\";i:117;s:1:\"b\";s:13:\"contacts.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:117;a:4:{s:1:\"a\";i:118;s:1:\"b\";s:23:\"contacts.suppliers.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:118;a:4:{s:1:\"a\";i:119;s:1:\"b\";s:23:\"contacts.customers.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:119;a:4:{s:1:\"a\";i:120;s:1:\"b\";s:29:\"contacts.customer_groups.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:120;a:4:{s:1:\"a\";i:121;s:1:\"b\";s:36:\"contacts.upcoming_visits_report.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:121;a:4:{s:1:\"a\";i:122;s:1:\"b\";s:20:\"contacts.import.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:122;a:4:{s:1:\"a\";i:123;s:1:\"b\";s:18:\"products.list.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:123;a:4:{s:1:\"a\";i:124;s:1:\"b\";s:20:\"products.create.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:124;a:4:{s:1:\"a\";i:125;s:1:\"b\";s:26:\"products.update_price.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:125;a:4:{s:1:\"a\";i:126;s:1:\"b\";s:26:\"products.print_labels.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:126;a:4:{s:1:\"a\";i:127;s:1:\"b\";s:24:\"products.variations.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:127;a:4:{s:1:\"a\";i:128;s:1:\"b\";s:20:\"products.import.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:128;a:4:{s:1:\"a\";i:129;s:1:\"b\";s:34:\"products.import_opening_stock.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:129;a:4:{s:1:\"a\";i:130;s:1:\"b\";s:31:\"products.add_opening_stock.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:130;a:4:{s:1:\"a\";i:131;s:1:\"b\";s:34:\"products.selling_price_groups.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:131;a:4:{s:1:\"a\";i:132;s:1:\"b\";s:19:\"products.units.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:132;a:4:{s:1:\"a\";i:133;s:1:\"b\";s:24:\"products.categories.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:133;a:4:{s:1:\"a\";i:134;s:1:\"b\";s:20:\"products.brands.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:134;a:4:{s:1:\"a\";i:135;s:1:\"b\";s:24:\"products.warranties.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:135;a:4:{s:1:\"a\";i:136;s:1:\"b\";s:18:\"manufacturing.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:136;a:4:{s:1:\"a\";i:137;s:1:\"b\";s:16:\"maintenance.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:137;a:4:{s:1:\"a\";i:138;s:1:\"b\";s:13:\"expenses.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:138;a:4:{s:1:\"a\";i:139;s:1:\"b\";s:18:\"expenses.list.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:139;a:4:{s:1:\"a\";i:140;s:1:\"b\";s:20:\"expenses.create.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:140;a:4:{s:1:\"a\";i:141;s:1:\"b\";s:24:\"expenses.categories.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:141;a:4:{s:1:\"a\";i:142;s:1:\"b\";s:17:\"cost_centers.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:142;a:4:{s:1:\"a\";i:143;s:1:\"b\";s:29:\"stock_issue_cost_centers.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:143;a:4:{s:1:\"a\";i:144;s:1:\"b\";s:21:\"stock_issue.list.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:144;a:4:{s:1:\"a\";i:145;s:1:\"b\";s:23:\"stock_issue.create.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:145;a:4:{s:1:\"a\";i:146;s:1:\"b\";s:32:\"stock_issue.account_linking.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:146;a:4:{s:1:\"a\";i:147;s:1:\"b\";s:13:\"accounts.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:147;a:4:{s:1:\"a\";i:148;s:1:\"b\";s:18:\"accounts.list.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:148;a:4:{s:1:\"a\";i:149;s:1:\"b\";s:20:\"accounts.budget.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:149;a:4:{s:1:\"a\";i:150;s:1:\"b\";s:27:\"accounts.trial_balance.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:150;a:4:{s:1:\"a\";i:151;s:1:\"b\";s:23:\"accounts.cash_flow.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:151;a:4:{s:1:\"a\";i:152;s:1:\"b\";s:32:\"accounts.collected_invoices.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:152;a:4:{s:1:\"a\";i:153;s:1:\"b\";s:15:\"accounting.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:153;a:4:{s:1:\"a\";i:154;s:1:\"b\";s:10:\"zakat.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:154;a:4:{s:1:\"a\";i:155;s:1:\"b\";s:12:\"reports.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:155;a:4:{s:1:\"a\";i:156;s:1:\"b\";s:24:\"reports.profit_loss.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:156;a:4:{s:1:\"a\";i:157;s:1:\"b\";s:35:\"reports.customer_profitability.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:157;a:4:{s:1:\"a\";i:158;s:1:\"b\";s:18:\"reports.taxes.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:158;a:4:{s:1:\"a\";i:159;s:1:\"b\";s:32:\"reports.suppliers_customers.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:159;a:4:{s:1:\"a\";i:160;s:1:\"b\";s:28:\"reports.customer_groups.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:160;a:4:{s:1:\"a\";i:161;s:1:\"b\";s:18:\"reports.stock.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:161;a:4:{s:1:\"a\";i:162;s:1:\"b\";s:28:\"reports.serial_tracking.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:162;a:4:{s:1:\"a\";i:163;s:1:\"b\";s:27:\"reports.serials_profit.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:163;a:4:{s:1:\"a\";i:164;s:1:\"b\";s:26:\"reports.damaged_stock.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:164;a:4:{s:1:\"a\";i:165;s:1:\"b\";s:30:\"reports.trending_products.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:165;a:4:{s:1:\"a\";i:166;s:1:\"b\";s:21:\"reports.expenses.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:166;a:4:{s:1:\"a\";i:167;s:1:\"b\";s:22:\"reports.delegates.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:167;a:4:{s:1:\"a\";i:168;s:1:\"b\";s:33:\"reports.sales_representative.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:168;a:4:{s:1:\"a\";i:169;s:1:\"b\";s:26:\"reports.sales_summary.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:169;a:4:{s:1:\"a\";i:170;s:1:\"b\";s:30:\"reports.net_sales_returns.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:170;a:4:{s:1:\"a\";i:171;s:1:\"b\";s:32:\"reports.customers_net_sales.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:171;a:4:{s:1:\"a\";i:172;s:1:\"b\";s:23:\"reports.price_list.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:172;a:4:{s:1:\"a\";i:173;s:1:\"b\";s:25:\"reports.activity_log.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:173;a:4:{s:1:\"a\";i:174;s:1:\"b\";s:16:\"contracting.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:174;a:4:{s:1:\"a\";i:175;s:1:\"b\";s:27:\"notification_templates.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:175;a:4:{s:1:\"a\";i:176;s:1:\"b\";s:13:\"settings.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:176;a:4:{s:1:\"a\";i:177;s:1:\"b\";s:22:\"settings.business.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:177;a:4:{s:1:\"a\";i:178;s:1:\"b\";s:22:\"settings.branches.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:178;a:4:{s:1:\"a\";i:179;s:1:\"b\";s:22:\"settings.invoices.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:179;a:4:{s:1:\"a\";i:180;s:1:\"b\";s:32:\"settings.shipping_companies.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:180;a:4:{s:1:\"a\";i:181;s:1:\"b\";s:24:\"settings.currencies.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:181;a:4:{s:1:\"a\";i:182;s:1:\"b\";s:22:\"settings.barcodes.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:182;a:4:{s:1:\"a\";i:183;s:1:\"b\";s:30:\"settings.receipt_printers.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:183;a:4:{s:1:\"a\";i:184;s:1:\"b\";s:23:\"settings.tax_rates.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:184;a:4:{s:1:\"a\";i:185;s:1:\"b\";s:26:\"settings.subscription.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:185;a:4:{s:1:\"a\";i:186;s:1:\"b\";s:21:\"general_accounts.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:186;a:4:{s:1:\"a\";i:187;s:1:\"b\";s:35:\"general_accounts.checks_report.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:187;a:4:{s:1:\"a\";i:188;s:1:\"b\";s:41:\"general_accounts.issued_check_create.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:188;a:4:{s:1:\"a\";i:189;s:1:\"b\";s:43:\"general_accounts.received_check_create.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:189;a:4:{s:1:\"a\";i:190;s:1:\"b\";s:41:\"general_accounts.checks_transactions.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:190;a:4:{s:1:\"a\";i:191;s:1:\"b\";s:48:\"general_accounts.checks_transactions_report.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:191;a:4:{s:1:\"a\";i:192;s:1:\"b\";s:30:\"general_accounts.vouchers.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:192;a:4:{s:1:\"a\";i:193;s:1:\"b\";s:44:\"general_accounts.payment_voucher_create.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:193;a:4:{s:1:\"a\";i:194;s:1:\"b\";s:44:\"general_accounts.receipt_voucher_create.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:194;a:4:{s:1:\"a\";i:195;s:1:\"b\";s:40:\"general_accounts.treasury_statement.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:195;a:4:{s:1:\"a\";i:196;s:1:\"b\";s:36:\"general_accounts.bank_transfers.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:196;a:4:{s:1:\"a\";i:197;s:1:\"b\";s:41:\"general_accounts.bank_deposit_create.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:197;a:4:{s:1:\"a\";i:198;s:1:\"b\";s:44:\"general_accounts.bank_withdrawal_create.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:198;a:4:{s:1:\"a\";i:199;s:1:\"b\";s:36:\"general_accounts.bank_statement.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:199;a:4:{s:1:\"a\";i:200;s:1:\"b\";s:8:\"crm.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:200;a:4:{s:1:\"a\";i:201;s:1:\"b\";s:7:\"hr.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:201;a:4:{s:1:\"a\";i:202;s:1:\"b\";s:11:\"basics.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:202;a:4:{s:1:\"a\";i:203;s:1:\"b\";s:14:\"journal.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:203;a:4:{s:1:\"a\";i:204;s:1:\"b\";s:12:\"journal.post\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:204;a:4:{s:1:\"a\";i:205;s:1:\"b\";s:15:\"journal.reverse\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}}s:5:\"roles\";a:2:{i:0;a:3:{s:1:\"a\";i:1;s:1:\"b\";s:21:\"مدير النظام\";s:1:\"c\";s:3:\"web\";}i:1;a:3:{s:1:\"a\";i:2;s:1:\"b\";s:5:\"admin\";s:1:\"c\";s:3:\"web\";}}}', 1794606458),
('shrk-almstkbl-lltgar-cache-10f47e46d7944232aaf3163e33685c3e2dce6a30', 'i:1;', 1795807110),
('shrk-almstkbl-lltgar-cache-10f47e46d7944232aaf3163e33685c3e2dce6a30:timer', 'i:1795807110;', 1795807110),
('shrk-almstkbl-lltgar-cache-5bdd22d53c54d085b4679fbc20f9a5c245b6c6ac', 'i:1;', 1795648480),
('shrk-almstkbl-lltgar-cache-5bdd22d53c54d085b4679fbc20f9a5c245b6c6ac:timer', 'i:1795648480;', 1795648480),
('shrk-almstkbl-lltgar-cache-dash:v1:97c2eeb7ed0064bea86a221f95c6213a:b_1:all:2026-12-01:2026-12-01', 'a:7:{s:5:\"stats\";a:25:{s:8:\"netSales\";s:9:\"-6,390.00\";s:11:\"netSalesRaw\";d:-6390;s:10:\"todaySales\";s:4:\"0.00\";s:15:\"todaySalesCount\";i:0;s:16:\"periodSalesCount\";i:0;s:12:\"netPurchases\";s:4:\"0.00\";s:15:\"netPurchasesRaw\";d:0;s:19:\"pendingReceiptCount\";i:1;s:15:\"cashBankBalance\";s:9:\"-6,390.00\";s:18:\"cashBankBalanceRaw\";d:-6390;s:14:\"periodReceipts\";s:4:\"0.00\";s:14:\"periodPayments\";s:4:\"0.00\";s:11:\"grossProfit\";s:9:\"-1,890.00\";s:14:\"grossProfitRaw\";d:-1890;s:11:\"grossMargin\";d:0;s:13:\"glRevenue4100\";d:-6390;s:10:\"glCogs5100\";d:-4500;s:14:\"stockValuation\";s:12:\"1,382,070.00\";s:13:\"totalSalesDue\";s:10:\"107,768.88\";s:17:\"totalPurchasesDue\";s:4:\"0.00\";s:12:\"totalRevenue\";s:9:\"-6,390.00\";s:13:\"totalExpenses\";s:9:\"-4,500.00\";s:9:\"netProfit\";s:9:\"-1,890.00\";s:19:\"activeAccountsCount\";i:38;s:18:\"totalJournalsCount\";i:3;}s:16:\"operationalStats\";N;s:14:\"recentAccounts\";O:39:\"Illuminate\\Database\\Eloquent\\Collection\":2:{s:8:\"\0*\0items\";a:6:{i:0;O:18:\"App\\Models\\Account\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:8:\"accounts\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:6:{s:2:\"id\";i:4;s:4:\"code\";s:4:\"1111\";s:4:\"name\";s:36:\"الصندوق الرئيسي (cash)\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:11:\"\0*\0original\";a:6:{s:2:\"id\";i:4;s:4:\"code\";s:4:\"1111\";s:4:\"name\";s:36:\"الصندوق الرئيسي (cash)\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:5:{s:9:\"is_parent\";s:7:\"boolean\";s:9:\"is_header\";s:7:\"boolean\";s:9:\"is_system\";s:7:\"boolean\";s:9:\"is_active\";s:7:\"boolean\";s:5:\"level\";s:7:\"integer\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:13:{i:0;s:4:\"code\";i:1;s:4:\"name\";i:2;s:7:\"name_ar\";i:3;s:7:\"name_en\";i:4;s:4:\"type\";i:5;s:6:\"nature\";i:6;s:9:\"parent_id\";i:7;s:5:\"level\";i:8;s:9:\"is_parent\";i:9;s:9:\"is_header\";i:10;s:9:\"is_system\";i:11;s:11:\"description\";i:12;s:9:\"is_active\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}i:1;O:18:\"App\\Models\\Account\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:8:\"accounts\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:6:{s:2:\"id\";i:5;s:4:\"code\";s:4:\"1121\";s:4:\"name\";s:32:\"البنك الرئيسي (bank)\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:11:\"\0*\0original\";a:6:{s:2:\"id\";i:5;s:4:\"code\";s:4:\"1121\";s:4:\"name\";s:32:\"البنك الرئيسي (bank)\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:5:{s:9:\"is_parent\";s:7:\"boolean\";s:9:\"is_header\";s:7:\"boolean\";s:9:\"is_system\";s:7:\"boolean\";s:9:\"is_active\";s:7:\"boolean\";s:5:\"level\";s:7:\"integer\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:13:{i:0;s:4:\"code\";i:1;s:4:\"name\";i:2;s:7:\"name_ar\";i:3;s:7:\"name_en\";i:4;s:4:\"type\";i:5;s:6:\"nature\";i:6;s:9:\"parent_id\";i:7;s:5:\"level\";i:8;s:9:\"is_parent\";i:9;s:9:\"is_header\";i:10;s:9:\"is_system\";i:11;s:11:\"description\";i:12;s:9:\"is_active\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}i:2;O:18:\"App\\Models\\Account\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:8:\"accounts\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:6:{s:2:\"id\";i:7;s:4:\"code\";s:4:\"1130\";s:4:\"name\";s:28:\"الذمم المدينة AR\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:11:\"\0*\0original\";a:6:{s:2:\"id\";i:7;s:4:\"code\";s:4:\"1130\";s:4:\"name\";s:28:\"الذمم المدينة AR\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:5:{s:9:\"is_parent\";s:7:\"boolean\";s:9:\"is_header\";s:7:\"boolean\";s:9:\"is_system\";s:7:\"boolean\";s:9:\"is_active\";s:7:\"boolean\";s:5:\"level\";s:7:\"integer\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:13:{i:0;s:4:\"code\";i:1;s:4:\"name\";i:2;s:7:\"name_ar\";i:3;s:7:\"name_en\";i:4;s:4:\"type\";i:5;s:6:\"nature\";i:6;s:9:\"parent_id\";i:7;s:5:\"level\";i:8;s:9:\"is_parent\";i:9;s:9:\"is_header\";i:10;s:9:\"is_system\";i:11;s:11:\"description\";i:12;s:9:\"is_active\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}i:3;O:18:\"App\\Models\\Account\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:8:\"accounts\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:6:{s:2:\"id\";i:6;s:4:\"code\";s:4:\"1131\";s:4:\"name\";s:29:\"شبكة الدفع (network)\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:11:\"\0*\0original\";a:6:{s:2:\"id\";i:6;s:4:\"code\";s:4:\"1131\";s:4:\"name\";s:29:\"شبكة الدفع (network)\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:5:{s:9:\"is_parent\";s:7:\"boolean\";s:9:\"is_header\";s:7:\"boolean\";s:9:\"is_system\";s:7:\"boolean\";s:9:\"is_active\";s:7:\"boolean\";s:5:\"level\";s:7:\"integer\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:13:{i:0;s:4:\"code\";i:1;s:4:\"name\";i:2;s:7:\"name_ar\";i:3;s:7:\"name_en\";i:4;s:4:\"type\";i:5;s:6:\"nature\";i:6;s:9:\"parent_id\";i:7;s:5:\"level\";i:8;s:9:\"is_parent\";i:9;s:9:\"is_header\";i:10;s:9:\"is_system\";i:11;s:11:\"description\";i:12;s:9:\"is_active\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}i:4;O:18:\"App\\Models\\Account\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:8:\"accounts\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:6:{s:2:\"id\";i:8;s:4:\"code\";s:4:\"1140\";s:4:\"name\";s:14:\"المخزون\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:11:\"\0*\0original\";a:6:{s:2:\"id\";i:8;s:4:\"code\";s:4:\"1140\";s:4:\"name\";s:14:\"المخزون\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:5:{s:9:\"is_parent\";s:7:\"boolean\";s:9:\"is_header\";s:7:\"boolean\";s:9:\"is_system\";s:7:\"boolean\";s:9:\"is_active\";s:7:\"boolean\";s:5:\"level\";s:7:\"integer\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:13:{i:0;s:4:\"code\";i:1;s:4:\"name\";i:2;s:7:\"name_ar\";i:3;s:7:\"name_en\";i:4;s:4:\"type\";i:5;s:6:\"nature\";i:6;s:9:\"parent_id\";i:7;s:5:\"level\";i:8;s:9:\"is_parent\";i:9;s:9:\"is_header\";i:10;s:9:\"is_system\";i:11;s:11:\"description\";i:12;s:9:\"is_active\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}i:5;O:18:\"App\\Models\\Account\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:8:\"accounts\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:6:{s:2:\"id\";i:9;s:4:\"code\";s:4:\"1150\";s:4:\"name\";s:23:\"ضريبة مدخلات\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:11:\"\0*\0original\";a:6:{s:2:\"id\";i:9;s:4:\"code\";s:4:\"1150\";s:4:\"name\";s:23:\"ضريبة مدخلات\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:5:{s:9:\"is_parent\";s:7:\"boolean\";s:9:\"is_header\";s:7:\"boolean\";s:9:\"is_system\";s:7:\"boolean\";s:9:\"is_active\";s:7:\"boolean\";s:5:\"level\";s:7:\"integer\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:13:{i:0;s:4:\"code\";i:1;s:4:\"name\";i:2;s:7:\"name_ar\";i:3;s:7:\"name_en\";i:4;s:4:\"type\";i:5;s:6:\"nature\";i:6;s:9:\"parent_id\";i:7;s:5:\"level\";i:8;s:9:\"is_parent\";i:9;s:9:\"is_header\";i:10;s:9:\"is_system\";i:11;s:11:\"description\";i:12;s:9:\"is_active\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}}s:28:\"\0*\0escapeWhenCastingToString\";b:0;}s:6:\"charts\";a:4:{s:11:\"dailySeries\";a:30:{i:0;a:4:{s:4:\"date\";s:10:\"2026-11-02\";s:5:\"label\";s:5:\"11/02\";s:5:\"sales\";d:57510;s:9:\"purchases\";d:0;}i:1;a:4:{s:4:\"date\";s:10:\"2026-11-03\";s:5:\"label\";s:5:\"11/03\";s:5:\"sales\";d:6390;s:9:\"purchases\";d:0;}i:2;a:4:{s:4:\"date\";s:10:\"2026-11-04\";s:5:\"label\";s:5:\"11/04\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:3;a:4:{s:4:\"date\";s:10:\"2026-11-05\";s:5:\"label\";s:5:\"11/05\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:4;a:4:{s:4:\"date\";s:10:\"2026-11-06\";s:5:\"label\";s:5:\"11/06\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:5;a:4:{s:4:\"date\";s:10:\"2026-11-07\";s:5:\"label\";s:5:\"11/07\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:6;a:4:{s:4:\"date\";s:10:\"2026-11-08\";s:5:\"label\";s:5:\"11/08\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:7;a:4:{s:4:\"date\";s:10:\"2026-11-09\";s:5:\"label\";s:5:\"11/09\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:8;a:4:{s:4:\"date\";s:10:\"2026-11-10\";s:5:\"label\";s:5:\"11/10\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:9;a:4:{s:4:\"date\";s:10:\"2026-11-11\";s:5:\"label\";s:5:\"11/11\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:10;a:4:{s:4:\"date\";s:10:\"2026-11-12\";s:5:\"label\";s:5:\"11/12\";s:5:\"sales\";d:6390;s:9:\"purchases\";d:0;}i:11;a:4:{s:4:\"date\";s:10:\"2026-11-13\";s:5:\"label\";s:5:\"11/13\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:12;a:4:{s:4:\"date\";s:10:\"2026-11-14\";s:5:\"label\";s:5:\"11/14\";s:5:\"sales\";d:70290;s:9:\"purchases\";d:0;}i:13;a:4:{s:4:\"date\";s:10:\"2026-11-15\";s:5:\"label\";s:5:\"11/15\";s:5:\"sales\";d:14080;s:9:\"purchases\";d:0;}i:14;a:4:{s:4:\"date\";s:10:\"2026-11-16\";s:5:\"label\";s:5:\"11/16\";s:5:\"sales\";d:44730;s:9:\"purchases\";d:0;}i:15;a:4:{s:4:\"date\";s:10:\"2026-11-17\";s:5:\"label\";s:5:\"11/17\";s:5:\"sales\";d:89460;s:9:\"purchases\";d:0;}i:16;a:4:{s:4:\"date\";s:10:\"2026-11-18\";s:5:\"label\";s:5:\"11/18\";s:5:\"sales\";d:70652.5;s:9:\"purchases\";d:0;}i:17;a:4:{s:4:\"date\";s:10:\"2026-11-19\";s:5:\"label\";s:5:\"11/19\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:18;a:4:{s:4:\"date\";s:10:\"2026-11-20\";s:5:\"label\";s:5:\"11/20\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:19;a:4:{s:4:\"date\";s:10:\"2026-11-21\";s:5:\"label\";s:5:\"11/21\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:20;a:4:{s:4:\"date\";s:10:\"2026-11-22\";s:5:\"label\";s:5:\"11/22\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:21;a:4:{s:4:\"date\";s:10:\"2026-11-23\";s:5:\"label\";s:5:\"11/23\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:22;a:4:{s:4:\"date\";s:10:\"2026-11-24\";s:5:\"label\";s:5:\"11/24\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:23;a:4:{s:4:\"date\";s:10:\"2026-11-25\";s:5:\"label\";s:5:\"11/25\";s:5:\"sales\";d:6390;s:9:\"purchases\";d:0;}i:24;a:4:{s:4:\"date\";s:10:\"2026-11-26\";s:5:\"label\";s:5:\"11/26\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:25;a:4:{s:4:\"date\";s:10:\"2026-11-27\";s:5:\"label\";s:5:\"11/27\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:26;a:4:{s:4:\"date\";s:10:\"2026-11-28\";s:5:\"label\";s:5:\"11/28\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:27;a:4:{s:4:\"date\";s:10:\"2026-11-29\";s:5:\"label\";s:5:\"11/29\";s:5:\"sales\";d:7294;s:9:\"purchases\";d:65;}i:28;a:4:{s:4:\"date\";s:10:\"2026-11-30\";s:5:\"label\";s:5:\"11/30\";s:5:\"sales\";d:6630;s:9:\"purchases\";d:0;}i:29;a:4:{s:4:\"date\";s:10:\"2026-12-01\";s:5:\"label\";s:5:\"12/01\";s:5:\"sales\";d:-6390;s:9:\"purchases\";d:0;}}s:13:\"monthlySeries\";a:12:{i:0;a:4:{s:4:\"date\";s:7:\"2026-01\";s:5:\"label\";s:7:\"2026-01\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:1;a:4:{s:4:\"date\";s:7:\"2026-02\";s:5:\"label\";s:7:\"2026-02\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:2;a:4:{s:4:\"date\";s:7:\"2026-03\";s:5:\"label\";s:7:\"2026-03\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:3;a:4:{s:4:\"date\";s:7:\"2026-04\";s:5:\"label\";s:7:\"2026-04\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:4;a:4:{s:4:\"date\";s:7:\"2026-05\";s:5:\"label\";s:7:\"2026-05\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:5;a:4:{s:4:\"date\";s:7:\"2026-06\";s:5:\"label\";s:7:\"2026-06\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:6;a:4:{s:4:\"date\";s:7:\"2026-07\";s:5:\"label\";s:7:\"2026-07\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:7;a:4:{s:4:\"date\";s:7:\"2026-08\";s:5:\"label\";s:7:\"2026-08\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:8;a:4:{s:4:\"date\";s:7:\"2026-09\";s:5:\"label\";s:7:\"2026-09\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:9;a:4:{s:4:\"date\";s:7:\"2026-10\";s:5:\"label\";s:7:\"2026-10\";s:5:\"sales\";d:18531;s:9:\"purchases\";d:4870;}i:10;a:4:{s:4:\"date\";s:7:\"2026-11\";s:5:\"label\";s:7:\"2026-11\";s:5:\"sales\";d:398986.5;s:9:\"purchases\";d:65;}i:11;a:4:{s:4:\"date\";s:7:\"2026-12\";s:5:\"label\";s:7:\"2026-12\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}}s:16:\"distributionType\";s:8:\"branches\";s:12:\"distribution\";a:0:{}}s:4:\"dues\";a:4:{s:5:\"sales\";a:8:{i:0;a:7:{s:2:\"id\";i:94;s:12:\"order_number\";s:12:\"INV-TEST-001\";s:10:\"contact_id\";i:52;s:12:\"contact_name\";s:34:\"شركة تجارب للتقنية\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-18\";s:10:\"due_amount\";d:15228.88;}i:1;a:7:{s:2:\"id\";i:100;s:12:\"order_number\";s:12:\"INV-TEST-007\";s:10:\"contact_id\";i:58;s:12:\"contact_name\";s:38:\"شركة التقنية الحديثة\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-18\";s:10:\"due_amount\";d:7348.5;}i:2;a:7:{s:2:\"id\";i:101;s:12:\"order_number\";s:12:\"INV-TEST-008\";s:10:\"contact_id\";i:59;s:12:\"contact_name\";s:23:\"نورة عبدالله\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-18\";s:10:\"due_amount\";d:7348.5;}i:3;a:7:{s:2:\"id\";i:102;s:12:\"order_number\";s:12:\"INV-TEST-009\";s:10:\"contact_id\";i:60;s:12:\"contact_name\";s:23:\"مؤسسة الرواد\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-18\";s:10:\"due_amount\";d:7348.5;}i:4;a:7:{s:2:\"id\";i:20;s:12:\"order_number\";s:9:\"INV-00008\";s:10:\"contact_id\";i:2;s:12:\"contact_name\";s:30:\"محمد نبيل ابوراس\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-12\";s:10:\"due_amount\";d:7348.5;}i:5;a:7:{s:2:\"id\";i:96;s:12:\"order_number\";s:12:\"INV-TEST-003\";s:10:\"contact_id\";i:54;s:12:\"contact_name\";s:23:\"مؤسسة النخبة\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-18\";s:10:\"due_amount\";d:7348.5;}i:6;a:7:{s:2:\"id\";i:97;s:12:\"order_number\";s:12:\"INV-TEST-004\";s:10:\"contact_id\";i:55;s:12:\"contact_name\";s:21:\"شركة المدار\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-18\";s:10:\"due_amount\";d:7348.5;}i:7;a:7:{s:2:\"id\";i:98;s:12:\"order_number\";s:12:\"INV-TEST-005\";s:10:\"contact_id\";i:56;s:12:\"contact_name\";s:17:\"عميل نقدي\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-18\";s:10:\"due_amount\";d:7348.5;}}s:10:\"salesCount\";i:14;s:9:\"purchases\";a:0:{}s:14:\"purchasesCount\";i:0;}s:6:\"alerts\";a:4:{s:11:\"stockAlerts\";a:7:{i:0;a:6:{s:10:\"product_id\";i:2;s:12:\"product_name\";s:28:\"سماعة راس ملكية\";s:3:\"sku\";s:10:\"PRD-9FC92A\";s:14:\"warehouse_name\";s:27:\"المخزن الرئيسي\";s:8:\"quantity\";d:0;s:13:\"reorder_level\";d:9;}i:1;a:6:{s:10:\"product_id\";i:2;s:12:\"product_name\";s:28:\"سماعة راس ملكية\";s:3:\"sku\";s:10:\"PRD-9FC92A\";s:14:\"warehouse_name\";s:27:\"المخزن الرئيسي\";s:8:\"quantity\";d:1;s:13:\"reorder_level\";d:9;}i:2;a:6:{s:10:\"product_id\";i:2;s:12:\"product_name\";s:28:\"سماعة راس ملكية\";s:3:\"sku\";s:10:\"PRD-9FC92A\";s:14:\"warehouse_name\";s:27:\"المخزن الرئيسي\";s:8:\"quantity\";d:1;s:13:\"reorder_level\";d:9;}i:3;a:6:{s:10:\"product_id\";i:2;s:12:\"product_name\";s:28:\"سماعة راس ملكية\";s:3:\"sku\";s:10:\"PRD-9FC92A\";s:14:\"warehouse_name\";s:27:\"المخزن الرئيسي\";s:8:\"quantity\";d:1;s:13:\"reorder_level\";d:9;}i:4;a:6:{s:10:\"product_id\";i:10;s:12:\"product_name\";s:34:\"كاميرا ويب بدقة 1080p\";s:3:\"sku\";s:10:\"PRD-KOXUS6\";s:14:\"warehouse_name\";s:27:\"المخزن الرئيسي\";s:8:\"quantity\";d:0;s:13:\"reorder_level\";d:5;}i:5;a:6:{s:10:\"product_id\";i:8;s:12:\"product_name\";s:60:\"لوحة مفاتيح لاسلكية عربي إنجليزي\";s:3:\"sku\";s:10:\"PRD-VFITY1\";s:14:\"warehouse_name\";s:27:\"المخزن الرئيسي\";s:8:\"quantity\";d:0;s:13:\"reorder_level\";d:5;}i:6;a:6:{s:10:\"product_id\";i:14;s:12:\"product_name\";s:43:\"طابعة ليزر أحادية اللون\";s:3:\"sku\";s:10:\"PRD-WP2OMJ\";s:14:\"warehouse_name\";s:27:\"المخزن الرئيسي\";s:8:\"quantity\";d:2;s:13:\"reorder_level\";d:5;}}s:16:\"stockAlertsCount\";i:7;s:6:\"visits\";a:0:{}s:11:\"visitsCount\";i:0;}s:7:\"pending\";a:6:{s:9:\"shipments\";a:1:{i:0;a:9:{s:2:\"id\";i:1;s:13:\"sale_order_id\";i:20;s:12:\"order_number\";s:9:\"INV-00008\";s:13:\"customer_name\";s:30:\"محمد نبيل ابوراس\";s:5:\"phone\";s:10:\"7774774489\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:12:\"company_name\";s:12:\"جودادي\";s:6:\"status\";s:7:\"pending\";s:10:\"created_at\";s:10:\"2026-11-13\";}}s:14:\"shipmentsCount\";i:1;s:13:\"purchaseQueue\";a:3:{i:0;a:9:{s:4:\"kind\";s:16:\"purchase_request\";s:10:\"kind_label\";s:19:\"طلبية شراء\";s:2:\"id\";i:2;s:3:\"ref\";s:8:\"PR-00003\";s:13:\"supplier_name\";s:17:\"شركة مدار\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-29\";s:6:\"status\";s:7:\"ordered\";s:4:\"href\";s:27:\"/purchases/order-requests/2\";}i:1;a:9:{s:4:\"kind\";s:16:\"purchase_request\";s:10:\"kind_label\";s:19:\"طلبية شراء\";s:2:\"id\";i:1;s:3:\"ref\";s:8:\"PR-00001\";s:13:\"supplier_name\";s:17:\"شركة مدار\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-10-30\";s:6:\"status\";s:7:\"ordered\";s:4:\"href\";s:27:\"/purchases/order-requests/1\";}i:2;a:9:{s:4:\"kind\";s:14:\"purchase_order\";s:10:\"kind_label\";s:47:\"أمر شراء بانتظار الاستلام\";s:2:\"id\";i:1;s:3:\"ref\";s:8:\"PO-00001\";s:13:\"supplier_name\";s:17:\"شركة مدار\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-10-25\";s:6:\"status\";s:9:\"confirmed\";s:4:\"href\";s:12:\"/purchases/1\";}}s:18:\"purchaseQueueCount\";i:3;s:10:\"salesQueue\";a:1:{i:0;a:9:{s:4:\"kind\";s:9:\"quotation\";s:10:\"kind_label\";s:22:\"عرض سعر مرسل\";s:2:\"id\";i:2;s:3:\"ref\";s:9:\"QUO-00002\";s:13:\"customer_name\";s:30:\"محمد نبيل ابوراس\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:12:\"total_amount\";d:6390;s:4:\"date\";s:10:\"2026-11-06\";s:4:\"href\";s:19:\"/sales/quotations/2\";}}s:15:\"salesQueueCount\";i:1;}}', 1796167055);
INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
('shrk-almstkbl-lltgar-cache-dash:v1:97c2eeb7ed0064bea86a221f95c6213a:b_2:all:2026-12-01:2026-12-01', 'a:7:{s:5:\"stats\";a:25:{s:8:\"netSales\";s:4:\"0.00\";s:11:\"netSalesRaw\";d:0;s:10:\"todaySales\";s:4:\"0.00\";s:15:\"todaySalesCount\";i:0;s:16:\"periodSalesCount\";i:0;s:12:\"netPurchases\";s:4:\"0.00\";s:15:\"netPurchasesRaw\";d:0;s:19:\"pendingReceiptCount\";i:0;s:15:\"cashBankBalance\";s:4:\"0.00\";s:18:\"cashBankBalanceRaw\";d:0;s:14:\"periodReceipts\";s:4:\"0.00\";s:14:\"periodPayments\";s:4:\"0.00\";s:11:\"grossProfit\";s:4:\"0.00\";s:14:\"grossProfitRaw\";d:0;s:11:\"grossMargin\";d:0;s:13:\"glRevenue4100\";d:0;s:10:\"glCogs5100\";d:0;s:14:\"stockValuation\";s:4:\"0.00\";s:13:\"totalSalesDue\";s:4:\"0.00\";s:17:\"totalPurchasesDue\";s:4:\"0.00\";s:12:\"totalRevenue\";s:4:\"0.00\";s:13:\"totalExpenses\";s:4:\"0.00\";s:9:\"netProfit\";s:4:\"0.00\";s:19:\"activeAccountsCount\";i:38;s:18:\"totalJournalsCount\";i:0;}s:16:\"operationalStats\";N;s:14:\"recentAccounts\";O:39:\"Illuminate\\Database\\Eloquent\\Collection\":2:{s:8:\"\0*\0items\";a:6:{i:0;O:18:\"App\\Models\\Account\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:8:\"accounts\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:6:{s:2:\"id\";i:4;s:4:\"code\";s:4:\"1111\";s:4:\"name\";s:36:\"الصندوق الرئيسي (cash)\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:11:\"\0*\0original\";a:6:{s:2:\"id\";i:4;s:4:\"code\";s:4:\"1111\";s:4:\"name\";s:36:\"الصندوق الرئيسي (cash)\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:5:{s:9:\"is_parent\";s:7:\"boolean\";s:9:\"is_header\";s:7:\"boolean\";s:9:\"is_system\";s:7:\"boolean\";s:9:\"is_active\";s:7:\"boolean\";s:5:\"level\";s:7:\"integer\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:13:{i:0;s:4:\"code\";i:1;s:4:\"name\";i:2;s:7:\"name_ar\";i:3;s:7:\"name_en\";i:4;s:4:\"type\";i:5;s:6:\"nature\";i:6;s:9:\"parent_id\";i:7;s:5:\"level\";i:8;s:9:\"is_parent\";i:9;s:9:\"is_header\";i:10;s:9:\"is_system\";i:11;s:11:\"description\";i:12;s:9:\"is_active\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}i:1;O:18:\"App\\Models\\Account\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:8:\"accounts\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:6:{s:2:\"id\";i:5;s:4:\"code\";s:4:\"1121\";s:4:\"name\";s:32:\"البنك الرئيسي (bank)\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:11:\"\0*\0original\";a:6:{s:2:\"id\";i:5;s:4:\"code\";s:4:\"1121\";s:4:\"name\";s:32:\"البنك الرئيسي (bank)\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:5:{s:9:\"is_parent\";s:7:\"boolean\";s:9:\"is_header\";s:7:\"boolean\";s:9:\"is_system\";s:7:\"boolean\";s:9:\"is_active\";s:7:\"boolean\";s:5:\"level\";s:7:\"integer\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:13:{i:0;s:4:\"code\";i:1;s:4:\"name\";i:2;s:7:\"name_ar\";i:3;s:7:\"name_en\";i:4;s:4:\"type\";i:5;s:6:\"nature\";i:6;s:9:\"parent_id\";i:7;s:5:\"level\";i:8;s:9:\"is_parent\";i:9;s:9:\"is_header\";i:10;s:9:\"is_system\";i:11;s:11:\"description\";i:12;s:9:\"is_active\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}i:2;O:18:\"App\\Models\\Account\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:8:\"accounts\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:6:{s:2:\"id\";i:7;s:4:\"code\";s:4:\"1130\";s:4:\"name\";s:28:\"الذمم المدينة AR\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:11:\"\0*\0original\";a:6:{s:2:\"id\";i:7;s:4:\"code\";s:4:\"1130\";s:4:\"name\";s:28:\"الذمم المدينة AR\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:5:{s:9:\"is_parent\";s:7:\"boolean\";s:9:\"is_header\";s:7:\"boolean\";s:9:\"is_system\";s:7:\"boolean\";s:9:\"is_active\";s:7:\"boolean\";s:5:\"level\";s:7:\"integer\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:13:{i:0;s:4:\"code\";i:1;s:4:\"name\";i:2;s:7:\"name_ar\";i:3;s:7:\"name_en\";i:4;s:4:\"type\";i:5;s:6:\"nature\";i:6;s:9:\"parent_id\";i:7;s:5:\"level\";i:8;s:9:\"is_parent\";i:9;s:9:\"is_header\";i:10;s:9:\"is_system\";i:11;s:11:\"description\";i:12;s:9:\"is_active\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}i:3;O:18:\"App\\Models\\Account\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:8:\"accounts\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:6:{s:2:\"id\";i:6;s:4:\"code\";s:4:\"1131\";s:4:\"name\";s:29:\"شبكة الدفع (network)\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:11:\"\0*\0original\";a:6:{s:2:\"id\";i:6;s:4:\"code\";s:4:\"1131\";s:4:\"name\";s:29:\"شبكة الدفع (network)\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:5:{s:9:\"is_parent\";s:7:\"boolean\";s:9:\"is_header\";s:7:\"boolean\";s:9:\"is_system\";s:7:\"boolean\";s:9:\"is_active\";s:7:\"boolean\";s:5:\"level\";s:7:\"integer\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:13:{i:0;s:4:\"code\";i:1;s:4:\"name\";i:2;s:7:\"name_ar\";i:3;s:7:\"name_en\";i:4;s:4:\"type\";i:5;s:6:\"nature\";i:6;s:9:\"parent_id\";i:7;s:5:\"level\";i:8;s:9:\"is_parent\";i:9;s:9:\"is_header\";i:10;s:9:\"is_system\";i:11;s:11:\"description\";i:12;s:9:\"is_active\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}i:4;O:18:\"App\\Models\\Account\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:8:\"accounts\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:6:{s:2:\"id\";i:8;s:4:\"code\";s:4:\"1140\";s:4:\"name\";s:14:\"المخزون\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:11:\"\0*\0original\";a:6:{s:2:\"id\";i:8;s:4:\"code\";s:4:\"1140\";s:4:\"name\";s:14:\"المخزون\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:5:{s:9:\"is_parent\";s:7:\"boolean\";s:9:\"is_header\";s:7:\"boolean\";s:9:\"is_system\";s:7:\"boolean\";s:9:\"is_active\";s:7:\"boolean\";s:5:\"level\";s:7:\"integer\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:13:{i:0;s:4:\"code\";i:1;s:4:\"name\";i:2;s:7:\"name_ar\";i:3;s:7:\"name_en\";i:4;s:4:\"type\";i:5;s:6:\"nature\";i:6;s:9:\"parent_id\";i:7;s:5:\"level\";i:8;s:9:\"is_parent\";i:9;s:9:\"is_header\";i:10;s:9:\"is_system\";i:11;s:11:\"description\";i:12;s:9:\"is_active\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}i:5;O:18:\"App\\Models\\Account\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:8:\"accounts\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:6:{s:2:\"id\";i:9;s:4:\"code\";s:4:\"1150\";s:4:\"name\";s:23:\"ضريبة مدخلات\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:11:\"\0*\0original\";a:6:{s:2:\"id\";i:9;s:4:\"code\";s:4:\"1150\";s:4:\"name\";s:23:\"ضريبة مدخلات\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:5:{s:9:\"is_parent\";s:7:\"boolean\";s:9:\"is_header\";s:7:\"boolean\";s:9:\"is_system\";s:7:\"boolean\";s:9:\"is_active\";s:7:\"boolean\";s:5:\"level\";s:7:\"integer\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:13:{i:0;s:4:\"code\";i:1;s:4:\"name\";i:2;s:7:\"name_ar\";i:3;s:7:\"name_en\";i:4;s:4:\"type\";i:5;s:6:\"nature\";i:6;s:9:\"parent_id\";i:7;s:5:\"level\";i:8;s:9:\"is_parent\";i:9;s:9:\"is_header\";i:10;s:9:\"is_system\";i:11;s:11:\"description\";i:12;s:9:\"is_active\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}}s:28:\"\0*\0escapeWhenCastingToString\";b:0;}s:6:\"charts\";a:4:{s:11:\"dailySeries\";a:30:{i:0;a:4:{s:4:\"date\";s:10:\"2026-11-02\";s:5:\"label\";s:5:\"11/02\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:1;a:4:{s:4:\"date\";s:10:\"2026-11-03\";s:5:\"label\";s:5:\"11/03\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:2;a:4:{s:4:\"date\";s:10:\"2026-11-04\";s:5:\"label\";s:5:\"11/04\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:3;a:4:{s:4:\"date\";s:10:\"2026-11-05\";s:5:\"label\";s:5:\"11/05\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:4;a:4:{s:4:\"date\";s:10:\"2026-11-06\";s:5:\"label\";s:5:\"11/06\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:5;a:4:{s:4:\"date\";s:10:\"2026-11-07\";s:5:\"label\";s:5:\"11/07\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:6;a:4:{s:4:\"date\";s:10:\"2026-11-08\";s:5:\"label\";s:5:\"11/08\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:7;a:4:{s:4:\"date\";s:10:\"2026-11-09\";s:5:\"label\";s:5:\"11/09\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:8;a:4:{s:4:\"date\";s:10:\"2026-11-10\";s:5:\"label\";s:5:\"11/10\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:9;a:4:{s:4:\"date\";s:10:\"2026-11-11\";s:5:\"label\";s:5:\"11/11\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:10;a:4:{s:4:\"date\";s:10:\"2026-11-12\";s:5:\"label\";s:5:\"11/12\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:11;a:4:{s:4:\"date\";s:10:\"2026-11-13\";s:5:\"label\";s:5:\"11/13\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:12;a:4:{s:4:\"date\";s:10:\"2026-11-14\";s:5:\"label\";s:5:\"11/14\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:13;a:4:{s:4:\"date\";s:10:\"2026-11-15\";s:5:\"label\";s:5:\"11/15\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:14;a:4:{s:4:\"date\";s:10:\"2026-11-16\";s:5:\"label\";s:5:\"11/16\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:15;a:4:{s:4:\"date\";s:10:\"2026-11-17\";s:5:\"label\";s:5:\"11/17\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:16;a:4:{s:4:\"date\";s:10:\"2026-11-18\";s:5:\"label\";s:5:\"11/18\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:17;a:4:{s:4:\"date\";s:10:\"2026-11-19\";s:5:\"label\";s:5:\"11/19\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:18;a:4:{s:4:\"date\";s:10:\"2026-11-20\";s:5:\"label\";s:5:\"11/20\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:19;a:4:{s:4:\"date\";s:10:\"2026-11-21\";s:5:\"label\";s:5:\"11/21\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:20;a:4:{s:4:\"date\";s:10:\"2026-11-22\";s:5:\"label\";s:5:\"11/22\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:21;a:4:{s:4:\"date\";s:10:\"2026-11-23\";s:5:\"label\";s:5:\"11/23\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:22;a:4:{s:4:\"date\";s:10:\"2026-11-24\";s:5:\"label\";s:5:\"11/24\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:23;a:4:{s:4:\"date\";s:10:\"2026-11-25\";s:5:\"label\";s:5:\"11/25\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:24;a:4:{s:4:\"date\";s:10:\"2026-11-26\";s:5:\"label\";s:5:\"11/26\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:25;a:4:{s:4:\"date\";s:10:\"2026-11-27\";s:5:\"label\";s:5:\"11/27\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:26;a:4:{s:4:\"date\";s:10:\"2026-11-28\";s:5:\"label\";s:5:\"11/28\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:27;a:4:{s:4:\"date\";s:10:\"2026-11-29\";s:5:\"label\";s:5:\"11/29\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:28;a:4:{s:4:\"date\";s:10:\"2026-11-30\";s:5:\"label\";s:5:\"11/30\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:29;a:4:{s:4:\"date\";s:10:\"2026-12-01\";s:5:\"label\";s:5:\"12/01\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}}s:13:\"monthlySeries\";a:12:{i:0;a:4:{s:4:\"date\";s:7:\"2026-01\";s:5:\"label\";s:7:\"2026-01\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:1;a:4:{s:4:\"date\";s:7:\"2026-02\";s:5:\"label\";s:7:\"2026-02\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:2;a:4:{s:4:\"date\";s:7:\"2026-03\";s:5:\"label\";s:7:\"2026-03\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:3;a:4:{s:4:\"date\";s:7:\"2026-04\";s:5:\"label\";s:7:\"2026-04\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:4;a:4:{s:4:\"date\";s:7:\"2026-05\";s:5:\"label\";s:7:\"2026-05\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:5;a:4:{s:4:\"date\";s:7:\"2026-06\";s:5:\"label\";s:7:\"2026-06\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:6;a:4:{s:4:\"date\";s:7:\"2026-07\";s:5:\"label\";s:7:\"2026-07\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:7;a:4:{s:4:\"date\";s:7:\"2026-08\";s:5:\"label\";s:7:\"2026-08\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:8;a:4:{s:4:\"date\";s:7:\"2026-09\";s:5:\"label\";s:7:\"2026-09\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:9;a:4:{s:4:\"date\";s:7:\"2026-10\";s:5:\"label\";s:7:\"2026-10\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:10;a:4:{s:4:\"date\";s:7:\"2026-11\";s:5:\"label\";s:7:\"2026-11\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:11;a:4:{s:4:\"date\";s:7:\"2026-12\";s:5:\"label\";s:7:\"2026-12\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}}s:16:\"distributionType\";s:8:\"branches\";s:12:\"distribution\";a:0:{}}s:4:\"dues\";a:4:{s:5:\"sales\";a:0:{}s:10:\"salesCount\";i:0;s:9:\"purchases\";a:0:{}s:14:\"purchasesCount\";i:0;}s:6:\"alerts\";a:4:{s:11:\"stockAlerts\";a:0:{}s:16:\"stockAlertsCount\";i:0;s:6:\"visits\";a:0:{}s:11:\"visitsCount\";i:0;}s:7:\"pending\";a:6:{s:9:\"shipments\";a:0:{}s:14:\"shipmentsCount\";i:0;s:13:\"purchaseQueue\";a:0:{}s:18:\"purchaseQueueCount\";i:0;s:10:\"salesQueue\";a:0:{}s:15:\"salesQueueCount\";i:0;}}', 1796167043),
('shrk-almstkbl-lltgar-cache-dash:v1:97c2eeb7ed0064bea86a221f95c6213a:b_all:all:2026-01-01:2026-12-31', 'a:7:{s:5:\"stats\";a:25:{s:8:\"netSales\";s:10:\"411,127.50\";s:11:\"netSalesRaw\";d:411127.5;s:10:\"todaySales\";s:4:\"0.00\";s:15:\"todaySalesCount\";i:0;s:16:\"periodSalesCount\";i:54;s:12:\"netPurchases\";s:8:\"4,935.00\";s:15:\"netPurchasesRaw\";d:4935;s:19:\"pendingReceiptCount\";i:1;s:15:\"cashBankBalance\";s:9:\"-6,390.00\";s:18:\"cashBankBalanceRaw\";d:-6390;s:14:\"periodReceipts\";s:10:\"372,796.70\";s:14:\"periodPayments\";s:10:\"181,579.75\";s:11:\"grossProfit\";s:9:\"-1,890.00\";s:14:\"grossProfitRaw\";d:-1890;s:11:\"grossMargin\";d:0;s:13:\"glRevenue4100\";d:-6390;s:10:\"glCogs5100\";d:-4500;s:14:\"stockValuation\";s:12:\"1,382,070.00\";s:13:\"totalSalesDue\";s:10:\"107,768.88\";s:17:\"totalPurchasesDue\";s:4:\"0.00\";s:12:\"totalRevenue\";s:10:\"411,127.50\";s:13:\"totalExpenses\";s:9:\"-4,500.00\";s:9:\"netProfit\";s:9:\"-1,890.00\";s:19:\"activeAccountsCount\";i:38;s:18:\"totalJournalsCount\";i:3;}s:16:\"operationalStats\";N;s:14:\"recentAccounts\";O:39:\"Illuminate\\Database\\Eloquent\\Collection\":2:{s:8:\"\0*\0items\";a:6:{i:0;O:18:\"App\\Models\\Account\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:8:\"accounts\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:6:{s:2:\"id\";i:4;s:4:\"code\";s:4:\"1111\";s:4:\"name\";s:36:\"الصندوق الرئيسي (cash)\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:11:\"\0*\0original\";a:6:{s:2:\"id\";i:4;s:4:\"code\";s:4:\"1111\";s:4:\"name\";s:36:\"الصندوق الرئيسي (cash)\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:5:{s:9:\"is_parent\";s:7:\"boolean\";s:9:\"is_header\";s:7:\"boolean\";s:9:\"is_system\";s:7:\"boolean\";s:9:\"is_active\";s:7:\"boolean\";s:5:\"level\";s:7:\"integer\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:13:{i:0;s:4:\"code\";i:1;s:4:\"name\";i:2;s:7:\"name_ar\";i:3;s:7:\"name_en\";i:4;s:4:\"type\";i:5;s:6:\"nature\";i:6;s:9:\"parent_id\";i:7;s:5:\"level\";i:8;s:9:\"is_parent\";i:9;s:9:\"is_header\";i:10;s:9:\"is_system\";i:11;s:11:\"description\";i:12;s:9:\"is_active\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}i:1;O:18:\"App\\Models\\Account\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:8:\"accounts\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:6:{s:2:\"id\";i:5;s:4:\"code\";s:4:\"1121\";s:4:\"name\";s:32:\"البنك الرئيسي (bank)\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:11:\"\0*\0original\";a:6:{s:2:\"id\";i:5;s:4:\"code\";s:4:\"1121\";s:4:\"name\";s:32:\"البنك الرئيسي (bank)\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:5:{s:9:\"is_parent\";s:7:\"boolean\";s:9:\"is_header\";s:7:\"boolean\";s:9:\"is_system\";s:7:\"boolean\";s:9:\"is_active\";s:7:\"boolean\";s:5:\"level\";s:7:\"integer\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:13:{i:0;s:4:\"code\";i:1;s:4:\"name\";i:2;s:7:\"name_ar\";i:3;s:7:\"name_en\";i:4;s:4:\"type\";i:5;s:6:\"nature\";i:6;s:9:\"parent_id\";i:7;s:5:\"level\";i:8;s:9:\"is_parent\";i:9;s:9:\"is_header\";i:10;s:9:\"is_system\";i:11;s:11:\"description\";i:12;s:9:\"is_active\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}i:2;O:18:\"App\\Models\\Account\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:8:\"accounts\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:6:{s:2:\"id\";i:7;s:4:\"code\";s:4:\"1130\";s:4:\"name\";s:28:\"الذمم المدينة AR\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:11:\"\0*\0original\";a:6:{s:2:\"id\";i:7;s:4:\"code\";s:4:\"1130\";s:4:\"name\";s:28:\"الذمم المدينة AR\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:5:{s:9:\"is_parent\";s:7:\"boolean\";s:9:\"is_header\";s:7:\"boolean\";s:9:\"is_system\";s:7:\"boolean\";s:9:\"is_active\";s:7:\"boolean\";s:5:\"level\";s:7:\"integer\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:13:{i:0;s:4:\"code\";i:1;s:4:\"name\";i:2;s:7:\"name_ar\";i:3;s:7:\"name_en\";i:4;s:4:\"type\";i:5;s:6:\"nature\";i:6;s:9:\"parent_id\";i:7;s:5:\"level\";i:8;s:9:\"is_parent\";i:9;s:9:\"is_header\";i:10;s:9:\"is_system\";i:11;s:11:\"description\";i:12;s:9:\"is_active\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}i:3;O:18:\"App\\Models\\Account\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:8:\"accounts\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:6:{s:2:\"id\";i:6;s:4:\"code\";s:4:\"1131\";s:4:\"name\";s:29:\"شبكة الدفع (network)\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:11:\"\0*\0original\";a:6:{s:2:\"id\";i:6;s:4:\"code\";s:4:\"1131\";s:4:\"name\";s:29:\"شبكة الدفع (network)\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:5:{s:9:\"is_parent\";s:7:\"boolean\";s:9:\"is_header\";s:7:\"boolean\";s:9:\"is_system\";s:7:\"boolean\";s:9:\"is_active\";s:7:\"boolean\";s:5:\"level\";s:7:\"integer\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:13:{i:0;s:4:\"code\";i:1;s:4:\"name\";i:2;s:7:\"name_ar\";i:3;s:7:\"name_en\";i:4;s:4:\"type\";i:5;s:6:\"nature\";i:6;s:9:\"parent_id\";i:7;s:5:\"level\";i:8;s:9:\"is_parent\";i:9;s:9:\"is_header\";i:10;s:9:\"is_system\";i:11;s:11:\"description\";i:12;s:9:\"is_active\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}i:4;O:18:\"App\\Models\\Account\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:8:\"accounts\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:6:{s:2:\"id\";i:8;s:4:\"code\";s:4:\"1140\";s:4:\"name\";s:14:\"المخزون\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:11:\"\0*\0original\";a:6:{s:2:\"id\";i:8;s:4:\"code\";s:4:\"1140\";s:4:\"name\";s:14:\"المخزون\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:5:{s:9:\"is_parent\";s:7:\"boolean\";s:9:\"is_header\";s:7:\"boolean\";s:9:\"is_system\";s:7:\"boolean\";s:9:\"is_active\";s:7:\"boolean\";s:5:\"level\";s:7:\"integer\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:13:{i:0;s:4:\"code\";i:1;s:4:\"name\";i:2;s:7:\"name_ar\";i:3;s:7:\"name_en\";i:4;s:4:\"type\";i:5;s:6:\"nature\";i:6;s:9:\"parent_id\";i:7;s:5:\"level\";i:8;s:9:\"is_parent\";i:9;s:9:\"is_header\";i:10;s:9:\"is_system\";i:11;s:11:\"description\";i:12;s:9:\"is_active\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}i:5;O:18:\"App\\Models\\Account\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:8:\"accounts\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:6:{s:2:\"id\";i:9;s:4:\"code\";s:4:\"1150\";s:4:\"name\";s:23:\"ضريبة مدخلات\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:11:\"\0*\0original\";a:6:{s:2:\"id\";i:9;s:4:\"code\";s:4:\"1150\";s:4:\"name\";s:23:\"ضريبة مدخلات\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:5:{s:9:\"is_parent\";s:7:\"boolean\";s:9:\"is_header\";s:7:\"boolean\";s:9:\"is_system\";s:7:\"boolean\";s:9:\"is_active\";s:7:\"boolean\";s:5:\"level\";s:7:\"integer\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:13:{i:0;s:4:\"code\";i:1;s:4:\"name\";i:2;s:7:\"name_ar\";i:3;s:7:\"name_en\";i:4;s:4:\"type\";i:5;s:6:\"nature\";i:6;s:9:\"parent_id\";i:7;s:5:\"level\";i:8;s:9:\"is_parent\";i:9;s:9:\"is_header\";i:10;s:9:\"is_system\";i:11;s:11:\"description\";i:12;s:9:\"is_active\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}}s:28:\"\0*\0escapeWhenCastingToString\";b:0;}s:6:\"charts\";a:4:{s:11:\"dailySeries\";a:30:{i:0;a:4:{s:4:\"date\";s:10:\"2026-12-02\";s:5:\"label\";s:5:\"12/02\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:1;a:4:{s:4:\"date\";s:10:\"2026-12-03\";s:5:\"label\";s:5:\"12/03\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:2;a:4:{s:4:\"date\";s:10:\"2026-12-04\";s:5:\"label\";s:5:\"12/04\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:3;a:4:{s:4:\"date\";s:10:\"2026-12-05\";s:5:\"label\";s:5:\"12/05\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:4;a:4:{s:4:\"date\";s:10:\"2026-12-06\";s:5:\"label\";s:5:\"12/06\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:5;a:4:{s:4:\"date\";s:10:\"2026-12-07\";s:5:\"label\";s:5:\"12/07\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:6;a:4:{s:4:\"date\";s:10:\"2026-12-08\";s:5:\"label\";s:5:\"12/08\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:7;a:4:{s:4:\"date\";s:10:\"2026-12-09\";s:5:\"label\";s:5:\"12/09\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:8;a:4:{s:4:\"date\";s:10:\"2026-12-10\";s:5:\"label\";s:5:\"12/10\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:9;a:4:{s:4:\"date\";s:10:\"2026-12-11\";s:5:\"label\";s:5:\"12/11\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:10;a:4:{s:4:\"date\";s:10:\"2026-12-12\";s:5:\"label\";s:5:\"12/12\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:11;a:4:{s:4:\"date\";s:10:\"2026-12-13\";s:5:\"label\";s:5:\"12/13\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:12;a:4:{s:4:\"date\";s:10:\"2026-12-14\";s:5:\"label\";s:5:\"12/14\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:13;a:4:{s:4:\"date\";s:10:\"2026-12-15\";s:5:\"label\";s:5:\"12/15\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:14;a:4:{s:4:\"date\";s:10:\"2026-12-16\";s:5:\"label\";s:5:\"12/16\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:15;a:4:{s:4:\"date\";s:10:\"2026-12-17\";s:5:\"label\";s:5:\"12/17\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:16;a:4:{s:4:\"date\";s:10:\"2026-12-18\";s:5:\"label\";s:5:\"12/18\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:17;a:4:{s:4:\"date\";s:10:\"2026-12-19\";s:5:\"label\";s:5:\"12/19\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:18;a:4:{s:4:\"date\";s:10:\"2026-12-20\";s:5:\"label\";s:5:\"12/20\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:19;a:4:{s:4:\"date\";s:10:\"2026-12-21\";s:5:\"label\";s:5:\"12/21\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:20;a:4:{s:4:\"date\";s:10:\"2026-12-22\";s:5:\"label\";s:5:\"12/22\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:21;a:4:{s:4:\"date\";s:10:\"2026-12-23\";s:5:\"label\";s:5:\"12/23\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:22;a:4:{s:4:\"date\";s:10:\"2026-12-24\";s:5:\"label\";s:5:\"12/24\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:23;a:4:{s:4:\"date\";s:10:\"2026-12-25\";s:5:\"label\";s:5:\"12/25\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:24;a:4:{s:4:\"date\";s:10:\"2026-12-26\";s:5:\"label\";s:5:\"12/26\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:25;a:4:{s:4:\"date\";s:10:\"2026-12-27\";s:5:\"label\";s:5:\"12/27\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:26;a:4:{s:4:\"date\";s:10:\"2026-12-28\";s:5:\"label\";s:5:\"12/28\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:27;a:4:{s:4:\"date\";s:10:\"2026-12-29\";s:5:\"label\";s:5:\"12/29\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:28;a:4:{s:4:\"date\";s:10:\"2026-12-30\";s:5:\"label\";s:5:\"12/30\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:29;a:4:{s:4:\"date\";s:10:\"2026-12-31\";s:5:\"label\";s:5:\"12/31\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}}s:13:\"monthlySeries\";a:12:{i:0;a:4:{s:4:\"date\";s:7:\"2026-01\";s:5:\"label\";s:7:\"2026-01\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:1;a:4:{s:4:\"date\";s:7:\"2026-02\";s:5:\"label\";s:7:\"2026-02\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:2;a:4:{s:4:\"date\";s:7:\"2026-03\";s:5:\"label\";s:7:\"2026-03\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:3;a:4:{s:4:\"date\";s:7:\"2026-04\";s:5:\"label\";s:7:\"2026-04\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:4;a:4:{s:4:\"date\";s:7:\"2026-05\";s:5:\"label\";s:7:\"2026-05\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:5;a:4:{s:4:\"date\";s:7:\"2026-06\";s:5:\"label\";s:7:\"2026-06\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:6;a:4:{s:4:\"date\";s:7:\"2026-07\";s:5:\"label\";s:7:\"2026-07\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:7;a:4:{s:4:\"date\";s:7:\"2026-08\";s:5:\"label\";s:7:\"2026-08\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:8;a:4:{s:4:\"date\";s:7:\"2026-09\";s:5:\"label\";s:7:\"2026-09\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:9;a:4:{s:4:\"date\";s:7:\"2026-10\";s:5:\"label\";s:7:\"2026-10\";s:5:\"sales\";d:18531;s:9:\"purchases\";d:4870;}i:10;a:4:{s:4:\"date\";s:7:\"2026-11\";s:5:\"label\";s:7:\"2026-11\";s:5:\"sales\";d:398986.5;s:9:\"purchases\";d:65;}i:11;a:4:{s:4:\"date\";s:7:\"2026-12\";s:5:\"label\";s:7:\"2026-12\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}}s:16:\"distributionType\";s:8:\"branches\";s:12:\"distribution\";a:1:{i:0;a:4:{s:5:\"label\";s:25:\"الفرع الرئيسي\";s:5:\"value\";d:411127.5;s:7:\"percent\";d:100;s:8:\"barWidth\";d:100;}}}s:4:\"dues\";a:4:{s:5:\"sales\";a:8:{i:0;a:7:{s:2:\"id\";i:94;s:12:\"order_number\";s:12:\"INV-TEST-001\";s:10:\"contact_id\";i:52;s:12:\"contact_name\";s:34:\"شركة تجارب للتقنية\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-18\";s:10:\"due_amount\";d:15228.88;}i:1;a:7:{s:2:\"id\";i:99;s:12:\"order_number\";s:12:\"INV-TEST-006\";s:10:\"contact_id\";i:57;s:12:\"contact_name\";s:15:\"فهد سالم\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-18\";s:10:\"due_amount\";d:7348.5;}i:2;a:7:{s:2:\"id\";i:100;s:12:\"order_number\";s:12:\"INV-TEST-007\";s:10:\"contact_id\";i:58;s:12:\"contact_name\";s:38:\"شركة التقنية الحديثة\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-18\";s:10:\"due_amount\";d:7348.5;}i:3;a:7:{s:2:\"id\";i:101;s:12:\"order_number\";s:12:\"INV-TEST-008\";s:10:\"contact_id\";i:59;s:12:\"contact_name\";s:23:\"نورة عبدالله\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-18\";s:10:\"due_amount\";d:7348.5;}i:4;a:7:{s:2:\"id\";i:20;s:12:\"order_number\";s:9:\"INV-00008\";s:10:\"contact_id\";i:2;s:12:\"contact_name\";s:30:\"محمد نبيل ابوراس\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-12\";s:10:\"due_amount\";d:7348.5;}i:5;a:7:{s:2:\"id\";i:103;s:12:\"order_number\";s:12:\"INV-TEST-010\";s:10:\"contact_id\";i:56;s:12:\"contact_name\";s:17:\"عميل نقدي\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-18\";s:10:\"due_amount\";d:7348.5;}i:6;a:7:{s:2:\"id\";i:96;s:12:\"order_number\";s:12:\"INV-TEST-003\";s:10:\"contact_id\";i:54;s:12:\"contact_name\";s:23:\"مؤسسة النخبة\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-18\";s:10:\"due_amount\";d:7348.5;}i:7;a:7:{s:2:\"id\";i:97;s:12:\"order_number\";s:12:\"INV-TEST-004\";s:10:\"contact_id\";i:55;s:12:\"contact_name\";s:21:\"شركة المدار\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-18\";s:10:\"due_amount\";d:7348.5;}}s:10:\"salesCount\";i:14;s:9:\"purchases\";a:0:{}s:14:\"purchasesCount\";i:0;}s:6:\"alerts\";a:4:{s:11:\"stockAlerts\";a:7:{i:0;a:6:{s:10:\"product_id\";i:2;s:12:\"product_name\";s:28:\"سماعة راس ملكية\";s:3:\"sku\";s:10:\"PRD-9FC92A\";s:14:\"warehouse_name\";s:27:\"المخزن الرئيسي\";s:8:\"quantity\";d:0;s:13:\"reorder_level\";d:9;}i:1;a:6:{s:10:\"product_id\";i:2;s:12:\"product_name\";s:28:\"سماعة راس ملكية\";s:3:\"sku\";s:10:\"PRD-9FC92A\";s:14:\"warehouse_name\";s:27:\"المخزن الرئيسي\";s:8:\"quantity\";d:1;s:13:\"reorder_level\";d:9;}i:2;a:6:{s:10:\"product_id\";i:2;s:12:\"product_name\";s:28:\"سماعة راس ملكية\";s:3:\"sku\";s:10:\"PRD-9FC92A\";s:14:\"warehouse_name\";s:27:\"المخزن الرئيسي\";s:8:\"quantity\";d:1;s:13:\"reorder_level\";d:9;}i:3;a:6:{s:10:\"product_id\";i:2;s:12:\"product_name\";s:28:\"سماعة راس ملكية\";s:3:\"sku\";s:10:\"PRD-9FC92A\";s:14:\"warehouse_name\";s:27:\"المخزن الرئيسي\";s:8:\"quantity\";d:1;s:13:\"reorder_level\";d:9;}i:4;a:6:{s:10:\"product_id\";i:10;s:12:\"product_name\";s:34:\"كاميرا ويب بدقة 1080p\";s:3:\"sku\";s:10:\"PRD-KOXUS6\";s:14:\"warehouse_name\";s:27:\"المخزن الرئيسي\";s:8:\"quantity\";d:0;s:13:\"reorder_level\";d:5;}i:5;a:6:{s:10:\"product_id\";i:8;s:12:\"product_name\";s:60:\"لوحة مفاتيح لاسلكية عربي إنجليزي\";s:3:\"sku\";s:10:\"PRD-VFITY1\";s:14:\"warehouse_name\";s:27:\"المخزن الرئيسي\";s:8:\"quantity\";d:0;s:13:\"reorder_level\";d:5;}i:6;a:6:{s:10:\"product_id\";i:14;s:12:\"product_name\";s:43:\"طابعة ليزر أحادية اللون\";s:3:\"sku\";s:10:\"PRD-WP2OMJ\";s:14:\"warehouse_name\";s:27:\"المخزن الرئيسي\";s:8:\"quantity\";d:2;s:13:\"reorder_level\";d:5;}}s:16:\"stockAlertsCount\";i:7;s:6:\"visits\";a:0:{}s:11:\"visitsCount\";i:0;}s:7:\"pending\";a:6:{s:9:\"shipments\";a:1:{i:0;a:9:{s:2:\"id\";i:1;s:13:\"sale_order_id\";i:20;s:12:\"order_number\";s:9:\"INV-00008\";s:13:\"customer_name\";s:30:\"محمد نبيل ابوراس\";s:5:\"phone\";s:10:\"7774774489\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:12:\"company_name\";s:12:\"جودادي\";s:6:\"status\";s:7:\"pending\";s:10:\"created_at\";s:10:\"2026-11-13\";}}s:14:\"shipmentsCount\";i:1;s:13:\"purchaseQueue\";a:3:{i:0;a:9:{s:4:\"kind\";s:16:\"purchase_request\";s:10:\"kind_label\";s:19:\"طلبية شراء\";s:2:\"id\";i:2;s:3:\"ref\";s:8:\"PR-00003\";s:13:\"supplier_name\";s:17:\"شركة مدار\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-29\";s:6:\"status\";s:7:\"ordered\";s:4:\"href\";s:27:\"/purchases/order-requests/2\";}i:1;a:9:{s:4:\"kind\";s:16:\"purchase_request\";s:10:\"kind_label\";s:19:\"طلبية شراء\";s:2:\"id\";i:1;s:3:\"ref\";s:8:\"PR-00001\";s:13:\"supplier_name\";s:17:\"شركة مدار\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-10-30\";s:6:\"status\";s:7:\"ordered\";s:4:\"href\";s:27:\"/purchases/order-requests/1\";}i:2;a:9:{s:4:\"kind\";s:14:\"purchase_order\";s:10:\"kind_label\";s:47:\"أمر شراء بانتظار الاستلام\";s:2:\"id\";i:1;s:3:\"ref\";s:8:\"PO-00001\";s:13:\"supplier_name\";s:17:\"شركة مدار\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-10-25\";s:6:\"status\";s:9:\"confirmed\";s:4:\"href\";s:12:\"/purchases/1\";}}s:18:\"purchaseQueueCount\";i:3;s:10:\"salesQueue\";a:1:{i:0;a:9:{s:4:\"kind\";s:9:\"quotation\";s:10:\"kind_label\";s:22:\"عرض سعر مرسل\";s:2:\"id\";i:2;s:3:\"ref\";s:9:\"QUO-00002\";s:13:\"customer_name\";s:30:\"محمد نبيل ابوراس\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:12:\"total_amount\";d:6390;s:4:\"date\";s:10:\"2026-11-06\";s:4:\"href\";s:19:\"/sales/quotations/2\";}}s:15:\"salesQueueCount\";i:1;}}', 1796166951);
INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
('shrk-almstkbl-lltgar-cache-dash:v1:97c2eeb7ed0064bea86a221f95c6213a:b_all:all:2026-12-01:2026-12-01', 'a:7:{s:5:\"stats\";a:25:{s:8:\"netSales\";s:9:\"-6,390.00\";s:11:\"netSalesRaw\";d:-6390;s:10:\"todaySales\";s:4:\"0.00\";s:15:\"todaySalesCount\";i:0;s:16:\"periodSalesCount\";i:0;s:12:\"netPurchases\";s:4:\"0.00\";s:15:\"netPurchasesRaw\";d:0;s:19:\"pendingReceiptCount\";i:1;s:15:\"cashBankBalance\";s:9:\"-6,390.00\";s:18:\"cashBankBalanceRaw\";d:-6390;s:14:\"periodReceipts\";s:4:\"0.00\";s:14:\"periodPayments\";s:4:\"0.00\";s:11:\"grossProfit\";s:9:\"-1,890.00\";s:14:\"grossProfitRaw\";d:-1890;s:11:\"grossMargin\";d:0;s:13:\"glRevenue4100\";d:-6390;s:10:\"glCogs5100\";d:-4500;s:14:\"stockValuation\";s:12:\"1,382,070.00\";s:13:\"totalSalesDue\";s:10:\"107,768.88\";s:17:\"totalPurchasesDue\";s:4:\"0.00\";s:12:\"totalRevenue\";s:9:\"-6,390.00\";s:13:\"totalExpenses\";s:9:\"-4,500.00\";s:9:\"netProfit\";s:9:\"-1,890.00\";s:19:\"activeAccountsCount\";i:38;s:18:\"totalJournalsCount\";i:3;}s:16:\"operationalStats\";N;s:14:\"recentAccounts\";O:39:\"Illuminate\\Database\\Eloquent\\Collection\":2:{s:8:\"\0*\0items\";a:6:{i:0;O:18:\"App\\Models\\Account\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:8:\"accounts\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:6:{s:2:\"id\";i:4;s:4:\"code\";s:4:\"1111\";s:4:\"name\";s:36:\"الصندوق الرئيسي (cash)\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:11:\"\0*\0original\";a:6:{s:2:\"id\";i:4;s:4:\"code\";s:4:\"1111\";s:4:\"name\";s:36:\"الصندوق الرئيسي (cash)\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:5:{s:9:\"is_parent\";s:7:\"boolean\";s:9:\"is_header\";s:7:\"boolean\";s:9:\"is_system\";s:7:\"boolean\";s:9:\"is_active\";s:7:\"boolean\";s:5:\"level\";s:7:\"integer\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:13:{i:0;s:4:\"code\";i:1;s:4:\"name\";i:2;s:7:\"name_ar\";i:3;s:7:\"name_en\";i:4;s:4:\"type\";i:5;s:6:\"nature\";i:6;s:9:\"parent_id\";i:7;s:5:\"level\";i:8;s:9:\"is_parent\";i:9;s:9:\"is_header\";i:10;s:9:\"is_system\";i:11;s:11:\"description\";i:12;s:9:\"is_active\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}i:1;O:18:\"App\\Models\\Account\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:8:\"accounts\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:6:{s:2:\"id\";i:5;s:4:\"code\";s:4:\"1121\";s:4:\"name\";s:32:\"البنك الرئيسي (bank)\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:11:\"\0*\0original\";a:6:{s:2:\"id\";i:5;s:4:\"code\";s:4:\"1121\";s:4:\"name\";s:32:\"البنك الرئيسي (bank)\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:5:{s:9:\"is_parent\";s:7:\"boolean\";s:9:\"is_header\";s:7:\"boolean\";s:9:\"is_system\";s:7:\"boolean\";s:9:\"is_active\";s:7:\"boolean\";s:5:\"level\";s:7:\"integer\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:13:{i:0;s:4:\"code\";i:1;s:4:\"name\";i:2;s:7:\"name_ar\";i:3;s:7:\"name_en\";i:4;s:4:\"type\";i:5;s:6:\"nature\";i:6;s:9:\"parent_id\";i:7;s:5:\"level\";i:8;s:9:\"is_parent\";i:9;s:9:\"is_header\";i:10;s:9:\"is_system\";i:11;s:11:\"description\";i:12;s:9:\"is_active\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}i:2;O:18:\"App\\Models\\Account\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:8:\"accounts\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:6:{s:2:\"id\";i:7;s:4:\"code\";s:4:\"1130\";s:4:\"name\";s:28:\"الذمم المدينة AR\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:11:\"\0*\0original\";a:6:{s:2:\"id\";i:7;s:4:\"code\";s:4:\"1130\";s:4:\"name\";s:28:\"الذمم المدينة AR\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:5:{s:9:\"is_parent\";s:7:\"boolean\";s:9:\"is_header\";s:7:\"boolean\";s:9:\"is_system\";s:7:\"boolean\";s:9:\"is_active\";s:7:\"boolean\";s:5:\"level\";s:7:\"integer\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:13:{i:0;s:4:\"code\";i:1;s:4:\"name\";i:2;s:7:\"name_ar\";i:3;s:7:\"name_en\";i:4;s:4:\"type\";i:5;s:6:\"nature\";i:6;s:9:\"parent_id\";i:7;s:5:\"level\";i:8;s:9:\"is_parent\";i:9;s:9:\"is_header\";i:10;s:9:\"is_system\";i:11;s:11:\"description\";i:12;s:9:\"is_active\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}i:3;O:18:\"App\\Models\\Account\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:8:\"accounts\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:6:{s:2:\"id\";i:6;s:4:\"code\";s:4:\"1131\";s:4:\"name\";s:29:\"شبكة الدفع (network)\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:11:\"\0*\0original\";a:6:{s:2:\"id\";i:6;s:4:\"code\";s:4:\"1131\";s:4:\"name\";s:29:\"شبكة الدفع (network)\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:5:{s:9:\"is_parent\";s:7:\"boolean\";s:9:\"is_header\";s:7:\"boolean\";s:9:\"is_system\";s:7:\"boolean\";s:9:\"is_active\";s:7:\"boolean\";s:5:\"level\";s:7:\"integer\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:13:{i:0;s:4:\"code\";i:1;s:4:\"name\";i:2;s:7:\"name_ar\";i:3;s:7:\"name_en\";i:4;s:4:\"type\";i:5;s:6:\"nature\";i:6;s:9:\"parent_id\";i:7;s:5:\"level\";i:8;s:9:\"is_parent\";i:9;s:9:\"is_header\";i:10;s:9:\"is_system\";i:11;s:11:\"description\";i:12;s:9:\"is_active\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}i:4;O:18:\"App\\Models\\Account\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:8:\"accounts\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:6:{s:2:\"id\";i:8;s:4:\"code\";s:4:\"1140\";s:4:\"name\";s:14:\"المخزون\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:11:\"\0*\0original\";a:6:{s:2:\"id\";i:8;s:4:\"code\";s:4:\"1140\";s:4:\"name\";s:14:\"المخزون\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:5:{s:9:\"is_parent\";s:7:\"boolean\";s:9:\"is_header\";s:7:\"boolean\";s:9:\"is_system\";s:7:\"boolean\";s:9:\"is_active\";s:7:\"boolean\";s:5:\"level\";s:7:\"integer\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:13:{i:0;s:4:\"code\";i:1;s:4:\"name\";i:2;s:7:\"name_ar\";i:3;s:7:\"name_en\";i:4;s:4:\"type\";i:5;s:6:\"nature\";i:6;s:9:\"parent_id\";i:7;s:5:\"level\";i:8;s:9:\"is_parent\";i:9;s:9:\"is_header\";i:10;s:9:\"is_system\";i:11;s:11:\"description\";i:12;s:9:\"is_active\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}i:5;O:18:\"App\\Models\\Account\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:8:\"accounts\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:6:{s:2:\"id\";i:9;s:4:\"code\";s:4:\"1150\";s:4:\"name\";s:23:\"ضريبة مدخلات\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:11:\"\0*\0original\";a:6:{s:2:\"id\";i:9;s:4:\"code\";s:4:\"1150\";s:4:\"name\";s:23:\"ضريبة مدخلات\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:5:{s:9:\"is_parent\";s:7:\"boolean\";s:9:\"is_header\";s:7:\"boolean\";s:9:\"is_system\";s:7:\"boolean\";s:9:\"is_active\";s:7:\"boolean\";s:5:\"level\";s:7:\"integer\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:13:{i:0;s:4:\"code\";i:1;s:4:\"name\";i:2;s:7:\"name_ar\";i:3;s:7:\"name_en\";i:4;s:4:\"type\";i:5;s:6:\"nature\";i:6;s:9:\"parent_id\";i:7;s:5:\"level\";i:8;s:9:\"is_parent\";i:9;s:9:\"is_header\";i:10;s:9:\"is_system\";i:11;s:11:\"description\";i:12;s:9:\"is_active\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}}s:28:\"\0*\0escapeWhenCastingToString\";b:0;}s:6:\"charts\";a:4:{s:11:\"dailySeries\";a:30:{i:0;a:4:{s:4:\"date\";s:10:\"2026-11-02\";s:5:\"label\";s:5:\"11/02\";s:5:\"sales\";d:57510;s:9:\"purchases\";d:0;}i:1;a:4:{s:4:\"date\";s:10:\"2026-11-03\";s:5:\"label\";s:5:\"11/03\";s:5:\"sales\";d:6390;s:9:\"purchases\";d:0;}i:2;a:4:{s:4:\"date\";s:10:\"2026-11-04\";s:5:\"label\";s:5:\"11/04\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:3;a:4:{s:4:\"date\";s:10:\"2026-11-05\";s:5:\"label\";s:5:\"11/05\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:4;a:4:{s:4:\"date\";s:10:\"2026-11-06\";s:5:\"label\";s:5:\"11/06\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:5;a:4:{s:4:\"date\";s:10:\"2026-11-07\";s:5:\"label\";s:5:\"11/07\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:6;a:4:{s:4:\"date\";s:10:\"2026-11-08\";s:5:\"label\";s:5:\"11/08\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:7;a:4:{s:4:\"date\";s:10:\"2026-11-09\";s:5:\"label\";s:5:\"11/09\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:8;a:4:{s:4:\"date\";s:10:\"2026-11-10\";s:5:\"label\";s:5:\"11/10\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:9;a:4:{s:4:\"date\";s:10:\"2026-11-11\";s:5:\"label\";s:5:\"11/11\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:10;a:4:{s:4:\"date\";s:10:\"2026-11-12\";s:5:\"label\";s:5:\"11/12\";s:5:\"sales\";d:6390;s:9:\"purchases\";d:0;}i:11;a:4:{s:4:\"date\";s:10:\"2026-11-13\";s:5:\"label\";s:5:\"11/13\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:12;a:4:{s:4:\"date\";s:10:\"2026-11-14\";s:5:\"label\";s:5:\"11/14\";s:5:\"sales\";d:70290;s:9:\"purchases\";d:0;}i:13;a:4:{s:4:\"date\";s:10:\"2026-11-15\";s:5:\"label\";s:5:\"11/15\";s:5:\"sales\";d:14080;s:9:\"purchases\";d:0;}i:14;a:4:{s:4:\"date\";s:10:\"2026-11-16\";s:5:\"label\";s:5:\"11/16\";s:5:\"sales\";d:44730;s:9:\"purchases\";d:0;}i:15;a:4:{s:4:\"date\";s:10:\"2026-11-17\";s:5:\"label\";s:5:\"11/17\";s:5:\"sales\";d:89460;s:9:\"purchases\";d:0;}i:16;a:4:{s:4:\"date\";s:10:\"2026-11-18\";s:5:\"label\";s:5:\"11/18\";s:5:\"sales\";d:70652.5;s:9:\"purchases\";d:0;}i:17;a:4:{s:4:\"date\";s:10:\"2026-11-19\";s:5:\"label\";s:5:\"11/19\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:18;a:4:{s:4:\"date\";s:10:\"2026-11-20\";s:5:\"label\";s:5:\"11/20\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:19;a:4:{s:4:\"date\";s:10:\"2026-11-21\";s:5:\"label\";s:5:\"11/21\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:20;a:4:{s:4:\"date\";s:10:\"2026-11-22\";s:5:\"label\";s:5:\"11/22\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:21;a:4:{s:4:\"date\";s:10:\"2026-11-23\";s:5:\"label\";s:5:\"11/23\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:22;a:4:{s:4:\"date\";s:10:\"2026-11-24\";s:5:\"label\";s:5:\"11/24\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:23;a:4:{s:4:\"date\";s:10:\"2026-11-25\";s:5:\"label\";s:5:\"11/25\";s:5:\"sales\";d:6390;s:9:\"purchases\";d:0;}i:24;a:4:{s:4:\"date\";s:10:\"2026-11-26\";s:5:\"label\";s:5:\"11/26\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:25;a:4:{s:4:\"date\";s:10:\"2026-11-27\";s:5:\"label\";s:5:\"11/27\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:26;a:4:{s:4:\"date\";s:10:\"2026-11-28\";s:5:\"label\";s:5:\"11/28\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:27;a:4:{s:4:\"date\";s:10:\"2026-11-29\";s:5:\"label\";s:5:\"11/29\";s:5:\"sales\";d:7294;s:9:\"purchases\";d:65;}i:28;a:4:{s:4:\"date\";s:10:\"2026-11-30\";s:5:\"label\";s:5:\"11/30\";s:5:\"sales\";d:6630;s:9:\"purchases\";d:0;}i:29;a:4:{s:4:\"date\";s:10:\"2026-12-01\";s:5:\"label\";s:5:\"12/01\";s:5:\"sales\";d:-6390;s:9:\"purchases\";d:0;}}s:13:\"monthlySeries\";a:12:{i:0;a:4:{s:4:\"date\";s:7:\"2026-01\";s:5:\"label\";s:7:\"2026-01\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:1;a:4:{s:4:\"date\";s:7:\"2026-02\";s:5:\"label\";s:7:\"2026-02\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:2;a:4:{s:4:\"date\";s:7:\"2026-03\";s:5:\"label\";s:7:\"2026-03\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:3;a:4:{s:4:\"date\";s:7:\"2026-04\";s:5:\"label\";s:7:\"2026-04\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:4;a:4:{s:4:\"date\";s:7:\"2026-05\";s:5:\"label\";s:7:\"2026-05\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:5;a:4:{s:4:\"date\";s:7:\"2026-06\";s:5:\"label\";s:7:\"2026-06\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:6;a:4:{s:4:\"date\";s:7:\"2026-07\";s:5:\"label\";s:7:\"2026-07\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:7;a:4:{s:4:\"date\";s:7:\"2026-08\";s:5:\"label\";s:7:\"2026-08\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:8;a:4:{s:4:\"date\";s:7:\"2026-09\";s:5:\"label\";s:7:\"2026-09\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:9;a:4:{s:4:\"date\";s:7:\"2026-10\";s:5:\"label\";s:7:\"2026-10\";s:5:\"sales\";d:18531;s:9:\"purchases\";d:4870;}i:10;a:4:{s:4:\"date\";s:7:\"2026-11\";s:5:\"label\";s:7:\"2026-11\";s:5:\"sales\";d:398986.5;s:9:\"purchases\";d:65;}i:11;a:4:{s:4:\"date\";s:7:\"2026-12\";s:5:\"label\";s:7:\"2026-12\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}}s:16:\"distributionType\";s:8:\"branches\";s:12:\"distribution\";a:0:{}}s:4:\"dues\";a:4:{s:5:\"sales\";a:8:{i:0;a:7:{s:2:\"id\";i:94;s:12:\"order_number\";s:12:\"INV-TEST-001\";s:10:\"contact_id\";i:52;s:12:\"contact_name\";s:34:\"شركة تجارب للتقنية\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-18\";s:10:\"due_amount\";d:15228.88;}i:1;a:7:{s:2:\"id\";i:99;s:12:\"order_number\";s:12:\"INV-TEST-006\";s:10:\"contact_id\";i:57;s:12:\"contact_name\";s:15:\"فهد سالم\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-18\";s:10:\"due_amount\";d:7348.5;}i:2;a:7:{s:2:\"id\";i:100;s:12:\"order_number\";s:12:\"INV-TEST-007\";s:10:\"contact_id\";i:58;s:12:\"contact_name\";s:38:\"شركة التقنية الحديثة\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-18\";s:10:\"due_amount\";d:7348.5;}i:3;a:7:{s:2:\"id\";i:101;s:12:\"order_number\";s:12:\"INV-TEST-008\";s:10:\"contact_id\";i:59;s:12:\"contact_name\";s:23:\"نورة عبدالله\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-18\";s:10:\"due_amount\";d:7348.5;}i:4;a:7:{s:2:\"id\";i:20;s:12:\"order_number\";s:9:\"INV-00008\";s:10:\"contact_id\";i:2;s:12:\"contact_name\";s:30:\"محمد نبيل ابوراس\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-12\";s:10:\"due_amount\";d:7348.5;}i:5;a:7:{s:2:\"id\";i:103;s:12:\"order_number\";s:12:\"INV-TEST-010\";s:10:\"contact_id\";i:56;s:12:\"contact_name\";s:17:\"عميل نقدي\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-18\";s:10:\"due_amount\";d:7348.5;}i:6;a:7:{s:2:\"id\";i:96;s:12:\"order_number\";s:12:\"INV-TEST-003\";s:10:\"contact_id\";i:54;s:12:\"contact_name\";s:23:\"مؤسسة النخبة\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-18\";s:10:\"due_amount\";d:7348.5;}i:7;a:7:{s:2:\"id\";i:97;s:12:\"order_number\";s:12:\"INV-TEST-004\";s:10:\"contact_id\";i:55;s:12:\"contact_name\";s:21:\"شركة المدار\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-18\";s:10:\"due_amount\";d:7348.5;}}s:10:\"salesCount\";i:14;s:9:\"purchases\";a:0:{}s:14:\"purchasesCount\";i:0;}s:6:\"alerts\";a:4:{s:11:\"stockAlerts\";a:7:{i:0;a:6:{s:10:\"product_id\";i:2;s:12:\"product_name\";s:28:\"سماعة راس ملكية\";s:3:\"sku\";s:10:\"PRD-9FC92A\";s:14:\"warehouse_name\";s:27:\"المخزن الرئيسي\";s:8:\"quantity\";d:0;s:13:\"reorder_level\";d:9;}i:1;a:6:{s:10:\"product_id\";i:2;s:12:\"product_name\";s:28:\"سماعة راس ملكية\";s:3:\"sku\";s:10:\"PRD-9FC92A\";s:14:\"warehouse_name\";s:27:\"المخزن الرئيسي\";s:8:\"quantity\";d:1;s:13:\"reorder_level\";d:9;}i:2;a:6:{s:10:\"product_id\";i:2;s:12:\"product_name\";s:28:\"سماعة راس ملكية\";s:3:\"sku\";s:10:\"PRD-9FC92A\";s:14:\"warehouse_name\";s:27:\"المخزن الرئيسي\";s:8:\"quantity\";d:1;s:13:\"reorder_level\";d:9;}i:3;a:6:{s:10:\"product_id\";i:2;s:12:\"product_name\";s:28:\"سماعة راس ملكية\";s:3:\"sku\";s:10:\"PRD-9FC92A\";s:14:\"warehouse_name\";s:27:\"المخزن الرئيسي\";s:8:\"quantity\";d:1;s:13:\"reorder_level\";d:9;}i:4;a:6:{s:10:\"product_id\";i:8;s:12:\"product_name\";s:60:\"لوحة مفاتيح لاسلكية عربي إنجليزي\";s:3:\"sku\";s:10:\"PRD-VFITY1\";s:14:\"warehouse_name\";s:27:\"المخزن الرئيسي\";s:8:\"quantity\";d:0;s:13:\"reorder_level\";d:5;}i:5;a:6:{s:10:\"product_id\";i:10;s:12:\"product_name\";s:34:\"كاميرا ويب بدقة 1080p\";s:3:\"sku\";s:10:\"PRD-KOXUS6\";s:14:\"warehouse_name\";s:27:\"المخزن الرئيسي\";s:8:\"quantity\";d:0;s:13:\"reorder_level\";d:5;}i:6;a:6:{s:10:\"product_id\";i:14;s:12:\"product_name\";s:43:\"طابعة ليزر أحادية اللون\";s:3:\"sku\";s:10:\"PRD-WP2OMJ\";s:14:\"warehouse_name\";s:27:\"المخزن الرئيسي\";s:8:\"quantity\";d:2;s:13:\"reorder_level\";d:5;}}s:16:\"stockAlertsCount\";i:7;s:6:\"visits\";a:0:{}s:11:\"visitsCount\";i:0;}s:7:\"pending\";a:6:{s:9:\"shipments\";a:1:{i:0;a:9:{s:2:\"id\";i:1;s:13:\"sale_order_id\";i:20;s:12:\"order_number\";s:9:\"INV-00008\";s:13:\"customer_name\";s:30:\"محمد نبيل ابوراس\";s:5:\"phone\";s:10:\"7774774489\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:12:\"company_name\";s:12:\"جودادي\";s:6:\"status\";s:7:\"pending\";s:10:\"created_at\";s:10:\"2026-11-13\";}}s:14:\"shipmentsCount\";i:1;s:13:\"purchaseQueue\";a:3:{i:0;a:9:{s:4:\"kind\";s:16:\"purchase_request\";s:10:\"kind_label\";s:19:\"طلبية شراء\";s:2:\"id\";i:2;s:3:\"ref\";s:8:\"PR-00003\";s:13:\"supplier_name\";s:17:\"شركة مدار\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-29\";s:6:\"status\";s:7:\"ordered\";s:4:\"href\";s:27:\"/purchases/order-requests/2\";}i:1;a:9:{s:4:\"kind\";s:16:\"purchase_request\";s:10:\"kind_label\";s:19:\"طلبية شراء\";s:2:\"id\";i:1;s:3:\"ref\";s:8:\"PR-00001\";s:13:\"supplier_name\";s:17:\"شركة مدار\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-10-30\";s:6:\"status\";s:7:\"ordered\";s:4:\"href\";s:27:\"/purchases/order-requests/1\";}i:2;a:9:{s:4:\"kind\";s:14:\"purchase_order\";s:10:\"kind_label\";s:47:\"أمر شراء بانتظار الاستلام\";s:2:\"id\";i:1;s:3:\"ref\";s:8:\"PO-00001\";s:13:\"supplier_name\";s:17:\"شركة مدار\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-10-25\";s:6:\"status\";s:9:\"confirmed\";s:4:\"href\";s:12:\"/purchases/1\";}}s:18:\"purchaseQueueCount\";i:3;s:10:\"salesQueue\";a:1:{i:0;a:9:{s:4:\"kind\";s:9:\"quotation\";s:10:\"kind_label\";s:22:\"عرض سعر مرسل\";s:2:\"id\";i:2;s:3:\"ref\";s:9:\"QUO-00002\";s:13:\"customer_name\";s:30:\"محمد نبيل ابوراس\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:12:\"total_amount\";d:6390;s:4:\"date\";s:10:\"2026-11-06\";s:4:\"href\";s:19:\"/sales/quotations/2\";}}s:15:\"salesQueueCount\";i:1;}}', 1796168594),
('shrk-almstkbl-lltgar-cache-dash:v1:97c2eeb7ed0064bea86a221f95c6213a:b_all:all:2026-12-01:2026-12-02', 'a:7:{s:5:\"stats\";a:25:{s:8:\"netSales\";s:9:\"-6,390.00\";s:11:\"netSalesRaw\";d:-6390;s:10:\"todaySales\";s:4:\"0.00\";s:15:\"todaySalesCount\";i:0;s:16:\"periodSalesCount\";i:0;s:12:\"netPurchases\";s:4:\"0.00\";s:15:\"netPurchasesRaw\";d:0;s:19:\"pendingReceiptCount\";i:1;s:15:\"cashBankBalance\";s:9:\"-6,390.00\";s:18:\"cashBankBalanceRaw\";d:-6390;s:14:\"periodReceipts\";s:4:\"0.00\";s:14:\"periodPayments\";s:4:\"0.00\";s:11:\"grossProfit\";s:9:\"-1,890.00\";s:14:\"grossProfitRaw\";d:-1890;s:11:\"grossMargin\";d:0;s:13:\"glRevenue4100\";d:-6390;s:10:\"glCogs5100\";d:-4500;s:14:\"stockValuation\";s:12:\"1,382,070.00\";s:13:\"totalSalesDue\";s:10:\"107,768.88\";s:17:\"totalPurchasesDue\";s:4:\"0.00\";s:12:\"totalRevenue\";s:9:\"-6,390.00\";s:13:\"totalExpenses\";s:9:\"-4,500.00\";s:9:\"netProfit\";s:9:\"-1,890.00\";s:19:\"activeAccountsCount\";i:38;s:18:\"totalJournalsCount\";i:3;}s:16:\"operationalStats\";N;s:14:\"recentAccounts\";O:39:\"Illuminate\\Database\\Eloquent\\Collection\":2:{s:8:\"\0*\0items\";a:6:{i:0;O:18:\"App\\Models\\Account\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:8:\"accounts\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:6:{s:2:\"id\";i:4;s:4:\"code\";s:4:\"1111\";s:4:\"name\";s:36:\"الصندوق الرئيسي (cash)\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:11:\"\0*\0original\";a:6:{s:2:\"id\";i:4;s:4:\"code\";s:4:\"1111\";s:4:\"name\";s:36:\"الصندوق الرئيسي (cash)\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:5:{s:9:\"is_parent\";s:7:\"boolean\";s:9:\"is_header\";s:7:\"boolean\";s:9:\"is_system\";s:7:\"boolean\";s:9:\"is_active\";s:7:\"boolean\";s:5:\"level\";s:7:\"integer\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:13:{i:0;s:4:\"code\";i:1;s:4:\"name\";i:2;s:7:\"name_ar\";i:3;s:7:\"name_en\";i:4;s:4:\"type\";i:5;s:6:\"nature\";i:6;s:9:\"parent_id\";i:7;s:5:\"level\";i:8;s:9:\"is_parent\";i:9;s:9:\"is_header\";i:10;s:9:\"is_system\";i:11;s:11:\"description\";i:12;s:9:\"is_active\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}i:1;O:18:\"App\\Models\\Account\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:8:\"accounts\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:6:{s:2:\"id\";i:5;s:4:\"code\";s:4:\"1121\";s:4:\"name\";s:32:\"البنك الرئيسي (bank)\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:11:\"\0*\0original\";a:6:{s:2:\"id\";i:5;s:4:\"code\";s:4:\"1121\";s:4:\"name\";s:32:\"البنك الرئيسي (bank)\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:5:{s:9:\"is_parent\";s:7:\"boolean\";s:9:\"is_header\";s:7:\"boolean\";s:9:\"is_system\";s:7:\"boolean\";s:9:\"is_active\";s:7:\"boolean\";s:5:\"level\";s:7:\"integer\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:13:{i:0;s:4:\"code\";i:1;s:4:\"name\";i:2;s:7:\"name_ar\";i:3;s:7:\"name_en\";i:4;s:4:\"type\";i:5;s:6:\"nature\";i:6;s:9:\"parent_id\";i:7;s:5:\"level\";i:8;s:9:\"is_parent\";i:9;s:9:\"is_header\";i:10;s:9:\"is_system\";i:11;s:11:\"description\";i:12;s:9:\"is_active\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}i:2;O:18:\"App\\Models\\Account\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:8:\"accounts\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:6:{s:2:\"id\";i:7;s:4:\"code\";s:4:\"1130\";s:4:\"name\";s:28:\"الذمم المدينة AR\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:11:\"\0*\0original\";a:6:{s:2:\"id\";i:7;s:4:\"code\";s:4:\"1130\";s:4:\"name\";s:28:\"الذمم المدينة AR\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:5:{s:9:\"is_parent\";s:7:\"boolean\";s:9:\"is_header\";s:7:\"boolean\";s:9:\"is_system\";s:7:\"boolean\";s:9:\"is_active\";s:7:\"boolean\";s:5:\"level\";s:7:\"integer\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:13:{i:0;s:4:\"code\";i:1;s:4:\"name\";i:2;s:7:\"name_ar\";i:3;s:7:\"name_en\";i:4;s:4:\"type\";i:5;s:6:\"nature\";i:6;s:9:\"parent_id\";i:7;s:5:\"level\";i:8;s:9:\"is_parent\";i:9;s:9:\"is_header\";i:10;s:9:\"is_system\";i:11;s:11:\"description\";i:12;s:9:\"is_active\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}i:3;O:18:\"App\\Models\\Account\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:8:\"accounts\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:6:{s:2:\"id\";i:6;s:4:\"code\";s:4:\"1131\";s:4:\"name\";s:29:\"شبكة الدفع (network)\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:11:\"\0*\0original\";a:6:{s:2:\"id\";i:6;s:4:\"code\";s:4:\"1131\";s:4:\"name\";s:29:\"شبكة الدفع (network)\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:5:{s:9:\"is_parent\";s:7:\"boolean\";s:9:\"is_header\";s:7:\"boolean\";s:9:\"is_system\";s:7:\"boolean\";s:9:\"is_active\";s:7:\"boolean\";s:5:\"level\";s:7:\"integer\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:13:{i:0;s:4:\"code\";i:1;s:4:\"name\";i:2;s:7:\"name_ar\";i:3;s:7:\"name_en\";i:4;s:4:\"type\";i:5;s:6:\"nature\";i:6;s:9:\"parent_id\";i:7;s:5:\"level\";i:8;s:9:\"is_parent\";i:9;s:9:\"is_header\";i:10;s:9:\"is_system\";i:11;s:11:\"description\";i:12;s:9:\"is_active\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}i:4;O:18:\"App\\Models\\Account\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:8:\"accounts\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:6:{s:2:\"id\";i:8;s:4:\"code\";s:4:\"1140\";s:4:\"name\";s:14:\"المخزون\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:11:\"\0*\0original\";a:6:{s:2:\"id\";i:8;s:4:\"code\";s:4:\"1140\";s:4:\"name\";s:14:\"المخزون\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:5:{s:9:\"is_parent\";s:7:\"boolean\";s:9:\"is_header\";s:7:\"boolean\";s:9:\"is_system\";s:7:\"boolean\";s:9:\"is_active\";s:7:\"boolean\";s:5:\"level\";s:7:\"integer\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:13:{i:0;s:4:\"code\";i:1;s:4:\"name\";i:2;s:7:\"name_ar\";i:3;s:7:\"name_en\";i:4;s:4:\"type\";i:5;s:6:\"nature\";i:6;s:9:\"parent_id\";i:7;s:5:\"level\";i:8;s:9:\"is_parent\";i:9;s:9:\"is_header\";i:10;s:9:\"is_system\";i:11;s:11:\"description\";i:12;s:9:\"is_active\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}i:5;O:18:\"App\\Models\\Account\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:8:\"accounts\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:6:{s:2:\"id\";i:9;s:4:\"code\";s:4:\"1150\";s:4:\"name\";s:23:\"ضريبة مدخلات\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:11:\"\0*\0original\";a:6:{s:2:\"id\";i:9;s:4:\"code\";s:4:\"1150\";s:4:\"name\";s:23:\"ضريبة مدخلات\";s:4:\"type\";s:5:\"asset\";s:6:\"nature\";s:5:\"debit\";s:9:\"is_active\";i:1;}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:5:{s:9:\"is_parent\";s:7:\"boolean\";s:9:\"is_header\";s:7:\"boolean\";s:9:\"is_system\";s:7:\"boolean\";s:9:\"is_active\";s:7:\"boolean\";s:5:\"level\";s:7:\"integer\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:13:{i:0;s:4:\"code\";i:1;s:4:\"name\";i:2;s:7:\"name_ar\";i:3;s:7:\"name_en\";i:4;s:4:\"type\";i:5;s:6:\"nature\";i:6;s:9:\"parent_id\";i:7;s:5:\"level\";i:8;s:9:\"is_parent\";i:9;s:9:\"is_header\";i:10;s:9:\"is_system\";i:11;s:11:\"description\";i:12;s:9:\"is_active\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}}s:28:\"\0*\0escapeWhenCastingToString\";b:0;}s:6:\"charts\";a:4:{s:11:\"dailySeries\";a:30:{i:0;a:4:{s:4:\"date\";s:10:\"2026-11-03\";s:5:\"label\";s:5:\"11/03\";s:5:\"sales\";d:6390;s:9:\"purchases\";d:0;}i:1;a:4:{s:4:\"date\";s:10:\"2026-11-04\";s:5:\"label\";s:5:\"11/04\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:2;a:4:{s:4:\"date\";s:10:\"2026-11-05\";s:5:\"label\";s:5:\"11/05\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:3;a:4:{s:4:\"date\";s:10:\"2026-11-06\";s:5:\"label\";s:5:\"11/06\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:4;a:4:{s:4:\"date\";s:10:\"2026-11-07\";s:5:\"label\";s:5:\"11/07\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:5;a:4:{s:4:\"date\";s:10:\"2026-11-08\";s:5:\"label\";s:5:\"11/08\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:6;a:4:{s:4:\"date\";s:10:\"2026-11-09\";s:5:\"label\";s:5:\"11/09\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:7;a:4:{s:4:\"date\";s:10:\"2026-11-10\";s:5:\"label\";s:5:\"11/10\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:8;a:4:{s:4:\"date\";s:10:\"2026-11-11\";s:5:\"label\";s:5:\"11/11\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:9;a:4:{s:4:\"date\";s:10:\"2026-11-12\";s:5:\"label\";s:5:\"11/12\";s:5:\"sales\";d:6390;s:9:\"purchases\";d:0;}i:10;a:4:{s:4:\"date\";s:10:\"2026-11-13\";s:5:\"label\";s:5:\"11/13\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:11;a:4:{s:4:\"date\";s:10:\"2026-11-14\";s:5:\"label\";s:5:\"11/14\";s:5:\"sales\";d:70290;s:9:\"purchases\";d:0;}i:12;a:4:{s:4:\"date\";s:10:\"2026-11-15\";s:5:\"label\";s:5:\"11/15\";s:5:\"sales\";d:14080;s:9:\"purchases\";d:0;}i:13;a:4:{s:4:\"date\";s:10:\"2026-11-16\";s:5:\"label\";s:5:\"11/16\";s:5:\"sales\";d:44730;s:9:\"purchases\";d:0;}i:14;a:4:{s:4:\"date\";s:10:\"2026-11-17\";s:5:\"label\";s:5:\"11/17\";s:5:\"sales\";d:89460;s:9:\"purchases\";d:0;}i:15;a:4:{s:4:\"date\";s:10:\"2026-11-18\";s:5:\"label\";s:5:\"11/18\";s:5:\"sales\";d:70652.5;s:9:\"purchases\";d:0;}i:16;a:4:{s:4:\"date\";s:10:\"2026-11-19\";s:5:\"label\";s:5:\"11/19\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:17;a:4:{s:4:\"date\";s:10:\"2026-11-20\";s:5:\"label\";s:5:\"11/20\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:18;a:4:{s:4:\"date\";s:10:\"2026-11-21\";s:5:\"label\";s:5:\"11/21\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:19;a:4:{s:4:\"date\";s:10:\"2026-11-22\";s:5:\"label\";s:5:\"11/22\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:20;a:4:{s:4:\"date\";s:10:\"2026-11-23\";s:5:\"label\";s:5:\"11/23\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:21;a:4:{s:4:\"date\";s:10:\"2026-11-24\";s:5:\"label\";s:5:\"11/24\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:22;a:4:{s:4:\"date\";s:10:\"2026-11-25\";s:5:\"label\";s:5:\"11/25\";s:5:\"sales\";d:6390;s:9:\"purchases\";d:0;}i:23;a:4:{s:4:\"date\";s:10:\"2026-11-26\";s:5:\"label\";s:5:\"11/26\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:24;a:4:{s:4:\"date\";s:10:\"2026-11-27\";s:5:\"label\";s:5:\"11/27\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:25;a:4:{s:4:\"date\";s:10:\"2026-11-28\";s:5:\"label\";s:5:\"11/28\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:26;a:4:{s:4:\"date\";s:10:\"2026-11-29\";s:5:\"label\";s:5:\"11/29\";s:5:\"sales\";d:7294;s:9:\"purchases\";d:65;}i:27;a:4:{s:4:\"date\";s:10:\"2026-11-30\";s:5:\"label\";s:5:\"11/30\";s:5:\"sales\";d:6630;s:9:\"purchases\";d:0;}i:28;a:4:{s:4:\"date\";s:10:\"2026-12-01\";s:5:\"label\";s:5:\"12/01\";s:5:\"sales\";d:-6390;s:9:\"purchases\";d:0;}i:29;a:4:{s:4:\"date\";s:10:\"2026-12-02\";s:5:\"label\";s:5:\"12/02\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}}s:13:\"monthlySeries\";a:12:{i:0;a:4:{s:4:\"date\";s:7:\"2026-01\";s:5:\"label\";s:7:\"2026-01\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:1;a:4:{s:4:\"date\";s:7:\"2026-02\";s:5:\"label\";s:7:\"2026-02\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:2;a:4:{s:4:\"date\";s:7:\"2026-03\";s:5:\"label\";s:7:\"2026-03\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:3;a:4:{s:4:\"date\";s:7:\"2026-04\";s:5:\"label\";s:7:\"2026-04\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:4;a:4:{s:4:\"date\";s:7:\"2026-05\";s:5:\"label\";s:7:\"2026-05\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:5;a:4:{s:4:\"date\";s:7:\"2026-06\";s:5:\"label\";s:7:\"2026-06\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:6;a:4:{s:4:\"date\";s:7:\"2026-07\";s:5:\"label\";s:7:\"2026-07\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:7;a:4:{s:4:\"date\";s:7:\"2026-08\";s:5:\"label\";s:7:\"2026-08\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:8;a:4:{s:4:\"date\";s:7:\"2026-09\";s:5:\"label\";s:7:\"2026-09\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}i:9;a:4:{s:4:\"date\";s:7:\"2026-10\";s:5:\"label\";s:7:\"2026-10\";s:5:\"sales\";d:18531;s:9:\"purchases\";d:4870;}i:10;a:4:{s:4:\"date\";s:7:\"2026-11\";s:5:\"label\";s:7:\"2026-11\";s:5:\"sales\";d:398986.5;s:9:\"purchases\";d:65;}i:11;a:4:{s:4:\"date\";s:7:\"2026-12\";s:5:\"label\";s:7:\"2026-12\";s:5:\"sales\";d:0;s:9:\"purchases\";d:0;}}s:16:\"distributionType\";s:8:\"branches\";s:12:\"distribution\";a:0:{}}s:4:\"dues\";a:4:{s:5:\"sales\";a:8:{i:0;a:7:{s:2:\"id\";i:94;s:12:\"order_number\";s:12:\"INV-TEST-001\";s:10:\"contact_id\";i:52;s:12:\"contact_name\";s:34:\"شركة تجارب للتقنية\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-18\";s:10:\"due_amount\";d:15228.88;}i:1;a:7:{s:2:\"id\";i:99;s:12:\"order_number\";s:12:\"INV-TEST-006\";s:10:\"contact_id\";i:57;s:12:\"contact_name\";s:15:\"فهد سالم\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-18\";s:10:\"due_amount\";d:7348.5;}i:2;a:7:{s:2:\"id\";i:100;s:12:\"order_number\";s:12:\"INV-TEST-007\";s:10:\"contact_id\";i:58;s:12:\"contact_name\";s:38:\"شركة التقنية الحديثة\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-18\";s:10:\"due_amount\";d:7348.5;}i:3;a:7:{s:2:\"id\";i:101;s:12:\"order_number\";s:12:\"INV-TEST-008\";s:10:\"contact_id\";i:59;s:12:\"contact_name\";s:23:\"نورة عبدالله\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-18\";s:10:\"due_amount\";d:7348.5;}i:4;a:7:{s:2:\"id\";i:20;s:12:\"order_number\";s:9:\"INV-00008\";s:10:\"contact_id\";i:2;s:12:\"contact_name\";s:30:\"محمد نبيل ابوراس\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-12\";s:10:\"due_amount\";d:7348.5;}i:5;a:7:{s:2:\"id\";i:103;s:12:\"order_number\";s:12:\"INV-TEST-010\";s:10:\"contact_id\";i:56;s:12:\"contact_name\";s:17:\"عميل نقدي\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-18\";s:10:\"due_amount\";d:7348.5;}i:6;a:7:{s:2:\"id\";i:96;s:12:\"order_number\";s:12:\"INV-TEST-003\";s:10:\"contact_id\";i:54;s:12:\"contact_name\";s:23:\"مؤسسة النخبة\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-18\";s:10:\"due_amount\";d:7348.5;}i:7;a:7:{s:2:\"id\";i:97;s:12:\"order_number\";s:12:\"INV-TEST-004\";s:10:\"contact_id\";i:55;s:12:\"contact_name\";s:21:\"شركة المدار\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-18\";s:10:\"due_amount\";d:7348.5;}}s:10:\"salesCount\";i:14;s:9:\"purchases\";a:0:{}s:14:\"purchasesCount\";i:0;}s:6:\"alerts\";a:4:{s:11:\"stockAlerts\";a:7:{i:0;a:6:{s:10:\"product_id\";i:2;s:12:\"product_name\";s:28:\"سماعة راس ملكية\";s:3:\"sku\";s:10:\"PRD-9FC92A\";s:14:\"warehouse_name\";s:27:\"المخزن الرئيسي\";s:8:\"quantity\";d:0;s:13:\"reorder_level\";d:9;}i:1;a:6:{s:10:\"product_id\";i:2;s:12:\"product_name\";s:28:\"سماعة راس ملكية\";s:3:\"sku\";s:10:\"PRD-9FC92A\";s:14:\"warehouse_name\";s:27:\"المخزن الرئيسي\";s:8:\"quantity\";d:1;s:13:\"reorder_level\";d:9;}i:2;a:6:{s:10:\"product_id\";i:2;s:12:\"product_name\";s:28:\"سماعة راس ملكية\";s:3:\"sku\";s:10:\"PRD-9FC92A\";s:14:\"warehouse_name\";s:27:\"المخزن الرئيسي\";s:8:\"quantity\";d:1;s:13:\"reorder_level\";d:9;}i:3;a:6:{s:10:\"product_id\";i:2;s:12:\"product_name\";s:28:\"سماعة راس ملكية\";s:3:\"sku\";s:10:\"PRD-9FC92A\";s:14:\"warehouse_name\";s:27:\"المخزن الرئيسي\";s:8:\"quantity\";d:1;s:13:\"reorder_level\";d:9;}i:4;a:6:{s:10:\"product_id\";i:10;s:12:\"product_name\";s:34:\"كاميرا ويب بدقة 1080p\";s:3:\"sku\";s:10:\"PRD-KOXUS6\";s:14:\"warehouse_name\";s:27:\"المخزن الرئيسي\";s:8:\"quantity\";d:0;s:13:\"reorder_level\";d:5;}i:5;a:6:{s:10:\"product_id\";i:8;s:12:\"product_name\";s:60:\"لوحة مفاتيح لاسلكية عربي إنجليزي\";s:3:\"sku\";s:10:\"PRD-VFITY1\";s:14:\"warehouse_name\";s:27:\"المخزن الرئيسي\";s:8:\"quantity\";d:0;s:13:\"reorder_level\";d:5;}i:6;a:6:{s:10:\"product_id\";i:14;s:12:\"product_name\";s:43:\"طابعة ليزر أحادية اللون\";s:3:\"sku\";s:10:\"PRD-WP2OMJ\";s:14:\"warehouse_name\";s:27:\"المخزن الرئيسي\";s:8:\"quantity\";d:2;s:13:\"reorder_level\";d:5;}}s:16:\"stockAlertsCount\";i:7;s:6:\"visits\";a:0:{}s:11:\"visitsCount\";i:0;}s:7:\"pending\";a:6:{s:9:\"shipments\";a:1:{i:0;a:9:{s:2:\"id\";i:1;s:13:\"sale_order_id\";i:20;s:12:\"order_number\";s:9:\"INV-00008\";s:13:\"customer_name\";s:30:\"محمد نبيل ابوراس\";s:5:\"phone\";s:10:\"7774774489\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:12:\"company_name\";s:12:\"جودادي\";s:6:\"status\";s:7:\"pending\";s:10:\"created_at\";s:10:\"2026-11-13\";}}s:14:\"shipmentsCount\";i:1;s:13:\"purchaseQueue\";a:3:{i:0;a:9:{s:4:\"kind\";s:16:\"purchase_request\";s:10:\"kind_label\";s:19:\"طلبية شراء\";s:2:\"id\";i:2;s:3:\"ref\";s:8:\"PR-00003\";s:13:\"supplier_name\";s:17:\"شركة مدار\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-11-29\";s:6:\"status\";s:7:\"ordered\";s:4:\"href\";s:27:\"/purchases/order-requests/2\";}i:1;a:9:{s:4:\"kind\";s:16:\"purchase_request\";s:10:\"kind_label\";s:19:\"طلبية شراء\";s:2:\"id\";i:1;s:3:\"ref\";s:8:\"PR-00001\";s:13:\"supplier_name\";s:17:\"شركة مدار\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-10-30\";s:6:\"status\";s:7:\"ordered\";s:4:\"href\";s:27:\"/purchases/order-requests/1\";}i:2;a:9:{s:4:\"kind\";s:14:\"purchase_order\";s:10:\"kind_label\";s:47:\"أمر شراء بانتظار الاستلام\";s:2:\"id\";i:1;s:3:\"ref\";s:8:\"PO-00001\";s:13:\"supplier_name\";s:17:\"شركة مدار\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:4:\"date\";s:10:\"2026-10-25\";s:6:\"status\";s:9:\"confirmed\";s:4:\"href\";s:12:\"/purchases/1\";}}s:18:\"purchaseQueueCount\";i:3;s:10:\"salesQueue\";a:1:{i:0;a:9:{s:4:\"kind\";s:9:\"quotation\";s:10:\"kind_label\";s:22:\"عرض سعر مرسل\";s:2:\"id\";i:2;s:3:\"ref\";s:9:\"QUO-00002\";s:13:\"customer_name\";s:30:\"محمد نبيل ابوراس\";s:11:\"branch_name\";s:25:\"الفرع الرئيسي\";s:12:\"total_amount\";d:6390;s:4:\"date\";s:10:\"2026-11-06\";s:4:\"href\";s:19:\"/sales/quotations/2\";}}s:15:\"salesQueueCount\";i:1;}}', 1796246789),
('shrk-almstkbl-lltgar-cache-inertia_acl_cache_version', 'i:11;', 2111416240),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_4_1794678554324_ufujxze', 'i:22;', 1794764955),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_4_1794678602392_09m9it6', 'i:23;', 1794765003),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_4_1794679185939_dq2oprr', 'i:24;', 1794765586),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_4_1794679194824_140slkk', 'i:25;', 1794765595),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_4_1794679349592_ayu6p5c', 'i:26;', 1794765750),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_4_1794684233618_t6uycp0', 'i:27;', 1794770634),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_4_1794684445587_xlhbgfp', 'i:28;', 1794770846),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_4_1794684456530_mt4i4q6', 'i:29;', 1794770858),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_4_1794684458417_y2nooki', 'i:30;', 1794770863),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_4_1794684995654_dl0j8ee', 'i:31;', 1794771396),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_4_1794692913393_90brnd7', 'i:32;', 1794779316),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_4_1794757261203_lz972xo', 'i:33;', 1794843662),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_4_1794757314852_uzrv9na', 'i:34;', 1794843716),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_4_1794848998170_fzoftlu', 'i:35;', 1794935398),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_4_1794849548018_hl0d3yh', 'i:36;', 1794935948),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_4_1794849559722_4qsee5y', 'i:37;', 1794935960),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_4_1794849565913_xpoqdvc', 'i:38;', 1794935966),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_4_1794850563136_rppa14e', 'i:39;', 1794936963),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_4_1794930620106_mv8p9ui', 'i:40;', 1795017021),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_4_1794933258430_lk80ujc', 'i:41;', 1795019659),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_4_1794934405127_i4qeezd', 'i:42;', 1795020806),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_4_1794935962876_tb2tfwz', 'i:43;', 1795022365),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_4_1794938061210_msrg58d', 'i:44;', 1795024462),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_4_1794938115445_4er4pxk', 'i:45;', 1795024516),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_4_1794938156774_extd8k8', 'i:46;', 1795024557),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_4_1794939849020_g32kciz', 'i:47;', 1795026250),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_4_1794940271933_vw40ukd', 'i:48;', 1795026673),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_4_1794940323792_t95f3ee', 'i:49;', 1795026725),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_4_1794943754033_viaxnto', 'i:50;', 1795030155),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_4_1794943767854_z6in4sd', 'i:51;', 1795030169),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_4_1794943874749_3uq9w5b', 'i:52;', 1795030276),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_4_1795966454241_fdh803d', 'i:105;', 1796052855),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_4_1795978474223_jcp9x6m', 'i:106;', 1796064875),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_4_1795992236182_lhfl7o8', 'i:108;', 1796078637),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_6_1795649253529_wessm1h', 'i:104;', 1795735654),
('shrk-almstkbl-lltgar-cache-pos_idempotency_pos_6_1796054154867_wgyiwm7', 'i:109;', 1796140555);
INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
('shrk-almstkbl-lltgar-cache-spatie.permission.cache', 'a:3:{s:5:\"alias\";a:4:{s:1:\"a\";s:2:\"id\";s:1:\"b\";s:4:\"name\";s:1:\"c\";s:10:\"guard_name\";s:1:\"r\";s:5:\"roles\";}s:11:\"permissions\";a:224:{i:0;a:4:{s:1:\"a\";i:1;s:1:\"b\";s:14:\"dashboard.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:5:{i:0;i:1;i:1;i:2;i:2;i:4;i:3;i:5;i:4;i:6;}}i:1;a:4:{s:1:\"a\";i:2;s:1:\"b\";s:13:\"business.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:2;a:4:{s:1:\"a\";i:3;s:1:\"b\";s:13:\"business.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:3;a:4:{s:1:\"a\";i:4;s:1:\"b\";s:13:\"branches.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:4:{i:0;i:1;i:1;i:2;i:2;i:4;i:3;i:5;}}i:4;a:4:{s:1:\"a\";i:5;s:1:\"b\";s:17:\"branches.view_all\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:5;a:4:{s:1:\"a\";i:6;s:1:\"b\";s:15:\"branches.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:6;a:4:{s:1:\"a\";i:7;s:1:\"b\";s:13:\"branches.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:7;a:4:{s:1:\"a\";i:8;s:1:\"b\";s:15:\"branches.delete\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:8;a:4:{s:1:\"a\";i:9;s:1:\"b\";s:15:\"warehouses.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:9;a:4:{s:1:\"a\";i:10;s:1:\"b\";s:17:\"warehouses.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:10;a:4:{s:1:\"a\";i:11;s:1:\"b\";s:15:\"warehouses.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:11;a:4:{s:1:\"a\";i:12;s:1:\"b\";s:17:\"warehouses.delete\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:12;a:4:{s:1:\"a\";i:13;s:1:\"b\";s:17:\"fiscal_years.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:13;a:4:{s:1:\"a\";i:14;s:1:\"b\";s:19:\"fiscal_years.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:14;a:4:{s:1:\"a\";i:15;s:1:\"b\";s:17:\"fiscal_years.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:15;a:4:{s:1:\"a\";i:16;s:1:\"b\";s:18:\"fiscal_years.close\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:16;a:4:{s:1:\"a\";i:17;s:1:\"b\";s:10:\"users.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:4;}}i:17;a:4:{s:1:\"a\";i:18;s:1:\"b\";s:12:\"users.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:4;}}i:18;a:4:{s:1:\"a\";i:19;s:1:\"b\";s:10:\"users.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:4;}}i:19;a:4:{s:1:\"a\";i:20;s:1:\"b\";s:12:\"users.delete\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:20;a:4:{s:1:\"a\";i:21;s:1:\"b\";s:10:\"roles.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:21;a:4:{s:1:\"a\";i:22;s:1:\"b\";s:12:\"roles.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:22;a:4:{s:1:\"a\";i:23;s:1:\"b\";s:10:\"roles.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:23;a:4:{s:1:\"a\";i:24;s:1:\"b\";s:12:\"roles.delete\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:24;a:4:{s:1:\"a\";i:25;s:1:\"b\";s:15:\"currencies.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:25;a:4:{s:1:\"a\";i:26;s:1:\"b\";s:17:\"currencies.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:26;a:4:{s:1:\"a\";i:27;s:1:\"b\";s:15:\"currencies.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:27;a:4:{s:1:\"a\";i:28;s:1:\"b\";s:10:\"taxes.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:28;a:4:{s:1:\"a\";i:29;s:1:\"b\";s:12:\"taxes.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:29;a:4:{s:1:\"a\";i:30;s:1:\"b\";s:10:\"taxes.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:30;a:4:{s:1:\"a\";i:31;s:1:\"b\";s:20:\"payment_methods.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:31;a:4:{s:1:\"a\";i:32;s:1:\"b\";s:22:\"payment_methods.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:32;a:4:{s:1:\"a\";i:33;s:1:\"b\";s:20:\"payment_methods.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:33;a:4:{s:1:\"a\";i:34;s:1:\"b\";s:15:\"treasuries.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:34;a:4:{s:1:\"a\";i:35;s:1:\"b\";s:17:\"treasuries.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:35;a:4:{s:1:\"a\";i:36;s:1:\"b\";s:15:\"treasuries.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:36;a:4:{s:1:\"a\";i:37;s:1:\"b\";s:18:\"bank_accounts.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:37;a:4:{s:1:\"a\";i:38;s:1:\"b\";s:20:\"bank_accounts.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:38;a:4:{s:1:\"a\";i:39;s:1:\"b\";s:18:\"bank_accounts.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:39;a:4:{s:1:\"a\";i:40;s:1:\"b\";s:23:\"shipping_companies.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:40;a:4:{s:1:\"a\";i:41;s:1:\"b\";s:25:\"shipping_companies.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:41;a:4:{s:1:\"a\";i:42;s:1:\"b\";s:23:\"shipping_companies.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:42;a:4:{s:1:\"a\";i:43;s:1:\"b\";s:25:\"selling_price_groups.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:43;a:4:{s:1:\"a\";i:44;s:1:\"b\";s:27:\"selling_price_groups.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:44;a:4:{s:1:\"a\";i:45;s:1:\"b\";s:25:\"selling_price_groups.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:45;a:4:{s:1:\"a\";i:46;s:1:\"b\";s:23:\"document_sequences.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:46;a:4:{s:1:\"a\";i:47;s:1:\"b\";s:23:\"document_sequences.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:47;a:4:{s:1:\"a\";i:48;s:1:\"b\";s:17:\"pos_sessions.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:4:{i:0;i:1;i:1;i:2;i:2;i:3;i:3;i:4;}}i:48;a:4:{s:1:\"a\";i:49;s:1:\"b\";s:19:\"pos_sessions.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:4:{i:0;i:1;i:1;i:2;i:2;i:3;i:3;i:4;}}i:49;a:4:{s:1:\"a\";i:50;s:1:\"b\";s:18:\"pos_sessions.close\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:4:{i:0;i:1;i:1;i:2;i:2;i:3;i:3;i:4;}}i:50;a:4:{s:1:\"a\";i:51;s:1:\"b\";s:20:\"representatives.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:51;a:4:{s:1:\"a\";i:52;s:1:\"b\";s:22:\"representatives.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:52;a:4:{s:1:\"a\";i:53;s:1:\"b\";s:20:\"representatives.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:53;a:4:{s:1:\"a\";i:54;s:1:\"b\";s:13:\"products.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:5:{i:0;i:1;i:1;i:2;i:2;i:3;i:3;i:4;i:4;i:5;}}i:54;a:4:{s:1:\"a\";i:55;s:1:\"b\";s:15:\"products.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:55;a:4:{s:1:\"a\";i:56;s:1:\"b\";s:13:\"products.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:56;a:4:{s:1:\"a\";i:57;s:1:\"b\";s:15:\"products.delete\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:57;a:4:{s:1:\"a\";i:58;s:1:\"b\";s:12:\"serials.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:58;a:4:{s:1:\"a\";i:59;s:1:\"b\";s:21:\"serials.accept_return\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:59;a:4:{s:1:\"a\";i:60;s:1:\"b\";s:15:\"categories.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:60;a:4:{s:1:\"a\";i:61;s:1:\"b\";s:17:\"categories.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:61;a:4:{s:1:\"a\";i:62;s:1:\"b\";s:15:\"categories.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:62;a:4:{s:1:\"a\";i:63;s:1:\"b\";s:17:\"categories.delete\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:63;a:4:{s:1:\"a\";i:64;s:1:\"b\";s:11:\"brands.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:64;a:4:{s:1:\"a\";i:65;s:1:\"b\";s:13:\"brands.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:65;a:4:{s:1:\"a\";i:66;s:1:\"b\";s:11:\"brands.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:66;a:4:{s:1:\"a\";i:67;s:1:\"b\";s:13:\"brands.delete\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:67;a:4:{s:1:\"a\";i:68;s:1:\"b\";s:10:\"units.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:68;a:4:{s:1:\"a\";i:69;s:1:\"b\";s:12:\"units.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:69;a:4:{s:1:\"a\";i:70;s:1:\"b\";s:10:\"units.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:70;a:4:{s:1:\"a\";i:71;s:1:\"b\";s:12:\"units.delete\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:71;a:4:{s:1:\"a\";i:72;s:1:\"b\";s:15:\"warranties.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:72;a:4:{s:1:\"a\";i:73;s:1:\"b\";s:17:\"warranties.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:73;a:4:{s:1:\"a\";i:74;s:1:\"b\";s:15:\"warranties.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:74;a:4:{s:1:\"a\";i:75;s:1:\"b\";s:17:\"warranties.delete\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:75;a:4:{s:1:\"a\";i:76;s:1:\"b\";s:10:\"sales.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:5:{i:0;i:1;i:1;i:2;i:2;i:3;i:3;i:4;i:4;i:6;}}i:76;a:4:{s:1:\"a\";i:77;s:1:\"b\";s:14:\"sales.all.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:4:{i:0;i:1;i:1;i:2;i:2;i:4;i:3;i:6;}}i:77;a:4:{s:1:\"a\";i:78;s:1:\"b\";s:17:\"sales.create.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:4:{i:0;i:1;i:1;i:2;i:2;i:3;i:3;i:4;}}i:78;a:4:{s:1:\"a\";i:79;s:1:\"b\";s:19:\"sales.pos_list.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:4:{i:0;i:1;i:1;i:2;i:2;i:3;i:3;i:4;}}i:79;a:4:{s:1:\"a\";i:80;s:1:\"b\";s:14:\"sales.pos.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:4:{i:0;i:1;i:1;i:2;i:2;i:3;i:3;i:4;}}i:80;a:4:{s:1:\"a\";i:81;s:1:\"b\";s:23:\"sales.draft_create.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:81;a:4:{s:1:\"a\";i:82;s:1:\"b\";s:22:\"sales.drafts_list.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:82;a:4:{s:1:\"a\";i:83;s:1:\"b\";s:27:\"sales.quotation_create.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:83;a:4:{s:1:\"a\";i:84;s:1:\"b\";s:26:\"sales.quotations_list.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:84;a:4:{s:1:\"a\";i:85;s:1:\"b\";s:23:\"sales.returns_list.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:85;a:4:{s:1:\"a\";i:86;s:1:\"b\";s:20:\"sales.shipments.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:86;a:4:{s:1:\"a\";i:87;s:1:\"b\";s:20:\"sales.discounts.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:87;a:4:{s:1:\"a\";i:88;s:1:\"b\";s:17:\"sales.import.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:88;a:4:{s:1:\"a\";i:89;s:1:\"b\";s:30:\"sales.purchases_and_sales.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:89;a:4:{s:1:\"a\";i:90;s:1:\"b\";s:17:\"sales.report.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:90;a:4:{s:1:\"a\";i:91;s:1:\"b\";s:29:\"sales.electronic_invoice.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:91;a:4:{s:1:\"a\";i:92;s:1:\"b\";s:32:\"sales.products_sales_report.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:92;a:4:{s:1:\"a\";i:93;s:1:\"b\";s:34:\"sales.products_returns_report.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:93;a:4:{s:1:\"a\";i:94;s:1:\"b\";s:14:\"purchases.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:4:{i:0;i:1;i:1;i:2;i:2;i:4;i:3;i:6;}}i:94;a:4:{s:1:\"a\";i:95;s:1:\"b\";s:28:\"purchases.order_request.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:95;a:4:{s:1:\"a\";i:96;s:1:\"b\";s:19:\"purchases.list.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:4:{i:0;i:1;i:1;i:2;i:2;i:4;i:3;i:6;}}i:96;a:4:{s:1:\"a\";i:97;s:1:\"b\";s:21:\"purchases.create.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:97;a:4:{s:1:\"a\";i:98;s:1:\"b\";s:27:\"purchases.returns_list.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:98;a:4:{s:1:\"a\";i:99;s:1:\"b\";s:27:\"purchases.items_report.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:99;a:4:{s:1:\"a\";i:100;s:1:\"b\";s:30:\"purchases.products_report.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:100;a:4:{s:1:\"a\";i:101;s:1:\"b\";s:38:\"purchases.products_returns_report.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:101;a:4:{s:1:\"a\";i:102;s:1:\"b\";s:21:\"purchases.report.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:102;a:4:{s:1:\"a\";i:103;s:1:\"b\";s:14:\"inventory.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:4:{i:0;i:1;i:1;i:2;i:2;i:4;i:3;i:5;}}i:103;a:4:{s:1:\"a\";i:104;s:1:\"b\";s:31:\"inventory.stocktaking_cost.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:5;}}i:104;a:4:{s:1:\"a\";i:105;s:1:\"b\";s:31:\"inventory.stocktaking_sale.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:5;}}i:105;a:4:{s:1:\"a\";i:106;s:1:\"b\";s:35:\"inventory.stocktaking_no_price.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:5;}}i:106;a:4:{s:1:\"a\";i:107;s:1:\"b\";s:29:\"inventory.summary_report.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:5;}}i:107;a:4:{s:1:\"a\";i:108;s:1:\"b\";s:31:\"inventory.delivery_voucher.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:5;}}i:108;a:4:{s:1:\"a\";i:109;s:1:\"b\";s:32:\"inventory.receiving_voucher.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:5;}}i:109;a:4:{s:1:\"a\";i:110;s:1:\"b\";s:29:\"inventory.transfers_list.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:5;}}i:110;a:4:{s:1:\"a\";i:111;s:1:\"b\";s:30:\"inventory.transfer_create.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:5;}}i:111;a:4:{s:1:\"a\";i:112;s:1:\"b\";s:27:\"inventory.damaged_list.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:5;}}i:112;a:4:{s:1:\"a\";i:113;s:1:\"b\";s:29:\"inventory.damaged_create.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:5;}}i:113;a:4:{s:1:\"a\";i:114;s:1:\"b\";s:15:\"users.list.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:4;}}i:114;a:4:{s:1:\"a\";i:115;s:1:\"b\";s:16:\"users.roles.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:115;a:4:{s:1:\"a\";i:116;s:1:\"b\";s:26:\"users.representatives.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:116;a:4:{s:1:\"a\";i:117;s:1:\"b\";s:13:\"contacts.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:5:{i:0;i:1;i:1;i:2;i:2;i:3;i:3;i:4;i:4;i:6;}}i:117;a:4:{s:1:\"a\";i:118;s:1:\"b\";s:23:\"contacts.suppliers.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:118;a:4:{s:1:\"a\";i:119;s:1:\"b\";s:23:\"contacts.customers.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:4:{i:0;i:1;i:1;i:2;i:2;i:3;i:3;i:4;}}i:119;a:4:{s:1:\"a\";i:120;s:1:\"b\";s:29:\"contacts.customer_groups.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:120;a:4:{s:1:\"a\";i:121;s:1:\"b\";s:36:\"contacts.upcoming_visits_report.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:121;a:4:{s:1:\"a\";i:122;s:1:\"b\";s:20:\"contacts.import.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:122;a:4:{s:1:\"a\";i:123;s:1:\"b\";s:18:\"products.list.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:5:{i:0;i:1;i:1;i:2;i:2;i:3;i:3;i:4;i:4;i:5;}}i:123;a:4:{s:1:\"a\";i:124;s:1:\"b\";s:20:\"products.create.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:124;a:4:{s:1:\"a\";i:125;s:1:\"b\";s:26:\"products.update_price.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:125;a:4:{s:1:\"a\";i:126;s:1:\"b\";s:26:\"products.print_labels.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:126;a:4:{s:1:\"a\";i:127;s:1:\"b\";s:24:\"products.variations.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:127;a:4:{s:1:\"a\";i:128;s:1:\"b\";s:20:\"products.import.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:128;a:4:{s:1:\"a\";i:129;s:1:\"b\";s:34:\"products.import_opening_stock.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:129;a:4:{s:1:\"a\";i:130;s:1:\"b\";s:31:\"products.add_opening_stock.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:130;a:4:{s:1:\"a\";i:131;s:1:\"b\";s:34:\"products.selling_price_groups.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:131;a:4:{s:1:\"a\";i:132;s:1:\"b\";s:19:\"products.units.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:132;a:4:{s:1:\"a\";i:133;s:1:\"b\";s:24:\"products.categories.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:133;a:4:{s:1:\"a\";i:134;s:1:\"b\";s:20:\"products.brands.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:134;a:4:{s:1:\"a\";i:135;s:1:\"b\";s:24:\"products.warranties.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:135;a:4:{s:1:\"a\";i:136;s:1:\"b\";s:18:\"manufacturing.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:136;a:4:{s:1:\"a\";i:137;s:1:\"b\";s:16:\"maintenance.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:137;a:4:{s:1:\"a\";i:138;s:1:\"b\";s:13:\"expenses.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:138;a:4:{s:1:\"a\";i:139;s:1:\"b\";s:18:\"expenses.list.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:139;a:4:{s:1:\"a\";i:140;s:1:\"b\";s:20:\"expenses.create.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:140;a:4:{s:1:\"a\";i:141;s:1:\"b\";s:24:\"expenses.categories.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:141;a:4:{s:1:\"a\";i:142;s:1:\"b\";s:17:\"cost_centers.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:142;a:4:{s:1:\"a\";i:143;s:1:\"b\";s:29:\"stock_issue_cost_centers.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:143;a:4:{s:1:\"a\";i:144;s:1:\"b\";s:21:\"stock_issue.list.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:144;a:4:{s:1:\"a\";i:145;s:1:\"b\";s:23:\"stock_issue.create.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:145;a:4:{s:1:\"a\";i:146;s:1:\"b\";s:32:\"stock_issue.account_linking.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:146;a:4:{s:1:\"a\";i:147;s:1:\"b\";s:13:\"accounts.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:147;a:4:{s:1:\"a\";i:148;s:1:\"b\";s:18:\"accounts.list.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:148;a:4:{s:1:\"a\";i:149;s:1:\"b\";s:20:\"accounts.budget.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:149;a:4:{s:1:\"a\";i:150;s:1:\"b\";s:27:\"accounts.trial_balance.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:150;a:4:{s:1:\"a\";i:151;s:1:\"b\";s:23:\"accounts.cash_flow.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:151;a:4:{s:1:\"a\";i:152;s:1:\"b\";s:32:\"accounts.collected_invoices.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:152;a:4:{s:1:\"a\";i:153;s:1:\"b\";s:15:\"accounting.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:153;a:4:{s:1:\"a\";i:154;s:1:\"b\";s:10:\"zakat.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:154;a:4:{s:1:\"a\";i:155;s:1:\"b\";s:12:\"reports.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:4:{i:0;i:1;i:1;i:2;i:2;i:4;i:3;i:6;}}i:155;a:4:{s:1:\"a\";i:156;s:1:\"b\";s:24:\"reports.profit_loss.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:156;a:4:{s:1:\"a\";i:157;s:1:\"b\";s:35:\"reports.customer_profitability.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:157;a:4:{s:1:\"a\";i:158;s:1:\"b\";s:18:\"reports.taxes.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:158;a:4:{s:1:\"a\";i:159;s:1:\"b\";s:32:\"reports.suppliers_customers.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:159;a:4:{s:1:\"a\";i:160;s:1:\"b\";s:28:\"reports.customer_groups.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:160;a:4:{s:1:\"a\";i:161;s:1:\"b\";s:18:\"reports.stock.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:161;a:4:{s:1:\"a\";i:162;s:1:\"b\";s:28:\"reports.serial_tracking.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:162;a:4:{s:1:\"a\";i:163;s:1:\"b\";s:27:\"reports.serials_profit.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:163;a:4:{s:1:\"a\";i:164;s:1:\"b\";s:26:\"reports.damaged_stock.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:164;a:4:{s:1:\"a\";i:165;s:1:\"b\";s:30:\"reports.trending_products.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:165;a:4:{s:1:\"a\";i:166;s:1:\"b\";s:21:\"reports.expenses.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:166;a:4:{s:1:\"a\";i:167;s:1:\"b\";s:22:\"reports.delegates.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:167;a:4:{s:1:\"a\";i:168;s:1:\"b\";s:33:\"reports.sales_representative.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:168;a:4:{s:1:\"a\";i:169;s:1:\"b\";s:26:\"reports.sales_summary.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:4:{i:0;i:1;i:1;i:2;i:2;i:4;i:3;i:6;}}i:169;a:4:{s:1:\"a\";i:170;s:1:\"b\";s:30:\"reports.net_sales_returns.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:170;a:4:{s:1:\"a\";i:171;s:1:\"b\";s:32:\"reports.customers_net_sales.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:171;a:4:{s:1:\"a\";i:172;s:1:\"b\";s:23:\"reports.price_list.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:172;a:4:{s:1:\"a\";i:173;s:1:\"b\";s:25:\"reports.activity_log.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:173;a:4:{s:1:\"a\";i:174;s:1:\"b\";s:16:\"contracting.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:174;a:4:{s:1:\"a\";i:175;s:1:\"b\";s:27:\"notification_templates.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:175;a:4:{s:1:\"a\";i:176;s:1:\"b\";s:13:\"settings.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:176;a:4:{s:1:\"a\";i:177;s:1:\"b\";s:22:\"settings.business.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:177;a:4:{s:1:\"a\";i:178;s:1:\"b\";s:22:\"settings.branches.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:178;a:4:{s:1:\"a\";i:179;s:1:\"b\";s:22:\"settings.invoices.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:179;a:4:{s:1:\"a\";i:180;s:1:\"b\";s:32:\"settings.shipping_companies.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:180;a:4:{s:1:\"a\";i:181;s:1:\"b\";s:24:\"settings.currencies.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:181;a:4:{s:1:\"a\";i:182;s:1:\"b\";s:22:\"settings.barcodes.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:182;a:4:{s:1:\"a\";i:183;s:1:\"b\";s:30:\"settings.receipt_printers.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:183;a:4:{s:1:\"a\";i:184;s:1:\"b\";s:23:\"settings.tax_rates.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:184;a:4:{s:1:\"a\";i:185;s:1:\"b\";s:26:\"settings.subscription.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:185;a:4:{s:1:\"a\";i:186;s:1:\"b\";s:21:\"general_accounts.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:186;a:4:{s:1:\"a\";i:187;s:1:\"b\";s:35:\"general_accounts.checks_report.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:187;a:4:{s:1:\"a\";i:188;s:1:\"b\";s:41:\"general_accounts.issued_check_create.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:188;a:4:{s:1:\"a\";i:189;s:1:\"b\";s:43:\"general_accounts.received_check_create.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:189;a:4:{s:1:\"a\";i:190;s:1:\"b\";s:41:\"general_accounts.checks_transactions.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:190;a:4:{s:1:\"a\";i:191;s:1:\"b\";s:48:\"general_accounts.checks_transactions_report.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:191;a:4:{s:1:\"a\";i:192;s:1:\"b\";s:30:\"general_accounts.vouchers.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:192;a:4:{s:1:\"a\";i:193;s:1:\"b\";s:44:\"general_accounts.payment_voucher_create.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:193;a:4:{s:1:\"a\";i:194;s:1:\"b\";s:44:\"general_accounts.receipt_voucher_create.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:194;a:4:{s:1:\"a\";i:195;s:1:\"b\";s:40:\"general_accounts.treasury_statement.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:195;a:4:{s:1:\"a\";i:196;s:1:\"b\";s:36:\"general_accounts.bank_transfers.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:196;a:4:{s:1:\"a\";i:197;s:1:\"b\";s:41:\"general_accounts.bank_deposit_create.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:197;a:4:{s:1:\"a\";i:198;s:1:\"b\";s:44:\"general_accounts.bank_withdrawal_create.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:198;a:4:{s:1:\"a\";i:199;s:1:\"b\";s:36:\"general_accounts.bank_statement.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:199;a:4:{s:1:\"a\";i:200;s:1:\"b\";s:8:\"crm.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:200;a:4:{s:1:\"a\";i:201;s:1:\"b\";s:7:\"hr.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:201;a:4:{s:1:\"a\";i:202;s:1:\"b\";s:11:\"basics.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:202;a:4:{s:1:\"a\";i:203;s:1:\"b\";s:14:\"journal.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:203;a:4:{s:1:\"a\";i:204;s:1:\"b\";s:12:\"journal.post\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:204;a:4:{s:1:\"a\";i:205;s:1:\"b\";s:15:\"journal.reverse\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:205;a:4:{s:1:\"a\";i:206;s:1:\"b\";s:16:\"shipments.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:206;a:4:{s:1:\"a\";i:207;s:1:\"b\";s:24:\"sales.override_min_price\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:207;a:4:{s:1:\"a\";i:208;s:1:\"b\";s:18:\"pos.override_price\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:208;a:4:{s:1:\"a\";i:209;s:1:\"b\";s:22:\"pos.override_min_price\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:209;a:4:{s:1:\"a\";i:210;s:1:\"b\";s:15:\"contacts.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:3;}}i:210;a:4:{s:1:\"a\";i:211;s:1:\"b\";s:12:\"pos.discount\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:4:{i:0;i:1;i:1;i:2;i:2;i:3;i:3;i:4;}}i:211;a:4:{s:1:\"a\";i:212;s:1:\"b\";s:27:\"selling_price_groups.delete\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:212;a:4:{s:1:\"a\";i:213;s:1:\"b\";s:12:\"sales.import\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:213;a:4:{s:1:\"a\";i:214;s:1:\"b\";s:17:\"reports.view_cost\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:6;}}i:214;a:4:{s:1:\"a\";i:216;s:1:\"b\";s:19:\"inventory.view_cost\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:5;}}i:215;a:4:{s:1:\"a\";i:217;s:1:\"b\";s:8:\"pos.hold\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:4:{i:0;i:1;i:1;i:2;i:2;i:3;i:3;i:4;}}i:216;a:4:{s:1:\"a\";i:218;s:1:\"b\";s:9:\"pos.draft\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:4:{i:0;i:1;i:1;i:2;i:2;i:3;i:3;i:4;}}i:217;a:4:{s:1:\"a\";i:219;s:1:\"b\";s:13:\"pos.quotation\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:4:{i:0;i:1;i:1;i:2;i:2;i:3;i:3;i:4;}}i:218;a:4:{s:1:\"a\";i:220;s:1:\"b\";s:15:\"pos.credit_sale\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:219;a:4:{s:1:\"a\";i:221;s:1:\"b\";s:8:\"pos.card\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:4:{i:0;i:1;i:1;i:2;i:2;i:3;i:3;i:4;}}i:220;a:4:{s:1:\"a\";i:222;s:1:\"b\";s:14:\"sales.own.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:4:{i:0;i:1;i:1;i:2;i:2;i:3;i:3;i:4;}}i:221;a:4:{s:1:\"a\";i:223;s:1:\"b\";s:18:\"purchases.own.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:222;a:4:{s:1:\"a\";i:224;s:1:\"b\";s:22:\"representatives.delete\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:223;a:4:{s:1:\"a\";i:225;s:1:\"b\";s:12:\"users.manage\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}}s:5:\"roles\";a:6:{i:0;a:3:{s:1:\"a\";i:1;s:1:\"b\";s:21:\"مدير النظام\";s:1:\"c\";s:3:\"web\";}i:1;a:3:{s:1:\"a\";i:2;s:1:\"b\";s:5:\"admin\";s:1:\"c\";s:3:\"web\";}i:2;a:3:{s:1:\"a\";i:4;s:1:\"b\";s:15:\"مدير فرع\";s:1:\"c\";s:3:\"web\";}i:3;a:3:{s:1:\"a\";i:5;s:1:\"b\";s:17:\"أمين مخزن\";s:1:\"c\";s:3:\"web\";}i:4;a:3:{s:1:\"a\";i:6;s:1:\"b\";s:10:\"محاسب\";s:1:\"c\";s:3:\"web\";}i:5;a:3:{s:1:\"a\";i:3;s:1:\"b\";s:10:\"كاشير\";s:1:\"c\";s:3:\"web\";}}}', 1796330318),
('shrk-almstkbl-lltgar-cache-user_inertia_acl_1_v1', 'a:2:{s:5:\"roles\";a:2:{i:0;s:21:\"مدير النظام\";i:1;s:5:\"admin\";}s:11:\"permissions\";a:224:{i:0;s:14:\"dashboard.view\";i:1;s:13:\"business.view\";i:2;s:13:\"business.edit\";i:3;s:13:\"branches.view\";i:4;s:17:\"branches.view_all\";i:5;s:15:\"branches.create\";i:6;s:13:\"branches.edit\";i:7;s:15:\"branches.delete\";i:8;s:15:\"warehouses.view\";i:9;s:17:\"warehouses.create\";i:10;s:15:\"warehouses.edit\";i:11;s:17:\"warehouses.delete\";i:12;s:17:\"fiscal_years.view\";i:13;s:19:\"fiscal_years.create\";i:14;s:17:\"fiscal_years.edit\";i:15;s:18:\"fiscal_years.close\";i:16;s:10:\"users.view\";i:17;s:12:\"users.create\";i:18;s:10:\"users.edit\";i:19;s:12:\"users.delete\";i:20;s:10:\"roles.view\";i:21;s:12:\"roles.create\";i:22;s:10:\"roles.edit\";i:23;s:12:\"roles.delete\";i:24;s:15:\"currencies.view\";i:25;s:17:\"currencies.create\";i:26;s:15:\"currencies.edit\";i:27;s:10:\"taxes.view\";i:28;s:12:\"taxes.create\";i:29;s:10:\"taxes.edit\";i:30;s:20:\"payment_methods.view\";i:31;s:22:\"payment_methods.create\";i:32;s:20:\"payment_methods.edit\";i:33;s:15:\"treasuries.view\";i:34;s:17:\"treasuries.create\";i:35;s:15:\"treasuries.edit\";i:36;s:18:\"bank_accounts.view\";i:37;s:20:\"bank_accounts.create\";i:38;s:18:\"bank_accounts.edit\";i:39;s:23:\"shipping_companies.view\";i:40;s:25:\"shipping_companies.create\";i:41;s:23:\"shipping_companies.edit\";i:42;s:25:\"selling_price_groups.view\";i:43;s:27:\"selling_price_groups.create\";i:44;s:25:\"selling_price_groups.edit\";i:45;s:23:\"document_sequences.view\";i:46;s:23:\"document_sequences.edit\";i:47;s:17:\"pos_sessions.view\";i:48;s:19:\"pos_sessions.create\";i:49;s:18:\"pos_sessions.close\";i:50;s:20:\"representatives.view\";i:51;s:22:\"representatives.create\";i:52;s:20:\"representatives.edit\";i:53;s:13:\"products.view\";i:54;s:15:\"products.create\";i:55;s:13:\"products.edit\";i:56;s:15:\"products.delete\";i:57;s:12:\"serials.view\";i:58;s:21:\"serials.accept_return\";i:59;s:15:\"categories.view\";i:60;s:17:\"categories.create\";i:61;s:15:\"categories.edit\";i:62;s:17:\"categories.delete\";i:63;s:11:\"brands.view\";i:64;s:13:\"brands.create\";i:65;s:11:\"brands.edit\";i:66;s:13:\"brands.delete\";i:67;s:10:\"units.view\";i:68;s:12:\"units.create\";i:69;s:10:\"units.edit\";i:70;s:12:\"units.delete\";i:71;s:15:\"warranties.view\";i:72;s:17:\"warranties.create\";i:73;s:15:\"warranties.edit\";i:74;s:17:\"warranties.delete\";i:75;s:10:\"sales.view\";i:76;s:14:\"sales.all.view\";i:77;s:17:\"sales.create.view\";i:78;s:19:\"sales.pos_list.view\";i:79;s:14:\"sales.pos.view\";i:80;s:23:\"sales.draft_create.view\";i:81;s:22:\"sales.drafts_list.view\";i:82;s:27:\"sales.quotation_create.view\";i:83;s:26:\"sales.quotations_list.view\";i:84;s:23:\"sales.returns_list.view\";i:85;s:20:\"sales.shipments.view\";i:86;s:20:\"sales.discounts.view\";i:87;s:17:\"sales.import.view\";i:88;s:30:\"sales.purchases_and_sales.view\";i:89;s:17:\"sales.report.view\";i:90;s:29:\"sales.electronic_invoice.view\";i:91;s:32:\"sales.products_sales_report.view\";i:92;s:34:\"sales.products_returns_report.view\";i:93;s:14:\"purchases.view\";i:94;s:28:\"purchases.order_request.view\";i:95;s:19:\"purchases.list.view\";i:96;s:21:\"purchases.create.view\";i:97;s:27:\"purchases.returns_list.view\";i:98;s:27:\"purchases.items_report.view\";i:99;s:30:\"purchases.products_report.view\";i:100;s:38:\"purchases.products_returns_report.view\";i:101;s:21:\"purchases.report.view\";i:102;s:14:\"inventory.view\";i:103;s:31:\"inventory.stocktaking_cost.view\";i:104;s:31:\"inventory.stocktaking_sale.view\";i:105;s:35:\"inventory.stocktaking_no_price.view\";i:106;s:29:\"inventory.summary_report.view\";i:107;s:31:\"inventory.delivery_voucher.view\";i:108;s:32:\"inventory.receiving_voucher.view\";i:109;s:29:\"inventory.transfers_list.view\";i:110;s:30:\"inventory.transfer_create.view\";i:111;s:27:\"inventory.damaged_list.view\";i:112;s:29:\"inventory.damaged_create.view\";i:113;s:15:\"users.list.view\";i:114;s:16:\"users.roles.view\";i:115;s:26:\"users.representatives.view\";i:116;s:13:\"contacts.view\";i:117;s:23:\"contacts.suppliers.view\";i:118;s:23:\"contacts.customers.view\";i:119;s:29:\"contacts.customer_groups.view\";i:120;s:36:\"contacts.upcoming_visits_report.view\";i:121;s:20:\"contacts.import.view\";i:122;s:18:\"products.list.view\";i:123;s:20:\"products.create.view\";i:124;s:26:\"products.update_price.view\";i:125;s:26:\"products.print_labels.view\";i:126;s:24:\"products.variations.view\";i:127;s:20:\"products.import.view\";i:128;s:34:\"products.import_opening_stock.view\";i:129;s:31:\"products.add_opening_stock.view\";i:130;s:34:\"products.selling_price_groups.view\";i:131;s:19:\"products.units.view\";i:132;s:24:\"products.categories.view\";i:133;s:20:\"products.brands.view\";i:134;s:24:\"products.warranties.view\";i:135;s:18:\"manufacturing.view\";i:136;s:16:\"maintenance.view\";i:137;s:13:\"expenses.view\";i:138;s:18:\"expenses.list.view\";i:139;s:20:\"expenses.create.view\";i:140;s:24:\"expenses.categories.view\";i:141;s:17:\"cost_centers.view\";i:142;s:29:\"stock_issue_cost_centers.view\";i:143;s:21:\"stock_issue.list.view\";i:144;s:23:\"stock_issue.create.view\";i:145;s:32:\"stock_issue.account_linking.view\";i:146;s:13:\"accounts.view\";i:147;s:18:\"accounts.list.view\";i:148;s:20:\"accounts.budget.view\";i:149;s:27:\"accounts.trial_balance.view\";i:150;s:23:\"accounts.cash_flow.view\";i:151;s:32:\"accounts.collected_invoices.view\";i:152;s:15:\"accounting.view\";i:153;s:10:\"zakat.view\";i:154;s:12:\"reports.view\";i:155;s:24:\"reports.profit_loss.view\";i:156;s:35:\"reports.customer_profitability.view\";i:157;s:18:\"reports.taxes.view\";i:158;s:32:\"reports.suppliers_customers.view\";i:159;s:28:\"reports.customer_groups.view\";i:160;s:18:\"reports.stock.view\";i:161;s:28:\"reports.serial_tracking.view\";i:162;s:27:\"reports.serials_profit.view\";i:163;s:26:\"reports.damaged_stock.view\";i:164;s:30:\"reports.trending_products.view\";i:165;s:21:\"reports.expenses.view\";i:166;s:22:\"reports.delegates.view\";i:167;s:33:\"reports.sales_representative.view\";i:168;s:26:\"reports.sales_summary.view\";i:169;s:30:\"reports.net_sales_returns.view\";i:170;s:32:\"reports.customers_net_sales.view\";i:171;s:23:\"reports.price_list.view\";i:172;s:25:\"reports.activity_log.view\";i:173;s:16:\"contracting.view\";i:174;s:27:\"notification_templates.view\";i:175;s:13:\"settings.view\";i:176;s:22:\"settings.business.view\";i:177;s:22:\"settings.branches.view\";i:178;s:22:\"settings.invoices.view\";i:179;s:32:\"settings.shipping_companies.view\";i:180;s:24:\"settings.currencies.view\";i:181;s:22:\"settings.barcodes.view\";i:182;s:30:\"settings.receipt_printers.view\";i:183;s:23:\"settings.tax_rates.view\";i:184;s:26:\"settings.subscription.view\";i:185;s:21:\"general_accounts.view\";i:186;s:35:\"general_accounts.checks_report.view\";i:187;s:41:\"general_accounts.issued_check_create.view\";i:188;s:43:\"general_accounts.received_check_create.view\";i:189;s:41:\"general_accounts.checks_transactions.view\";i:190;s:48:\"general_accounts.checks_transactions_report.view\";i:191;s:30:\"general_accounts.vouchers.view\";i:192;s:44:\"general_accounts.payment_voucher_create.view\";i:193;s:44:\"general_accounts.receipt_voucher_create.view\";i:194;s:40:\"general_accounts.treasury_statement.view\";i:195;s:36:\"general_accounts.bank_transfers.view\";i:196;s:41:\"general_accounts.bank_deposit_create.view\";i:197;s:44:\"general_accounts.bank_withdrawal_create.view\";i:198;s:36:\"general_accounts.bank_statement.view\";i:199;s:8:\"crm.view\";i:200;s:7:\"hr.view\";i:201;s:11:\"basics.view\";i:202;s:14:\"journal.create\";i:203;s:12:\"journal.post\";i:204;s:15:\"journal.reverse\";i:205;s:16:\"shipments.create\";i:206;s:24:\"sales.override_min_price\";i:207;s:18:\"pos.override_price\";i:208;s:22:\"pos.override_min_price\";i:209;s:15:\"contacts.create\";i:210;s:12:\"pos.discount\";i:211;s:27:\"selling_price_groups.delete\";i:212;s:12:\"sales.import\";i:213;s:17:\"reports.view_cost\";i:214;s:19:\"inventory.view_cost\";i:215;s:8:\"pos.hold\";i:216;s:9:\"pos.draft\";i:217;s:13:\"pos.quotation\";i:218;s:15:\"pos.credit_sale\";i:219;s:8:\"pos.card\";i:220;s:14:\"sales.own.view\";i:221;s:18:\"purchases.own.view\";i:222;s:22:\"representatives.delete\";i:223;s:12:\"users.manage\";}}', 1796053731),
('shrk-almstkbl-lltgar-cache-user_inertia_acl_1_v11', 'a:2:{s:5:\"roles\";a:2:{i:0;s:21:\"مدير النظام\";i:1;s:5:\"admin\";}s:11:\"permissions\";a:224:{i:0;s:14:\"dashboard.view\";i:1;s:13:\"business.view\";i:2;s:13:\"business.edit\";i:3;s:13:\"branches.view\";i:4;s:17:\"branches.view_all\";i:5;s:15:\"branches.create\";i:6;s:13:\"branches.edit\";i:7;s:15:\"branches.delete\";i:8;s:15:\"warehouses.view\";i:9;s:17:\"warehouses.create\";i:10;s:15:\"warehouses.edit\";i:11;s:17:\"warehouses.delete\";i:12;s:17:\"fiscal_years.view\";i:13;s:19:\"fiscal_years.create\";i:14;s:17:\"fiscal_years.edit\";i:15;s:18:\"fiscal_years.close\";i:16;s:10:\"users.view\";i:17;s:12:\"users.create\";i:18;s:10:\"users.edit\";i:19;s:12:\"users.delete\";i:20;s:10:\"roles.view\";i:21;s:12:\"roles.create\";i:22;s:10:\"roles.edit\";i:23;s:12:\"roles.delete\";i:24;s:15:\"currencies.view\";i:25;s:17:\"currencies.create\";i:26;s:15:\"currencies.edit\";i:27;s:10:\"taxes.view\";i:28;s:12:\"taxes.create\";i:29;s:10:\"taxes.edit\";i:30;s:20:\"payment_methods.view\";i:31;s:22:\"payment_methods.create\";i:32;s:20:\"payment_methods.edit\";i:33;s:15:\"treasuries.view\";i:34;s:17:\"treasuries.create\";i:35;s:15:\"treasuries.edit\";i:36;s:18:\"bank_accounts.view\";i:37;s:20:\"bank_accounts.create\";i:38;s:18:\"bank_accounts.edit\";i:39;s:23:\"shipping_companies.view\";i:40;s:25:\"shipping_companies.create\";i:41;s:23:\"shipping_companies.edit\";i:42;s:25:\"selling_price_groups.view\";i:43;s:27:\"selling_price_groups.create\";i:44;s:25:\"selling_price_groups.edit\";i:45;s:23:\"document_sequences.view\";i:46;s:23:\"document_sequences.edit\";i:47;s:17:\"pos_sessions.view\";i:48;s:19:\"pos_sessions.create\";i:49;s:18:\"pos_sessions.close\";i:50;s:20:\"representatives.view\";i:51;s:22:\"representatives.create\";i:52;s:20:\"representatives.edit\";i:53;s:13:\"products.view\";i:54;s:15:\"products.create\";i:55;s:13:\"products.edit\";i:56;s:15:\"products.delete\";i:57;s:12:\"serials.view\";i:58;s:21:\"serials.accept_return\";i:59;s:15:\"categories.view\";i:60;s:17:\"categories.create\";i:61;s:15:\"categories.edit\";i:62;s:17:\"categories.delete\";i:63;s:11:\"brands.view\";i:64;s:13:\"brands.create\";i:65;s:11:\"brands.edit\";i:66;s:13:\"brands.delete\";i:67;s:10:\"units.view\";i:68;s:12:\"units.create\";i:69;s:10:\"units.edit\";i:70;s:12:\"units.delete\";i:71;s:15:\"warranties.view\";i:72;s:17:\"warranties.create\";i:73;s:15:\"warranties.edit\";i:74;s:17:\"warranties.delete\";i:75;s:10:\"sales.view\";i:76;s:14:\"sales.all.view\";i:77;s:17:\"sales.create.view\";i:78;s:19:\"sales.pos_list.view\";i:79;s:14:\"sales.pos.view\";i:80;s:23:\"sales.draft_create.view\";i:81;s:22:\"sales.drafts_list.view\";i:82;s:27:\"sales.quotation_create.view\";i:83;s:26:\"sales.quotations_list.view\";i:84;s:23:\"sales.returns_list.view\";i:85;s:20:\"sales.shipments.view\";i:86;s:20:\"sales.discounts.view\";i:87;s:17:\"sales.import.view\";i:88;s:30:\"sales.purchases_and_sales.view\";i:89;s:17:\"sales.report.view\";i:90;s:29:\"sales.electronic_invoice.view\";i:91;s:32:\"sales.products_sales_report.view\";i:92;s:34:\"sales.products_returns_report.view\";i:93;s:14:\"purchases.view\";i:94;s:28:\"purchases.order_request.view\";i:95;s:19:\"purchases.list.view\";i:96;s:21:\"purchases.create.view\";i:97;s:27:\"purchases.returns_list.view\";i:98;s:27:\"purchases.items_report.view\";i:99;s:30:\"purchases.products_report.view\";i:100;s:38:\"purchases.products_returns_report.view\";i:101;s:21:\"purchases.report.view\";i:102;s:14:\"inventory.view\";i:103;s:31:\"inventory.stocktaking_cost.view\";i:104;s:31:\"inventory.stocktaking_sale.view\";i:105;s:35:\"inventory.stocktaking_no_price.view\";i:106;s:29:\"inventory.summary_report.view\";i:107;s:31:\"inventory.delivery_voucher.view\";i:108;s:32:\"inventory.receiving_voucher.view\";i:109;s:29:\"inventory.transfers_list.view\";i:110;s:30:\"inventory.transfer_create.view\";i:111;s:27:\"inventory.damaged_list.view\";i:112;s:29:\"inventory.damaged_create.view\";i:113;s:15:\"users.list.view\";i:114;s:16:\"users.roles.view\";i:115;s:26:\"users.representatives.view\";i:116;s:13:\"contacts.view\";i:117;s:23:\"contacts.suppliers.view\";i:118;s:23:\"contacts.customers.view\";i:119;s:29:\"contacts.customer_groups.view\";i:120;s:36:\"contacts.upcoming_visits_report.view\";i:121;s:20:\"contacts.import.view\";i:122;s:18:\"products.list.view\";i:123;s:20:\"products.create.view\";i:124;s:26:\"products.update_price.view\";i:125;s:26:\"products.print_labels.view\";i:126;s:24:\"products.variations.view\";i:127;s:20:\"products.import.view\";i:128;s:34:\"products.import_opening_stock.view\";i:129;s:31:\"products.add_opening_stock.view\";i:130;s:34:\"products.selling_price_groups.view\";i:131;s:19:\"products.units.view\";i:132;s:24:\"products.categories.view\";i:133;s:20:\"products.brands.view\";i:134;s:24:\"products.warranties.view\";i:135;s:18:\"manufacturing.view\";i:136;s:16:\"maintenance.view\";i:137;s:13:\"expenses.view\";i:138;s:18:\"expenses.list.view\";i:139;s:20:\"expenses.create.view\";i:140;s:24:\"expenses.categories.view\";i:141;s:17:\"cost_centers.view\";i:142;s:29:\"stock_issue_cost_centers.view\";i:143;s:21:\"stock_issue.list.view\";i:144;s:23:\"stock_issue.create.view\";i:145;s:32:\"stock_issue.account_linking.view\";i:146;s:13:\"accounts.view\";i:147;s:18:\"accounts.list.view\";i:148;s:20:\"accounts.budget.view\";i:149;s:27:\"accounts.trial_balance.view\";i:150;s:23:\"accounts.cash_flow.view\";i:151;s:32:\"accounts.collected_invoices.view\";i:152;s:15:\"accounting.view\";i:153;s:10:\"zakat.view\";i:154;s:12:\"reports.view\";i:155;s:24:\"reports.profit_loss.view\";i:156;s:35:\"reports.customer_profitability.view\";i:157;s:18:\"reports.taxes.view\";i:158;s:32:\"reports.suppliers_customers.view\";i:159;s:28:\"reports.customer_groups.view\";i:160;s:18:\"reports.stock.view\";i:161;s:28:\"reports.serial_tracking.view\";i:162;s:27:\"reports.serials_profit.view\";i:163;s:26:\"reports.damaged_stock.view\";i:164;s:30:\"reports.trending_products.view\";i:165;s:21:\"reports.expenses.view\";i:166;s:22:\"reports.delegates.view\";i:167;s:33:\"reports.sales_representative.view\";i:168;s:26:\"reports.sales_summary.view\";i:169;s:30:\"reports.net_sales_returns.view\";i:170;s:32:\"reports.customers_net_sales.view\";i:171;s:23:\"reports.price_list.view\";i:172;s:25:\"reports.activity_log.view\";i:173;s:16:\"contracting.view\";i:174;s:27:\"notification_templates.view\";i:175;s:13:\"settings.view\";i:176;s:22:\"settings.business.view\";i:177;s:22:\"settings.branches.view\";i:178;s:22:\"settings.invoices.view\";i:179;s:32:\"settings.shipping_companies.view\";i:180;s:24:\"settings.currencies.view\";i:181;s:22:\"settings.barcodes.view\";i:182;s:30:\"settings.receipt_printers.view\";i:183;s:23:\"settings.tax_rates.view\";i:184;s:26:\"settings.subscription.view\";i:185;s:21:\"general_accounts.view\";i:186;s:35:\"general_accounts.checks_report.view\";i:187;s:41:\"general_accounts.issued_check_create.view\";i:188;s:43:\"general_accounts.received_check_create.view\";i:189;s:41:\"general_accounts.checks_transactions.view\";i:190;s:48:\"general_accounts.checks_transactions_report.view\";i:191;s:30:\"general_accounts.vouchers.view\";i:192;s:44:\"general_accounts.payment_voucher_create.view\";i:193;s:44:\"general_accounts.receipt_voucher_create.view\";i:194;s:40:\"general_accounts.treasury_statement.view\";i:195;s:36:\"general_accounts.bank_transfers.view\";i:196;s:41:\"general_accounts.bank_deposit_create.view\";i:197;s:44:\"general_accounts.bank_withdrawal_create.view\";i:198;s:36:\"general_accounts.bank_statement.view\";i:199;s:8:\"crm.view\";i:200;s:7:\"hr.view\";i:201;s:11:\"basics.view\";i:202;s:14:\"journal.create\";i:203;s:12:\"journal.post\";i:204;s:15:\"journal.reverse\";i:205;s:16:\"shipments.create\";i:206;s:24:\"sales.override_min_price\";i:207;s:18:\"pos.override_price\";i:208;s:22:\"pos.override_min_price\";i:209;s:15:\"contacts.create\";i:210;s:12:\"pos.discount\";i:211;s:27:\"selling_price_groups.delete\";i:212;s:12:\"sales.import\";i:213;s:17:\"reports.view_cost\";i:214;s:19:\"inventory.view_cost\";i:215;s:8:\"pos.hold\";i:216;s:9:\"pos.draft\";i:217;s:13:\"pos.quotation\";i:218;s:15:\"pos.credit_sale\";i:219;s:8:\"pos.card\";i:220;s:14:\"sales.own.view\";i:221;s:18:\"purchases.own.view\";i:222;s:22:\"representatives.delete\";i:223;s:12:\"users.manage\";}}', 1796247172);
INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
('shrk-almstkbl-lltgar-cache-user_inertia_acl_1_v3', 'a:2:{s:5:\"roles\";a:2:{i:0;s:21:\"مدير النظام\";i:1;s:5:\"admin\";}s:11:\"permissions\";a:224:{i:0;s:14:\"dashboard.view\";i:1;s:13:\"business.view\";i:2;s:13:\"business.edit\";i:3;s:13:\"branches.view\";i:4;s:17:\"branches.view_all\";i:5;s:15:\"branches.create\";i:6;s:13:\"branches.edit\";i:7;s:15:\"branches.delete\";i:8;s:15:\"warehouses.view\";i:9;s:17:\"warehouses.create\";i:10;s:15:\"warehouses.edit\";i:11;s:17:\"warehouses.delete\";i:12;s:17:\"fiscal_years.view\";i:13;s:19:\"fiscal_years.create\";i:14;s:17:\"fiscal_years.edit\";i:15;s:18:\"fiscal_years.close\";i:16;s:10:\"users.view\";i:17;s:12:\"users.create\";i:18;s:10:\"users.edit\";i:19;s:12:\"users.delete\";i:20;s:10:\"roles.view\";i:21;s:12:\"roles.create\";i:22;s:10:\"roles.edit\";i:23;s:12:\"roles.delete\";i:24;s:15:\"currencies.view\";i:25;s:17:\"currencies.create\";i:26;s:15:\"currencies.edit\";i:27;s:10:\"taxes.view\";i:28;s:12:\"taxes.create\";i:29;s:10:\"taxes.edit\";i:30;s:20:\"payment_methods.view\";i:31;s:22:\"payment_methods.create\";i:32;s:20:\"payment_methods.edit\";i:33;s:15:\"treasuries.view\";i:34;s:17:\"treasuries.create\";i:35;s:15:\"treasuries.edit\";i:36;s:18:\"bank_accounts.view\";i:37;s:20:\"bank_accounts.create\";i:38;s:18:\"bank_accounts.edit\";i:39;s:23:\"shipping_companies.view\";i:40;s:25:\"shipping_companies.create\";i:41;s:23:\"shipping_companies.edit\";i:42;s:25:\"selling_price_groups.view\";i:43;s:27:\"selling_price_groups.create\";i:44;s:25:\"selling_price_groups.edit\";i:45;s:23:\"document_sequences.view\";i:46;s:23:\"document_sequences.edit\";i:47;s:17:\"pos_sessions.view\";i:48;s:19:\"pos_sessions.create\";i:49;s:18:\"pos_sessions.close\";i:50;s:20:\"representatives.view\";i:51;s:22:\"representatives.create\";i:52;s:20:\"representatives.edit\";i:53;s:13:\"products.view\";i:54;s:15:\"products.create\";i:55;s:13:\"products.edit\";i:56;s:15:\"products.delete\";i:57;s:12:\"serials.view\";i:58;s:21:\"serials.accept_return\";i:59;s:15:\"categories.view\";i:60;s:17:\"categories.create\";i:61;s:15:\"categories.edit\";i:62;s:17:\"categories.delete\";i:63;s:11:\"brands.view\";i:64;s:13:\"brands.create\";i:65;s:11:\"brands.edit\";i:66;s:13:\"brands.delete\";i:67;s:10:\"units.view\";i:68;s:12:\"units.create\";i:69;s:10:\"units.edit\";i:70;s:12:\"units.delete\";i:71;s:15:\"warranties.view\";i:72;s:17:\"warranties.create\";i:73;s:15:\"warranties.edit\";i:74;s:17:\"warranties.delete\";i:75;s:10:\"sales.view\";i:76;s:14:\"sales.all.view\";i:77;s:17:\"sales.create.view\";i:78;s:19:\"sales.pos_list.view\";i:79;s:14:\"sales.pos.view\";i:80;s:23:\"sales.draft_create.view\";i:81;s:22:\"sales.drafts_list.view\";i:82;s:27:\"sales.quotation_create.view\";i:83;s:26:\"sales.quotations_list.view\";i:84;s:23:\"sales.returns_list.view\";i:85;s:20:\"sales.shipments.view\";i:86;s:20:\"sales.discounts.view\";i:87;s:17:\"sales.import.view\";i:88;s:30:\"sales.purchases_and_sales.view\";i:89;s:17:\"sales.report.view\";i:90;s:29:\"sales.electronic_invoice.view\";i:91;s:32:\"sales.products_sales_report.view\";i:92;s:34:\"sales.products_returns_report.view\";i:93;s:14:\"purchases.view\";i:94;s:28:\"purchases.order_request.view\";i:95;s:19:\"purchases.list.view\";i:96;s:21:\"purchases.create.view\";i:97;s:27:\"purchases.returns_list.view\";i:98;s:27:\"purchases.items_report.view\";i:99;s:30:\"purchases.products_report.view\";i:100;s:38:\"purchases.products_returns_report.view\";i:101;s:21:\"purchases.report.view\";i:102;s:14:\"inventory.view\";i:103;s:31:\"inventory.stocktaking_cost.view\";i:104;s:31:\"inventory.stocktaking_sale.view\";i:105;s:35:\"inventory.stocktaking_no_price.view\";i:106;s:29:\"inventory.summary_report.view\";i:107;s:31:\"inventory.delivery_voucher.view\";i:108;s:32:\"inventory.receiving_voucher.view\";i:109;s:29:\"inventory.transfers_list.view\";i:110;s:30:\"inventory.transfer_create.view\";i:111;s:27:\"inventory.damaged_list.view\";i:112;s:29:\"inventory.damaged_create.view\";i:113;s:15:\"users.list.view\";i:114;s:16:\"users.roles.view\";i:115;s:26:\"users.representatives.view\";i:116;s:13:\"contacts.view\";i:117;s:23:\"contacts.suppliers.view\";i:118;s:23:\"contacts.customers.view\";i:119;s:29:\"contacts.customer_groups.view\";i:120;s:36:\"contacts.upcoming_visits_report.view\";i:121;s:20:\"contacts.import.view\";i:122;s:18:\"products.list.view\";i:123;s:20:\"products.create.view\";i:124;s:26:\"products.update_price.view\";i:125;s:26:\"products.print_labels.view\";i:126;s:24:\"products.variations.view\";i:127;s:20:\"products.import.view\";i:128;s:34:\"products.import_opening_stock.view\";i:129;s:31:\"products.add_opening_stock.view\";i:130;s:34:\"products.selling_price_groups.view\";i:131;s:19:\"products.units.view\";i:132;s:24:\"products.categories.view\";i:133;s:20:\"products.brands.view\";i:134;s:24:\"products.warranties.view\";i:135;s:18:\"manufacturing.view\";i:136;s:16:\"maintenance.view\";i:137;s:13:\"expenses.view\";i:138;s:18:\"expenses.list.view\";i:139;s:20:\"expenses.create.view\";i:140;s:24:\"expenses.categories.view\";i:141;s:17:\"cost_centers.view\";i:142;s:29:\"stock_issue_cost_centers.view\";i:143;s:21:\"stock_issue.list.view\";i:144;s:23:\"stock_issue.create.view\";i:145;s:32:\"stock_issue.account_linking.view\";i:146;s:13:\"accounts.view\";i:147;s:18:\"accounts.list.view\";i:148;s:20:\"accounts.budget.view\";i:149;s:27:\"accounts.trial_balance.view\";i:150;s:23:\"accounts.cash_flow.view\";i:151;s:32:\"accounts.collected_invoices.view\";i:152;s:15:\"accounting.view\";i:153;s:10:\"zakat.view\";i:154;s:12:\"reports.view\";i:155;s:24:\"reports.profit_loss.view\";i:156;s:35:\"reports.customer_profitability.view\";i:157;s:18:\"reports.taxes.view\";i:158;s:32:\"reports.suppliers_customers.view\";i:159;s:28:\"reports.customer_groups.view\";i:160;s:18:\"reports.stock.view\";i:161;s:28:\"reports.serial_tracking.view\";i:162;s:27:\"reports.serials_profit.view\";i:163;s:26:\"reports.damaged_stock.view\";i:164;s:30:\"reports.trending_products.view\";i:165;s:21:\"reports.expenses.view\";i:166;s:22:\"reports.delegates.view\";i:167;s:33:\"reports.sales_representative.view\";i:168;s:26:\"reports.sales_summary.view\";i:169;s:30:\"reports.net_sales_returns.view\";i:170;s:32:\"reports.customers_net_sales.view\";i:171;s:23:\"reports.price_list.view\";i:172;s:25:\"reports.activity_log.view\";i:173;s:16:\"contracting.view\";i:174;s:27:\"notification_templates.view\";i:175;s:13:\"settings.view\";i:176;s:22:\"settings.business.view\";i:177;s:22:\"settings.branches.view\";i:178;s:22:\"settings.invoices.view\";i:179;s:32:\"settings.shipping_companies.view\";i:180;s:24:\"settings.currencies.view\";i:181;s:22:\"settings.barcodes.view\";i:182;s:30:\"settings.receipt_printers.view\";i:183;s:23:\"settings.tax_rates.view\";i:184;s:26:\"settings.subscription.view\";i:185;s:21:\"general_accounts.view\";i:186;s:35:\"general_accounts.checks_report.view\";i:187;s:41:\"general_accounts.issued_check_create.view\";i:188;s:43:\"general_accounts.received_check_create.view\";i:189;s:41:\"general_accounts.checks_transactions.view\";i:190;s:48:\"general_accounts.checks_transactions_report.view\";i:191;s:30:\"general_accounts.vouchers.view\";i:192;s:44:\"general_accounts.payment_voucher_create.view\";i:193;s:44:\"general_accounts.receipt_voucher_create.view\";i:194;s:40:\"general_accounts.treasury_statement.view\";i:195;s:36:\"general_accounts.bank_transfers.view\";i:196;s:41:\"general_accounts.bank_deposit_create.view\";i:197;s:44:\"general_accounts.bank_withdrawal_create.view\";i:198;s:36:\"general_accounts.bank_statement.view\";i:199;s:8:\"crm.view\";i:200;s:7:\"hr.view\";i:201;s:11:\"basics.view\";i:202;s:14:\"journal.create\";i:203;s:12:\"journal.post\";i:204;s:15:\"journal.reverse\";i:205;s:16:\"shipments.create\";i:206;s:24:\"sales.override_min_price\";i:207;s:18:\"pos.override_price\";i:208;s:22:\"pos.override_min_price\";i:209;s:15:\"contacts.create\";i:210;s:12:\"pos.discount\";i:211;s:27:\"selling_price_groups.delete\";i:212;s:12:\"sales.import\";i:213;s:17:\"reports.view_cost\";i:214;s:19:\"inventory.view_cost\";i:215;s:8:\"pos.hold\";i:216;s:9:\"pos.draft\";i:217;s:13:\"pos.quotation\";i:218;s:15:\"pos.credit_sale\";i:219;s:8:\"pos.card\";i:220;s:14:\"sales.own.view\";i:221;s:18:\"purchases.own.view\";i:222;s:22:\"representatives.delete\";i:223;s:12:\"users.manage\";}}', 1796053763),
('shrk-almstkbl-lltgar-cache-user_inertia_acl_1_v5', 'a:2:{s:5:\"roles\";a:2:{i:0;s:21:\"مدير النظام\";i:1;s:5:\"admin\";}s:11:\"permissions\";a:224:{i:0;s:14:\"dashboard.view\";i:1;s:13:\"business.view\";i:2;s:13:\"business.edit\";i:3;s:13:\"branches.view\";i:4;s:17:\"branches.view_all\";i:5;s:15:\"branches.create\";i:6;s:13:\"branches.edit\";i:7;s:15:\"branches.delete\";i:8;s:15:\"warehouses.view\";i:9;s:17:\"warehouses.create\";i:10;s:15:\"warehouses.edit\";i:11;s:17:\"warehouses.delete\";i:12;s:17:\"fiscal_years.view\";i:13;s:19:\"fiscal_years.create\";i:14;s:17:\"fiscal_years.edit\";i:15;s:18:\"fiscal_years.close\";i:16;s:10:\"users.view\";i:17;s:12:\"users.create\";i:18;s:10:\"users.edit\";i:19;s:12:\"users.delete\";i:20;s:10:\"roles.view\";i:21;s:12:\"roles.create\";i:22;s:10:\"roles.edit\";i:23;s:12:\"roles.delete\";i:24;s:15:\"currencies.view\";i:25;s:17:\"currencies.create\";i:26;s:15:\"currencies.edit\";i:27;s:10:\"taxes.view\";i:28;s:12:\"taxes.create\";i:29;s:10:\"taxes.edit\";i:30;s:20:\"payment_methods.view\";i:31;s:22:\"payment_methods.create\";i:32;s:20:\"payment_methods.edit\";i:33;s:15:\"treasuries.view\";i:34;s:17:\"treasuries.create\";i:35;s:15:\"treasuries.edit\";i:36;s:18:\"bank_accounts.view\";i:37;s:20:\"bank_accounts.create\";i:38;s:18:\"bank_accounts.edit\";i:39;s:23:\"shipping_companies.view\";i:40;s:25:\"shipping_companies.create\";i:41;s:23:\"shipping_companies.edit\";i:42;s:25:\"selling_price_groups.view\";i:43;s:27:\"selling_price_groups.create\";i:44;s:25:\"selling_price_groups.edit\";i:45;s:23:\"document_sequences.view\";i:46;s:23:\"document_sequences.edit\";i:47;s:17:\"pos_sessions.view\";i:48;s:19:\"pos_sessions.create\";i:49;s:18:\"pos_sessions.close\";i:50;s:20:\"representatives.view\";i:51;s:22:\"representatives.create\";i:52;s:20:\"representatives.edit\";i:53;s:13:\"products.view\";i:54;s:15:\"products.create\";i:55;s:13:\"products.edit\";i:56;s:15:\"products.delete\";i:57;s:12:\"serials.view\";i:58;s:21:\"serials.accept_return\";i:59;s:15:\"categories.view\";i:60;s:17:\"categories.create\";i:61;s:15:\"categories.edit\";i:62;s:17:\"categories.delete\";i:63;s:11:\"brands.view\";i:64;s:13:\"brands.create\";i:65;s:11:\"brands.edit\";i:66;s:13:\"brands.delete\";i:67;s:10:\"units.view\";i:68;s:12:\"units.create\";i:69;s:10:\"units.edit\";i:70;s:12:\"units.delete\";i:71;s:15:\"warranties.view\";i:72;s:17:\"warranties.create\";i:73;s:15:\"warranties.edit\";i:74;s:17:\"warranties.delete\";i:75;s:10:\"sales.view\";i:76;s:14:\"sales.all.view\";i:77;s:17:\"sales.create.view\";i:78;s:19:\"sales.pos_list.view\";i:79;s:14:\"sales.pos.view\";i:80;s:23:\"sales.draft_create.view\";i:81;s:22:\"sales.drafts_list.view\";i:82;s:27:\"sales.quotation_create.view\";i:83;s:26:\"sales.quotations_list.view\";i:84;s:23:\"sales.returns_list.view\";i:85;s:20:\"sales.shipments.view\";i:86;s:20:\"sales.discounts.view\";i:87;s:17:\"sales.import.view\";i:88;s:30:\"sales.purchases_and_sales.view\";i:89;s:17:\"sales.report.view\";i:90;s:29:\"sales.electronic_invoice.view\";i:91;s:32:\"sales.products_sales_report.view\";i:92;s:34:\"sales.products_returns_report.view\";i:93;s:14:\"purchases.view\";i:94;s:28:\"purchases.order_request.view\";i:95;s:19:\"purchases.list.view\";i:96;s:21:\"purchases.create.view\";i:97;s:27:\"purchases.returns_list.view\";i:98;s:27:\"purchases.items_report.view\";i:99;s:30:\"purchases.products_report.view\";i:100;s:38:\"purchases.products_returns_report.view\";i:101;s:21:\"purchases.report.view\";i:102;s:14:\"inventory.view\";i:103;s:31:\"inventory.stocktaking_cost.view\";i:104;s:31:\"inventory.stocktaking_sale.view\";i:105;s:35:\"inventory.stocktaking_no_price.view\";i:106;s:29:\"inventory.summary_report.view\";i:107;s:31:\"inventory.delivery_voucher.view\";i:108;s:32:\"inventory.receiving_voucher.view\";i:109;s:29:\"inventory.transfers_list.view\";i:110;s:30:\"inventory.transfer_create.view\";i:111;s:27:\"inventory.damaged_list.view\";i:112;s:29:\"inventory.damaged_create.view\";i:113;s:15:\"users.list.view\";i:114;s:16:\"users.roles.view\";i:115;s:26:\"users.representatives.view\";i:116;s:13:\"contacts.view\";i:117;s:23:\"contacts.suppliers.view\";i:118;s:23:\"contacts.customers.view\";i:119;s:29:\"contacts.customer_groups.view\";i:120;s:36:\"contacts.upcoming_visits_report.view\";i:121;s:20:\"contacts.import.view\";i:122;s:18:\"products.list.view\";i:123;s:20:\"products.create.view\";i:124;s:26:\"products.update_price.view\";i:125;s:26:\"products.print_labels.view\";i:126;s:24:\"products.variations.view\";i:127;s:20:\"products.import.view\";i:128;s:34:\"products.import_opening_stock.view\";i:129;s:31:\"products.add_opening_stock.view\";i:130;s:34:\"products.selling_price_groups.view\";i:131;s:19:\"products.units.view\";i:132;s:24:\"products.categories.view\";i:133;s:20:\"products.brands.view\";i:134;s:24:\"products.warranties.view\";i:135;s:18:\"manufacturing.view\";i:136;s:16:\"maintenance.view\";i:137;s:13:\"expenses.view\";i:138;s:18:\"expenses.list.view\";i:139;s:20:\"expenses.create.view\";i:140;s:24:\"expenses.categories.view\";i:141;s:17:\"cost_centers.view\";i:142;s:29:\"stock_issue_cost_centers.view\";i:143;s:21:\"stock_issue.list.view\";i:144;s:23:\"stock_issue.create.view\";i:145;s:32:\"stock_issue.account_linking.view\";i:146;s:13:\"accounts.view\";i:147;s:18:\"accounts.list.view\";i:148;s:20:\"accounts.budget.view\";i:149;s:27:\"accounts.trial_balance.view\";i:150;s:23:\"accounts.cash_flow.view\";i:151;s:32:\"accounts.collected_invoices.view\";i:152;s:15:\"accounting.view\";i:153;s:10:\"zakat.view\";i:154;s:12:\"reports.view\";i:155;s:24:\"reports.profit_loss.view\";i:156;s:35:\"reports.customer_profitability.view\";i:157;s:18:\"reports.taxes.view\";i:158;s:32:\"reports.suppliers_customers.view\";i:159;s:28:\"reports.customer_groups.view\";i:160;s:18:\"reports.stock.view\";i:161;s:28:\"reports.serial_tracking.view\";i:162;s:27:\"reports.serials_profit.view\";i:163;s:26:\"reports.damaged_stock.view\";i:164;s:30:\"reports.trending_products.view\";i:165;s:21:\"reports.expenses.view\";i:166;s:22:\"reports.delegates.view\";i:167;s:33:\"reports.sales_representative.view\";i:168;s:26:\"reports.sales_summary.view\";i:169;s:30:\"reports.net_sales_returns.view\";i:170;s:32:\"reports.customers_net_sales.view\";i:171;s:23:\"reports.price_list.view\";i:172;s:25:\"reports.activity_log.view\";i:173;s:16:\"contracting.view\";i:174;s:27:\"notification_templates.view\";i:175;s:13:\"settings.view\";i:176;s:22:\"settings.business.view\";i:177;s:22:\"settings.branches.view\";i:178;s:22:\"settings.invoices.view\";i:179;s:32:\"settings.shipping_companies.view\";i:180;s:24:\"settings.currencies.view\";i:181;s:22:\"settings.barcodes.view\";i:182;s:30:\"settings.receipt_printers.view\";i:183;s:23:\"settings.tax_rates.view\";i:184;s:26:\"settings.subscription.view\";i:185;s:21:\"general_accounts.view\";i:186;s:35:\"general_accounts.checks_report.view\";i:187;s:41:\"general_accounts.issued_check_create.view\";i:188;s:43:\"general_accounts.received_check_create.view\";i:189;s:41:\"general_accounts.checks_transactions.view\";i:190;s:48:\"general_accounts.checks_transactions_report.view\";i:191;s:30:\"general_accounts.vouchers.view\";i:192;s:44:\"general_accounts.payment_voucher_create.view\";i:193;s:44:\"general_accounts.receipt_voucher_create.view\";i:194;s:40:\"general_accounts.treasury_statement.view\";i:195;s:36:\"general_accounts.bank_transfers.view\";i:196;s:41:\"general_accounts.bank_deposit_create.view\";i:197;s:44:\"general_accounts.bank_withdrawal_create.view\";i:198;s:36:\"general_accounts.bank_statement.view\";i:199;s:8:\"crm.view\";i:200;s:7:\"hr.view\";i:201;s:11:\"basics.view\";i:202;s:14:\"journal.create\";i:203;s:12:\"journal.post\";i:204;s:15:\"journal.reverse\";i:205;s:16:\"shipments.create\";i:206;s:24:\"sales.override_min_price\";i:207;s:18:\"pos.override_price\";i:208;s:22:\"pos.override_min_price\";i:209;s:15:\"contacts.create\";i:210;s:12:\"pos.discount\";i:211;s:27:\"selling_price_groups.delete\";i:212;s:12:\"sales.import\";i:213;s:17:\"reports.view_cost\";i:214;s:19:\"inventory.view_cost\";i:215;s:8:\"pos.hold\";i:216;s:9:\"pos.draft\";i:217;s:13:\"pos.quotation\";i:218;s:15:\"pos.credit_sale\";i:219;s:8:\"pos.card\";i:220;s:14:\"sales.own.view\";i:221;s:18:\"purchases.own.view\";i:222;s:22:\"representatives.delete\";i:223;s:12:\"users.manage\";}}', 1796053808),
('shrk-almstkbl-lltgar-cache-user_inertia_acl_1_v7', 'a:2:{s:5:\"roles\";a:2:{i:0;s:21:\"مدير النظام\";i:1;s:5:\"admin\";}s:11:\"permissions\";a:224:{i:0;s:14:\"dashboard.view\";i:1;s:13:\"business.view\";i:2;s:13:\"business.edit\";i:3;s:13:\"branches.view\";i:4;s:17:\"branches.view_all\";i:5;s:15:\"branches.create\";i:6;s:13:\"branches.edit\";i:7;s:15:\"branches.delete\";i:8;s:15:\"warehouses.view\";i:9;s:17:\"warehouses.create\";i:10;s:15:\"warehouses.edit\";i:11;s:17:\"warehouses.delete\";i:12;s:17:\"fiscal_years.view\";i:13;s:19:\"fiscal_years.create\";i:14;s:17:\"fiscal_years.edit\";i:15;s:18:\"fiscal_years.close\";i:16;s:10:\"users.view\";i:17;s:12:\"users.create\";i:18;s:10:\"users.edit\";i:19;s:12:\"users.delete\";i:20;s:10:\"roles.view\";i:21;s:12:\"roles.create\";i:22;s:10:\"roles.edit\";i:23;s:12:\"roles.delete\";i:24;s:15:\"currencies.view\";i:25;s:17:\"currencies.create\";i:26;s:15:\"currencies.edit\";i:27;s:10:\"taxes.view\";i:28;s:12:\"taxes.create\";i:29;s:10:\"taxes.edit\";i:30;s:20:\"payment_methods.view\";i:31;s:22:\"payment_methods.create\";i:32;s:20:\"payment_methods.edit\";i:33;s:15:\"treasuries.view\";i:34;s:17:\"treasuries.create\";i:35;s:15:\"treasuries.edit\";i:36;s:18:\"bank_accounts.view\";i:37;s:20:\"bank_accounts.create\";i:38;s:18:\"bank_accounts.edit\";i:39;s:23:\"shipping_companies.view\";i:40;s:25:\"shipping_companies.create\";i:41;s:23:\"shipping_companies.edit\";i:42;s:25:\"selling_price_groups.view\";i:43;s:27:\"selling_price_groups.create\";i:44;s:25:\"selling_price_groups.edit\";i:45;s:23:\"document_sequences.view\";i:46;s:23:\"document_sequences.edit\";i:47;s:17:\"pos_sessions.view\";i:48;s:19:\"pos_sessions.create\";i:49;s:18:\"pos_sessions.close\";i:50;s:20:\"representatives.view\";i:51;s:22:\"representatives.create\";i:52;s:20:\"representatives.edit\";i:53;s:13:\"products.view\";i:54;s:15:\"products.create\";i:55;s:13:\"products.edit\";i:56;s:15:\"products.delete\";i:57;s:12:\"serials.view\";i:58;s:21:\"serials.accept_return\";i:59;s:15:\"categories.view\";i:60;s:17:\"categories.create\";i:61;s:15:\"categories.edit\";i:62;s:17:\"categories.delete\";i:63;s:11:\"brands.view\";i:64;s:13:\"brands.create\";i:65;s:11:\"brands.edit\";i:66;s:13:\"brands.delete\";i:67;s:10:\"units.view\";i:68;s:12:\"units.create\";i:69;s:10:\"units.edit\";i:70;s:12:\"units.delete\";i:71;s:15:\"warranties.view\";i:72;s:17:\"warranties.create\";i:73;s:15:\"warranties.edit\";i:74;s:17:\"warranties.delete\";i:75;s:10:\"sales.view\";i:76;s:14:\"sales.all.view\";i:77;s:17:\"sales.create.view\";i:78;s:19:\"sales.pos_list.view\";i:79;s:14:\"sales.pos.view\";i:80;s:23:\"sales.draft_create.view\";i:81;s:22:\"sales.drafts_list.view\";i:82;s:27:\"sales.quotation_create.view\";i:83;s:26:\"sales.quotations_list.view\";i:84;s:23:\"sales.returns_list.view\";i:85;s:20:\"sales.shipments.view\";i:86;s:20:\"sales.discounts.view\";i:87;s:17:\"sales.import.view\";i:88;s:30:\"sales.purchases_and_sales.view\";i:89;s:17:\"sales.report.view\";i:90;s:29:\"sales.electronic_invoice.view\";i:91;s:32:\"sales.products_sales_report.view\";i:92;s:34:\"sales.products_returns_report.view\";i:93;s:14:\"purchases.view\";i:94;s:28:\"purchases.order_request.view\";i:95;s:19:\"purchases.list.view\";i:96;s:21:\"purchases.create.view\";i:97;s:27:\"purchases.returns_list.view\";i:98;s:27:\"purchases.items_report.view\";i:99;s:30:\"purchases.products_report.view\";i:100;s:38:\"purchases.products_returns_report.view\";i:101;s:21:\"purchases.report.view\";i:102;s:14:\"inventory.view\";i:103;s:31:\"inventory.stocktaking_cost.view\";i:104;s:31:\"inventory.stocktaking_sale.view\";i:105;s:35:\"inventory.stocktaking_no_price.view\";i:106;s:29:\"inventory.summary_report.view\";i:107;s:31:\"inventory.delivery_voucher.view\";i:108;s:32:\"inventory.receiving_voucher.view\";i:109;s:29:\"inventory.transfers_list.view\";i:110;s:30:\"inventory.transfer_create.view\";i:111;s:27:\"inventory.damaged_list.view\";i:112;s:29:\"inventory.damaged_create.view\";i:113;s:15:\"users.list.view\";i:114;s:16:\"users.roles.view\";i:115;s:26:\"users.representatives.view\";i:116;s:13:\"contacts.view\";i:117;s:23:\"contacts.suppliers.view\";i:118;s:23:\"contacts.customers.view\";i:119;s:29:\"contacts.customer_groups.view\";i:120;s:36:\"contacts.upcoming_visits_report.view\";i:121;s:20:\"contacts.import.view\";i:122;s:18:\"products.list.view\";i:123;s:20:\"products.create.view\";i:124;s:26:\"products.update_price.view\";i:125;s:26:\"products.print_labels.view\";i:126;s:24:\"products.variations.view\";i:127;s:20:\"products.import.view\";i:128;s:34:\"products.import_opening_stock.view\";i:129;s:31:\"products.add_opening_stock.view\";i:130;s:34:\"products.selling_price_groups.view\";i:131;s:19:\"products.units.view\";i:132;s:24:\"products.categories.view\";i:133;s:20:\"products.brands.view\";i:134;s:24:\"products.warranties.view\";i:135;s:18:\"manufacturing.view\";i:136;s:16:\"maintenance.view\";i:137;s:13:\"expenses.view\";i:138;s:18:\"expenses.list.view\";i:139;s:20:\"expenses.create.view\";i:140;s:24:\"expenses.categories.view\";i:141;s:17:\"cost_centers.view\";i:142;s:29:\"stock_issue_cost_centers.view\";i:143;s:21:\"stock_issue.list.view\";i:144;s:23:\"stock_issue.create.view\";i:145;s:32:\"stock_issue.account_linking.view\";i:146;s:13:\"accounts.view\";i:147;s:18:\"accounts.list.view\";i:148;s:20:\"accounts.budget.view\";i:149;s:27:\"accounts.trial_balance.view\";i:150;s:23:\"accounts.cash_flow.view\";i:151;s:32:\"accounts.collected_invoices.view\";i:152;s:15:\"accounting.view\";i:153;s:10:\"zakat.view\";i:154;s:12:\"reports.view\";i:155;s:24:\"reports.profit_loss.view\";i:156;s:35:\"reports.customer_profitability.view\";i:157;s:18:\"reports.taxes.view\";i:158;s:32:\"reports.suppliers_customers.view\";i:159;s:28:\"reports.customer_groups.view\";i:160;s:18:\"reports.stock.view\";i:161;s:28:\"reports.serial_tracking.view\";i:162;s:27:\"reports.serials_profit.view\";i:163;s:26:\"reports.damaged_stock.view\";i:164;s:30:\"reports.trending_products.view\";i:165;s:21:\"reports.expenses.view\";i:166;s:22:\"reports.delegates.view\";i:167;s:33:\"reports.sales_representative.view\";i:168;s:26:\"reports.sales_summary.view\";i:169;s:30:\"reports.net_sales_returns.view\";i:170;s:32:\"reports.customers_net_sales.view\";i:171;s:23:\"reports.price_list.view\";i:172;s:25:\"reports.activity_log.view\";i:173;s:16:\"contracting.view\";i:174;s:27:\"notification_templates.view\";i:175;s:13:\"settings.view\";i:176;s:22:\"settings.business.view\";i:177;s:22:\"settings.branches.view\";i:178;s:22:\"settings.invoices.view\";i:179;s:32:\"settings.shipping_companies.view\";i:180;s:24:\"settings.currencies.view\";i:181;s:22:\"settings.barcodes.view\";i:182;s:30:\"settings.receipt_printers.view\";i:183;s:23:\"settings.tax_rates.view\";i:184;s:26:\"settings.subscription.view\";i:185;s:21:\"general_accounts.view\";i:186;s:35:\"general_accounts.checks_report.view\";i:187;s:41:\"general_accounts.issued_check_create.view\";i:188;s:43:\"general_accounts.received_check_create.view\";i:189;s:41:\"general_accounts.checks_transactions.view\";i:190;s:48:\"general_accounts.checks_transactions_report.view\";i:191;s:30:\"general_accounts.vouchers.view\";i:192;s:44:\"general_accounts.payment_voucher_create.view\";i:193;s:44:\"general_accounts.receipt_voucher_create.view\";i:194;s:40:\"general_accounts.treasury_statement.view\";i:195;s:36:\"general_accounts.bank_transfers.view\";i:196;s:41:\"general_accounts.bank_deposit_create.view\";i:197;s:44:\"general_accounts.bank_withdrawal_create.view\";i:198;s:36:\"general_accounts.bank_statement.view\";i:199;s:8:\"crm.view\";i:200;s:7:\"hr.view\";i:201;s:11:\"basics.view\";i:202;s:14:\"journal.create\";i:203;s:12:\"journal.post\";i:204;s:15:\"journal.reverse\";i:205;s:16:\"shipments.create\";i:206;s:24:\"sales.override_min_price\";i:207;s:18:\"pos.override_price\";i:208;s:22:\"pos.override_min_price\";i:209;s:15:\"contacts.create\";i:210;s:12:\"pos.discount\";i:211;s:27:\"selling_price_groups.delete\";i:212;s:12:\"sales.import\";i:213;s:17:\"reports.view_cost\";i:214;s:19:\"inventory.view_cost\";i:215;s:8:\"pos.hold\";i:216;s:9:\"pos.draft\";i:217;s:13:\"pos.quotation\";i:218;s:15:\"pos.credit_sale\";i:219;s:8:\"pos.card\";i:220;s:14:\"sales.own.view\";i:221;s:18:\"purchases.own.view\";i:222;s:22:\"representatives.delete\";i:223;s:12:\"users.manage\";}}', 1796054006),
('shrk-almstkbl-lltgar-cache-user_inertia_acl_1_v9', 'a:2:{s:5:\"roles\";a:2:{i:0;s:21:\"مدير النظام\";i:1;s:5:\"admin\";}s:11:\"permissions\";a:224:{i:0;s:14:\"dashboard.view\";i:1;s:13:\"business.view\";i:2;s:13:\"business.edit\";i:3;s:13:\"branches.view\";i:4;s:17:\"branches.view_all\";i:5;s:15:\"branches.create\";i:6;s:13:\"branches.edit\";i:7;s:15:\"branches.delete\";i:8;s:15:\"warehouses.view\";i:9;s:17:\"warehouses.create\";i:10;s:15:\"warehouses.edit\";i:11;s:17:\"warehouses.delete\";i:12;s:17:\"fiscal_years.view\";i:13;s:19:\"fiscal_years.create\";i:14;s:17:\"fiscal_years.edit\";i:15;s:18:\"fiscal_years.close\";i:16;s:10:\"users.view\";i:17;s:12:\"users.create\";i:18;s:10:\"users.edit\";i:19;s:12:\"users.delete\";i:20;s:10:\"roles.view\";i:21;s:12:\"roles.create\";i:22;s:10:\"roles.edit\";i:23;s:12:\"roles.delete\";i:24;s:15:\"currencies.view\";i:25;s:17:\"currencies.create\";i:26;s:15:\"currencies.edit\";i:27;s:10:\"taxes.view\";i:28;s:12:\"taxes.create\";i:29;s:10:\"taxes.edit\";i:30;s:20:\"payment_methods.view\";i:31;s:22:\"payment_methods.create\";i:32;s:20:\"payment_methods.edit\";i:33;s:15:\"treasuries.view\";i:34;s:17:\"treasuries.create\";i:35;s:15:\"treasuries.edit\";i:36;s:18:\"bank_accounts.view\";i:37;s:20:\"bank_accounts.create\";i:38;s:18:\"bank_accounts.edit\";i:39;s:23:\"shipping_companies.view\";i:40;s:25:\"shipping_companies.create\";i:41;s:23:\"shipping_companies.edit\";i:42;s:25:\"selling_price_groups.view\";i:43;s:27:\"selling_price_groups.create\";i:44;s:25:\"selling_price_groups.edit\";i:45;s:23:\"document_sequences.view\";i:46;s:23:\"document_sequences.edit\";i:47;s:17:\"pos_sessions.view\";i:48;s:19:\"pos_sessions.create\";i:49;s:18:\"pos_sessions.close\";i:50;s:20:\"representatives.view\";i:51;s:22:\"representatives.create\";i:52;s:20:\"representatives.edit\";i:53;s:13:\"products.view\";i:54;s:15:\"products.create\";i:55;s:13:\"products.edit\";i:56;s:15:\"products.delete\";i:57;s:12:\"serials.view\";i:58;s:21:\"serials.accept_return\";i:59;s:15:\"categories.view\";i:60;s:17:\"categories.create\";i:61;s:15:\"categories.edit\";i:62;s:17:\"categories.delete\";i:63;s:11:\"brands.view\";i:64;s:13:\"brands.create\";i:65;s:11:\"brands.edit\";i:66;s:13:\"brands.delete\";i:67;s:10:\"units.view\";i:68;s:12:\"units.create\";i:69;s:10:\"units.edit\";i:70;s:12:\"units.delete\";i:71;s:15:\"warranties.view\";i:72;s:17:\"warranties.create\";i:73;s:15:\"warranties.edit\";i:74;s:17:\"warranties.delete\";i:75;s:10:\"sales.view\";i:76;s:14:\"sales.all.view\";i:77;s:17:\"sales.create.view\";i:78;s:19:\"sales.pos_list.view\";i:79;s:14:\"sales.pos.view\";i:80;s:23:\"sales.draft_create.view\";i:81;s:22:\"sales.drafts_list.view\";i:82;s:27:\"sales.quotation_create.view\";i:83;s:26:\"sales.quotations_list.view\";i:84;s:23:\"sales.returns_list.view\";i:85;s:20:\"sales.shipments.view\";i:86;s:20:\"sales.discounts.view\";i:87;s:17:\"sales.import.view\";i:88;s:30:\"sales.purchases_and_sales.view\";i:89;s:17:\"sales.report.view\";i:90;s:29:\"sales.electronic_invoice.view\";i:91;s:32:\"sales.products_sales_report.view\";i:92;s:34:\"sales.products_returns_report.view\";i:93;s:14:\"purchases.view\";i:94;s:28:\"purchases.order_request.view\";i:95;s:19:\"purchases.list.view\";i:96;s:21:\"purchases.create.view\";i:97;s:27:\"purchases.returns_list.view\";i:98;s:27:\"purchases.items_report.view\";i:99;s:30:\"purchases.products_report.view\";i:100;s:38:\"purchases.products_returns_report.view\";i:101;s:21:\"purchases.report.view\";i:102;s:14:\"inventory.view\";i:103;s:31:\"inventory.stocktaking_cost.view\";i:104;s:31:\"inventory.stocktaking_sale.view\";i:105;s:35:\"inventory.stocktaking_no_price.view\";i:106;s:29:\"inventory.summary_report.view\";i:107;s:31:\"inventory.delivery_voucher.view\";i:108;s:32:\"inventory.receiving_voucher.view\";i:109;s:29:\"inventory.transfers_list.view\";i:110;s:30:\"inventory.transfer_create.view\";i:111;s:27:\"inventory.damaged_list.view\";i:112;s:29:\"inventory.damaged_create.view\";i:113;s:15:\"users.list.view\";i:114;s:16:\"users.roles.view\";i:115;s:26:\"users.representatives.view\";i:116;s:13:\"contacts.view\";i:117;s:23:\"contacts.suppliers.view\";i:118;s:23:\"contacts.customers.view\";i:119;s:29:\"contacts.customer_groups.view\";i:120;s:36:\"contacts.upcoming_visits_report.view\";i:121;s:20:\"contacts.import.view\";i:122;s:18:\"products.list.view\";i:123;s:20:\"products.create.view\";i:124;s:26:\"products.update_price.view\";i:125;s:26:\"products.print_labels.view\";i:126;s:24:\"products.variations.view\";i:127;s:20:\"products.import.view\";i:128;s:34:\"products.import_opening_stock.view\";i:129;s:31:\"products.add_opening_stock.view\";i:130;s:34:\"products.selling_price_groups.view\";i:131;s:19:\"products.units.view\";i:132;s:24:\"products.categories.view\";i:133;s:20:\"products.brands.view\";i:134;s:24:\"products.warranties.view\";i:135;s:18:\"manufacturing.view\";i:136;s:16:\"maintenance.view\";i:137;s:13:\"expenses.view\";i:138;s:18:\"expenses.list.view\";i:139;s:20:\"expenses.create.view\";i:140;s:24:\"expenses.categories.view\";i:141;s:17:\"cost_centers.view\";i:142;s:29:\"stock_issue_cost_centers.view\";i:143;s:21:\"stock_issue.list.view\";i:144;s:23:\"stock_issue.create.view\";i:145;s:32:\"stock_issue.account_linking.view\";i:146;s:13:\"accounts.view\";i:147;s:18:\"accounts.list.view\";i:148;s:20:\"accounts.budget.view\";i:149;s:27:\"accounts.trial_balance.view\";i:150;s:23:\"accounts.cash_flow.view\";i:151;s:32:\"accounts.collected_invoices.view\";i:152;s:15:\"accounting.view\";i:153;s:10:\"zakat.view\";i:154;s:12:\"reports.view\";i:155;s:24:\"reports.profit_loss.view\";i:156;s:35:\"reports.customer_profitability.view\";i:157;s:18:\"reports.taxes.view\";i:158;s:32:\"reports.suppliers_customers.view\";i:159;s:28:\"reports.customer_groups.view\";i:160;s:18:\"reports.stock.view\";i:161;s:28:\"reports.serial_tracking.view\";i:162;s:27:\"reports.serials_profit.view\";i:163;s:26:\"reports.damaged_stock.view\";i:164;s:30:\"reports.trending_products.view\";i:165;s:21:\"reports.expenses.view\";i:166;s:22:\"reports.delegates.view\";i:167;s:33:\"reports.sales_representative.view\";i:168;s:26:\"reports.sales_summary.view\";i:169;s:30:\"reports.net_sales_returns.view\";i:170;s:32:\"reports.customers_net_sales.view\";i:171;s:23:\"reports.price_list.view\";i:172;s:25:\"reports.activity_log.view\";i:173;s:16:\"contracting.view\";i:174;s:27:\"notification_templates.view\";i:175;s:13:\"settings.view\";i:176;s:22:\"settings.business.view\";i:177;s:22:\"settings.branches.view\";i:178;s:22:\"settings.invoices.view\";i:179;s:32:\"settings.shipping_companies.view\";i:180;s:24:\"settings.currencies.view\";i:181;s:22:\"settings.barcodes.view\";i:182;s:30:\"settings.receipt_printers.view\";i:183;s:23:\"settings.tax_rates.view\";i:184;s:26:\"settings.subscription.view\";i:185;s:21:\"general_accounts.view\";i:186;s:35:\"general_accounts.checks_report.view\";i:187;s:41:\"general_accounts.issued_check_create.view\";i:188;s:43:\"general_accounts.received_check_create.view\";i:189;s:41:\"general_accounts.checks_transactions.view\";i:190;s:48:\"general_accounts.checks_transactions_report.view\";i:191;s:30:\"general_accounts.vouchers.view\";i:192;s:44:\"general_accounts.payment_voucher_create.view\";i:193;s:44:\"general_accounts.receipt_voucher_create.view\";i:194;s:40:\"general_accounts.treasury_statement.view\";i:195;s:36:\"general_accounts.bank_transfers.view\";i:196;s:41:\"general_accounts.bank_deposit_create.view\";i:197;s:44:\"general_accounts.bank_withdrawal_create.view\";i:198;s:36:\"general_accounts.bank_statement.view\";i:199;s:8:\"crm.view\";i:200;s:7:\"hr.view\";i:201;s:11:\"basics.view\";i:202;s:14:\"journal.create\";i:203;s:12:\"journal.post\";i:204;s:15:\"journal.reverse\";i:205;s:16:\"shipments.create\";i:206;s:24:\"sales.override_min_price\";i:207;s:18:\"pos.override_price\";i:208;s:22:\"pos.override_min_price\";i:209;s:15:\"contacts.create\";i:210;s:12:\"pos.discount\";i:211;s:27:\"selling_price_groups.delete\";i:212;s:12:\"sales.import\";i:213;s:17:\"reports.view_cost\";i:214;s:19:\"inventory.view_cost\";i:215;s:8:\"pos.hold\";i:216;s:9:\"pos.draft\";i:217;s:13:\"pos.quotation\";i:218;s:15:\"pos.credit_sale\";i:219;s:8:\"pos.card\";i:220;s:14:\"sales.own.view\";i:221;s:18:\"purchases.own.view\";i:222;s:22:\"representatives.delete\";i:223;s:12:\"users.manage\";}}', 1796056297),
('shrk-almstkbl-lltgar-cache-user_inertia_acl_2_v1', 'a:2:{s:5:\"roles\";a:1:{i:0;s:10:\"كاشير\";}s:11:\"permissions\";a:18:{i:0;s:14:\"dashboard.view\";i:1;s:17:\"pos_sessions.view\";i:2;s:19:\"pos_sessions.create\";i:3;s:18:\"pos_sessions.close\";i:4;s:13:\"products.view\";i:5;s:10:\"sales.view\";i:6;s:17:\"sales.create.view\";i:7;s:19:\"sales.pos_list.view\";i:8;s:14:\"sales.pos.view\";i:9;s:13:\"contacts.view\";i:10;s:23:\"contacts.customers.view\";i:11;s:18:\"products.list.view\";i:12;s:12:\"pos.discount\";i:13;s:8:\"pos.hold\";i:14;s:9:\"pos.draft\";i:15;s:13:\"pos.quotation\";i:16;s:8:\"pos.card\";i:17;s:14:\"sales.own.view\";}}', 1796053687),
('shrk-almstkbl-lltgar-cache-user_inertia_acl_2_v11', 'a:2:{s:5:\"roles\";a:1:{i:0;s:10:\"كاشير\";}s:11:\"permissions\";a:18:{i:0;s:17:\"pos_sessions.view\";i:1;s:19:\"pos_sessions.create\";i:2;s:18:\"pos_sessions.close\";i:3;s:13:\"products.view\";i:4;s:10:\"sales.view\";i:5;s:17:\"sales.create.view\";i:6;s:19:\"sales.pos_list.view\";i:7;s:14:\"sales.pos.view\";i:8;s:13:\"contacts.view\";i:9;s:23:\"contacts.customers.view\";i:10;s:18:\"products.list.view\";i:11;s:15:\"contacts.create\";i:12;s:12:\"pos.discount\";i:13;s:8:\"pos.hold\";i:14;s:9:\"pos.draft\";i:15;s:13:\"pos.quotation\";i:16;s:8:\"pos.card\";i:17;s:14:\"sales.own.view\";}}', 1796068059),
('shrk-almstkbl-lltgar-cache-user_inertia_acl_2_v3', 'a:2:{s:5:\"roles\";a:1:{i:0;s:10:\"كاشير\";}s:11:\"permissions\";a:19:{i:0;s:14:\"dashboard.view\";i:1;s:17:\"pos_sessions.view\";i:2;s:19:\"pos_sessions.create\";i:3;s:18:\"pos_sessions.close\";i:4;s:13:\"products.view\";i:5;s:10:\"sales.view\";i:6;s:17:\"sales.create.view\";i:7;s:19:\"sales.pos_list.view\";i:8;s:14:\"sales.pos.view\";i:9;s:20:\"sales.discounts.view\";i:10;s:13:\"contacts.view\";i:11;s:23:\"contacts.customers.view\";i:12;s:18:\"products.list.view\";i:13;s:12:\"pos.discount\";i:14;s:8:\"pos.hold\";i:15;s:9:\"pos.draft\";i:16;s:13:\"pos.quotation\";i:17;s:8:\"pos.card\";i:18;s:14:\"sales.own.view\";}}', 1796053773),
('shrk-almstkbl-lltgar-cache-user_inertia_acl_2_v5', 'a:2:{s:5:\"roles\";a:1:{i:0;s:10:\"كاشير\";}s:11:\"permissions\";a:19:{i:0;s:14:\"dashboard.view\";i:1;s:15:\"warehouses.view\";i:2;s:17:\"pos_sessions.view\";i:3;s:19:\"pos_sessions.create\";i:4;s:18:\"pos_sessions.close\";i:5;s:13:\"products.view\";i:6;s:10:\"sales.view\";i:7;s:17:\"sales.create.view\";i:8;s:19:\"sales.pos_list.view\";i:9;s:14:\"sales.pos.view\";i:10;s:13:\"contacts.view\";i:11;s:23:\"contacts.customers.view\";i:12;s:18:\"products.list.view\";i:13;s:12:\"pos.discount\";i:14;s:8:\"pos.hold\";i:15;s:9:\"pos.draft\";i:16;s:13:\"pos.quotation\";i:17;s:8:\"pos.card\";i:18;s:14:\"sales.own.view\";}}', 1796053813),
('shrk-almstkbl-lltgar-cache-user_inertia_acl_2_v7', 'a:2:{s:5:\"roles\";a:1:{i:0;s:10:\"كاشير\";}s:11:\"permissions\";a:18:{i:0;s:14:\"dashboard.view\";i:1;s:17:\"pos_sessions.view\";i:2;s:19:\"pos_sessions.create\";i:3;s:18:\"pos_sessions.close\";i:4;s:13:\"products.view\";i:5;s:10:\"sales.view\";i:6;s:17:\"sales.create.view\";i:7;s:19:\"sales.pos_list.view\";i:8;s:14:\"sales.pos.view\";i:9;s:13:\"contacts.view\";i:10;s:23:\"contacts.customers.view\";i:11;s:18:\"products.list.view\";i:12;s:12:\"pos.discount\";i:13;s:8:\"pos.hold\";i:14;s:9:\"pos.draft\";i:15;s:13:\"pos.quotation\";i:16;s:8:\"pos.card\";i:17;s:14:\"sales.own.view\";}}', 1796053872),
('shrk-almstkbl-lltgar-cache-user_inertia_acl_2_v9', 'a:2:{s:5:\"roles\";a:1:{i:0;s:10:\"كاشير\";}s:11:\"permissions\";a:17:{i:0;s:17:\"pos_sessions.view\";i:1;s:19:\"pos_sessions.create\";i:2;s:18:\"pos_sessions.close\";i:3;s:13:\"products.view\";i:4;s:10:\"sales.view\";i:5;s:17:\"sales.create.view\";i:6;s:19:\"sales.pos_list.view\";i:7;s:14:\"sales.pos.view\";i:8;s:13:\"contacts.view\";i:9;s:23:\"contacts.customers.view\";i:10;s:18:\"products.list.view\";i:11;s:12:\"pos.discount\";i:12;s:8:\"pos.hold\";i:13;s:9:\"pos.draft\";i:14;s:13:\"pos.quotation\";i:15;s:8:\"pos.card\";i:16;s:14:\"sales.own.view\";}}', 1796056264),
('shrk-almstkbl-lltgar-cache-user_inertia_acl_4_v1', 'a:2:{s:5:\"roles\";a:1:{i:0;s:17:\"أمين مخزن\";}s:11:\"permissions\";a:16:{i:0;s:14:\"dashboard.view\";i:1;s:13:\"branches.view\";i:2;s:13:\"products.view\";i:3;s:14:\"inventory.view\";i:4;s:31:\"inventory.stocktaking_cost.view\";i:5;s:31:\"inventory.stocktaking_sale.view\";i:6;s:35:\"inventory.stocktaking_no_price.view\";i:7;s:29:\"inventory.summary_report.view\";i:8;s:31:\"inventory.delivery_voucher.view\";i:9;s:32:\"inventory.receiving_voucher.view\";i:10;s:29:\"inventory.transfers_list.view\";i:11;s:30:\"inventory.transfer_create.view\";i:12;s:27:\"inventory.damaged_list.view\";i:13;s:29:\"inventory.damaged_create.view\";i:14;s:18:\"products.list.view\";i:15;s:19:\"inventory.view_cost\";}}', 1796051723);

-- --------------------------------------------------------

--
-- بنية الجدول `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `contacts`
--

CREATE TABLE `contacts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `type` enum('customer','supplier','both') NOT NULL,
  `title` varchar(50) DEFAULT NULL,
  `name` varchar(191) NOT NULL,
  `middle_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `business_name` varchar(191) DEFAULT NULL,
  `code` varchar(50) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `phone_alt` varchar(30) DEFAULT NULL,
  `landline` varchar(30) DEFAULT NULL,
  `email` varchar(191) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `address_line_2` text DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `zip_code` varchar(30) DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `tax_number` varchar(50) DEFAULT NULL,
  `contact_group_id` bigint(20) UNSIGNED DEFAULT NULL,
  `representative_id` bigint(20) UNSIGNED DEFAULT NULL,
  `selling_price_group_id` bigint(20) UNSIGNED DEFAULT NULL,
  `pay_term_number` int(11) DEFAULT NULL,
  `pay_term_type` varchar(20) DEFAULT NULL,
  `credit_limit` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `opening_balance` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `opening_balance_type` enum('debit','credit') DEFAULT NULL,
  `custom_field1` varchar(191) DEFAULT NULL,
  `custom_field2` varchar(191) DEFAULT NULL,
  `custom_field3` varchar(191) DEFAULT NULL,
  `custom_field4` varchar(191) DEFAULT NULL,
  `next_visit_date` date DEFAULT NULL,
  `next_visit_notes` text DEFAULT NULL,
  `last_visit_date` date DEFAULT NULL,
  `last_visit_branch_id` bigint(20) UNSIGNED DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `contacts`
--

INSERT INTO `contacts` (`id`, `type`, `title`, `name`, `middle_name`, `last_name`, `business_name`, `code`, `phone`, `phone_alt`, `landline`, `email`, `address`, `address_line_2`, `city`, `state`, `country`, `zip_code`, `dob`, `tax_number`, `contact_group_id`, `representative_id`, `selling_price_group_id`, `pay_term_number`, `pay_term_type`, `credit_limit`, `opening_balance`, `opening_balance_type`, `custom_field1`, `custom_field2`, `custom_field3`, `custom_field4`, `next_visit_date`, `next_visit_notes`, `last_visit_date`, `last_visit_branch_id`, `is_active`, `notes`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'supplier', NULL, 'شركة مدار', NULL, NULL, NULL, 'SUP-0001', '057387933', '057288938', NULL, 'gaza@gmail.com', 'الرياض حي السلي', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 59000.0000, 3000.0000, 'credit', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, '2026-10-25 13:11:33', '2026-10-30 13:00:12', NULL),
(2, 'both', NULL, 'محمد نبيل ابوراس', NULL, NULL, NULL, 'CUS-0002', '7774774489', '77887960', NULL, 'mohammed.73.nabil@gmail.com', 'اب', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, NULL, NULL, 1000.0000, 0.0000, 'debit', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, '2026-11-06 15:56:01', '2026-11-06 15:56:01', NULL),
(5, 'customer', NULL, 'عمر نبيل', NULL, NULL, NULL, 'CUS-0003', '0533657', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '664596986', NULL, NULL, NULL, NULL, NULL, 300000.0000, 0.0000, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, '2026-11-17 14:54:53', '2026-11-17 14:54:53', NULL),
(52, 'customer', NULL, 'شركة تجارب للتقنية', NULL, NULL, NULL, NULL, '0501234567', NULL, NULL, 'info@example.sa', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.0000, 0.0000, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, '2026-11-18 17:51:25', '2026-11-18 17:51:25', NULL),
(53, 'customer', NULL, 'عميل فردي تجريبي', NULL, NULL, NULL, NULL, '0551000002', NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.0000, 0.0000, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, '2026-11-18 17:51:26', '2026-11-18 17:51:26', NULL),
(54, 'customer', NULL, 'مؤسسة النخبة', NULL, NULL, NULL, NULL, '0501000003', NULL, NULL, 'sales3@example.sa', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.0000, 0.0000, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, '2026-11-18 17:51:26', '2026-11-18 17:51:26', NULL),
(55, 'customer', NULL, 'شركة المدار', NULL, NULL, NULL, NULL, '0501000004', NULL, NULL, 'sales4@example.sa', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.0000, 0.0000, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, '2026-11-18 17:51:26', '2026-11-18 17:51:26', NULL),
(56, 'customer', NULL, 'عميل نقدي', NULL, NULL, NULL, NULL, '', NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.0000, 0.0000, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, '2026-11-18 17:51:26', '2026-11-18 17:51:26', NULL),
(57, 'customer', NULL, 'فهد سالم', NULL, NULL, NULL, NULL, '0501000006', NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.0000, 0.0000, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, '2026-11-18 17:51:26', '2026-11-18 17:51:26', NULL),
(58, 'customer', NULL, 'شركة التقنية الحديثة', NULL, NULL, NULL, NULL, '0501000007', NULL, NULL, 'contact7@example.sa', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.0000, 0.0000, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, '2026-11-18 17:51:26', '2026-11-18 17:51:26', NULL),
(59, 'customer', NULL, 'نورة عبدالله', NULL, NULL, NULL, NULL, '0501000008', NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.0000, 0.0000, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, '2026-11-18 17:51:26', '2026-11-18 17:51:26', NULL),
(60, 'customer', NULL, 'مؤسسة الرواد', NULL, NULL, NULL, NULL, '0501000009', NULL, NULL, 'sales9@example.sa', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.0000, 0.0000, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, '2026-11-18 17:51:26', '2026-11-18 17:51:26', NULL),
(61, 'customer', 'السيد', 'أحمد', 'محمد', 'العلي', NULL, 'CUS-0061', '0551234567', NULL, '0112223344', 'ahmed.ali@example.com', 'شارع العليا العام', NULL, 'الرياض', 'منطقة الرياض', 'السعودية', '11564', '1992-04-15', NULL, NULL, NULL, NULL, 30, 'days', 5000.0000, 0.0000, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, '2026-12-01 19:03:53', '2026-12-01 19:03:53', NULL),
(62, 'supplier', 'السيدة', 'نورة', 'عبدالله', 'القحطاني', 'مؤسسة التقنية الحديثة', 'SUP-0062', '0509876543', NULL, '0123456789', 'noura@modern-tech.example', 'طريق الملك عبدالعزيز', 'الدور الثاني', 'جدة', 'منطقة مكة المكرمة', 'السعودية', '21442', NULL, NULL, NULL, NULL, NULL, 30, 'days', 10000.0000, 0.0000, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, '2026-12-01 19:03:53', '2026-12-01 19:03:53', NULL),
(63, 'both', 'م.', 'خالد', 'سعد', 'الحربي', 'حلول البناء المتقدمة', 'CON-0063', '0532345678', NULL, '0114567890', 'khalid@advanced-build.example', 'شارع الأمير محمد بن فهد', NULL, 'الدمام', 'المنطقة الشرقية', 'السعودية', '32241', '1987-09-22', NULL, NULL, NULL, NULL, 1, 'months', 20000.0000, 0.0000, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, '2026-12-01 19:03:53', '2026-12-01 19:03:53', NULL),
(64, 'customer', 'السيدة', 'ريم', 'فهد', 'الشمري', NULL, 'CUS-0064', '0563456789', NULL, NULL, 'reem.shammari@example.com', 'حي العزيزية', NULL, 'المدينة المنورة', 'منطقة المدينة المنورة', 'السعودية', '42315', '1995-02-11', NULL, NULL, NULL, NULL, 15, 'days', 3000.0000, 0.0000, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, '2026-12-01 19:03:53', '2026-12-01 19:03:53', NULL),
(65, 'supplier', 'السيد', 'عبدالله', 'ناصر', 'الدوسري', 'توريدات النخبة', 'SUP-0065', '0544567890', NULL, '0135678901', 'abdullah@elite-supplies.example', 'شارع الملك خالد', 'مبنى 12', 'الخبر', 'المنطقة الشرقية', 'السعودية', '34427', NULL, NULL, NULL, NULL, NULL, 45, 'days', 15000.0000, 0.0000, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, '2026-12-01 19:03:53', '2026-12-01 19:03:53', NULL),
(66, 'customer', 'د.', 'سارة', 'ماجد', 'الغامدي', NULL, 'CUS-0066', '0595678901', NULL, '0116789012', 'sara.ghamdi@example.com', 'حي الشوقية', NULL, 'مكة المكرمة', 'منطقة مكة المكرمة', 'السعودية', '24351', '1990-11-03', NULL, NULL, NULL, NULL, 0, 'days', 0.0000, 0.0000, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, '2026-12-01 19:03:53', '2026-12-01 19:03:53', NULL),
(67, 'both', 'السيد', 'ماجد', 'علي', 'الزهراني', 'مؤسسة الزهراني للتجارة', 'CON-0067', '0506789012', NULL, '0127890123', 'majed@alzahrani.example', 'طريق المطار', NULL, 'الطائف', 'منطقة مكة المكرمة', 'السعودية', '26526', '1984-06-18', NULL, NULL, 1, NULL, 2, 'months', 25000.0000, 0.0000, NULL, NULL, NULL, NULL, NULL, '2026-12-01', NULL, '2026-12-02', 1, 1, NULL, '2026-12-01 19:03:53', '2026-12-02 18:25:24', NULL),
(68, 'supplier', 'السيدة', 'هند', 'صالح', 'العنزي', 'رواد التغليف', 'SUP-0068', '0557890123', NULL, NULL, 'hind@rowad-pack.example', 'حي المروج', NULL, 'تبوك', 'منطقة تبوك', 'السعودية', '47312', NULL, NULL, NULL, NULL, NULL, 30, 'days', 8000.0000, 0.0000, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, '2026-12-01 19:03:53', '2026-12-01 19:03:53', NULL),
(69, 'customer', 'السيد', 'يوسف', 'إبراهيم', 'المالكي', NULL, 'CUS-0069', '0538901234', NULL, '0118901234', 'yousef.m@example.com', 'شارع الفن', NULL, 'أبها', 'منطقة عسير', 'السعودية', '62521', '1998-12-27', NULL, NULL, NULL, NULL, 10, 'days', 4000.0000, 0.0000, NULL, NULL, NULL, NULL, NULL, '2026-12-08', NULL, '2026-12-01', 1, 1, NULL, '2026-12-01 19:03:53', '2026-12-01 19:04:18', NULL),
(70, 'both', 'السيدة', 'منى', 'خالد', 'السبيعي', 'مركز الإمداد التجاري', 'CON-0070', '0569012345', NULL, '0139012345', 'mona@emdad-trading.example', 'طريق الملك عبدالعزيز', 'مكتب 4', 'بريدة', 'منطقة القصيم', 'السعودية', '52367', '1991-07-09', NULL, NULL, NULL, NULL, 30, 'days', 12000.0000, 0.0000, NULL, NULL, NULL, NULL, NULL, '2026-12-09', NULL, '2026-12-02', 1, 1, NULL, '2026-12-01 19:03:53', '2026-12-02 18:24:52', NULL),
(71, 'customer', NULL, 'ukjk', NULL, NULL, NULL, 'CUS-0071', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.0000, 0.0000, 'debit', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, '2026-12-02 17:48:05', '2026-12-02 17:48:17', '2026-12-02 17:48:17');

-- --------------------------------------------------------

--
-- بنية الجدول `contact_groups`
--

CREATE TABLE `contact_groups` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(191) NOT NULL,
  `type` enum('customer','supplier','both') NOT NULL,
  `discount_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `selling_price_group_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `contact_groups`
--

INSERT INTO `contact_groups` (`id`, `name`, `type`, `discount_percent`, `selling_price_group_id`, `created_at`, `updated_at`) VALUES
(1, 'تجار الدخان', 'supplier', 2.00, NULL, '2026-12-01 18:34:53', '2026-12-01 18:34:53');

-- --------------------------------------------------------

--
-- بنية الجدول `contact_ledger_entries`
--

CREATE TABLE `contact_ledger_entries` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `contact_id` bigint(20) UNSIGNED NOT NULL,
  `journal_entry_id` bigint(20) UNSIGNED DEFAULT NULL,
  `fiscal_year_id` bigint(20) UNSIGNED NOT NULL,
  `date` date NOT NULL,
  `debit` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `credit` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `reference_type` varchar(50) DEFAULT NULL,
  `reference_id` bigint(20) UNSIGNED DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `contact_ledger_entries`
--

INSERT INTO `contact_ledger_entries` (`id`, `contact_id`, `journal_entry_id`, `fiscal_year_id`, `date`, `debit`, `credit`, `reference_type`, `reference_id`, `description`, `created_at`) VALUES
(1, 1, NULL, 1, '2026-10-25', 0.0000, 3000.0000, 'opening_balance', 1, 'رصيد افتتاحي عند إنشاء جهة التعامل', '2026-10-25 13:11:33'),
(2, 1, NULL, 1, '2026-10-26', 0.0000, 425.5000, 'PurchaseOrder', 2, 'فاتورة شراء رقم PO-00002', '2026-10-26 16:12:18'),
(3, 1, NULL, 1, '2026-10-26', 425.5000, 0.0000, 'PurchasePayment', 1, 'سداد دفعة لفاتورة الشراء رقم PO-00002', '2026-10-26 16:12:31'),
(4, 1, NULL, 1, '2026-10-30', 0.0000, 5600.5000, 'PurchaseOrder', 3, 'فاتورة شراء رقم PO-00003', '2026-10-30 01:07:19'),
(5, 1, NULL, 1, '2026-10-30', 425.5000, 0.0000, 'PurchaseReturn', 1, 'مرتجع مشتريات رقم PR-00002 لفاتورة الشراء رقم PO-00002', '2026-10-30 14:41:15'),
(6, 1, NULL, 1, '2026-10-30', 175479.0000, 0.0000, 'PurchasePayment', 2, 'سداد دفعة لفاتورة الشراء رقم PO-00001', '2026-10-30 20:56:09'),
(7, 2, NULL, 1, '2026-11-12', 7348.5000, 0.0000, 'SaleOrder', 20, 'فاتورة مبيعات رقم INV-00008', '2026-11-12 23:28:26'),
(8, 2, NULL, 1, '2026-11-14', 6390.0000, 0.0000, 'SaleOrder', 26, 'فاتورة مبيعات رقم INV-00013', '2026-11-14 18:02:30'),
(9, 2, NULL, 1, '2026-11-14', 0.0000, 7348.5000, 'SalePayment', 9, 'سداد دفعة لفاتورة المبيعات رقم INV-00013', '2026-11-14 18:02:30'),
(10, 2, NULL, 1, '2026-11-17', 7348.5000, 0.0000, 'SaleOrder', 44, 'فاتورة مبيعات رقم INV-00031', '2026-11-17 17:54:22'),
(11, 2, NULL, 1, '2026-11-17', 0.0000, 7348.5000, 'SalePayment', 27, 'سداد دفعة لفاتورة المبيعات رقم INV-00031', '2026-11-17 17:54:22'),
(12, 5, NULL, 1, '2026-11-17', 7348.5000, 0.0000, 'SaleOrder', 45, 'فاتورة مبيعات رقم INV-00032', '2026-11-17 17:55:16'),
(13, 5, NULL, 1, '2026-11-17', 0.0000, 7348.5000, 'SalePayment', 28, 'سداد دفعة لفاتورة المبيعات رقم INV-00032', '2026-11-17 17:55:16'),
(14, 5, NULL, 1, '2026-11-17', 7348.5000, 0.0000, 'SaleOrder', 46, 'فاتورة مبيعات رقم INV-00033', '2026-11-17 17:55:57'),
(15, 5, NULL, 1, '2026-11-17', 0.0000, 7348.5000, 'SalePayment', 29, 'سداد دفعة لفاتورة المبيعات رقم INV-00033', '2026-11-17 17:55:57'),
(16, 5, NULL, 1, '2026-11-17', 7348.5000, 0.0000, 'SaleOrder', 47, 'فاتورة مبيعات رقم INV-00034', '2026-11-17 18:24:10'),
(17, 5, NULL, 1, '2026-11-17', 0.0000, 7348.5000, 'SalePayment', 30, 'سداد دفعة لفاتورة المبيعات رقم INV-00034', '2026-11-17 18:24:10'),
(18, 5, NULL, 1, '2026-11-17', 14697.0000, 0.0000, 'SaleOrder', 50, 'فاتورة مبيعات رقم INV-00037', '2026-11-17 19:29:15'),
(19, 5, NULL, 1, '2026-11-17', 0.0000, 14697.0000, 'SalePayment', 33, 'سداد دفعة لفاتورة المبيعات رقم INV-00037', '2026-11-17 19:29:15'),
(57, 52, NULL, 1, '2026-11-18', 15228.8800, 0.0000, 'SaleOrder', 94, 'فاتورة مبيعات رقم INV-TEST-001', '2026-11-18 20:51:26'),
(58, 53, NULL, 1, '2026-11-18', 7233.5000, 0.0000, 'SaleOrder', 95, 'فاتورة مبيعات رقم INV-TEST-002', '2026-11-18 20:51:26'),
(59, 54, NULL, 1, '2026-11-18', 7348.5000, 0.0000, 'SaleOrder', 96, 'فاتورة مبيعات رقم INV-TEST-003', '2026-11-18 20:51:26'),
(60, 55, NULL, 1, '2026-11-18', 7348.5000, 0.0000, 'SaleOrder', 97, 'فاتورة مبيعات رقم INV-TEST-004', '2026-11-18 20:51:26'),
(61, 56, NULL, 1, '2026-11-18', 7348.5000, 0.0000, 'SaleOrder', 98, 'فاتورة مبيعات رقم INV-TEST-005', '2026-11-18 20:51:26'),
(62, 57, NULL, 1, '2026-11-18', 7348.5000, 0.0000, 'SaleOrder', 99, 'فاتورة مبيعات رقم INV-TEST-006', '2026-11-18 20:51:26'),
(63, 58, NULL, 1, '2026-11-18', 7348.5000, 0.0000, 'SaleOrder', 100, 'فاتورة مبيعات رقم INV-TEST-007', '2026-11-18 20:51:26'),
(64, 59, NULL, 1, '2026-11-18', 7348.5000, 0.0000, 'SaleOrder', 101, 'فاتورة مبيعات رقم INV-TEST-008', '2026-11-18 20:51:26'),
(65, 60, NULL, 1, '2026-11-18', 7348.5000, 0.0000, 'SaleOrder', 102, 'فاتورة مبيعات رقم INV-TEST-009', '2026-11-18 20:51:26'),
(66, 56, NULL, 1, '2026-11-18', 7348.5000, 0.0000, 'SaleOrder', 103, 'فاتورة مبيعات رقم INV-TEST-010', '2026-11-18 20:51:26'),
(67, 1, NULL, 1, '2026-11-27', 5600.5000, 0.0000, 'PurchasePayment', 3, 'سداد دفعة لفاتورة الشراء رقم PO-00003', '2026-11-27 20:00:19'),
(68, 1, NULL, 1, '2026-11-29', 74.7500, 0.0000, 'PurchasePayment', 4, 'سداد دفعة لفاتورة الشراء رقم PO-00004', '2026-11-29 18:53:44'),
(69, 1, NULL, 1, '2026-11-29', 0.0000, 74.7500, 'PurchaseOrder', 4, 'فاتورة شراء رقم PO-00004', '2026-11-29 18:54:08');

-- --------------------------------------------------------

--
-- بنية الجدول `contact_visits`
--

CREATE TABLE `contact_visits` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `contact_id` bigint(20) UNSIGNED NOT NULL,
  `branch_id` bigint(20) UNSIGNED DEFAULT NULL,
  `representative_id` bigint(20) UNSIGNED DEFAULT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `visited` tinyint(1) NOT NULL DEFAULT 0,
  `visit_date` date DEFAULT NULL,
  `visit_notes` text DEFAULT NULL,
  `next_visit_date` date DEFAULT NULL,
  `next_visit_notes` text DEFAULT NULL,
  `follow_up_interval` int(10) UNSIGNED DEFAULT NULL,
  `follow_up_unit` varchar(20) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `contact_visits`
--

INSERT INTO `contact_visits` (`id`, `contact_id`, `branch_id`, `representative_id`, `user_id`, `visited`, `visit_date`, `visit_notes`, `next_visit_date`, `next_visit_notes`, `follow_up_interval`, `follow_up_unit`, `created_at`, `updated_at`) VALUES
(1, 69, 1, NULL, 1, 1, '2026-12-01', NULL, '2026-12-08', NULL, 7, 'day', '2026-12-01 19:04:18', '2026-12-01 19:04:18'),
(2, 70, 1, NULL, 1, 1, '2026-12-02', NULL, '2026-12-09', NULL, 7, 'day', '2026-12-02 18:24:52', '2026-12-02 18:24:52'),
(3, 67, 1, 1, 1, 1, '2026-12-02', NULL, '2026-12-01', NULL, 1, 'day', '2026-12-02 18:25:24', '2026-12-02 18:25:24');

-- --------------------------------------------------------

--
-- بنية الجدول `cost_centers`
--

CREATE TABLE `cost_centers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `parent_id` bigint(20) UNSIGNED DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `currencies`
--

CREATE TABLE `currencies` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(10) NOT NULL,
  `symbol` varchar(10) NOT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `currencies`
--

INSERT INTO `currencies` (`id`, `name`, `code`, `symbol`, `is_default`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'ريال سعودي', 'SAR', 'ر.س', 1, 1, '2026-10-21 21:49:12', '2026-10-21 21:49:12');

-- --------------------------------------------------------

--
-- بنية الجدول `damaged_stock`
--

CREATE TABLE `damaged_stock` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `reference_number` varchar(30) DEFAULT NULL,
  `date` date NOT NULL,
  `fiscal_year_id` bigint(20) UNSIGNED NOT NULL,
  `branch_id` bigint(20) UNSIGNED NOT NULL,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `total_cost` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `damage_type` varchar(20) NOT NULL DEFAULT 'normal',
  `recovered_amount` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `status` enum('draft','posted') NOT NULL DEFAULT 'draft',
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `damaged_stock`
--

INSERT INTO `damaged_stock` (`id`, `reference_number`, `date`, `fiscal_year_id`, `branch_id`, `warehouse_id`, `total_cost`, `damage_type`, `recovered_amount`, `status`, `notes`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'DMG-00001', '2026-11-20', 1, 1, 1, 370.0000, 'normal', 0.0000, 'posted', NULL, 1, '2026-11-20 17:43:58', '2026-11-20 17:43:58');

-- --------------------------------------------------------

--
-- بنية الجدول `damaged_stock_lines`
--

CREATE TABLE `damaged_stock_lines` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `damaged_stock_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `variation_id` bigint(20) UNSIGNED DEFAULT NULL,
  `serial_id` bigint(20) UNSIGNED DEFAULT NULL,
  `quantity` decimal(18,4) NOT NULL,
  `unit_cost` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `total_cost` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `damaged_stock_lines`
--

INSERT INTO `damaged_stock_lines` (`id`, `damaged_stock_id`, `product_id`, `variation_id`, `serial_id`, `quantity`, `unit_cost`, `total_cost`, `notes`, `created_at`, `updated_at`) VALUES
(1, 1, 2, NULL, NULL, 1.0000, 370.0000, 370.0000, NULL, '2026-11-20 17:43:58', '2026-11-20 17:43:58');

-- --------------------------------------------------------

--
-- بنية الجدول `discounts`
--

CREATE TABLE `discounts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `type` enum('percentage','fixed') NOT NULL,
  `value` decimal(18,4) NOT NULL,
  `priority` int(11) NOT NULL DEFAULT 1,
  `branch_id` bigint(20) UNSIGNED DEFAULT NULL,
  `brand_id` bigint(20) UNSIGNED DEFAULT NULL,
  `category_id` bigint(20) UNSIGNED DEFAULT NULL,
  `selling_price_group_id` bigint(20) UNSIGNED DEFAULT NULL,
  `applies_to` enum('all','category','product','contact_group') NOT NULL,
  `target_id` bigint(20) UNSIGNED DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `min_amount` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `applicable_in_cg` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `discounts`
--

INSERT INTO `discounts` (`id`, `name`, `type`, `value`, `priority`, `branch_id`, `brand_id`, `category_id`, `selling_price_group_id`, `applies_to`, `target_id`, `start_date`, `end_date`, `min_amount`, `is_active`, `applicable_in_cg`, `created_at`, `updated_at`) VALUES
(1, 'خصم راس السنة', 'percentage', 10.0000, 1, NULL, NULL, NULL, NULL, 'all', NULL, '2026-10-08', '2026-10-13', 0.0000, 1, 0, '2026-10-24 13:40:34', '2026-10-24 13:40:34');

-- --------------------------------------------------------

--
-- بنية الجدول `document_sequences`
--

CREATE TABLE `document_sequences` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `branch_id` bigint(20) UNSIGNED NOT NULL,
  `fiscal_year_id` bigint(20) UNSIGNED NOT NULL,
  `doc_type` varchar(50) NOT NULL,
  `prefix` varchar(10) NOT NULL,
  `last_number` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `padding` tinyint(3) UNSIGNED NOT NULL DEFAULT 5,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `document_sequences`
--

INSERT INTO `document_sequences` (`id`, `branch_id`, `fiscal_year_id`, `doc_type`, `prefix`, `last_number`, `padding`, `created_at`, `updated_at`) VALUES
(3, 1, 1, 'stock_adjustment', 'RCV', 8, 5, '2026-10-22 22:01:34', '2026-11-29 18:42:53'),
(4, 1, 1, 'quotation', 'QUO', 9, 5, '2026-10-24 13:38:14', '2026-11-17 16:30:12'),
(8, 1, 1, 'pos_session', 'POS', 7, 5, '2026-10-24 18:33:35', '2026-11-29 17:19:52'),
(11, 1, 1, 'sale_invoice', 'INV', 44, 5, '2026-10-24 18:36:14', '2026-11-30 12:55:55'),
(12, 1, 1, 'sale_return', 'SRT', 3, 5, '2026-10-25 08:15:13', '2026-12-01 13:20:26'),
(13, 1, 1, 'PO', 'PO', 4, 5, '2026-10-25 13:12:34', '2026-11-29 15:53:35'),
(14, 1, 1, 'PR', 'PR', 3, 5, '2026-10-29 22:08:17', '2026-11-29 12:25:27'),
(15, 1, 1, 'sale_draft', 'DFT', 9, 5, '2026-11-03 20:53:39', '2026-12-01 20:00:01'),
(16, 1, 1, 'damaged', 'DMG', 1, 5, '2026-11-20 17:43:58', '2026-11-20 17:43:58'),
(17, 1, 1, 'journal_entry', 'JE', 3, 5, '2026-12-01 13:20:26', '2026-12-01 13:20:27');

-- --------------------------------------------------------

--
-- بنية الجدول `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `fiscal_years`
--

CREATE TABLE `fiscal_years` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `status` enum('open','closed') NOT NULL DEFAULT 'open',
  `closed_at` timestamp NULL DEFAULT NULL,
  `closed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `fiscal_years`
--

INSERT INTO `fiscal_years` (`id`, `business_id`, `name`, `start_date`, `end_date`, `status`, `closed_at`, `closed_by`, `created_at`, `updated_at`) VALUES
(1, 1, 'السنة المالية 2026', '2026-01-01', '2026-12-31', 'open', NULL, NULL, '2026-10-21 21:49:12', '2026-10-21 21:49:12');

-- --------------------------------------------------------

--
-- بنية الجدول `import_batches`
--

CREATE TABLE `import_batches` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `batch_number` varchar(50) NOT NULL,
  `imported_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `branch_id` bigint(20) UNSIGNED NOT NULL,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `file_hash` varchar(64) DEFAULT NULL,
  `invoices_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `total_amount` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `status` varchar(30) NOT NULL DEFAULT 'completed',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `import_batches`
--

INSERT INTO `import_batches` (`id`, `batch_number`, `imported_at`, `user_id`, `branch_id`, `warehouse_id`, `file_hash`, `invoices_count`, `total_amount`, `status`, `notes`, `created_at`, `updated_at`) VALUES
(4, 'IMP-20261118-D8D41', '2026-11-18 17:51:25', 1, 1, 1, 'ac9b5dd8af640617ceeb344a6a9a2ab758ddc22149cc6c9712f5e2ef3397e2ce', 10, 81250.3800, 'completed', NULL, '2026-11-18 17:51:25', '2026-11-18 17:51:26');

-- --------------------------------------------------------

--
-- بنية الجدول `inventory_transfers`
--

CREATE TABLE `inventory_transfers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `transfer_number` varchar(30) NOT NULL,
  `date` date NOT NULL,
  `fiscal_year_id` bigint(20) UNSIGNED NOT NULL,
  `from_warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `to_warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `status` enum('draft','sent','received','cancelled') NOT NULL DEFAULT 'draft',
  `notes` text DEFAULT NULL,
  `shipping_cost` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `received_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `inventory_transfer_lines`
--

CREATE TABLE `inventory_transfer_lines` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `inventory_transfer_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `variation_id` bigint(20) UNSIGNED DEFAULT NULL,
  `serial_id` bigint(20) UNSIGNED DEFAULT NULL,
  `quantity` decimal(18,4) NOT NULL,
  `unit_id` bigint(20) UNSIGNED NOT NULL,
  `unit_cost` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) UNSIGNED NOT NULL,
  `reserved_at` int(10) UNSIGNED DEFAULT NULL,
  `available_at` int(10) UNSIGNED NOT NULL,
  `created_at` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `journal_entries`
--

CREATE TABLE `journal_entries` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `entry_number` varchar(30) NOT NULL,
  `date` date NOT NULL,
  `fiscal_year_id` bigint(20) UNSIGNED NOT NULL,
  `branch_id` bigint(20) UNSIGNED DEFAULT NULL,
  `description` text DEFAULT NULL,
  `journalable_type` varchar(50) DEFAULT NULL,
  `journalable_id` bigint(20) UNSIGNED DEFAULT NULL,
  `entry_subtype` varchar(40) DEFAULT NULL,
  `status` enum('draft','posted','reversed') NOT NULL DEFAULT 'draft',
  `posted_at` timestamp NULL DEFAULT NULL,
  `posted_by` bigint(20) UNSIGNED DEFAULT NULL,
  `reversed_entry_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `journal_entries`
--

INSERT INTO `journal_entries` (`id`, `entry_number`, `date`, `fiscal_year_id`, `branch_id`, `description`, `journalable_type`, `journalable_id`, `entry_subtype`, `status`, `posted_at`, `posted_by`, `reversed_entry_id`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'JE-00001', '2026-12-01', 1, 1, 'مرتجع مبيعات – SRT-00003', 'SaleReturn', 3, 'sale_return_revenue', 'posted', '2026-12-01 13:20:26', 1, NULL, 1, '2026-12-01 13:20:26', '2026-12-01 13:20:26'),
(2, 'JE-00002', '2026-12-01', 1, 1, 'عكس تكلفة مرتجع مبيعات – SRT-00003', 'SaleReturn', 3, 'sale_return_cogs', 'posted', '2026-12-01 13:20:27', 1, NULL, 1, '2026-12-01 13:20:26', '2026-12-01 13:20:27'),
(3, 'JE-00003', '2026-12-01', 1, 1, 'استرداد نقدي مرتجع مبيعات – SRT-00003', 'SaleReturn', 3, 'sale_return_refund', 'posted', '2026-12-01 13:20:27', 1, NULL, 1, '2026-12-01 13:20:27', '2026-12-01 13:20:27');

--
-- القوادح `journal_entries`
--
DELIMITER $$
CREATE TRIGGER `trg_je_no_delete` BEFORE DELETE ON `journal_entries` FOR EACH ROW BEGIN
                IF OLD.status IN ('posted', 'reversed') THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'لا يمكن حذف قيد مرحَّل أو معكوس';
                END IF;
            END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_je_no_update` BEFORE UPDATE ON `journal_entries` FOR EACH ROW BEGIN
                IF OLD.status = 'posted' AND NEW.status = 'posted' THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'لا يمكن تعديل قيد مرحَّل';
                END IF;
                IF OLD.status = 'posted' AND NEW.status = 'draft' THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'لا يمكن إرجاع القيد المرحَّل إلى مسودة';
                END IF;
                IF OLD.status = 'reversed' THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'لا يمكن تعديل أو تغيير حالة القيد المعكوس';
                END IF;
            END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- بنية الجدول `journal_lines`
--

CREATE TABLE `journal_lines` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `journal_entry_id` bigint(20) UNSIGNED NOT NULL,
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `debit` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `credit` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `description` text DEFAULT NULL,
  `contact_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

--
-- إرجاع أو استيراد بيانات الجدول `journal_lines`
--

INSERT INTO `journal_lines` (`id`, `journal_entry_id`, `account_id`, `debit`, `credit`, `description`, `contact_id`, `created_at`) VALUES
(1, 1, 7, 0.0000, 6390.0000, 'مرتجع – SRT-00003', NULL, '2026-12-01 13:20:26'),
(2, 1, 26, 6390.0000, 0.0000, 'عكس إيراد مبيعات – SRT-00003', NULL, '2026-12-01 13:20:26'),
(3, 2, 8, 4500.0000, 0.0000, 'عكس تخفيض مخزون – SRT-00003', NULL, '2026-12-01 13:20:26'),
(4, 2, 29, 0.0000, 4500.0000, 'عكس تكلفة مبيعات – SRT-00003', NULL, '2026-12-01 13:20:26'),
(5, 3, 7, 6390.0000, 0.0000, 'استرداد نقدي لمرتجع – SRT-00003', NULL, '2026-12-01 13:20:27'),
(6, 3, 4, 0.0000, 6390.0000, 'صرف نقدي لمرتجع مبيعات – SRT-00003', NULL, '2026-12-01 13:20:27');

--
-- القوادح `journal_lines`
--
DELIMITER $$
CREATE TRIGGER `trg_jl_no_delete` BEFORE DELETE ON `journal_lines` FOR EACH ROW BEGIN
                DECLARE v_status VARCHAR(20);
                SELECT status INTO v_status FROM journal_entries WHERE id = OLD.journal_entry_id;
                IF v_status IN ('posted', 'reversed') THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'لا يمكن حذف سطر قيد مرحَّل أو معكوس';
                END IF;
            END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_jl_no_update` BEFORE UPDATE ON `journal_lines` FOR EACH ROW BEGIN
                DECLARE v_status VARCHAR(20);
                SELECT status INTO v_status FROM journal_entries WHERE id = OLD.journal_entry_id;
                IF v_status IN ('posted', 'reversed') THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'لا يمكن تعديل سطر قيد مرحَّل أو معكوس';
                END IF;
            END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- بنية الجدول `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2026_10_20_000001_create_chart_of_accounts_and_cost_centers_tables', 1),
(5, '2026_10_21_000001_create_businesses_table', 1),
(6, '2026_10_21_000002_create_branches_table', 1),
(7, '2026_10_21_000003_create_warehouses_table', 1),
(8, '2026_10_21_000004_add_fields_to_users_table', 1),
(9, '2026_10_21_000005_create_fiscal_years_table', 1),
(10, '2026_10_21_000006_create_representatives_table', 1),
(11, '2026_10_21_000007_create_currencies_table', 1),
(12, '2026_10_21_000008_create_taxes_table', 1),
(13, '2026_10_21_000009_create_payment_methods_table', 1),
(14, '2026_10_21_000010_create_treasuries_table', 1),
(15, '2026_10_21_000011_create_bank_accounts_table', 1),
(16, '2026_10_21_000012_create_shipping_companies_table', 1),
(17, '2026_10_21_000013_create_selling_price_groups_table', 1),
(18, '2026_10_21_000014_create_document_sequences_table', 1),
(19, '2026_10_21_000015_create_pos_sessions_table', 1),
(20, '2026_10_21_000016_update_accounts_table_drop_balance_and_restrict_parent', 1),
(21, '2026_10_21_004044_create_permission_tables', 1),
(22, '2026_10_21_010001_create_product_categories_table', 1),
(23, '2026_10_21_010002_create_brands_table', 1),
(24, '2026_10_21_010003_create_units_table', 1),
(25, '2026_10_21_010004_create_warranties_table', 1),
(26, '2026_10_21_010005_create_products_table', 1),
(27, '2026_10_21_010006_create_product_variations_table', 1),
(28, '2026_10_21_010007_create_product_price_group_prices_table', 1),
(29, '2026_10_21_010008_create_product_serials_table', 1),
(30, '2026_10_21_010009_create_serial_events_table', 1),
(31, '2026_10_21_010010_create_serial_events_immutable_triggers', 1),
(32, '2026_10_21_020001_create_stock_balances_table', 1),
(33, '2026_10_21_020002_create_stock_movements_table', 1),
(34, '2026_10_21_020003_create_opening_stocks_table', 1),
(35, '2026_10_21_020004_create_opening_stock_lines_table', 1),
(36, '2026_10_21_020005_create_stock_adjustments_table', 1),
(37, '2026_10_21_020006_create_stock_adjustment_lines_table', 1),
(38, '2026_10_21_020007_create_inventory_transfers_table', 1),
(39, '2026_10_21_020008_create_inventory_transfer_lines_table', 1),
(40, '2026_10_21_020009_create_damaged_stock_table', 1),
(41, '2026_10_21_020010_create_damaged_stock_lines_table', 1),
(42, '2026_10_21_020011_create_stock_movements_immutable_triggers', 1),
(43, '2026_10_22_030001_create_contact_groups_table', 2),
(44, '2026_10_22_030002_create_contacts_table', 2),
(45, '2026_10_22_030003_create_contact_ledger_entries_table', 2),
(46, '2026_10_22_030004_create_purchase_orders_table', 2),
(47, '2026_10_22_030005_create_purchase_order_lines_table', 2),
(48, '2026_10_22_030006_create_purchase_line_serials_table', 2),
(49, '2026_10_22_030007_create_purchase_payments_table', 2),
(50, '2026_10_22_030008_create_purchase_returns_table', 2),
(51, '2026_10_22_030009_create_purchase_return_lines_table', 2),
(52, '2026_10_22_030010_create_purchase_return_line_serials_table', 3),
(66, '2026_10_23_040001_create_discounts_table', 4),
(67, '2026_10_23_040002_create_quotations_table', 4),
(68, '2026_10_23_040003_create_quotation_lines_table', 4),
(69, '2026_10_23_040004_create_sale_drafts_table', 4),
(70, '2026_10_23_040005_create_sale_draft_lines_table', 4),
(71, '2026_10_23_040006_create_sale_orders_table', 4),
(72, '2026_10_23_040007_create_sale_order_lines_table', 4),
(73, '2026_10_23_040008_create_sale_line_serials_table', 4),
(74, '2026_10_23_040009_create_sale_payments_table', 4),
(75, '2026_10_23_040010_create_sale_returns_table', 4),
(76, '2026_10_23_040011_create_sale_return_lines_table', 4),
(77, '2026_10_23_040012_create_sale_return_line_serials_table', 4),
(78, '2026_10_23_040013_create_shipments_table', 4),
(79, '2026_10_26_010001_create_variation_templates_tables', 5),
(80, '2026_10_26_020001_add_extra_fields_to_products_table', 6),
(81, '2026_10_29_050001_add_extra_fields_to_purchase_tables', 7),
(82, '2026_10_29_231849_add_landed_unit_cost_to_purchase_order_lines_table', 8),
(83, '2026_10_30_000722_create_purchase_requests_and_lines_tables', 9),
(84, '2026_10_30_010001_add_extra_fields_to_purchase_returns_table', 10),
(85, '2026_10_31_000001_create_journal_tables', 11),
(86, '2026_10_31_000002_add_missing_system_accounts', 11),
(87, '2026_11_03_000001_add_priority1_fields_to_sales_tables', 12),
(89, '2026_11_08_000001_update_shipments_status_enum', 13),
(91, '2026_11_10_000001_add_screen3_fields_to_sale_orders_table', 14),
(92, '2026_11_12_000001_grant_shipments_create_to_sales_roles', 15),
(93, '2026_11_13_000001_add_shipping_address_to_sale_orders_table', 15),
(94, '2026_11_13_000002_add_sales_override_min_price_permission', 16),
(95, '2026_11_14_000001_grant_contacts_create_permission', 17),
(96, '2026_11_14_000002_add_missing_permissions_audit', 18),
(97, '2026_11_15_000001_add_screen15_fields_to_discounts_table', 19),
(98, '2026_11_16_000001_create_import_batches_table', 20),
(99, '2026_11_17_000001_create_sale_return_payments_table', 21),
(100, '2026_11_18_000001_run6_closure_schema_and_permissions', 22),
(102, '2026_11_21_000001_add_inventory_audit_fields_and_permissions', 23),
(104, '2026_11_22_212644_add_reference_mirror_fields_to_inventory_tables', 24),
(105, '2026_11_26_000001_add_auth_fields_to_users_and_representatives', 25),
(106, '2026_11_26_000002_add_pos_and_own_view_permissions', 25),
(107, '2026_11_29_221259_add_perf_indexes_products_contacts_sales', 26),
(108, '2026_11_30_174749_add_entry_subtype_to_journal_entries', 27),
(109, '2026_12_02_000001_add_visits_and_import_fields_to_contacts', 28);

-- --------------------------------------------------------

--
-- بنية الجدول `model_has_permissions`
--

CREATE TABLE `model_has_permissions` (
  `permission_id` bigint(20) UNSIGNED NOT NULL,
  `model_type` varchar(255) NOT NULL,
  `model_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `model_has_roles`
--

CREATE TABLE `model_has_roles` (
  `role_id` bigint(20) UNSIGNED NOT NULL,
  `model_type` varchar(255) NOT NULL,
  `model_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `model_has_roles`
--

INSERT INTO `model_has_roles` (`role_id`, `model_type`, `model_id`) VALUES
(1, 'App\\Models\\User', 1),
(2, 'App\\Models\\User', 1),
(3, 'App\\Models\\User', 2),
(4, 'App\\Models\\User', 3),
(5, 'App\\Models\\User', 4),
(5, 'App\\Models\\User', 5),
(6, 'App\\Models\\User', 6);

-- --------------------------------------------------------

--
-- بنية الجدول `opening_stocks`
--

CREATE TABLE `opening_stocks` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `fiscal_year_id` bigint(20) UNSIGNED NOT NULL,
  `branch_id` bigint(20) UNSIGNED NOT NULL,
  `date` date NOT NULL,
  `status` enum('draft','posted') NOT NULL DEFAULT 'draft',
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `opening_stocks`
--

INSERT INTO `opening_stocks` (`id`, `fiscal_year_id`, `branch_id`, `date`, `status`, `notes`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 1, 1, '2026-11-29', 'posted', 'استيراد مخزون افتتاحي من ملف – 2026-11-29 18:38', 1, '2026-11-29 15:38:13', '2026-11-29 15:38:35'),
(2, 1, 1, '2026-11-29', 'posted', NULL, 1, '2026-11-29 16:18:00', '2026-11-29 16:18:00');

-- --------------------------------------------------------

--
-- بنية الجدول `opening_stock_lines`
--

CREATE TABLE `opening_stock_lines` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `opening_stock_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `variation_id` bigint(20) UNSIGNED DEFAULT NULL,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `serial_id` bigint(20) UNSIGNED DEFAULT NULL,
  `quantity` decimal(18,4) NOT NULL,
  `unit_cost` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `opening_stock_lines`
--

INSERT INTO `opening_stock_lines` (`id`, `opening_stock_id`, `product_id`, `variation_id`, `warehouse_id`, `serial_id`, `quantity`, `unit_cost`, `notes`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 1, 1, NULL, 1.0000, 370.0000, NULL, '2026-11-29 15:38:13', '2026-11-29 15:38:13'),
(2, 1, 2, 2, 1, NULL, 1.0000, 370.0000, NULL, '2026-11-29 15:38:13', '2026-11-29 15:38:13'),
(3, 1, 2, 3, 1, NULL, 1.0000, 370.0000, NULL, '2026-11-29 15:38:13', '2026-11-29 15:38:13'),
(4, 2, 12, NULL, 1, NULL, 44.0000, 18.0000, NULL, '2026-11-29 16:18:00', '2026-11-29 16:18:00');

-- --------------------------------------------------------

--
-- بنية الجدول `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `payment_methods`
--

CREATE TABLE `payment_methods` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `type` enum('cash','bank','network','check','credit','other') NOT NULL,
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `payment_methods`
--

INSERT INTO `payment_methods` (`id`, `name`, `type`, `account_id`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'نقدي', 'cash', 4, 1, '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(2, 'شبكة', 'network', 6, 1, '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(3, 'تحويل', 'bank', 5, 1, '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(4, 'آجل', 'credit', 7, 1, '2026-10-21 21:49:12', '2026-10-21 21:49:12');

-- --------------------------------------------------------

--
-- بنية الجدول `permissions`
--

CREATE TABLE `permissions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `guard_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `permissions`
--

INSERT INTO `permissions` (`id`, `name`, `guard_name`, `created_at`, `updated_at`) VALUES
(1, 'dashboard.view', 'web', '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(2, 'business.view', 'web', '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(3, 'business.edit', 'web', '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(4, 'branches.view', 'web', '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(5, 'branches.view_all', 'web', '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(6, 'branches.create', 'web', '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(7, 'branches.edit', 'web', '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(8, 'branches.delete', 'web', '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(9, 'warehouses.view', 'web', '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(10, 'warehouses.create', 'web', '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(11, 'warehouses.edit', 'web', '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(12, 'warehouses.delete', 'web', '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(13, 'fiscal_years.view', 'web', '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(14, 'fiscal_years.create', 'web', '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(15, 'fiscal_years.edit', 'web', '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(16, 'fiscal_years.close', 'web', '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(17, 'users.view', 'web', '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(18, 'users.create', 'web', '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(19, 'users.edit', 'web', '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(20, 'users.delete', 'web', '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(21, 'roles.view', 'web', '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(22, 'roles.create', 'web', '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(23, 'roles.edit', 'web', '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(24, 'roles.delete', 'web', '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(25, 'currencies.view', 'web', '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(26, 'currencies.create', 'web', '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(27, 'currencies.edit', 'web', '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(28, 'taxes.view', 'web', '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(29, 'taxes.create', 'web', '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(30, 'taxes.edit', 'web', '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(31, 'payment_methods.view', 'web', '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(32, 'payment_methods.create', 'web', '2026-10-21 21:49:11', '2026-10-21 21:49:11'),
(33, 'payment_methods.edit', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(34, 'treasuries.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(35, 'treasuries.create', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(36, 'treasuries.edit', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(37, 'bank_accounts.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(38, 'bank_accounts.create', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(39, 'bank_accounts.edit', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(40, 'shipping_companies.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(41, 'shipping_companies.create', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(42, 'shipping_companies.edit', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(43, 'selling_price_groups.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(44, 'selling_price_groups.create', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(45, 'selling_price_groups.edit', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(46, 'document_sequences.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(47, 'document_sequences.edit', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(48, 'pos_sessions.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(49, 'pos_sessions.create', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(50, 'pos_sessions.close', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(51, 'representatives.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(52, 'representatives.create', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(53, 'representatives.edit', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(54, 'products.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(55, 'products.create', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(56, 'products.edit', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(57, 'products.delete', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(58, 'serials.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(59, 'serials.accept_return', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(60, 'categories.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(61, 'categories.create', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(62, 'categories.edit', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(63, 'categories.delete', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(64, 'brands.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(65, 'brands.create', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(66, 'brands.edit', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(67, 'brands.delete', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(68, 'units.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(69, 'units.create', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(70, 'units.edit', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(71, 'units.delete', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(72, 'warranties.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(73, 'warranties.create', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(74, 'warranties.edit', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(75, 'warranties.delete', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(76, 'sales.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(77, 'sales.all.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(78, 'sales.create.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(79, 'sales.pos_list.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(80, 'sales.pos.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(81, 'sales.draft_create.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(82, 'sales.drafts_list.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(83, 'sales.quotation_create.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(84, 'sales.quotations_list.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(85, 'sales.returns_list.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(86, 'sales.shipments.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(87, 'sales.discounts.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(88, 'sales.import.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(89, 'sales.purchases_and_sales.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(90, 'sales.report.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(91, 'sales.electronic_invoice.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(92, 'sales.products_sales_report.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(93, 'sales.products_returns_report.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(94, 'purchases.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(95, 'purchases.order_request.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(96, 'purchases.list.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(97, 'purchases.create.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(98, 'purchases.returns_list.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(99, 'purchases.items_report.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(100, 'purchases.products_report.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(101, 'purchases.products_returns_report.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(102, 'purchases.report.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(103, 'inventory.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(104, 'inventory.stocktaking_cost.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(105, 'inventory.stocktaking_sale.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(106, 'inventory.stocktaking_no_price.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(107, 'inventory.summary_report.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(108, 'inventory.delivery_voucher.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(109, 'inventory.receiving_voucher.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(110, 'inventory.transfers_list.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(111, 'inventory.transfer_create.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(112, 'inventory.damaged_list.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(113, 'inventory.damaged_create.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(114, 'users.list.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(115, 'users.roles.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(116, 'users.representatives.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(117, 'contacts.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(118, 'contacts.suppliers.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(119, 'contacts.customers.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(120, 'contacts.customer_groups.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(121, 'contacts.upcoming_visits_report.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(122, 'contacts.import.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(123, 'products.list.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(124, 'products.create.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(125, 'products.update_price.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(126, 'products.print_labels.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(127, 'products.variations.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(128, 'products.import.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(129, 'products.import_opening_stock.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(130, 'products.add_opening_stock.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(131, 'products.selling_price_groups.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(132, 'products.units.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(133, 'products.categories.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(134, 'products.brands.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(135, 'products.warranties.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(136, 'manufacturing.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(137, 'maintenance.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(138, 'expenses.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(139, 'expenses.list.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(140, 'expenses.create.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(141, 'expenses.categories.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(142, 'cost_centers.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(143, 'stock_issue_cost_centers.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(144, 'stock_issue.list.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(145, 'stock_issue.create.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(146, 'stock_issue.account_linking.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(147, 'accounts.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(148, 'accounts.list.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(149, 'accounts.budget.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(150, 'accounts.trial_balance.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(151, 'accounts.cash_flow.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(152, 'accounts.collected_invoices.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(153, 'accounting.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(154, 'zakat.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(155, 'reports.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(156, 'reports.profit_loss.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(157, 'reports.customer_profitability.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(158, 'reports.taxes.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(159, 'reports.suppliers_customers.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(160, 'reports.customer_groups.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(161, 'reports.stock.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(162, 'reports.serial_tracking.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(163, 'reports.serials_profit.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(164, 'reports.damaged_stock.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(165, 'reports.trending_products.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(166, 'reports.expenses.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(167, 'reports.delegates.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(168, 'reports.sales_representative.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(169, 'reports.sales_summary.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(170, 'reports.net_sales_returns.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(171, 'reports.customers_net_sales.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(172, 'reports.price_list.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(173, 'reports.activity_log.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(174, 'contracting.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(175, 'notification_templates.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(176, 'settings.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(177, 'settings.business.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(178, 'settings.branches.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(179, 'settings.invoices.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(180, 'settings.shipping_companies.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(181, 'settings.currencies.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(182, 'settings.barcodes.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(183, 'settings.receipt_printers.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(184, 'settings.tax_rates.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(185, 'settings.subscription.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(186, 'general_accounts.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(187, 'general_accounts.checks_report.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(188, 'general_accounts.issued_check_create.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(189, 'general_accounts.received_check_create.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(190, 'general_accounts.checks_transactions.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(191, 'general_accounts.checks_transactions_report.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(192, 'general_accounts.vouchers.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(193, 'general_accounts.payment_voucher_create.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(194, 'general_accounts.receipt_voucher_create.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(195, 'general_accounts.treasury_statement.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(196, 'general_accounts.bank_transfers.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(197, 'general_accounts.bank_deposit_create.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(198, 'general_accounts.bank_withdrawal_create.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(199, 'general_accounts.bank_statement.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(200, 'crm.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(201, 'hr.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(202, 'basics.view', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(203, 'journal.create', 'web', '2026-10-30 19:48:36', '2026-10-30 19:48:36'),
(204, 'journal.post', 'web', '2026-10-30 19:48:36', '2026-10-30 19:48:36'),
(205, 'journal.reverse', 'web', '2026-10-30 19:48:36', '2026-10-30 19:48:36'),
(206, 'shipments.create', 'web', '2026-11-13 12:26:56', '2026-11-13 12:26:56'),
(207, 'sales.override_min_price', 'web', '2026-11-13 18:11:20', '2026-11-13 18:11:20'),
(208, 'pos.override_price', 'web', '2026-11-13 18:11:20', '2026-11-13 18:11:20'),
(209, 'pos.override_min_price', 'web', '2026-11-13 18:11:20', '2026-11-13 18:11:20'),
(210, 'contacts.create', 'web', '2026-11-14 15:55:37', '2026-11-14 15:55:37'),
(211, 'pos.discount', 'web', '2026-11-14 17:01:56', '2026-11-14 17:01:56'),
(212, 'selling_price_groups.delete', 'web', '2026-11-14 17:01:56', '2026-11-14 17:01:56'),
(213, 'sales.import', 'web', '2026-11-18 13:11:12', '2026-11-18 13:11:12'),
(214, 'reports.view_cost', 'web', '2026-11-18 13:11:13', '2026-11-18 13:11:13'),
(216, 'inventory.view_cost', 'web', '2026-11-22 17:05:42', '2026-11-22 17:05:42'),
(217, 'pos.hold', 'web', '2026-11-25 18:02:47', '2026-11-25 18:02:47'),
(218, 'pos.draft', 'web', '2026-11-25 18:02:47', '2026-11-25 18:02:47'),
(219, 'pos.quotation', 'web', '2026-11-25 18:02:47', '2026-11-25 18:02:47'),
(220, 'pos.credit_sale', 'web', '2026-11-25 18:02:47', '2026-11-25 18:02:47'),
(221, 'pos.card', 'web', '2026-11-25 18:02:47', '2026-11-25 18:02:47'),
(222, 'sales.own.view', 'web', '2026-11-25 18:02:47', '2026-11-25 18:02:47'),
(223, 'purchases.own.view', 'web', '2026-11-25 18:02:47', '2026-11-25 18:02:47'),
(224, 'representatives.delete', 'web', '2026-11-25 18:02:47', '2026-11-25 18:02:47'),
(225, 'users.manage', 'web', '2026-11-25 18:02:47', '2026-11-25 18:02:47');

-- --------------------------------------------------------

--
-- بنية الجدول `pos_sessions`
--

CREATE TABLE `pos_sessions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `session_number` varchar(30) NOT NULL,
  `branch_id` bigint(20) UNSIGNED NOT NULL,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `treasury_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `fiscal_year_id` bigint(20) UNSIGNED NOT NULL,
  `opened_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `closed_at` timestamp NULL DEFAULT NULL,
  `opening_balance` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `expected_closing` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `actual_closing` decimal(18,4) DEFAULT NULL,
  `difference` decimal(18,4) DEFAULT NULL,
  `status` enum('open','closed') NOT NULL DEFAULT 'open',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `pos_sessions`
--

INSERT INTO `pos_sessions` (`id`, `session_number`, `branch_id`, `warehouse_id`, `treasury_id`, `user_id`, `fiscal_year_id`, `opened_at`, `closed_at`, `opening_balance`, `expected_closing`, `actual_closing`, `difference`, `status`, `notes`, `created_at`, `updated_at`) VALUES
(1, 'POS-00001', 1, 1, 1, 1, 1, '2026-10-27 15:46:22', '2026-10-27 12:46:22', 0.0000, 0.0000, 500000.0000, 500000.0000, 'closed', NULL, '2026-10-24 18:33:35', '2026-10-27 12:46:22'),
(2, 'POS-00002', 1, 1, 1, 1, 1, '2026-10-29 23:23:03', '2026-10-29 20:23:03', 47000.0000, 47000.0000, 47000.0000, 0.0000, 'closed', NULL, '2026-10-27 16:49:03', '2026-10-29 20:23:03'),
(3, 'POS-00003', 1, 1, 1, 1, 1, '2026-11-01 22:06:24', '2026-11-01 19:06:24', 0.0000, 0.0000, 4777700.0000, 4777700.0000, 'closed', NULL, '2026-10-30 19:39:04', '2026-11-01 19:06:24'),
(4, 'POS-00004', 1, 1, 1, 1, 1, '2026-11-01 20:19:55', NULL, 0.0000, 0.0000, NULL, NULL, 'open', NULL, '2026-11-01 20:19:55', '2026-11-01 20:19:55'),
(5, 'POS-00005', 1, 1, 1, 2, 1, '2026-11-25 23:12:38', '2026-11-25 20:12:38', 0.0000, 0.0000, 500000.0000, 500000.0000, 'closed', NULL, '2026-11-25 20:09:32', '2026-11-25 20:12:38'),
(6, 'POS-00006', 1, 1, 1, 2, 1, '2026-11-25 20:27:24', NULL, 0.0000, 0.0000, NULL, NULL, 'open', NULL, '2026-11-25 20:27:24', '2026-11-25 20:27:24'),
(7, 'POS-00007', 1, 1, 1, 3, 1, '2026-11-29 17:19:52', NULL, 44444.0000, 44444.0000, NULL, NULL, 'open', NULL, '2026-11-29 17:19:52', '2026-11-29 17:19:52');

-- --------------------------------------------------------

--
-- بنية الجدول `products`
--

CREATE TABLE `products` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `type` enum('single','variable','service') NOT NULL DEFAULT 'single',
  `name` varchar(191) NOT NULL,
  `sku` varchar(100) NOT NULL,
  `barcode` varchar(100) DEFAULT NULL,
  `barcode_type` varchar(30) NOT NULL DEFAULT 'C128',
  `egscode` varchar(100) DEFAULT NULL,
  `item_no` varchar(100) DEFAULT NULL,
  `supplier_product_code` varchar(100) DEFAULT NULL,
  `category_id` bigint(20) UNSIGNED DEFAULT NULL,
  `sub_category_id` bigint(20) UNSIGNED DEFAULT NULL,
  `brand_id` bigint(20) UNSIGNED DEFAULT NULL,
  `unit_id` bigint(20) UNSIGNED NOT NULL,
  `purchase_unit_id` bigint(20) UNSIGNED DEFAULT NULL,
  `warranty_id` bigint(20) UNSIGNED DEFAULT NULL,
  `tracking_type` enum('none','serial') NOT NULL DEFAULT 'none',
  `weight` decimal(10,4) DEFAULT NULL,
  `preparation_time_in_minutes` int(11) DEFAULT NULL,
  `has_expiry` tinyint(1) NOT NULL DEFAULT 0,
  `cost_price` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `selling_price` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `min_selling_price` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `reorder_level` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `tax_id` bigint(20) UNSIGNED DEFAULT NULL,
  `tax_type` enum('exclusive','inclusive') NOT NULL DEFAULT 'exclusive',
  `income_account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `cogs_account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `inventory_account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(500) DEFAULT NULL,
  `brochure` varchar(500) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `products`
--

INSERT INTO `products` (`id`, `type`, `name`, `sku`, `barcode`, `barcode_type`, `egscode`, `item_no`, `supplier_product_code`, `category_id`, `sub_category_id`, `brand_id`, `unit_id`, `purchase_unit_id`, `warranty_id`, `tracking_type`, `weight`, `preparation_time_in_minutes`, `has_expiry`, `cost_price`, `selling_price`, `min_selling_price`, `reorder_level`, `tax_id`, `tax_type`, `income_account_id`, `cogs_account_id`, `inventory_account_id`, `description`, `image`, `brochure`, `is_active`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'single', 'ايفون 15', 'PRD-98E181', '970943706974', 'C128', NULL, NULL, NULL, 1, NULL, 1, 1, NULL, 1, 'none', NULL, NULL, 0, 4500.0000, 6390.0000, 4800.0000, 5.0000, 1, 'exclusive', 26, 29, 8, '256 جيجا', NULL, NULL, 1, '2026-10-22 13:03:47', '2026-10-23 21:05:04', NULL),
(2, 'variable', 'سماعة راس ملكية', 'PRD-9FC92A', '040350354523', 'C128', NULL, NULL, NULL, 2, NULL, 2, 2, NULL, 1, 'none', NULL, NULL, 0, 370.0000, 462.5000, 0.0000, 9.0000, 1, 'exclusive', 26, 29, 8, 'سماعة بلوتوث ذكية ومع مستشعرات', '/storage/products/z3EUnwnXG4Eey2yw7BuHlzQf7USe0rdqjihdhwnX.jpg', NULL, 1, '2026-10-24 17:56:20', '2026-10-30 13:32:57', NULL),
(3, 'single', 'توصيلات جلاكسي', '64311', NULL, 'C128', NULL, NULL, NULL, NULL, NULL, NULL, 2, NULL, NULL, 'none', NULL, NULL, 0, 60.0000, 80.0000, 0.0000, 0.0000, NULL, 'exclusive', 26, 29, 8, NULL, NULL, NULL, 1, '2026-11-28 14:18:50', '2026-11-28 14:18:50', NULL),
(4, 'single', 'شاحن جداري USB-C بقدرة 20 واط', 'PRD-ZC0CR3', NULL, 'C128', NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, NULL, 'none', 0.0800, NULL, 0, 18.0000, 35.0000, 35.0000, 5.0000, 1, 'exclusive', NULL, NULL, NULL, 'شاحن جداري بمنفذ USB-C للشحن اليومي.', NULL, NULL, 1, '2026-11-29 15:50:47', '2026-11-29 15:50:47', NULL),
(5, 'single', 'كابل USB-C إلى USB-C بطول متر', 'PRD-ELBVMU', NULL, 'C128', NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, NULL, 'none', 0.0500, NULL, 0, 8.0000, 18.0000, 18.0000, 5.0000, 1, 'exclusive', NULL, NULL, NULL, 'كابل شحن ونقل بيانات بطول متر.', NULL, NULL, 1, '2026-11-29 15:50:47', '2026-11-29 15:50:47', NULL),
(6, 'single', 'سماعة رأس بلوتوث لاسلكية', 'PRD-A3NKT8', NULL, 'C128', NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, NULL, 'none', 0.2200, NULL, 0, 75.0000, 129.0000, 129.0000, 5.0000, 1, 'exclusive', NULL, NULL, NULL, 'سماعة لاسلكية للاستخدام اليومي مع ميكروفون مدمج.', NULL, NULL, 1, '2026-11-29 15:50:47', '2026-11-29 15:50:47', NULL),
(7, 'single', 'فأرة لاسلكية بوصلة USB', 'PRD-RXC3IG', NULL, 'C128', NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, NULL, 'none', 0.1000, NULL, 0, 22.0000, 45.0000, 45.0000, 5.0000, 1, 'exclusive', NULL, NULL, NULL, 'فأرة لاسلكية مريحة للاستخدام المكتبي.', NULL, NULL, 1, '2026-11-29 15:50:47', '2026-11-29 15:50:47', NULL),
(8, 'single', 'لوحة مفاتيح لاسلكية عربي إنجليزي', 'PRD-VFITY1', NULL, 'C128', NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, NULL, 'none', 0.4800, NULL, 0, 48.0000, 89.0000, 89.0000, 5.0000, 1, 'exclusive', NULL, NULL, NULL, 'لوحة مفاتيح لاسلكية بطباعة عربية وإنجليزية.', NULL, NULL, 1, '2026-11-29 15:50:47', '2026-11-29 15:50:47', NULL),
(9, 'single', 'شاشة LED مقاس 24 بوصة بدقة Full HD', 'PRD-H22HGO', NULL, 'C128', NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, NULL, 'none', 3.2000, NULL, 0, 320.0000, 449.0000, 449.0000, 5.0000, 1, 'exclusive', NULL, NULL, NULL, 'شاشة مكتبية بدقة Full HD للاستخدام المنزلي والمكتبي.', NULL, NULL, 1, '2026-11-29 15:50:47', '2026-11-29 15:50:47', NULL),
(10, 'single', 'كاميرا ويب بدقة 1080p', 'PRD-KOXUS6', NULL, 'C128', NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, NULL, 'none', 0.1800, NULL, 0, 65.0000, 119.0000, 119.0000, 5.0000, 1, 'exclusive', NULL, NULL, NULL, 'كاميرا ويب لمكالمات الفيديو والاجتماعات.', NULL, NULL, 1, '2026-11-29 15:50:47', '2026-11-29 15:50:47', NULL),
(11, 'single', 'بطارية متنقلة سعة 10000 ملي أمبير', 'PRD-2HILZ7', NULL, 'C128', NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, NULL, 'none', 0.2400, NULL, 0, 48.0000, 89.0000, 89.0000, 5.0000, 1, 'exclusive', NULL, NULL, NULL, 'بطارية متنقلة قابلة لإعادة الشحن بسعة 10000 ملي أمبير.', NULL, NULL, 1, '2026-11-29 15:50:47', '2026-11-29 15:50:47', NULL),
(12, 'single', 'ذاكرة فلاش USB سعة 64 جيجابايت', 'PRD-SK6OYZ', NULL, 'C128', NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, NULL, 'none', 0.0200, NULL, 0, 18.0000, 35.0000, 35.0000, 5.0000, 1, 'exclusive', NULL, NULL, NULL, 'وحدة تخزين USB محمولة بسعة 64 جيجابايت.', NULL, NULL, 1, '2026-11-29 15:50:47', '2026-11-29 15:50:47', NULL),
(13, 'single', 'قرص تخزين SSD خارجي سعة 1 تيرابايت', 'PRD-XPJFL9', NULL, 'C128', NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, NULL, 'none', 0.1200, NULL, 0, 245.0000, 349.0000, 349.0000, 5.0000, 1, 'exclusive', NULL, NULL, NULL, 'قرص SSD خارجي محمول بسعة 1 تيرابايت.', NULL, NULL, 1, '2026-11-29 15:50:47', '2026-11-29 15:50:47', NULL),
(14, 'single', 'طابعة ليزر أحادية اللون', 'PRD-WP2OMJ', NULL, 'C128', NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, NULL, 'none', 6.0000, NULL, 0, 390.0000, 549.0000, 549.0000, 5.0000, 1, 'exclusive', NULL, NULL, NULL, 'طابعة ليزر أحادية اللون للاستخدام المكتبي.', NULL, NULL, 1, '2026-11-29 15:50:47', '2026-11-29 15:50:47', NULL),
(15, 'single', 'موجّه إنترنت Wi-Fi 6', 'PRD-XQN8X0', NULL, 'C128', NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, NULL, 'none', 0.6200, NULL, 0, 165.0000, 249.0000, 249.0000, 5.0000, 1, 'exclusive', NULL, NULL, NULL, 'موجّه لاسلكي يدعم معيار Wi-Fi 6.', NULL, NULL, 1, '2026-11-29 15:50:47', '2026-11-29 15:50:47', NULL),
(16, 'single', 'غلاية كهربائية سعة 1.7 لتر', 'PRD-LJNY6D', NULL, 'C128', NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, NULL, 'none', 1.0500, NULL, 0, 55.0000, 99.0000, 99.0000, 5.0000, 1, 'exclusive', NULL, NULL, NULL, 'غلاية كهربائية منزلية بسعة 1.7 لتر.', NULL, NULL, 1, '2026-11-29 15:50:47', '2026-11-29 15:50:47', NULL),
(17, 'single', 'خلاط كهربائي بقدرة 600 واط', 'PRD-ENYNLI', NULL, 'C128', NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, NULL, 'none', 1.8000, NULL, 0, 95.0000, 159.0000, 159.0000, 5.0000, 1, 'exclusive', NULL, NULL, NULL, 'خلاط مطبخ كهربائي بقدرة 600 واط.', NULL, NULL, 1, '2026-11-29 15:50:47', '2026-11-29 15:50:47', NULL),
(18, 'single', 'مكنسة كهربائية منزلية بقدرة 2000 واط', 'PRD-J9HZEY', NULL, 'C128', NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, NULL, 'none', 5.2000, NULL, 0, 245.0000, 349.0000, 349.0000, 5.0000, 1, 'exclusive', NULL, NULL, NULL, 'مكنسة كهربائية منزلية للاستخدام الجاف.', NULL, NULL, 1, '2026-11-29 15:50:47', '2026-11-29 15:50:47', NULL),
(19, 'single', 'قارورة مياه من الستانلس ستيل سعة 750 مل', 'PRD-Y6WBFG', NULL, 'C128', NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, NULL, 'none', 0.3200, NULL, 0, 24.0000, 49.0000, 49.0000, 5.0000, 1, 'exclusive', NULL, NULL, NULL, 'قارورة قابلة لإعادة الاستخدام بسعة 750 مل.', NULL, NULL, 1, '2026-11-29 15:50:47', '2026-11-29 15:50:47', NULL),
(20, 'single', 'كوب حراري بغطاء سعة 450 مل', 'PRD-ZPWN5O', NULL, 'C128', NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, NULL, 'none', 0.2800, NULL, 0, 19.0000, 39.0000, 39.0000, 5.0000, 1, 'exclusive', NULL, NULL, NULL, 'كوب حراري بغطاء للاستخدام اليومي.', NULL, NULL, 1, '2026-11-29 15:50:47', '2026-11-29 15:50:47', NULL),
(21, 'single', 'منظم مكتب خشبي متعدد الأقسام', 'PRD-5NKAIP', NULL, 'C128', NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, NULL, 'none', 0.7500, NULL, 0, 28.0000, 55.0000, 55.0000, 5.0000, 1, 'exclusive', NULL, NULL, NULL, 'منظم مكتبي متعدد الأقسام للأدوات والقرطاسية.', NULL, NULL, 1, '2026-11-29 15:50:47', '2026-11-29 15:50:47', NULL),
(22, 'single', 'حقيبة ظهر لحاسوب محمول 15.6 بوصة', 'PRD-FMOEDO', NULL, 'C128', NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, NULL, 'none', 0.8000, NULL, 0, 72.0000, 129.0000, 129.0000, 5.0000, 1, 'exclusive', NULL, NULL, NULL, 'حقيبة ظهر مبطنة مناسبة لحاسوب محمول حتى 15.6 بوصة.', NULL, NULL, 1, '2026-11-29 15:50:47', '2026-11-29 15:50:47', NULL),
(23, 'single', 'سجادة فأرة كبيرة للألعاب والعمل', 'PRD-N8SE4J', NULL, 'C128', NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, NULL, 'none', 0.3500, NULL, 0, 16.0000, 35.0000, 35.0000, 5.0000, 1, 'exclusive', NULL, NULL, NULL, 'سجادة فأرة كبيرة بسطح مناسب للألعاب والعمل المكتبي.', NULL, NULL, 1, '2026-11-29 15:50:47', '2026-11-29 15:50:47', NULL);

-- --------------------------------------------------------

--
-- بنية الجدول `product_categories`
--

CREATE TABLE `product_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `parent_id` bigint(20) UNSIGNED DEFAULT NULL,
  `name` varchar(191) NOT NULL,
  `code` varchar(100) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `product_categories`
--

INSERT INTO `product_categories` (`id`, `parent_id`, `name`, `code`, `is_active`, `created_at`, `updated_at`) VALUES
(1, NULL, 'جوالات', NULL, 1, '2026-10-22 12:59:19', '2026-10-22 12:59:19'),
(2, NULL, 'سماعات', NULL, 1, '2026-10-24 17:50:12', '2026-10-24 17:50:12');

-- --------------------------------------------------------

--
-- بنية الجدول `product_price_group_prices`
--

CREATE TABLE `product_price_group_prices` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `variation_id` bigint(20) UNSIGNED DEFAULT NULL,
  `variation_key` bigint(20) UNSIGNED GENERATED ALWAYS AS (coalesce(`variation_id`,0)) STORED,
  `selling_price_group_id` bigint(20) UNSIGNED NOT NULL,
  `price` decimal(18,4) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `product_price_group_prices`
--

INSERT INTO `product_price_group_prices` (`id`, `product_id`, `variation_id`, `selling_price_group_id`, `price`, `created_at`, `updated_at`) VALUES
(2, 1, NULL, 1, 0.0000, '2026-10-23 21:05:04', '2026-10-23 21:05:04'),
(5, 2, NULL, 1, 0.0000, '2026-10-27 13:24:39', '2026-10-27 13:24:39');

-- --------------------------------------------------------

--
-- بنية الجدول `product_rack_locations`
--

CREATE TABLE `product_rack_locations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `rack_location` varchar(191) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `product_serials`
--

CREATE TABLE `product_serials` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `variation_id` bigint(20) UNSIGNED DEFAULT NULL,
  `serial_number` varchar(100) NOT NULL,
  `imei1` varchar(20) DEFAULT NULL,
  `imei2` varchar(20) DEFAULT NULL,
  `status` enum('in_stock','sold','returned','damaged','transferred','returned_to_supplier') NOT NULL DEFAULT 'in_stock',
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `cost_price` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `product_variations`
--

CREATE TABLE `product_variations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(191) NOT NULL,
  `sku` varchar(100) NOT NULL,
  `barcode` varchar(100) DEFAULT NULL,
  `cost_price` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `selling_price` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `image` varchar(500) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `product_variations`
--

INSERT INTO `product_variations` (`id`, `product_id`, `name`, `sku`, `barcode`, `cost_price`, `selling_price`, `image`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 2, 'الاسود', 'PRD-9FC92A-V1', '9308830', 370.0000, 462.5000, NULL, 1, '2026-10-24 17:56:20', '2026-10-24 17:56:20'),
(2, 2, 'احمر', 'PRD-9FC92A-V2', '9937994', 370.0000, 462.5000, NULL, 1, '2026-10-24 17:56:20', '2026-10-24 17:56:20'),
(3, 2, 'ابيض', 'PRD-9FC92A-V3', '9397957', 370.0000, 462.5000, NULL, 1, '2026-10-24 17:56:20', '2026-10-24 17:56:20');

-- --------------------------------------------------------

--
-- بنية الجدول `purchase_line_serials`
--

CREATE TABLE `purchase_line_serials` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `purchase_order_line_id` bigint(20) UNSIGNED NOT NULL,
  `serial_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `purchase_orders`
--

CREATE TABLE `purchase_orders` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_number` varchar(30) NOT NULL,
  `date` date NOT NULL,
  `fiscal_year_id` bigint(20) UNSIGNED NOT NULL,
  `contact_id` bigint(20) UNSIGNED NOT NULL,
  `purchase_request_id` bigint(20) UNSIGNED DEFAULT NULL,
  `branch_id` bigint(20) UNSIGNED NOT NULL,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `cost_center_id` bigint(20) UNSIGNED DEFAULT NULL,
  `subtotal` decimal(18,4) NOT NULL,
  `discount_amount` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `tax_amount` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `shipping_amount` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `shipping_charges` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `shipping_details` text DEFAULT NULL,
  `shipping_address` text DEFAULT NULL,
  `document` varchar(500) DEFAULT NULL,
  `total_amount` decimal(18,4) NOT NULL,
  `paid_amount` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `payment_status` enum('unpaid','partial','paid') NOT NULL DEFAULT 'unpaid',
  `status` enum('confirmed','received','completed','cancelled') NOT NULL DEFAULT 'confirmed',
  `notes` text DEFAULT NULL,
  `payment_term_number` int(10) UNSIGNED DEFAULT NULL,
  `payment_term_type` enum('days','months') DEFAULT NULL,
  `discount_type` enum('fixed','percentage') NOT NULL DEFAULT 'fixed',
  `discount_rate` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `purchase_orders`
--

INSERT INTO `purchase_orders` (`id`, `order_number`, `date`, `fiscal_year_id`, `contact_id`, `purchase_request_id`, `branch_id`, `warehouse_id`, `user_id`, `cost_center_id`, `subtotal`, `discount_amount`, `tax_amount`, `shipping_amount`, `shipping_charges`, `shipping_details`, `shipping_address`, `document`, `total_amount`, `paid_amount`, `payment_status`, `status`, `notes`, `payment_term_number`, `payment_term_type`, `discount_type`, `discount_rate`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'PO-00001', '2026-10-25', 1, 1, NULL, 1, 1, 1, NULL, 151460.0000, 0.0000, 22719.0000, 1300.0000, 0.0000, NULL, NULL, NULL, 175479.0000, 175479.0000, 'paid', 'confirmed', NULL, NULL, NULL, 'fixed', 0.0000, '2026-10-25 13:12:34', '2026-10-30 17:56:09', NULL),
(2, 'PO-00002', '2026-10-26', 1, 1, NULL, 1, 1, 1, NULL, 370.0000, 0.0000, 55.5000, 0.0000, 0.0000, NULL, NULL, NULL, 425.5000, 425.5000, 'paid', 'received', NULL, NULL, NULL, 'fixed', 0.0000, '2026-10-26 13:12:18', '2026-10-26 13:12:31', NULL),
(3, 'PO-00003', '2026-10-30', 1, 1, NULL, 1, 1, 1, NULL, 4870.0000, 0.0000, 730.5000, 0.0000, 0.0000, NULL, NULL, NULL, 5600.5000, 5600.5000, 'paid', 'received', NULL, NULL, 'months', 'fixed', 0.0000, '2026-10-29 22:06:59', '2026-11-27 17:00:19', NULL),
(4, 'PO-00004', '2026-11-29', 1, 1, NULL, 1, 1, 1, NULL, 65.0000, 0.0000, 9.7500, 0.0000, 0.0000, NULL, NULL, NULL, 74.7500, 74.7500, 'paid', 'received', NULL, NULL, 'days', 'fixed', 0.0000, '2026-11-29 15:53:35', '2026-11-29 15:54:08', NULL);

-- --------------------------------------------------------

--
-- بنية الجدول `purchase_order_lines`
--

CREATE TABLE `purchase_order_lines` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `purchase_order_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `variation_id` bigint(20) UNSIGNED DEFAULT NULL,
  `purchase_request_line_id` bigint(20) UNSIGNED DEFAULT NULL,
  `quantity` decimal(18,4) NOT NULL,
  `unit_id` bigint(20) UNSIGNED NOT NULL,
  `unit_cost` decimal(18,4) NOT NULL,
  `discount_percent` decimal(8,4) NOT NULL DEFAULT 0.0000,
  `discount_amount` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `tax_id` bigint(20) UNSIGNED DEFAULT NULL,
  `tax_amount` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `total_amount` decimal(18,4) NOT NULL,
  `profit_margin` decimal(8,4) NOT NULL DEFAULT 0.0000,
  `selling_price_inc_tax` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `landed_unit_cost` decimal(18,4) DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `purchase_order_lines`
--

INSERT INTO `purchase_order_lines` (`id`, `purchase_order_id`, `product_id`, `variation_id`, `purchase_request_line_id`, `quantity`, `unit_id`, `unit_cost`, `discount_percent`, `discount_amount`, `tax_id`, `tax_amount`, `total_amount`, `profit_margin`, `selling_price_inc_tax`, `landed_unit_cost`, `expiry_date`, `notes`, `created_at`, `updated_at`) VALUES
(1, 1, 1, NULL, NULL, 33.0000, 1, 4500.0000, 0.0000, 0.0000, 1, 22275.0000, 170775.0000, 0.0000, 0.0000, NULL, NULL, NULL, '2026-10-25 13:12:34', '2026-10-25 13:12:34'),
(2, 1, 2, 1, NULL, 8.0000, 2, 370.0000, 0.0000, 0.0000, 1, 444.0000, 3404.0000, 0.0000, 0.0000, NULL, NULL, NULL, '2026-10-25 13:12:34', '2026-10-25 13:12:34'),
(3, 2, 2, 1, NULL, 1.0000, 2, 370.0000, 0.0000, 0.0000, 1, 55.5000, 425.5000, 0.0000, 0.0000, NULL, NULL, NULL, '2026-10-26 13:12:18', '2026-10-26 13:12:18'),
(4, 3, 1, NULL, NULL, 1.0000, 1, 4500.0000, 0.0000, 0.0000, 1, 675.0000, 5175.0000, 0.0000, 0.0000, 4500.0000, NULL, NULL, '2026-10-29 22:06:59', '2026-10-29 22:07:19'),
(5, 3, 2, 1, NULL, 1.0000, 2, 370.0000, 0.0000, 0.0000, 1, 55.5000, 425.5000, 0.0000, 0.0000, 370.0000, NULL, NULL, '2026-10-29 22:06:59', '2026-10-29 22:07:19'),
(6, 4, 10, NULL, NULL, 1.0000, 1, 65.0000, 0.0000, 0.0000, 1, 9.7500, 74.7500, 0.0000, 0.0000, 65.0000, NULL, NULL, '2026-11-29 15:53:35', '2026-11-29 15:54:08');

-- --------------------------------------------------------

--
-- بنية الجدول `purchase_payments`
--

CREATE TABLE `purchase_payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `purchase_order_id` bigint(20) UNSIGNED NOT NULL,
  `date` date NOT NULL,
  `amount` decimal(18,4) NOT NULL,
  `payment_method_id` bigint(20) UNSIGNED NOT NULL,
  `treasury_id` bigint(20) UNSIGNED DEFAULT NULL,
  `bank_account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reference` varchar(100) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `purchase_payments`
--

INSERT INTO `purchase_payments` (`id`, `purchase_order_id`, `date`, `amount`, `payment_method_id`, `treasury_id`, `bank_account_id`, `reference`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 2, '2026-10-26', 425.5000, 1, 1, 1, NULL, 1, '2026-10-26 13:12:31', '2026-10-26 13:12:31'),
(2, 1, '2026-10-30', 175479.0000, 2, 1, 1, NULL, 1, '2026-10-30 17:56:09', '2026-10-30 17:56:09'),
(3, 3, '2026-11-27', 5600.5000, 2, 1, 1, '656986508', 6, '2026-11-27 17:00:19', '2026-11-27 17:00:19'),
(4, 4, '2026-11-29', 74.7500, 1, 1, 1, NULL, 1, '2026-11-29 15:53:44', '2026-11-29 15:53:44');

-- --------------------------------------------------------

--
-- بنية الجدول `purchase_requests`
--

CREATE TABLE `purchase_requests` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `request_number` varchar(50) NOT NULL,
  `date` date NOT NULL,
  `delivery_date` date DEFAULT NULL,
  `supplier_id` bigint(20) UNSIGNED NOT NULL,
  `branch_id` bigint(20) UNSIGNED NOT NULL,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `fiscal_year_id` bigint(20) UNSIGNED NOT NULL,
  `status` enum('ordered','partial','completed','cancelled') NOT NULL DEFAULT 'ordered',
  `payment_term_number` int(11) DEFAULT NULL,
  `payment_term_type` enum('days','months') DEFAULT NULL,
  `shipping_details` text DEFAULT NULL,
  `shipping_address` text DEFAULT NULL,
  `shipping_charges` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `shipping_status` varchar(50) DEFAULT NULL,
  `delivered_to` varchar(191) DEFAULT NULL,
  `shipping_documents` varchar(500) DEFAULT NULL,
  `document` varchar(500) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `cost_center_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `purchase_requests`
--

INSERT INTO `purchase_requests` (`id`, `request_number`, `date`, `delivery_date`, `supplier_id`, `branch_id`, `warehouse_id`, `fiscal_year_id`, `status`, `payment_term_number`, `payment_term_type`, `shipping_details`, `shipping_address`, `shipping_charges`, `shipping_status`, `delivered_to`, `shipping_documents`, `document`, `notes`, `cost_center_id`, `created_by`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'PR-00001', '2026-10-30', '2026-10-16', 1, 1, 1, 1, 'ordered', NULL, 'days', NULL, NULL, 0.0000, 'معلق', NULL, NULL, NULL, NULL, NULL, 1, '2026-10-29 22:08:17', '2026-10-29 22:08:17', NULL),
(2, 'PR-00003', '2026-11-29', NULL, 1, 1, 1, 1, 'ordered', NULL, 'days', NULL, NULL, 0.0000, 'معلق', NULL, NULL, NULL, NULL, NULL, 1, '2026-11-29 12:25:27', '2026-11-29 12:25:27', NULL);

-- --------------------------------------------------------

--
-- بنية الجدول `purchase_request_lines`
--

CREATE TABLE `purchase_request_lines` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `purchase_request_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `variation_id` bigint(20) UNSIGNED DEFAULT NULL,
  `quantity` decimal(18,4) NOT NULL,
  `unit_cost` decimal(18,4) NOT NULL,
  `discount_percent` decimal(8,4) NOT NULL DEFAULT 0.0000,
  `tax_id` bigint(20) UNSIGNED DEFAULT NULL,
  `tax_amount` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `line_total` decimal(18,4) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `purchase_request_lines`
--

INSERT INTO `purchase_request_lines` (`id`, `purchase_request_id`, `product_id`, `variation_id`, `quantity`, `unit_cost`, `discount_percent`, `tax_id`, `tax_amount`, `line_total`, `created_at`, `updated_at`) VALUES
(1, 1, 1, NULL, 1.0000, 4500.0000, 0.0000, NULL, 0.0000, 4500.0000, '2026-10-29 22:08:17', '2026-10-29 22:08:17'),
(2, 1, 2, NULL, 1.0000, 370.0000, 0.0000, NULL, 0.0000, 370.0000, '2026-10-29 22:08:17', '2026-10-29 22:08:17'),
(3, 2, 2, NULL, 244.0000, 370.0000, 0.0000, NULL, 0.0000, 90280.0000, '2026-11-29 12:25:27', '2026-11-29 12:25:27');

-- --------------------------------------------------------

--
-- بنية الجدول `purchase_returns`
--

CREATE TABLE `purchase_returns` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `return_number` varchar(30) NOT NULL,
  `date` date NOT NULL,
  `fiscal_year_id` bigint(20) UNSIGNED NOT NULL,
  `original_purchase_id` bigint(20) UNSIGNED NOT NULL,
  `contact_id` bigint(20) UNSIGNED NOT NULL,
  `branch_id` bigint(20) UNSIGNED NOT NULL,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `total_amount` decimal(18,4) NOT NULL,
  `tax_amount` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `status` enum('draft','confirmed','cancelled') NOT NULL DEFAULT 'draft',
  `refund_status` varchar(50) NOT NULL DEFAULT 'credited',
  `document` varchar(500) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `purchase_returns`
--

INSERT INTO `purchase_returns` (`id`, `return_number`, `date`, `fiscal_year_id`, `original_purchase_id`, `contact_id`, `branch_id`, `warehouse_id`, `user_id`, `total_amount`, `tax_amount`, `status`, `refund_status`, `document`, `notes`, `created_at`, `updated_at`) VALUES
(1, 'PR-00002', '2026-10-30', 1, 2, 1, 1, 1, 1, 425.5000, 55.5000, 'confirmed', 'refunded', NULL, 'ليس مطلوب', '2026-10-30 11:41:15', '2026-10-30 11:41:15');

-- --------------------------------------------------------

--
-- بنية الجدول `purchase_return_lines`
--

CREATE TABLE `purchase_return_lines` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `purchase_return_id` bigint(20) UNSIGNED NOT NULL,
  `original_line_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `variation_id` bigint(20) UNSIGNED DEFAULT NULL,
  `quantity` decimal(18,4) NOT NULL,
  `unit_cost` decimal(18,4) NOT NULL,
  `tax_amount` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `total_amount` decimal(18,4) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `purchase_return_lines`
--

INSERT INTO `purchase_return_lines` (`id`, `purchase_return_id`, `original_line_id`, `product_id`, `variation_id`, `quantity`, `unit_cost`, `tax_amount`, `total_amount`, `created_at`, `updated_at`) VALUES
(1, 1, 3, 2, 1, 1.0000, 370.0000, 55.5000, 425.5000, '2026-10-30 11:41:15', '2026-10-30 11:41:15');

-- --------------------------------------------------------

--
-- بنية الجدول `purchase_return_line_serials`
--

CREATE TABLE `purchase_return_line_serials` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `purchase_return_line_id` bigint(20) UNSIGNED NOT NULL,
  `serial_id` bigint(20) UNSIGNED NOT NULL,
  `cost_price` decimal(18,4) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `quotations`
--

CREATE TABLE `quotations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `quotation_number` varchar(30) NOT NULL,
  `date` date NOT NULL,
  `expiry_date` date DEFAULT NULL,
  `fiscal_year_id` bigint(20) UNSIGNED NOT NULL,
  `contact_id` bigint(20) UNSIGNED DEFAULT NULL,
  `branch_id` bigint(20) UNSIGNED NOT NULL,
  `warehouse_id` bigint(20) UNSIGNED DEFAULT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `subtotal` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `discount_amount` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `tax_amount` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `total_amount` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `status` enum('draft','sent','accepted','rejected','expired') NOT NULL DEFAULT 'draft',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `quotations`
--

INSERT INTO `quotations` (`id`, `quotation_number`, `date`, `expiry_date`, `fiscal_year_id`, `contact_id`, `branch_id`, `warehouse_id`, `user_id`, `subtotal`, `discount_amount`, `tax_amount`, `total_amount`, `status`, `notes`, `created_at`, `updated_at`) VALUES
(1, 'QUO-00001', '2026-10-24', NULL, 1, NULL, 1, 1, 1, 19170.0000, 0.0000, 0.0000, 19170.0000, 'accepted', NULL, '2026-10-24 13:38:14', '2026-11-01 20:35:19'),
(2, 'QUO-00002', '2026-11-06', NULL, 1, 2, 1, 1, 1, 6390.0000, 0.0000, 0.0000, 6390.0000, 'sent', NULL, '2026-11-06 16:29:21', '2026-11-07 20:01:16'),
(3, 'QUO-00003', '2026-11-14', '2026-11-29', 1, NULL, 1, 1, 1, 6390.0000, 0.0000, 958.5000, 7348.5000, 'draft', 'عرض سعر من نقطة البيع', '2026-11-14 14:49:33', '2026-11-14 14:49:33'),
(4, 'QUO-00004', '2026-11-14', '2026-11-29', 1, NULL, 1, 1, 1, 6390.0000, 0.0000, 958.5000, 7348.5000, 'draft', 'فاتورة معلقة من نقطة البيع', '2026-11-14 15:08:09', '2026-11-14 15:08:09'),
(5, 'QUO-00005', '2026-11-14', '2026-11-29', 1, NULL, 1, 1, 1, 6390.0000, 0.0000, 958.5000, 7348.5000, 'draft', 'فاتورة معلقة من نقطة البيع', '2026-11-14 16:29:27', '2026-11-14 16:29:27'),
(6, 'QUO-00006', '2026-11-14', '2026-11-29', 1, NULL, 1, 1, 1, 6390.0000, 0.0000, 958.5000, 7348.5000, 'draft', 'عرض سعر من نقطة البيع', '2026-11-14 16:36:29', '2026-11-14 16:36:29'),
(7, 'QUO-00007', '2026-11-17', '2026-12-02', 1, NULL, 1, 1, 1, 6390.0000, 0.0000, 958.5000, 7348.5000, 'draft', 'عرض سعر من نقطة البيع', '2026-11-17 14:55:34', '2026-11-17 14:55:34'),
(8, 'QUO-00008', '2026-11-17', '2026-12-02', 1, 5, 1, 1, 1, 6390.0000, 0.0000, 958.5000, 7348.5000, 'draft', 'عرض سعر من نقطة البيع', '2026-11-17 15:41:21', '2026-11-17 15:41:21'),
(9, 'QUO-00009', '2026-11-17', '2026-12-02', 1, NULL, 1, 1, 1, 6390.0000, 500.0000, 958.5000, 7348.5000, 'draft', 'عرض سعر من نقطة البيع', '2026-11-17 16:30:12', '2026-11-17 16:30:12');

-- --------------------------------------------------------

--
-- بنية الجدول `quotation_lines`
--

CREATE TABLE `quotation_lines` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `quotation_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `variation_id` bigint(20) UNSIGNED DEFAULT NULL,
  `quantity` decimal(18,4) NOT NULL,
  `unit_id` bigint(20) UNSIGNED NOT NULL,
  `unit_price` decimal(18,4) NOT NULL,
  `discount_amount` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `tax_amount` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `total_amount` decimal(18,4) NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `quotation_lines`
--

INSERT INTO `quotation_lines` (`id`, `quotation_id`, `product_id`, `variation_id`, `quantity`, `unit_id`, `unit_price`, `discount_amount`, `tax_amount`, `total_amount`, `notes`, `created_at`, `updated_at`) VALUES
(1, 1, 1, NULL, 3.0000, 1, 6390.0000, 0.0000, 0.0000, 19170.0000, NULL, '2026-10-24 13:38:14', '2026-10-24 13:38:14'),
(2, 2, 1, NULL, 1.0000, 1, 6390.0000, 0.0000, 0.0000, 6390.0000, NULL, '2026-11-06 16:29:21', '2026-11-06 16:29:21'),
(3, 3, 1, NULL, 1.0000, 1, 6390.0000, 0.0000, 958.5000, 6390.0000, NULL, '2026-11-14 14:49:33', '2026-11-14 14:49:33'),
(4, 4, 1, NULL, 1.0000, 1, 6390.0000, 0.0000, 958.5000, 6390.0000, NULL, '2026-11-14 15:08:09', '2026-11-14 15:08:09'),
(5, 5, 1, NULL, 1.0000, 1, 6390.0000, 0.0000, 958.5000, 6390.0000, NULL, '2026-11-14 16:29:27', '2026-11-14 16:29:27'),
(6, 6, 1, NULL, 1.0000, 1, 6390.0000, 0.0000, 958.5000, 6390.0000, NULL, '2026-11-14 16:36:29', '2026-11-14 16:36:29'),
(7, 7, 1, NULL, 1.0000, 1, 6390.0000, 0.0000, 958.5000, 7348.5000, NULL, '2026-11-17 14:55:34', '2026-11-17 14:55:34'),
(8, 8, 1, NULL, 1.0000, 1, 6390.0000, 0.0000, 958.5000, 7348.5000, NULL, '2026-11-17 15:41:21', '2026-11-17 15:41:21'),
(9, 9, 1, NULL, 1.0000, 1, 6390.0000, 0.0000, 958.5000, 7348.5000, NULL, '2026-11-17 16:30:12', '2026-11-17 16:30:12');

-- --------------------------------------------------------

--
-- بنية الجدول `representatives`
--

CREATE TABLE `representatives` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `name` varchar(191) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `email` varchar(191) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `commission_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `representatives`
--

INSERT INTO `representatives` (`id`, `user_id`, `name`, `phone`, `email`, `address`, `commission_rate`, `is_active`, `created_at`, `updated_at`) VALUES
(1, NULL, 'ابو علي', '781582995', NULL, NULL, 2.00, 1, '2026-10-29 19:59:20', '2026-10-29 19:59:20');

-- --------------------------------------------------------

--
-- بنية الجدول `roles`
--

CREATE TABLE `roles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `guard_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `roles`
--

INSERT INTO `roles` (`id`, `name`, `guard_name`, `created_at`, `updated_at`) VALUES
(1, 'مدير النظام', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(2, 'admin', 'web', '2026-10-21 21:49:12', '2026-10-21 21:49:12'),
(3, 'كاشير', 'web', '2026-11-25 19:12:35', '2026-11-25 19:12:35'),
(4, 'مدير فرع', 'web', '2026-11-25 19:12:35', '2026-11-25 19:12:35'),
(5, 'أمين مخزن', 'web', '2026-11-25 19:12:35', '2026-11-25 19:12:35'),
(6, 'محاسب', 'web', '2026-11-25 19:12:36', '2026-11-25 19:12:36');

-- --------------------------------------------------------

--
-- بنية الجدول `role_has_permissions`
--

CREATE TABLE `role_has_permissions` (
  `permission_id` bigint(20) UNSIGNED NOT NULL,
  `role_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `role_has_permissions`
--

INSERT INTO `role_has_permissions` (`permission_id`, `role_id`) VALUES
(1, 1),
(1, 2),
(1, 4),
(1, 5),
(1, 6),
(2, 1),
(2, 2),
(3, 1),
(3, 2),
(4, 1),
(4, 2),
(4, 4),
(4, 5),
(5, 1),
(5, 2),
(5, 6),
(6, 1),
(6, 2),
(7, 1),
(7, 2),
(8, 1),
(8, 2),
(9, 1),
(9, 2),
(10, 1),
(10, 2),
(11, 1),
(11, 2),
(12, 1),
(12, 2),
(13, 1),
(13, 2),
(14, 1),
(14, 2),
(15, 1),
(15, 2),
(16, 1),
(16, 2),
(17, 1),
(17, 2),
(17, 4),
(18, 1),
(18, 2),
(18, 4),
(19, 1),
(19, 2),
(19, 4),
(20, 1),
(20, 2),
(21, 1),
(21, 2),
(22, 1),
(22, 2),
(23, 1),
(23, 2),
(24, 1),
(24, 2),
(25, 1),
(25, 2),
(26, 1),
(26, 2),
(27, 1),
(27, 2),
(28, 1),
(28, 2),
(29, 1),
(29, 2),
(30, 1),
(30, 2),
(31, 1),
(31, 2),
(32, 1),
(32, 2),
(33, 1),
(33, 2),
(34, 1),
(34, 2),
(35, 1),
(35, 2),
(36, 1),
(36, 2),
(37, 1),
(37, 2),
(38, 1),
(38, 2),
(39, 1),
(39, 2),
(40, 1),
(40, 2),
(41, 1),
(41, 2),
(42, 1),
(42, 2),
(43, 1),
(43, 2),
(44, 1),
(44, 2),
(45, 1),
(45, 2),
(46, 1),
(46, 2),
(47, 1),
(47, 2),
(48, 1),
(48, 2),
(48, 3),
(48, 4),
(49, 1),
(49, 2),
(49, 3),
(49, 4),
(50, 1),
(50, 2),
(50, 3),
(50, 4),
(51, 1),
(51, 2),
(52, 1),
(52, 2),
(53, 1),
(53, 2),
(54, 1),
(54, 2),
(54, 3),
(54, 4),
(54, 5),
(55, 1),
(55, 2),
(56, 1),
(56, 2),
(57, 1),
(57, 2),
(58, 1),
(58, 2),
(59, 1),
(59, 2),
(60, 1),
(60, 2),
(61, 1),
(61, 2),
(62, 1),
(62, 2),
(63, 1),
(63, 2),
(64, 1),
(64, 2),
(65, 1),
(65, 2),
(66, 1),
(66, 2),
(67, 1),
(67, 2),
(68, 1),
(68, 2),
(69, 1),
(69, 2),
(70, 1),
(70, 2),
(71, 1),
(71, 2),
(72, 1),
(72, 2),
(73, 1),
(73, 2),
(74, 1),
(74, 2),
(75, 1),
(75, 2),
(76, 1),
(76, 2),
(76, 3),
(76, 4),
(76, 6),
(77, 1),
(77, 2),
(77, 4),
(77, 6),
(78, 1),
(78, 2),
(78, 3),
(78, 4),
(79, 1),
(79, 2),
(79, 3),
(79, 4),
(80, 1),
(80, 2),
(80, 3),
(80, 4),
(81, 1),
(81, 2),
(82, 1),
(82, 2),
(83, 1),
(83, 2),
(84, 1),
(84, 2),
(85, 1),
(85, 2),
(86, 1),
(86, 2),
(87, 1),
(87, 2),
(88, 1),
(88, 2),
(89, 1),
(89, 2),
(90, 1),
(90, 2),
(91, 1),
(91, 2),
(92, 1),
(92, 2),
(93, 1),
(93, 2),
(94, 1),
(94, 2),
(94, 4),
(94, 6),
(95, 1),
(95, 2),
(96, 1),
(96, 2),
(96, 4),
(96, 6),
(97, 1),
(97, 2),
(98, 1),
(98, 2),
(99, 1),
(99, 2),
(100, 1),
(100, 2),
(101, 1),
(101, 2),
(102, 1),
(102, 2),
(103, 1),
(103, 2),
(103, 4),
(103, 5),
(104, 1),
(104, 2),
(104, 5),
(105, 1),
(105, 2),
(105, 5),
(106, 1),
(106, 2),
(106, 5),
(107, 1),
(107, 2),
(107, 5),
(108, 1),
(108, 2),
(108, 5),
(109, 1),
(109, 2),
(109, 5),
(110, 1),
(110, 2),
(110, 5),
(111, 1),
(111, 2),
(111, 5),
(112, 1),
(112, 2),
(112, 5),
(113, 1),
(113, 2),
(113, 5),
(114, 1),
(114, 2),
(114, 4),
(115, 1),
(115, 2),
(116, 1),
(116, 2),
(117, 1),
(117, 2),
(117, 3),
(117, 4),
(117, 6),
(118, 1),
(118, 2),
(119, 1),
(119, 2),
(119, 3),
(119, 4),
(120, 1),
(120, 2),
(121, 1),
(121, 2),
(122, 1),
(122, 2),
(123, 1),
(123, 2),
(123, 3),
(123, 4),
(123, 5),
(124, 1),
(124, 2),
(125, 1),
(125, 2),
(126, 1),
(126, 2),
(127, 1),
(127, 2),
(128, 1),
(128, 2),
(129, 1),
(129, 2),
(130, 1),
(130, 2),
(131, 1),
(131, 2),
(132, 1),
(132, 2),
(133, 1),
(133, 2),
(134, 1),
(134, 2),
(135, 1),
(135, 2),
(136, 1),
(136, 2),
(137, 1),
(137, 2),
(138, 1),
(138, 2),
(138, 6),
(139, 1),
(139, 2),
(139, 6),
(140, 1),
(140, 2),
(140, 6),
(141, 1),
(141, 2),
(141, 6),
(142, 1),
(142, 2),
(143, 1),
(143, 2),
(144, 1),
(144, 2),
(145, 1),
(145, 2),
(146, 1),
(146, 2),
(147, 1),
(147, 2),
(147, 6),
(148, 1),
(148, 2),
(148, 6),
(149, 1),
(149, 2),
(149, 6),
(150, 1),
(150, 2),
(150, 6),
(151, 1),
(151, 2),
(151, 6),
(152, 1),
(152, 2),
(152, 6),
(153, 1),
(153, 2),
(153, 6),
(154, 1),
(154, 2),
(155, 1),
(155, 2),
(155, 4),
(155, 6),
(156, 1),
(156, 2),
(156, 6),
(157, 1),
(157, 2),
(157, 6),
(158, 1),
(158, 2),
(158, 6),
(159, 1),
(159, 2),
(159, 6),
(160, 1),
(160, 2),
(160, 6),
(161, 1),
(161, 2),
(161, 6),
(162, 1),
(162, 2),
(162, 6),
(163, 1),
(163, 2),
(163, 6),
(164, 1),
(164, 2),
(164, 6),
(165, 1),
(165, 2),
(165, 6),
(166, 1),
(166, 2),
(166, 6),
(167, 1),
(167, 2),
(167, 6),
(168, 1),
(168, 2),
(168, 6),
(169, 1),
(169, 2),
(169, 4),
(169, 6),
(170, 1),
(170, 2),
(170, 6),
(171, 1),
(171, 2),
(171, 6),
(172, 1),
(172, 2),
(172, 6),
(173, 1),
(173, 2),
(173, 6),
(174, 1),
(174, 2),
(175, 1),
(175, 2),
(176, 1),
(176, 2),
(177, 1),
(177, 2),
(178, 1),
(178, 2),
(179, 1),
(179, 2),
(180, 1),
(180, 2),
(181, 1),
(181, 2),
(182, 1),
(182, 2),
(183, 1),
(183, 2),
(184, 1),
(184, 2),
(185, 1),
(185, 2),
(186, 1),
(186, 2),
(186, 6),
(187, 1),
(187, 2),
(187, 6),
(188, 1),
(188, 2),
(188, 6),
(189, 1),
(189, 2),
(189, 6),
(190, 1),
(190, 2),
(190, 6),
(191, 1),
(191, 2),
(191, 6),
(192, 1),
(192, 2),
(192, 6),
(193, 1),
(193, 2),
(193, 6),
(194, 1),
(194, 2),
(194, 6),
(195, 1),
(195, 2),
(195, 6),
(196, 1),
(196, 2),
(196, 6),
(197, 1),
(197, 2),
(197, 6),
(198, 1),
(198, 2),
(198, 6),
(199, 1),
(199, 2),
(199, 6),
(200, 1),
(200, 2),
(201, 1),
(201, 2),
(202, 1),
(202, 2),
(203, 1),
(203, 2),
(203, 6),
(204, 1),
(204, 2),
(204, 6),
(205, 1),
(205, 2),
(205, 6),
(206, 1),
(206, 2),
(207, 1),
(207, 2),
(208, 1),
(208, 2),
(209, 1),
(209, 2),
(210, 1),
(210, 2),
(210, 3),
(211, 1),
(211, 2),
(211, 3),
(211, 4),
(212, 1),
(212, 2),
(213, 1),
(213, 2),
(214, 1),
(214, 2),
(214, 6),
(216, 1),
(216, 2),
(216, 5),
(217, 1),
(217, 2),
(217, 3),
(217, 4),
(218, 1),
(218, 2),
(218, 3),
(218, 4),
(219, 1),
(219, 2),
(219, 3),
(219, 4),
(220, 1),
(220, 2),
(221, 1),
(221, 2),
(221, 3),
(221, 4),
(222, 1),
(222, 2),
(222, 3),
(222, 4),
(223, 1),
(223, 2),
(224, 1),
(224, 2),
(225, 1),
(225, 2);

-- --------------------------------------------------------

--
-- بنية الجدول `sale_drafts`
--

CREATE TABLE `sale_drafts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `draft_number` varchar(30) NOT NULL,
  `date` date NOT NULL,
  `fiscal_year_id` bigint(20) UNSIGNED NOT NULL,
  `contact_id` bigint(20) UNSIGNED DEFAULT NULL,
  `branch_id` bigint(20) UNSIGNED NOT NULL,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `subtotal` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `discount_amount` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `tax_amount` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `total_amount` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `notes` text DEFAULT NULL,
  `is_held` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `sale_drafts`
--

INSERT INTO `sale_drafts` (`id`, `draft_number`, `date`, `fiscal_year_id`, `contact_id`, `branch_id`, `warehouse_id`, `user_id`, `subtotal`, `discount_amount`, `tax_amount`, `total_amount`, `notes`, `is_held`, `created_at`, `updated_at`) VALUES
(1, 'DFT-00001', '2026-11-03', 1, NULL, 1, 1, 1, 6390.0000, 0.0000, 0.0000, 6390.0000, NULL, 0, '2026-11-03 20:53:39', '2026-11-03 20:53:39'),
(2, 'DFT-00002', '2026-11-14', 1, NULL, 1, 1, 1, 6390.0000, 0.0000, 958.5000, 7348.5000, 'مسودة من نقطة البيع', 0, '2026-11-14 15:00:04', '2026-11-14 15:00:04'),
(5, 'DFT-00005', '2026-11-14', 1, NULL, 1, 1, 1, 6852.5000, 0.0000, 1027.8750, 7880.3750, 'مسودة من نقطة البيع', 0, '2026-11-14 16:23:40', '2026-11-14 16:23:40'),
(7, 'DFT-00007', '2026-11-17', 1, NULL, 1, 1, 1, 6390.0000, 0.0000, 958.5000, 7348.5000, 'مسودة من نقطة البيع', 0, '2026-11-17 14:55:29', '2026-11-17 14:55:29'),
(9, 'DFT-00009', '2026-12-01', 1, NULL, 1, 1, 1, 54663.0000, 0.0000, 8199.4500, 62862.4500, NULL, 0, '2026-12-01 20:00:01', '2026-12-01 20:00:01');

-- --------------------------------------------------------

--
-- بنية الجدول `sale_draft_lines`
--

CREATE TABLE `sale_draft_lines` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sale_draft_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `variation_id` bigint(20) UNSIGNED DEFAULT NULL,
  `quantity` decimal(18,4) NOT NULL,
  `unit_id` bigint(20) UNSIGNED NOT NULL,
  `unit_price` decimal(18,4) NOT NULL,
  `discount_amount` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `tax_amount` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `total_amount` decimal(18,4) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `sale_draft_lines`
--

INSERT INTO `sale_draft_lines` (`id`, `sale_draft_id`, `product_id`, `variation_id`, `quantity`, `unit_id`, `unit_price`, `discount_amount`, `tax_amount`, `total_amount`, `created_at`, `updated_at`) VALUES
(1, 1, 1, NULL, 1.0000, 1, 6390.0000, 0.0000, 0.0000, 6390.0000, '2026-11-03 20:53:39', '2026-11-03 20:53:39'),
(2, 2, 1, NULL, 1.0000, 1, 6390.0000, 0.0000, 958.5000, 6390.0000, '2026-11-14 15:00:04', '2026-11-14 15:00:04'),
(5, 5, 2, NULL, 1.0000, 2, 462.5000, 0.0000, 69.3750, 462.5000, '2026-11-14 16:23:40', '2026-11-14 16:23:40'),
(6, 5, 1, NULL, 1.0000, 1, 6390.0000, 0.0000, 958.5000, 6390.0000, '2026-11-14 16:23:40', '2026-11-14 16:23:40'),
(8, 7, 1, NULL, 1.0000, 1, 6390.0000, 0.0000, 958.5000, 7348.5000, '2026-11-17 14:55:29', '2026-11-17 14:55:29'),
(10, 9, 16, NULL, 49.0000, 1, 99.0000, 0.0000, 727.6500, 5578.6500, '2026-12-01 20:00:01', '2026-12-01 20:00:01'),
(11, 9, 14, NULL, 29.0000, 1, 549.0000, 0.0000, 2388.1500, 18309.1500, '2026-12-01 20:00:01', '2026-12-01 20:00:01'),
(12, 9, 18, NULL, 87.0000, 1, 349.0000, 0.0000, 4554.4500, 34917.4500, '2026-12-01 20:00:01', '2026-12-01 20:00:01'),
(13, 9, 19, NULL, 72.0000, 1, 49.0000, 0.0000, 529.2000, 4057.2000, '2026-12-01 20:00:01', '2026-12-01 20:00:01');

-- --------------------------------------------------------

--
-- بنية الجدول `sale_line_serials`
--

CREATE TABLE `sale_line_serials` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sale_order_line_id` bigint(20) UNSIGNED NOT NULL,
  `serial_id` bigint(20) UNSIGNED NOT NULL,
  `cost_price` decimal(18,4) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `sale_orders`
--

CREATE TABLE `sale_orders` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_number` varchar(30) NOT NULL,
  `date` date NOT NULL,
  `fiscal_year_id` bigint(20) UNSIGNED NOT NULL,
  `pos_session_id` bigint(20) UNSIGNED DEFAULT NULL,
  `contact_id` bigint(20) UNSIGNED DEFAULT NULL,
  `branch_id` bigint(20) UNSIGNED NOT NULL,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `import_batch_id` bigint(20) UNSIGNED DEFAULT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `representative_id` bigint(20) UNSIGNED DEFAULT NULL,
  `shipping_company_id` bigint(20) UNSIGNED DEFAULT NULL,
  `discount_id` bigint(20) UNSIGNED DEFAULT NULL,
  `payment_term_number` int(10) UNSIGNED DEFAULT NULL,
  `payment_term_type` varchar(20) DEFAULT NULL,
  `cost_center_id` bigint(20) UNSIGNED DEFAULT NULL,
  `selling_price_group_id` bigint(20) UNSIGNED DEFAULT NULL,
  `subtotal` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `discount_type` enum('percentage','fixed','from_table') DEFAULT NULL,
  `discount_value` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `discount_amount` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `tax_amount` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `shipping_amount` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `shipping_address` text DEFAULT NULL,
  `total_amount` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `paid_amount` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `payment_status` enum('unpaid','partial','paid') NOT NULL DEFAULT 'unpaid',
  `status` enum('confirmed','shipped','completed','cancelled') NOT NULL DEFAULT 'confirmed',
  `source_draft_id` bigint(20) UNSIGNED DEFAULT NULL,
  `source_quotation_id` bigint(20) UNSIGNED DEFAULT NULL,
  `zatca_uuid` char(36) DEFAULT NULL,
  `invoice_hash` varchar(64) DEFAULT NULL,
  `qr_code` text DEFAULT NULL,
  `zatca_status` enum('pending','submitted','accepted','rejected') DEFAULT NULL,
  `zatca_submitted_at` timestamp NULL DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `staff_notes` text DEFAULT NULL,
  `document_path` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `sale_orders`
--

INSERT INTO `sale_orders` (`id`, `order_number`, `date`, `fiscal_year_id`, `pos_session_id`, `contact_id`, `branch_id`, `warehouse_id`, `import_batch_id`, `user_id`, `representative_id`, `shipping_company_id`, `discount_id`, `payment_term_number`, `payment_term_type`, `cost_center_id`, `selling_price_group_id`, `subtotal`, `discount_type`, `discount_value`, `discount_amount`, `tax_amount`, `shipping_amount`, `shipping_address`, `total_amount`, `paid_amount`, `payment_status`, `status`, `source_draft_id`, `source_quotation_id`, `zatca_uuid`, `invoice_hash`, `qr_code`, `zatca_status`, `zatca_submitted_at`, `notes`, `staff_notes`, `document_path`, `created_at`, `updated_at`, `deleted_at`) VALUES
(6, 'INV-00001', '2026-10-24', 1, NULL, NULL, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 0.0000, 0.0000, NULL, 6390.0000, 0.0000, 'unpaid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-10-24 18:36:14', '2026-10-24 18:36:14', NULL),
(8, 'INV-00002', '2026-10-24', 1, NULL, NULL, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 0.0000, 0.0000, NULL, 6390.0000, 0.0000, 'unpaid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-10-24 18:37:48', '2026-10-24 18:37:48', NULL),
(9, 'INV-00003', '2026-10-25', 1, NULL, NULL, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 0.0000, 0.0000, NULL, 6390.0000, 0.0000, 'unpaid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-10-25 08:57:43', '2026-10-25 08:57:43', NULL),
(12, 'INV-00004', '2026-10-25', 1, NULL, NULL, 1, 1, NULL, 1, NULL, NULL, 1, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 639.0000, 0.0000, 0.0000, NULL, 5751.0000, 5751.0000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-10-25 12:18:02', '2026-10-25 12:18:15', NULL),
(15, 'INV-00005', '2026-11-01', 1, NULL, NULL, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 19170.0000, NULL, 0.0000, 0.0000, 0.0000, 0.0000, NULL, 19170.0000, 19170.0000, 'paid', 'confirmed', NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-01 20:35:19', '2026-11-01 20:35:41', NULL),
(17, 'INV-00006', '2026-11-02', 1, NULL, NULL, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 57510.0000, NULL, 0.0000, 0.0000, 8626.5000, 0.0000, NULL, 66136.5000, 66136.5000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-02 12:53:58', '2026-11-03 18:48:09', NULL),
(18, 'INV-00007', '2026-11-03', 1, NULL, NULL, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 958.5000, 0.0000, NULL, 7348.5000, 7348.5000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-03 18:57:22', '2026-11-03 19:18:55', NULL),
(20, 'INV-00008', '2026-11-12', 1, NULL, 2, 1, 1, NULL, 1, 1, NULL, NULL, 2, 'months', NULL, NULL, 6390.0000, 'fixed', 0.0000, 0.0000, 958.5000, 0.0000, NULL, 7348.5000, 0.0000, 'unpaid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'sale-documents/1g4NrbikAkCekne4MItVXGe6IkFojIJYUhtewKM7.jpg', '2026-11-12 20:28:26', '2026-11-12 20:28:26', NULL),
(22, 'INV-00009', '2026-11-14', 1, 4, NULL, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 0.0000, 0.0000, NULL, 6390.0000, 7348.5000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-14 14:49:15', '2026-11-14 14:49:15', NULL),
(23, 'INV-00010', '2026-11-14', 1, 4, NULL, 1, 1, NULL, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 0.0000, 0.0000, NULL, 6390.0000, 7348.5000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-14 14:50:03', '2026-11-14 14:50:03', NULL),
(24, 'INV-00011', '2026-11-14', 1, 4, NULL, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 0.0000, 0.0000, NULL, 6390.0000, 7348.5000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-14 14:59:46', '2026-11-14 14:59:46', NULL),
(25, 'INV-00012', '2026-11-14', 1, 4, NULL, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 0.0000, 0.0000, NULL, 6390.0000, 7348.5000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-14 14:59:55', '2026-11-14 14:59:55', NULL),
(26, 'INV-00013', '2026-11-14', 1, 4, 2, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 0.0000, 0.0000, NULL, 6390.0000, 7348.5000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'فاتورة معلقة من نقطة البيع', NULL, NULL, '2026-11-14 15:02:30', '2026-11-14 15:02:30', NULL),
(27, 'INV-00014', '2026-11-14', 1, 4, NULL, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 958.5000, 0.0000, NULL, 7348.5000, 7348.5000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'فاتورة معلقة من نقطة البيع', NULL, NULL, '2026-11-14 16:23:54', '2026-11-14 16:23:54', NULL),
(28, 'INV-00015', '2026-11-14', 1, 4, NULL, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 958.5000, 0.0000, NULL, 7348.5000, 7348.5000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-14 16:27:26', '2026-11-14 16:27:26', NULL),
(29, 'INV-00016', '2026-11-14', 1, 4, NULL, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 958.5000, 0.0000, NULL, 7348.5000, 7348.5000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-14 16:27:38', '2026-11-14 16:27:38', NULL),
(30, 'INV-00017', '2026-11-14', 1, 4, NULL, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 958.5000, 0.0000, NULL, 7348.5000, 7348.5000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-14 16:27:43', '2026-11-14 16:27:43', NULL),
(31, 'INV-00018', '2026-11-14', 1, 4, NULL, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 958.5000, 0.0000, NULL, 7348.5000, 7348.5000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-14 16:36:36', '2026-11-14 16:36:36', NULL),
(32, 'INV-00019', '2026-11-14', 1, 4, NULL, 1, 1, NULL, 1, 1, 1, NULL, NULL, NULL, NULL, 1, 6390.0000, NULL, 0.0000, 0.0000, 958.5000, 0.0000, NULL, 7348.5000, 7348.5000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-14 18:48:36', '2026-11-14 18:48:36', NULL),
(33, 'INV-00020', '2026-11-15', 1, 4, NULL, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 958.5000, 0.0000, NULL, 7348.5000, 7348.5000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-15 12:41:02', '2026-11-15 12:41:02', NULL),
(34, 'INV-00021', '2026-11-15', 1, 4, NULL, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, 'fixed', 0.0000, 0.0000, 958.5000, 1300.0000, NULL, 8648.5000, 8648.5000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-15 12:41:56', '2026-11-15 12:41:56', NULL),
(35, 'INV-00022', '2026-11-16', 1, 4, NULL, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 12780.0000, NULL, 0.0000, 0.0000, 1917.0000, 0.0000, NULL, 14697.0000, 14697.0000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'فاتورة معلقة من نقطة البيع', NULL, NULL, '2026-11-16 14:09:58', '2026-11-16 14:09:58', NULL),
(36, 'INV-00023', '2026-11-16', 1, 4, NULL, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 958.5000, 0.0000, NULL, 7348.5000, 7348.5000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'فاتورة معلقة من نقطة البيع', NULL, NULL, '2026-11-16 14:19:08', '2026-11-16 14:19:08', NULL),
(37, 'INV-00024', '2026-11-16', 1, 4, NULL, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 958.5000, 0.0000, NULL, 7348.5000, 7348.5000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'فاتورة معلقة من نقطة البيع', NULL, NULL, '2026-11-16 14:19:20', '2026-11-16 14:19:20', NULL),
(38, 'INV-00025', '2026-11-16', 1, 4, NULL, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 958.5000, 0.0000, NULL, 7348.5000, 7348.5000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'فاتورة معلقة من نقطة البيع', NULL, NULL, '2026-11-16 14:19:26', '2026-11-16 14:19:26', NULL),
(39, 'INV-00026', '2026-11-16', 1, 4, NULL, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 12780.0000, NULL, 0.0000, 0.0000, 1917.0000, 0.0000, NULL, 14697.0000, 14697.0000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-16 14:36:03', '2026-11-16 14:36:03', NULL),
(40, 'INV-00027', '2026-11-17', 1, 4, NULL, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 958.5000, 0.0000, NULL, 7348.5000, 7348.5000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-17 12:50:21', '2026-11-17 12:50:21', NULL),
(41, 'INV-00028', '2026-11-17', 1, 4, NULL, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 958.5000, 0.0000, NULL, 7348.5000, 7348.5000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-17 13:34:19', '2026-11-17 13:34:19', NULL),
(42, 'INV-00029', '2026-11-17', 1, 4, NULL, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 958.5000, 0.0000, NULL, 7348.5000, 7348.5000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-17 13:53:26', '2026-11-17 13:53:26', NULL),
(43, 'INV-00030', '2026-11-17', 1, 4, NULL, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 958.5000, 0.0000, NULL, 7348.5000, 7348.5000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-17 14:19:24', '2026-11-17 14:19:25', NULL),
(44, 'INV-00031', '2026-11-17', 1, 4, 2, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 958.5000, 0.0000, NULL, 7348.5000, 7348.5000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-17 14:54:22', '2026-11-17 14:54:22', NULL),
(45, 'INV-00032', '2026-11-17', 1, 4, 5, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 958.5000, 0.0000, NULL, 7348.5000, 7348.5000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-17 14:55:16', '2026-11-17 14:55:16', NULL),
(46, 'INV-00033', '2026-11-17', 1, 4, 5, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 958.5000, 0.0000, NULL, 7348.5000, 7348.5000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-17 14:55:57', '2026-11-17 14:55:57', NULL),
(47, 'INV-00034', '2026-11-17', 1, 4, 5, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 958.5000, 0.0000, NULL, 7348.5000, 7348.5000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-17 15:24:10', '2026-11-17 15:24:10', NULL),
(48, 'INV-00035', '2026-11-17', 1, 4, NULL, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 958.5000, 0.0000, NULL, 7348.5000, 7348.5000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-17 15:31:13', '2026-11-17 15:31:13', NULL),
(49, 'INV-00036', '2026-11-17', 1, 4, NULL, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 958.5000, 0.0000, NULL, 7348.5000, 7348.5000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-17 15:32:05', '2026-11-17 15:32:05', NULL),
(50, 'INV-00037', '2026-11-17', 1, 4, 5, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 12780.0000, NULL, 0.0000, 0.0000, 1917.0000, 0.0000, NULL, 14697.0000, 14697.0000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-17 16:29:15', '2026-11-17 16:29:15', NULL),
(51, 'INV-00038', '2026-11-17', 1, 4, NULL, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 958.5000, 0.0000, NULL, 7348.5000, 7348.5000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-17 16:29:28', '2026-11-17 16:29:29', NULL),
(52, 'INV-00039', '2026-11-17', 1, 4, NULL, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 958.5000, 0.0000, NULL, 7348.5000, 7348.5000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-17 16:31:15', '2026-11-17 16:31:16', NULL),
(94, 'INV-TEST-001', '2026-11-18', 1, NULL, 52, 1, 1, 4, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 13242.5000, NULL, 0.0000, 0.0000, 1986.3800, 0.0000, NULL, 15228.8800, 0.0000, 'unpaid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-18 17:51:26', '2026-11-18 17:51:26', NULL),
(95, 'INV-TEST-002', '2026-11-18', 1, NULL, 53, 1, 1, 4, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6290.0000, NULL, 0.0000, 0.0000, 943.5000, 0.0000, NULL, 7233.5000, 0.0000, 'unpaid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-18 17:51:26', '2026-11-18 17:51:26', NULL),
(96, 'INV-TEST-003', '2026-11-18', 1, NULL, 54, 1, 1, 4, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 958.5000, 0.0000, NULL, 7348.5000, 0.0000, 'unpaid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-18 17:51:26', '2026-11-18 17:51:26', NULL),
(97, 'INV-TEST-004', '2026-11-18', 1, NULL, 55, 1, 1, 4, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 958.5000, 0.0000, NULL, 7348.5000, 0.0000, 'unpaid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-18 17:51:26', '2026-11-18 17:51:26', NULL),
(98, 'INV-TEST-005', '2026-11-18', 1, NULL, 56, 1, 1, 4, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 958.5000, 0.0000, NULL, 7348.5000, 0.0000, 'unpaid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-18 17:51:26', '2026-11-18 17:51:26', NULL),
(99, 'INV-TEST-006', '2026-11-18', 1, NULL, 57, 1, 1, 4, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 958.5000, 0.0000, NULL, 7348.5000, 0.0000, 'unpaid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-18 17:51:26', '2026-11-18 17:51:26', NULL),
(100, 'INV-TEST-007', '2026-11-18', 1, NULL, 58, 1, 1, 4, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 958.5000, 0.0000, NULL, 7348.5000, 0.0000, 'unpaid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-18 17:51:26', '2026-11-18 17:51:26', NULL),
(101, 'INV-TEST-008', '2026-11-18', 1, NULL, 59, 1, 1, 4, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 958.5000, 0.0000, NULL, 7348.5000, 0.0000, 'unpaid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-18 17:51:26', '2026-11-18 17:51:26', NULL),
(102, 'INV-TEST-009', '2026-11-18', 1, NULL, 60, 1, 1, 4, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 958.5000, 0.0000, NULL, 7348.5000, 0.0000, 'unpaid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-18 17:51:26', '2026-11-18 17:51:26', NULL),
(103, 'INV-TEST-010', '2026-11-18', 1, NULL, 56, 1, 1, 4, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 958.5000, 0.0000, NULL, 7348.5000, 0.0000, 'unpaid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-18 17:51:26', '2026-11-18 17:51:26', NULL),
(104, 'INV-00040', '2026-11-25', 1, 6, NULL, 1, 1, NULL, 2, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6390.0000, NULL, 0.0000, 0.0000, 958.5000, 0.0000, NULL, 7348.5000, 7348.5000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-25 20:27:34', '2026-11-25 20:27:34', NULL),
(105, 'INV-00041', '2026-11-29', 1, 4, NULL, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 400.0000, 'percentage', 1.0000, 4.0000, 0.0000, 0.0000, NULL, 396.0000, 396.0000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-29 12:34:15', '2026-11-29 12:34:15', NULL),
(106, 'INV-00042', '2026-11-29', 1, 4, NULL, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6669.0000, NULL, 0.0000, 0.0000, 976.3500, 0.0000, NULL, 7645.3500, 7645.3500, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-29 15:54:35', '2026-11-29 15:54:35', NULL),
(108, 'INV-00043', '2026-11-29', 1, 4, NULL, 1, 1, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 229.0000, NULL, 0.0000, 0.0000, 34.3500, 0.0000, NULL, 263.3500, 263.3500, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-29 19:43:56', '2026-11-29 19:43:56', NULL),
(109, 'INV-00044', '2026-11-30', 1, 6, NULL, 1, 1, NULL, 2, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6630.0000, NULL, 0.0000, 0.0000, 958.5000, 0.0000, NULL, 7588.5000, 7588.5000, 'paid', 'confirmed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-30 12:55:55', '2026-11-30 12:55:55', NULL);

-- --------------------------------------------------------

--
-- بنية الجدول `sale_order_lines`
--

CREATE TABLE `sale_order_lines` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sale_order_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `variation_id` bigint(20) UNSIGNED DEFAULT NULL,
  `discount_id` bigint(20) UNSIGNED DEFAULT NULL,
  `quantity` decimal(18,4) NOT NULL,
  `unit_id` bigint(20) UNSIGNED NOT NULL,
  `unit_price` decimal(18,4) NOT NULL,
  `discount_type` enum('percentage','fixed','from_table') DEFAULT NULL,
  `discount_value` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `discount_amount` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `tax_id` bigint(20) UNSIGNED DEFAULT NULL,
  `tax_amount` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `total_amount` decimal(18,4) NOT NULL,
  `cost_price` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `warranty_expires_at` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `sale_order_lines`
--

INSERT INTO `sale_order_lines` (`id`, `sale_order_id`, `product_id`, `variation_id`, `discount_id`, `quantity`, `unit_id`, `unit_price`, `discount_type`, `discount_value`, `discount_amount`, `tax_id`, `tax_amount`, `total_amount`, `cost_price`, `warranty_expires_at`, `notes`, `created_at`, `updated_at`) VALUES
(1, 6, 1, NULL, NULL, 1.0000, 1, 6390.0000, 'fixed', 0.0000, 0.0000, 1, 0.0000, 6390.0000, 4500.0000, NULL, NULL, '2026-10-24 18:36:14', '2026-10-24 18:36:14'),
(2, 8, 1, NULL, NULL, 1.0000, 1, 6390.0000, 'fixed', 0.0000, 0.0000, 1, 0.0000, 6390.0000, 4500.0000, NULL, NULL, '2026-10-24 18:37:48', '2026-10-24 18:37:48'),
(3, 9, 1, NULL, NULL, 1.0000, 1, 6390.0000, 'fixed', 0.0000, 0.0000, 1, 0.0000, 6390.0000, 4500.0000, NULL, NULL, '2026-10-25 08:57:43', '2026-10-25 08:57:43'),
(4, 12, 1, NULL, NULL, 1.0000, 1, 6390.0000, 'fixed', 0.0000, 0.0000, 1, 0.0000, 6390.0000, 4500.0000, NULL, NULL, '2026-10-25 12:18:02', '2026-10-25 12:18:02'),
(5, 15, 1, NULL, NULL, 3.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, NULL, 0.0000, 19170.0000, 4500.0000, NULL, NULL, '2026-11-01 20:35:19', '2026-11-01 20:35:19'),
(6, 17, 1, NULL, NULL, 9.0000, 1, 6390.0000, 'fixed', 0.0000, 0.0000, 1, 8626.5000, 66136.5000, 4500.0000, NULL, NULL, '2026-11-02 12:53:58', '2026-11-02 12:53:58'),
(7, 18, 1, NULL, NULL, 1.0000, 1, 6390.0000, 'fixed', 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, NULL, '2026-11-03 18:57:23', '2026-11-03 18:57:23'),
(9, 20, 1, NULL, NULL, 1.0000, 1, 6390.0000, 'fixed', 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, NULL, '2026-11-12 20:28:26', '2026-11-12 20:28:26'),
(10, 22, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, NULL, 0.0000, 6390.0000, 4500.0000, NULL, NULL, '2026-11-14 14:49:15', '2026-11-14 14:49:15'),
(11, 23, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, NULL, 0.0000, 6390.0000, 4500.0000, NULL, NULL, '2026-11-14 14:50:03', '2026-11-14 14:50:03'),
(12, 24, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, NULL, 0.0000, 6390.0000, 4500.0000, NULL, NULL, '2026-11-14 14:59:46', '2026-11-14 14:59:46'),
(13, 25, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, NULL, 0.0000, 6390.0000, 4500.0000, NULL, NULL, '2026-11-14 14:59:55', '2026-11-14 14:59:55'),
(14, 26, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, NULL, 0.0000, 6390.0000, 4500.0000, NULL, NULL, '2026-11-14 15:02:30', '2026-11-14 15:02:30'),
(15, 27, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, NULL, '2026-11-14 16:23:54', '2026-11-14 16:23:54'),
(16, 28, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, NULL, '2026-11-14 16:27:26', '2026-11-14 16:27:26'),
(17, 29, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, NULL, '2026-11-14 16:27:38', '2026-11-14 16:27:38'),
(18, 30, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, NULL, '2026-11-14 16:27:43', '2026-11-14 16:27:43'),
(19, 31, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, NULL, '2026-11-14 16:36:36', '2026-11-14 16:36:36'),
(20, 32, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, NULL, '2026-11-14 18:48:36', '2026-11-14 18:48:36'),
(21, 33, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, NULL, '2026-11-15 12:41:02', '2026-11-15 12:41:02'),
(22, 34, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, NULL, '2026-11-15 12:41:56', '2026-11-15 12:41:56'),
(23, 35, 1, NULL, NULL, 2.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 1917.0000, 14697.0000, 4500.0000, NULL, NULL, '2026-11-16 14:09:58', '2026-11-16 14:09:58'),
(24, 36, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, NULL, '2026-11-16 14:19:08', '2026-11-16 14:19:08'),
(25, 37, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, NULL, '2026-11-16 14:19:20', '2026-11-16 14:19:20'),
(26, 38, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, NULL, '2026-11-16 14:19:26', '2026-11-16 14:19:26'),
(27, 39, 1, NULL, NULL, 2.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 1917.0000, 14697.0000, 4500.0000, NULL, NULL, '2026-11-16 14:36:03', '2026-11-16 14:36:03'),
(28, 40, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, NULL, '2026-11-17 12:50:21', '2026-11-17 12:50:21'),
(29, 41, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, NULL, '2026-11-17 13:34:19', '2026-11-17 13:34:19'),
(30, 42, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, NULL, '2026-11-17 13:53:26', '2026-11-17 13:53:26'),
(31, 43, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, NULL, '2026-11-17 14:19:25', '2026-11-17 14:19:25'),
(32, 44, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, NULL, '2026-11-17 14:54:22', '2026-11-17 14:54:22'),
(33, 45, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, NULL, '2026-11-17 14:55:16', '2026-11-17 14:55:16'),
(34, 46, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, NULL, '2026-11-17 14:55:57', '2026-11-17 14:55:57'),
(35, 47, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, NULL, '2026-11-17 15:24:10', '2026-11-17 15:24:10'),
(36, 48, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, NULL, '2026-11-17 15:31:13', '2026-11-17 15:31:13'),
(37, 49, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, NULL, '2026-11-17 15:32:05', '2026-11-17 15:32:05'),
(38, 50, 1, NULL, NULL, 2.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 1917.0000, 14697.0000, 4500.0000, NULL, NULL, '2026-11-17 16:29:15', '2026-11-17 16:29:15'),
(39, 51, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, NULL, '2026-11-17 16:29:28', '2026-11-17 16:29:29'),
(40, 52, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, NULL, '2026-11-17 16:31:15', '2026-11-17 16:31:15'),
(83, 94, 1, NULL, NULL, 2.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 1917.0000, 14697.0000, 4500.0000, NULL, 'فاتورة تجريبية متعددة البنود', '2026-11-18 17:51:26', '2026-11-18 17:51:26'),
(84, 94, 2, 1, NULL, 1.0000, 2, 462.5000, NULL, 0.0000, 0.0000, 1, 69.3800, 531.8800, 370.0000, NULL, 'سماعة - كمية ضمن الرصيد المتاح', '2026-11-18 17:51:26', '2026-11-18 17:51:26'),
(85, 95, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 100.0000, 1, 943.5000, 7233.5000, 4500.0000, NULL, 'خصم تجريبي 100 ريال', '2026-11-18 17:51:26', '2026-11-18 17:51:26'),
(86, 96, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, 'سطر تجريبي', '2026-11-18 17:51:26', '2026-11-18 17:51:26'),
(87, 97, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, 'سطر تجريبي', '2026-11-18 17:51:26', '2026-11-18 17:51:26'),
(88, 98, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, 'سطر تجريبي', '2026-11-18 17:51:26', '2026-11-18 17:51:26'),
(89, 99, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, 'سطر تجريبي', '2026-11-18 17:51:26', '2026-11-18 17:51:26'),
(90, 100, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, 'سطر تجريبي', '2026-11-18 17:51:26', '2026-11-18 17:51:26'),
(91, 101, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, 'سطر تجريبي', '2026-11-18 17:51:26', '2026-11-18 17:51:26'),
(92, 102, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, 'سطر تجريبي', '2026-11-18 17:51:26', '2026-11-18 17:51:26'),
(93, 103, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, 'سطر تجريبي', '2026-11-18 17:51:26', '2026-11-18 17:51:26'),
(94, 104, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, NULL, '2026-11-25 20:27:34', '2026-11-25 20:27:34'),
(95, 105, 3, NULL, NULL, 5.0000, 2, 80.0000, NULL, 0.0000, 0.0000, NULL, 0.0000, 400.0000, 60.0000, NULL, NULL, '2026-11-29 12:34:15', '2026-11-29 12:34:15'),
(96, 106, 3, NULL, NULL, 2.0000, 2, 80.0000, NULL, 0.0000, 0.0000, NULL, 0.0000, 160.0000, 60.0000, NULL, NULL, '2026-11-29 15:54:35', '2026-11-29 15:54:35'),
(97, 106, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, NULL, '2026-11-29 15:54:35', '2026-11-29 15:54:35'),
(98, 106, 10, NULL, NULL, 1.0000, 1, 119.0000, NULL, 0.0000, 0.0000, 1, 17.8500, 136.8500, 65.0000, NULL, NULL, '2026-11-29 15:54:35', '2026-11-29 15:54:35'),
(100, 108, 12, NULL, NULL, 4.0000, 1, 35.0000, NULL, 0.0000, 0.0000, 1, 21.0000, 161.0000, 18.0000, NULL, NULL, '2026-11-29 19:43:56', '2026-11-29 19:43:56'),
(101, 108, 8, NULL, NULL, 1.0000, 1, 89.0000, NULL, 0.0000, 0.0000, 1, 13.3500, 102.3500, 48.0000, NULL, NULL, '2026-11-29 19:43:56', '2026-11-29 19:43:56'),
(102, 109, 1, NULL, NULL, 1.0000, 1, 6390.0000, NULL, 0.0000, 0.0000, 1, 958.5000, 7348.5000, 4500.0000, NULL, NULL, '2026-11-30 12:55:55', '2026-11-30 12:55:55'),
(103, 109, 3, NULL, NULL, 3.0000, 2, 80.0000, NULL, 0.0000, 0.0000, NULL, 0.0000, 240.0000, 60.0000, NULL, NULL, '2026-11-30 12:55:55', '2026-11-30 12:55:55');

-- --------------------------------------------------------

--
-- بنية الجدول `sale_payments`
--

CREATE TABLE `sale_payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sale_order_id` bigint(20) UNSIGNED NOT NULL,
  `pos_session_id` bigint(20) UNSIGNED DEFAULT NULL,
  `date` date NOT NULL,
  `amount` decimal(18,4) NOT NULL,
  `payment_method_id` bigint(20) UNSIGNED NOT NULL,
  `treasury_id` bigint(20) UNSIGNED DEFAULT NULL,
  `bank_account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reference` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `sale_payments`
--

INSERT INTO `sale_payments` (`id`, `sale_order_id`, `pos_session_id`, `date`, `amount`, `payment_method_id`, `treasury_id`, `bank_account_id`, `reference`, `notes`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 12, NULL, '2026-10-25', 5751.0000, 1, 1, 1, NULL, NULL, 1, '2026-10-25 12:18:15', '2026-10-25 12:18:15'),
(2, 15, NULL, '2026-11-01', 19170.0000, 3, 1, 1, '754749874', NULL, 1, '2026-11-01 20:35:41', '2026-11-01 20:35:41'),
(3, 17, NULL, '2026-11-03', 66136.5000, 1, 1, 1, NULL, NULL, 1, '2026-11-03 18:48:09', '2026-11-03 18:48:09'),
(4, 18, NULL, '2026-11-03', 7348.5000, 1, 1, 1, NULL, NULL, 1, '2026-11-03 19:18:55', '2026-11-03 19:18:55'),
(5, 22, 4, '2026-11-14', 7348.5000, 1, 1, NULL, NULL, 'دفع نقطة بيع POS', 1, '2026-11-14 14:49:15', '2026-11-14 14:49:15'),
(6, 23, 4, '2026-11-14', 7348.5000, 1, 1, NULL, NULL, 'دفع نقطة بيع POS', 1, '2026-11-14 14:50:03', '2026-11-14 14:50:03'),
(7, 24, 4, '2026-11-14', 7348.5000, 1, 1, NULL, NULL, 'دفع نقطة بيع POS', 1, '2026-11-14 14:59:46', '2026-11-14 14:59:46'),
(8, 25, 4, '2026-11-14', 7348.5000, 2, 1, NULL, NULL, 'دفع نقطة بيع POS', 1, '2026-11-14 14:59:55', '2026-11-14 14:59:55'),
(9, 26, 4, '2026-11-14', 7348.5000, 2, 1, NULL, NULL, 'دفع نقطة بيع POS', 1, '2026-11-14 15:02:30', '2026-11-14 15:02:30'),
(10, 27, 4, '2026-11-14', 7348.5000, 2, 1, NULL, NULL, 'دفع نقطة بيع POS', 1, '2026-11-14 16:23:54', '2026-11-14 16:23:54'),
(11, 28, 4, '2026-11-14', 7348.5000, 1, 1, NULL, NULL, 'دفع نقطة بيع POS', 1, '2026-11-14 16:27:26', '2026-11-14 16:27:26'),
(12, 29, 4, '2026-11-14', 7348.5000, 2, 1, NULL, NULL, 'دفع نقطة بيع POS', 1, '2026-11-14 16:27:38', '2026-11-14 16:27:38'),
(13, 30, 4, '2026-11-14', 7348.5000, 2, 1, NULL, NULL, 'دفع نقطة بيع POS', 1, '2026-11-14 16:27:43', '2026-11-14 16:27:43'),
(14, 31, 4, '2026-11-14', 7348.5000, 1, 1, NULL, NULL, 'دفع نقطة بيع POS', 1, '2026-11-14 16:36:36', '2026-11-14 16:36:36'),
(15, 32, 4, '2026-11-14', 7348.5000, 1, 1, NULL, NULL, 'دفع نقطة بيع POS', 1, '2026-11-14 18:48:36', '2026-11-14 18:48:36'),
(16, 33, 4, '2026-11-15', 7348.5000, 1, 1, NULL, NULL, 'دفع نقطة بيع POS', 1, '2026-11-15 12:41:02', '2026-11-15 12:41:02'),
(17, 34, 4, '2026-11-15', 8648.5000, 1, 1, NULL, NULL, 'دفع نقطة بيع POS', 1, '2026-11-15 12:41:56', '2026-11-15 12:41:56'),
(18, 35, 4, '2026-11-16', 14697.0000, 1, 1, NULL, NULL, 'دفع نقطة بيع POS', 1, '2026-11-16 14:09:58', '2026-11-16 14:09:58'),
(19, 36, 4, '2026-11-16', 7348.5000, 2, 1, NULL, NULL, 'دفع نقطة بيع POS', 1, '2026-11-16 14:19:08', '2026-11-16 14:19:08'),
(20, 37, 4, '2026-11-16', 7348.5000, 1, 1, NULL, NULL, 'دفع نقطة بيع POS', 1, '2026-11-16 14:19:20', '2026-11-16 14:19:20'),
(21, 38, 4, '2026-11-16', 7348.5000, 1, 1, NULL, NULL, 'دفع نقطة بيع POS', 1, '2026-11-16 14:19:26', '2026-11-16 14:19:26'),
(22, 39, 4, '2026-11-16', 14697.0000, 1, 1, NULL, NULL, 'دفع نقطة بيع POS', 1, '2026-11-16 14:36:03', '2026-11-16 14:36:03'),
(23, 40, 4, '2026-11-17', 7348.5000, 1, 1, NULL, NULL, 'دفع نقطة بيع POS', 1, '2026-11-17 12:50:21', '2026-11-17 12:50:21'),
(24, 41, 4, '2026-11-17', 7348.5000, 1, 1, NULL, NULL, 'دفع نقطة بيع POS', 1, '2026-11-17 13:34:19', '2026-11-17 13:34:19'),
(25, 42, 4, '2026-11-17', 7348.5000, 1, 1, NULL, NULL, 'دفع نقطة بيع POS', 1, '2026-11-17 13:53:26', '2026-11-17 13:53:26'),
(26, 43, 4, '2026-11-17', 7348.5000, 1, 1, NULL, NULL, 'دفع نقطة بيع POS', 1, '2026-11-17 14:19:25', '2026-11-17 14:19:25'),
(27, 44, 4, '2026-11-17', 7348.5000, 1, 1, NULL, NULL, 'دفع نقطة بيع POS', 1, '2026-11-17 14:54:22', '2026-11-17 14:54:22'),
(28, 45, 4, '2026-11-17', 7348.5000, 4, 1, NULL, NULL, 'دفع نقطة بيع POS', 1, '2026-11-17 14:55:16', '2026-11-17 14:55:16'),
(29, 46, 4, '2026-11-17', 7348.5000, 4, 1, NULL, NULL, 'دفع نقطة بيع POS', 1, '2026-11-17 14:55:57', '2026-11-17 14:55:57'),
(30, 47, 4, '2026-11-17', 7348.5000, 2, 1, NULL, NULL, 'دفع نقطة بيع POS', 1, '2026-11-17 15:24:10', '2026-11-17 15:24:10'),
(31, 48, 4, '2026-11-17', 7348.5000, 2, 1, NULL, NULL, 'دفع نقطة بيع POS', 1, '2026-11-17 15:31:13', '2026-11-17 15:31:13'),
(32, 49, 4, '2026-11-17', 7348.5000, 2, 1, NULL, NULL, 'دفع نقطة بيع POS', 1, '2026-11-17 15:32:05', '2026-11-17 15:32:05'),
(33, 50, 4, '2026-11-17', 14697.0000, 4, 1, NULL, NULL, 'دفع نقطة بيع POS', 1, '2026-11-17 16:29:15', '2026-11-17 16:29:15'),
(34, 51, 4, '2026-11-17', 7348.5000, 1, 1, NULL, NULL, 'دفع نقطة بيع POS', 1, '2026-11-17 16:29:29', '2026-11-17 16:29:29'),
(35, 52, 4, '2026-11-17', 7348.5000, 1, 1, NULL, NULL, 'دفع نقطة بيع POS', 1, '2026-11-17 16:31:15', '2026-11-17 16:31:15'),
(36, 104, 6, '2026-11-25', 7348.5000, 1, 1, NULL, NULL, 'دفع نقطة بيع POS', 2, '2026-11-25 20:27:34', '2026-11-25 20:27:34'),
(37, 105, 4, '2026-11-29', 396.0000, 1, 1, NULL, NULL, 'دفع نقطة بيع POS', 1, '2026-11-29 12:34:15', '2026-11-29 12:34:15'),
(38, 106, 4, '2026-11-29', 7645.3500, 1, 1, NULL, NULL, 'دفع نقطة بيع POS', 1, '2026-11-29 15:54:35', '2026-11-29 15:54:35'),
(39, 108, 4, '2026-11-29', 263.3500, 1, 1, NULL, NULL, 'دفع نقطة بيع POS', 1, '2026-11-29 19:43:56', '2026-11-29 19:43:56'),
(40, 109, 6, '2026-11-30', 7588.5000, 1, 1, NULL, NULL, 'دفع نقطة بيع POS', 2, '2026-11-30 12:55:55', '2026-11-30 12:55:55');

-- --------------------------------------------------------

--
-- بنية الجدول `sale_returns`
--

CREATE TABLE `sale_returns` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `return_number` varchar(30) NOT NULL,
  `date` date NOT NULL,
  `fiscal_year_id` bigint(20) UNSIGNED NOT NULL,
  `original_sale_id` bigint(20) UNSIGNED NOT NULL,
  `contact_id` bigint(20) UNSIGNED DEFAULT NULL,
  `branch_id` bigint(20) UNSIGNED NOT NULL,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `total_amount` decimal(18,4) NOT NULL,
  `tax_amount` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `status` enum('draft','confirmed','cancelled') NOT NULL DEFAULT 'draft',
  `refund_method` enum('cash','credit','replacement') NOT NULL DEFAULT 'cash',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `sale_returns`
--

INSERT INTO `sale_returns` (`id`, `return_number`, `date`, `fiscal_year_id`, `original_sale_id`, `contact_id`, `branch_id`, `warehouse_id`, `user_id`, `total_amount`, `tax_amount`, `status`, `refund_method`, `notes`, `created_at`, `updated_at`) VALUES
(1, 'SRT-00001', '2026-10-25', 1, 6, NULL, 1, 1, 1, 6390.0000, 0.0000, 'confirmed', 'cash', NULL, '2026-10-25 08:15:13', '2026-10-25 08:15:13'),
(2, 'SRT-00002', '2026-11-19', 1, 9, NULL, 1, 1, 1, 6390.0000, 0.0000, 'draft', 'credit', NULL, '2026-11-01 20:28:25', '2026-11-17 13:43:12'),
(3, 'SRT-00003', '2026-12-01', 1, 104, NULL, 1, 1, 1, 6390.0000, 0.0000, 'confirmed', 'cash', NULL, '2026-12-01 13:20:26', '2026-12-01 13:20:26');

-- --------------------------------------------------------

--
-- بنية الجدول `sale_return_lines`
--

CREATE TABLE `sale_return_lines` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sale_return_id` bigint(20) UNSIGNED NOT NULL,
  `original_line_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `variation_id` bigint(20) UNSIGNED DEFAULT NULL,
  `quantity` decimal(18,4) NOT NULL,
  `unit_id` bigint(20) UNSIGNED NOT NULL,
  `unit_price` decimal(18,4) NOT NULL,
  `return_cost_price` decimal(18,4) NOT NULL,
  `tax_amount` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `total_amount` decimal(18,4) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `sale_return_lines`
--

INSERT INTO `sale_return_lines` (`id`, `sale_return_id`, `original_line_id`, `product_id`, `variation_id`, `quantity`, `unit_id`, `unit_price`, `return_cost_price`, `tax_amount`, `total_amount`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 1, NULL, 1.0000, 1, 6390.0000, 4500.0000, 0.0000, 6390.0000, '2026-10-25 08:15:13', '2026-10-25 08:15:13'),
(2, 2, 3, 1, NULL, 1.0000, 1, 6390.0000, 4500.0000, 0.0000, 6390.0000, '2026-11-01 20:28:25', '2026-11-01 20:28:25'),
(3, 3, 94, 1, NULL, 1.0000, 1, 6390.0000, 4500.0000, 0.0000, 6390.0000, '2026-12-01 13:20:26', '2026-12-01 13:20:26');

-- --------------------------------------------------------

--
-- بنية الجدول `sale_return_line_serials`
--

CREATE TABLE `sale_return_line_serials` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sale_return_line_id` bigint(20) UNSIGNED NOT NULL,
  `serial_id` bigint(20) UNSIGNED NOT NULL,
  `cost_price` decimal(18,4) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `sale_return_payments`
--

CREATE TABLE `sale_return_payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sale_return_id` bigint(20) UNSIGNED NOT NULL,
  `date` date NOT NULL,
  `amount` decimal(18,4) NOT NULL,
  `payment_method_id` bigint(20) UNSIGNED NOT NULL,
  `reference` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `selling_price_groups`
--

CREATE TABLE `selling_price_groups` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(191) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `selling_price_groups`
--

INSERT INTO `selling_price_groups` (`id`, `name`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'سعر التجزئة', 'سعر البيع الافتراضي للمستهلك', 1, '2026-10-21 21:49:12', '2026-11-01 20:40:23');

-- --------------------------------------------------------

--
-- بنية الجدول `serial_events`
--

CREATE TABLE `serial_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `serial_id` bigint(20) UNSIGNED NOT NULL,
  `event_type` enum('purchased','transferred','sold','returned','damaged','adjusted','returned_to_supplier') NOT NULL,
  `from_warehouse_id` bigint(20) UNSIGNED DEFAULT NULL,
  `to_warehouse_id` bigint(20) UNSIGNED DEFAULT NULL,
  `from_status` varchar(30) NOT NULL,
  `to_status` varchar(30) NOT NULL,
  `reference_type` varchar(50) DEFAULT NULL,
  `reference_id` bigint(20) UNSIGNED DEFAULT NULL,
  `unit_cost` decimal(18,4) DEFAULT NULL,
  `unit_price` decimal(18,4) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- القوادح `serial_events`
--
DELIMITER $$
CREATE TRIGGER `trg_serial_events_prevent_delete` BEFORE DELETE ON `serial_events` FOR EACH ROW BEGIN
                SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'serial_events is an immutable ledger and cannot be deleted.';
            END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_serial_events_prevent_update` BEFORE UPDATE ON `serial_events` FOR EACH ROW BEGIN
                SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'serial_events is an immutable ledger and cannot be updated.';
            END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- بنية الجدول `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('9gZKkjX7m5CSUn0h2AV5W2sxYnnhmzPyjQP6ZVjo', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiZEM5ZEdtOTFabVRCTllBYVJ5MGR5cEZ1WGZtV2pkdm96YzlpVWNZeSI7czozOiJ1cmwiO2E6MTp7czo4OiJpbnRlbmRlZCI7czozNzoiaHR0cDovLzEyNy4wLjAuMTo4MDAwL3Byb2R1Y3RzL2NyZWF0ZSI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1796243914),
('p8nahdMtKzi1YUYGawMSLB6u9wk3JynJaqxukwUj', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'YTo2OntzOjY6Il90b2tlbiI7czo0MDoidHpQWlMwQ21rN2JMQmhFWDJnWEJseEdtRnFWdEpsczJFSWRPUTJJUCI7czozOiJ1cmwiO2E6MDp7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjE7czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6ImVmYmFjNTRhYjk5MjljYmVjNzA3NmI1OTZiMGNhZGQ5ZTQ3NWNkMjU3NTcwNDE0YWQ1ZTc1ZWQzNmViZTVjYWIiO3M6OToiX3ByZXZpb3VzIjthOjI6e3M6MzoidXJsIjtzOjQwOiJodHRwOi8vMTI3LjAuMC4xOjgwMDAvY29udGFjdHMvNjcvdmlzaXRzIjtzOjU6InJvdXRlIjtzOjIzOiJjb250YWN0cy52aXNpdHMuaGlzdG9yeSI7fX0=', 1796247052);

-- --------------------------------------------------------

--
-- بنية الجدول `shipments`
--

CREATE TABLE `shipments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sale_order_id` bigint(20) UNSIGNED NOT NULL,
  `shipping_company_id` bigint(20) UNSIGNED DEFAULT NULL,
  `tracking_number` varchar(255) DEFAULT NULL,
  `shipped_at` timestamp NULL DEFAULT NULL,
  `delivered_at` timestamp NULL DEFAULT NULL,
  `shipping_cost` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `status` enum('pending','packed','shipped','delivered','cancelled','returned') NOT NULL DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `shipments`
--

INSERT INTO `shipments` (`id`, `sale_order_id`, `shipping_company_id`, `tracking_number`, `shipped_at`, `delivered_at`, `shipping_cost`, `status`, `notes`, `created_at`, `updated_at`) VALUES
(1, 20, 1, '5555', NULL, NULL, 120.0000, 'pending', 'عامل مثالي وسريع', '2026-11-13 18:05:26', '2026-11-13 18:05:26');

-- --------------------------------------------------------

--
-- بنية الجدول `shipping_companies`
--

CREATE TABLE `shipping_companies` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(191) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `shipping_companies`
--

INSERT INTO `shipping_companies` (`id`, `name`, `phone`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'جودادي', '05778759', 1, '2026-10-29 19:58:17', '2026-10-29 19:58:17');

-- --------------------------------------------------------

--
-- بنية الجدول `stock_adjustments`
--

CREATE TABLE `stock_adjustments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `adjustment_number` varchar(30) NOT NULL,
  `type` enum('receiving_voucher','delivery_voucher','stocktaking') NOT NULL,
  `date` date NOT NULL,
  `fiscal_year_id` bigint(20) UNSIGNED NOT NULL,
  `branch_id` bigint(20) UNSIGNED NOT NULL,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `contact_id` bigint(20) UNSIGNED DEFAULT NULL,
  `cost_center_id` bigint(20) UNSIGNED DEFAULT NULL,
  `status` enum('draft','posted') NOT NULL DEFAULT 'draft',
  `shipping_status` varchar(50) DEFAULT NULL,
  `shipping_company` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `payment_status` varchar(50) DEFAULT NULL,
  `total_before_tax` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `tax_amount` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `discount_amount` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `final_total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `paid_amount` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `due_amount` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `return_due_amount` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `attachment_path` varchar(255) DEFAULT NULL,
  `external_reference` varchar(255) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `stock_adjustments`
--

INSERT INTO `stock_adjustments` (`id`, `adjustment_number`, `type`, `date`, `fiscal_year_id`, `branch_id`, `warehouse_id`, `contact_id`, `cost_center_id`, `status`, `shipping_status`, `shipping_company`, `notes`, `payment_method`, `payment_status`, `total_before_tax`, `tax_amount`, `discount_amount`, `final_total`, `paid_amount`, `due_amount`, `return_due_amount`, `attachment_path`, `external_reference`, `created_by`, `created_at`, `updated_at`) VALUES
(3, 'RCV-00001', 'receiving_voucher', '2026-10-23', 1, 1, 1, NULL, NULL, 'posted', NULL, NULL, NULL, NULL, NULL, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, NULL, 1, '2026-10-22 22:01:34', '2026-10-22 22:01:34'),
(4, 'RCV-00002', 'receiving_voucher', '2026-10-23', 1, 1, 1, NULL, NULL, 'posted', NULL, NULL, NULL, NULL, NULL, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, NULL, 1, '2026-10-22 22:02:46', '2026-10-22 22:02:46'),
(5, 'RCV-00003', 'delivery_voucher', '2026-10-23', 1, 1, 1, NULL, NULL, 'posted', NULL, NULL, NULL, NULL, NULL, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, NULL, 1, '2026-10-23 13:19:59', '2026-10-23 13:19:59'),
(6, 'RCV-00004', 'delivery_voucher', '2026-11-07', 1, 1, 1, NULL, NULL, 'posted', NULL, NULL, NULL, NULL, NULL, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, NULL, 1, '2026-11-07 20:07:53', '2026-11-07 20:07:53'),
(7, 'RCV-00005', 'receiving_voucher', '2026-11-19', 1, 1, 1, NULL, NULL, 'posted', NULL, NULL, NULL, NULL, NULL, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, NULL, 1, '2026-11-19 18:07:46', '2026-11-19 18:07:46'),
(8, 'RCV-00006', 'receiving_voucher', '2026-11-29', 1, 1, 1, NULL, NULL, 'posted', NULL, NULL, NULL, 'نقدي', 'إذن إضافة', 30000.0000, 0.0000, 0.0000, 30000.0000, 0.0000, 0.0000, 0.0000, NULL, NULL, 1, '2026-11-29 12:29:01', '2026-11-29 12:29:01'),
(11, 'RCV-00007', 'delivery_voucher', '2026-11-29', 1, 1, 1, NULL, NULL, 'posted', NULL, NULL, NULL, NULL, 'إذن صرف', 9000.0000, 0.0000, 0.0000, 9000.0000, 0.0000, 0.0000, 0.0000, NULL, NULL, 1, '2026-11-29 17:52:28', '2026-11-29 17:52:28'),
(12, 'RCV-00008', 'receiving_voucher', '2026-11-29', 1, 1, 1, NULL, NULL, 'posted', NULL, 'ارامكو', NULL, 'تحويل بنكي', 'إذن إضافة', 888.0000, 0.0000, 0.0000, 888.0000, 0.0000, 0.0000, 0.0000, NULL, NULL, 1, '2026-11-29 18:42:53', '2026-11-29 18:42:54');

-- --------------------------------------------------------

--
-- بنية الجدول `stock_adjustment_lines`
--

CREATE TABLE `stock_adjustment_lines` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `stock_adjustment_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `variation_id` bigint(20) UNSIGNED DEFAULT NULL,
  `item_no` varchar(50) DEFAULT NULL,
  `supplier_code` varchar(50) DEFAULT NULL,
  `custom_field_4` varchar(100) DEFAULT NULL,
  `serial_id` bigint(20) UNSIGNED DEFAULT NULL,
  `system_quantity` decimal(18,4) DEFAULT NULL,
  `counted_quantity` decimal(18,4) DEFAULT NULL,
  `adjusted_quantity` decimal(18,4) NOT NULL,
  `direction` enum('in','out') NOT NULL,
  `unit_cost` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `stock_adjustment_lines`
--

INSERT INTO `stock_adjustment_lines` (`id`, `stock_adjustment_id`, `product_id`, `variation_id`, `item_no`, `supplier_code`, `custom_field_4`, `serial_id`, `system_quantity`, `counted_quantity`, `adjusted_quantity`, `direction`, `unit_cost`, `notes`, `created_at`, `updated_at`) VALUES
(3, 3, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1.0000, 'in', 4500.0000, NULL, '2026-10-22 22:01:34', '2026-10-22 22:01:34'),
(4, 4, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 409.0000, 'in', 4500.0000, NULL, '2026-10-22 22:02:46', '2026-10-22 22:02:46'),
(5, 5, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 44.0000, 'out', 4500.0000, NULL, '2026-10-23 13:19:59', '2026-10-23 13:19:59'),
(6, 6, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1.0000, 'out', 4500.0000, NULL, '2026-11-07 20:07:53', '2026-11-07 20:07:53'),
(7, 6, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1.0000, 'out', 4500.0000, NULL, '2026-11-07 20:07:53', '2026-11-07 20:07:53'),
(8, 7, 2, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1.0000, 'in', 370.0000, NULL, '2026-11-19 18:07:46', '2026-11-19 18:07:46'),
(9, 8, 3, NULL, '64311', NULL, NULL, NULL, NULL, NULL, 500.0000, 'in', 60.0000, NULL, '2026-11-29 12:29:01', '2026-11-29 12:29:01'),
(12, 11, 1, NULL, 'PRD-98E181', NULL, NULL, NULL, NULL, NULL, 2.0000, 'out', 4500.0000, NULL, '2026-11-29 17:52:28', '2026-11-29 17:52:28'),
(13, 12, 8, NULL, 'PRD-VFITY1', NULL, NULL, NULL, NULL, NULL, 1.0000, 'in', 48.0000, NULL, '2026-11-29 18:42:53', '2026-11-29 18:42:53'),
(14, 12, 3, NULL, '64311', NULL, NULL, NULL, NULL, NULL, 1.0000, 'in', 60.0000, NULL, '2026-11-29 18:42:53', '2026-11-29 18:42:53'),
(15, 12, 14, NULL, 'PRD-WP2OMJ', NULL, NULL, NULL, NULL, NULL, 1.0000, 'in', 390.0000, NULL, '2026-11-29 18:42:53', '2026-11-29 18:42:53'),
(16, 12, 14, NULL, 'PRD-WP2OMJ', NULL, NULL, NULL, NULL, NULL, 1.0000, 'in', 390.0000, NULL, '2026-11-29 18:42:54', '2026-11-29 18:42:54');

-- --------------------------------------------------------

--
-- بنية الجدول `stock_balances`
--

CREATE TABLE `stock_balances` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `variation_id` bigint(20) UNSIGNED DEFAULT NULL,
  `variation_key` bigint(20) UNSIGNED GENERATED ALWAYS AS (coalesce(`variation_id`,0)) STORED,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `quantity` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `avg_cost` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `stock_balances`
--

INSERT INTO `stock_balances` (`id`, `product_id`, `variation_id`, `warehouse_id`, `quantity`, `avg_cost`, `updated_at`) VALUES
(3, 1, NULL, 1, 300.0000, 4500.0000, '2026-12-01 16:20:26'),
(4, 2, 1, 1, 1.0000, 370.0000, '2026-11-29 18:38:35'),
(5, 2, NULL, 1, 0.0000, 370.0000, '2026-11-20 20:43:58'),
(6, 3, NULL, 1, 491.0000, 60.0000, '2026-11-30 15:55:55'),
(7, 2, 2, 1, 1.0000, 370.0000, '2026-11-29 18:38:35'),
(8, 2, 3, 1, 1.0000, 370.0000, '2026-11-29 18:38:35'),
(9, 10, NULL, 1, 0.0000, 65.0000, '2026-11-29 18:54:35'),
(10, 12, NULL, 1, 40.0000, 18.0000, '2026-11-29 22:43:56'),
(13, 8, NULL, 1, 0.0000, 48.0000, '2026-11-29 22:43:56'),
(14, 14, NULL, 1, 2.0000, 390.0000, '2026-11-29 21:42:54');

-- --------------------------------------------------------

--
-- بنية الجدول `stock_movements`
--

CREATE TABLE `stock_movements` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `variation_id` bigint(20) UNSIGNED DEFAULT NULL,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `type` enum('purchase_in','purchase_return_out','sale_out','sale_return_in','transfer_in','transfer_out','opening_stock','adjustment_in','adjustment_out','damaged_out') NOT NULL,
  `direction` enum('in','out') NOT NULL,
  `quantity` decimal(18,4) NOT NULL,
  `unit_cost` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `avg_cost_before` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `avg_cost_after` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `reference_type` varchar(50) DEFAULT NULL,
  `reference_id` bigint(20) UNSIGNED DEFAULT NULL,
  `serial_id` bigint(20) UNSIGNED DEFAULT NULL,
  `fiscal_year_id` bigint(20) UNSIGNED NOT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `stock_movements`
--

INSERT INTO `stock_movements` (`id`, `product_id`, `variation_id`, `warehouse_id`, `type`, `direction`, `quantity`, `unit_cost`, `avg_cost_before`, `avg_cost_after`, `reference_type`, `reference_id`, `serial_id`, `fiscal_year_id`, `created_by`, `created_at`) VALUES
(1, 1, NULL, 1, 'adjustment_in', 'in', 1.0000, 4500.0000, 0.0000, 4500.0000, 'StockAdjustment', 3, NULL, 1, 1, '2026-10-22 22:01:34'),
(2, 1, NULL, 1, 'adjustment_in', 'in', 409.0000, 4500.0000, 4500.0000, 4500.0000, 'StockAdjustment', 4, NULL, 1, 1, '2026-10-22 22:02:46'),
(3, 1, NULL, 1, 'adjustment_out', 'out', 44.0000, 4500.0000, 4500.0000, 4500.0000, 'StockAdjustment', 5, NULL, 1, 1, '2026-10-23 13:19:59'),
(4, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 6, NULL, 1, 1, '2026-10-24 18:36:14'),
(5, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 8, NULL, 1, 1, '2026-10-24 18:37:48'),
(6, 1, NULL, 1, 'sale_return_in', 'in', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleReturn', 1, NULL, 1, 1, '2026-10-25 08:15:13'),
(7, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 9, NULL, 1, 1, '2026-10-25 08:57:43'),
(8, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 12, NULL, 1, 1, '2026-10-25 12:18:02'),
(9, 2, 1, 1, 'purchase_in', 'in', 1.0000, 370.0000, 0.0000, 370.0000, 'PurchaseOrder', 2, NULL, 1, 1, '2026-10-26 13:12:18'),
(10, 1, NULL, 1, 'purchase_in', 'in', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'PurchaseOrder', 3, NULL, 1, 1, '2026-10-29 22:07:19'),
(11, 2, 1, 1, 'purchase_in', 'in', 1.0000, 370.0000, 370.0000, 370.0000, 'PurchaseOrder', 3, NULL, 1, 1, '2026-10-29 22:07:19'),
(12, 2, 1, 1, 'purchase_return_out', 'out', 1.0000, 370.0000, 370.0000, 370.0000, 'PurchaseReturn', 1, NULL, 1, 1, '2026-10-30 11:41:15'),
(13, 1, NULL, 1, 'sale_return_in', 'in', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleReturn', 2, NULL, 1, 1, '2026-11-01 20:28:25'),
(14, 1, NULL, 1, 'sale_out', 'out', 3.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 15, NULL, 1, 1, '2026-11-01 20:35:19'),
(15, 1, NULL, 1, 'sale_out', 'out', 9.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 17, NULL, 1, 1, '2026-11-02 12:53:58'),
(16, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 18, NULL, 1, 1, '2026-11-03 18:57:23'),
(17, 1, NULL, 1, 'adjustment_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'StockAdjustment', 6, NULL, 1, 1, '2026-11-07 20:07:53'),
(18, 1, NULL, 1, 'adjustment_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'StockAdjustment', 6, NULL, 1, 1, '2026-11-07 20:07:53'),
(20, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 20, NULL, 1, 1, '2026-11-12 20:28:26'),
(21, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 22, NULL, 1, 1, '2026-11-14 14:49:15'),
(22, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 23, NULL, 1, 1, '2026-11-14 14:50:03'),
(23, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 24, NULL, 1, 1, '2026-11-14 14:59:46'),
(24, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 25, NULL, 1, 1, '2026-11-14 14:59:55'),
(25, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 26, NULL, 1, 1, '2026-11-14 15:02:30'),
(26, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 27, NULL, 1, 1, '2026-11-14 16:23:54'),
(27, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 28, NULL, 1, 1, '2026-11-14 16:27:26'),
(28, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 29, NULL, 1, 1, '2026-11-14 16:27:38'),
(29, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 30, NULL, 1, 1, '2026-11-14 16:27:43'),
(30, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 31, NULL, 1, 1, '2026-11-14 16:36:36'),
(31, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 32, NULL, 1, 1, '2026-11-14 18:48:36'),
(32, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 33, NULL, 1, 1, '2026-11-15 12:41:02'),
(33, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 34, NULL, 1, 1, '2026-11-15 12:41:56'),
(34, 1, NULL, 1, 'sale_out', 'out', 2.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 35, NULL, 1, 1, '2026-11-16 14:09:58'),
(35, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 36, NULL, 1, 1, '2026-11-16 14:19:08'),
(36, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 37, NULL, 1, 1, '2026-11-16 14:19:20'),
(37, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 38, NULL, 1, 1, '2026-11-16 14:19:26'),
(38, 1, NULL, 1, 'sale_out', 'out', 2.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 39, NULL, 1, 1, '2026-11-16 14:36:03'),
(39, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 40, NULL, 1, 1, '2026-11-17 12:50:21'),
(40, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 41, NULL, 1, 1, '2026-11-17 13:34:19'),
(41, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 42, NULL, 1, 1, '2026-11-17 13:53:26'),
(42, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 43, NULL, 1, 1, '2026-11-17 14:19:25'),
(43, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 44, NULL, 1, 1, '2026-11-17 14:54:22'),
(44, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 45, NULL, 1, 1, '2026-11-17 14:55:16'),
(45, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 46, NULL, 1, 1, '2026-11-17 14:55:57'),
(46, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 47, NULL, 1, 1, '2026-11-17 15:24:10'),
(47, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 48, NULL, 1, 1, '2026-11-17 15:31:13'),
(48, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 49, NULL, 1, 1, '2026-11-17 15:32:05'),
(49, 1, NULL, 1, 'sale_out', 'out', 2.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 50, NULL, 1, 1, '2026-11-17 16:29:15'),
(50, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 51, NULL, 1, 1, '2026-11-17 16:29:29'),
(51, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 52, NULL, 1, 1, '2026-11-17 16:31:15'),
(94, 1, NULL, 1, 'sale_out', 'out', 2.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 94, NULL, 1, 1, '2026-11-18 17:51:26'),
(95, 2, 1, 1, 'sale_out', 'out', 1.0000, 370.0000, 370.0000, 370.0000, 'SaleOrder', 94, NULL, 1, 1, '2026-11-18 17:51:26'),
(96, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 95, NULL, 1, 1, '2026-11-18 17:51:26'),
(97, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 96, NULL, 1, 1, '2026-11-18 17:51:26'),
(98, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 97, NULL, 1, 1, '2026-11-18 17:51:26'),
(99, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 98, NULL, 1, 1, '2026-11-18 17:51:26'),
(100, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 99, NULL, 1, 1, '2026-11-18 17:51:26'),
(101, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 100, NULL, 1, 1, '2026-11-18 17:51:26'),
(102, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 101, NULL, 1, 1, '2026-11-18 17:51:26'),
(103, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 102, NULL, 1, 1, '2026-11-18 17:51:26'),
(104, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 103, NULL, 1, 1, '2026-11-18 17:51:26'),
(105, 2, NULL, 1, 'adjustment_in', 'in', 1.0000, 370.0000, 0.0000, 370.0000, 'StockAdjustment', 7, NULL, 1, 1, '2026-11-19 18:07:46'),
(106, 2, NULL, 1, 'damaged_out', 'out', 1.0000, 370.0000, 370.0000, 370.0000, 'DamagedStock', 1, NULL, 1, 1, '2026-11-20 17:43:58'),
(107, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 104, NULL, 1, 2, '2026-11-25 20:27:34'),
(108, 3, NULL, 1, 'adjustment_in', 'in', 500.0000, 60.0000, 0.0000, 60.0000, 'StockAdjustment', 8, NULL, 1, 1, '2026-11-29 12:29:01'),
(109, 3, NULL, 1, 'sale_out', 'out', 5.0000, 60.0000, 60.0000, 60.0000, 'SaleOrder', 105, NULL, 1, 1, '2026-11-29 12:34:15'),
(110, 2, 1, 1, 'opening_stock', 'in', 1.0000, 370.0000, 370.0000, 370.0000, 'OpeningStock', 1, NULL, 1, 1, '2026-11-29 15:38:35'),
(111, 2, 2, 1, 'opening_stock', 'in', 1.0000, 370.0000, 0.0000, 370.0000, 'OpeningStock', 1, NULL, 1, 1, '2026-11-29 15:38:35'),
(112, 2, 3, 1, 'opening_stock', 'in', 1.0000, 370.0000, 0.0000, 370.0000, 'OpeningStock', 1, NULL, 1, 1, '2026-11-29 15:38:35'),
(113, 10, NULL, 1, 'purchase_in', 'in', 1.0000, 65.0000, 0.0000, 65.0000, 'PurchaseOrder', 4, NULL, 1, 1, '2026-11-29 15:54:08'),
(114, 3, NULL, 1, 'sale_out', 'out', 2.0000, 60.0000, 60.0000, 60.0000, 'SaleOrder', 106, NULL, 1, 1, '2026-11-29 15:54:35'),
(115, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 106, NULL, 1, 1, '2026-11-29 15:54:35'),
(116, 10, NULL, 1, 'sale_out', 'out', 1.0000, 65.0000, 65.0000, 65.0000, 'SaleOrder', 106, NULL, 1, 1, '2026-11-29 15:54:35'),
(117, 12, NULL, 1, 'opening_stock', 'in', 44.0000, 18.0000, 0.0000, 18.0000, 'OpeningStock', 2, NULL, 1, 1, '2026-11-29 16:18:00'),
(118, 1, NULL, 1, 'adjustment_out', 'out', 2.0000, 4500.0000, 4500.0000, 4500.0000, 'StockAdjustment', 11, NULL, 1, 1, '2026-11-29 17:52:28'),
(120, 8, NULL, 1, 'adjustment_in', 'in', 1.0000, 48.0000, 0.0000, 48.0000, 'StockAdjustment', 12, NULL, 1, 1, '2026-11-29 18:42:54'),
(121, 3, NULL, 1, 'adjustment_in', 'in', 1.0000, 60.0000, 60.0000, 60.0000, 'StockAdjustment', 12, NULL, 1, 1, '2026-11-29 18:42:54'),
(122, 14, NULL, 1, 'adjustment_in', 'in', 1.0000, 390.0000, 0.0000, 390.0000, 'StockAdjustment', 12, NULL, 1, 1, '2026-11-29 18:42:54'),
(123, 14, NULL, 1, 'adjustment_in', 'in', 1.0000, 390.0000, 390.0000, 390.0000, 'StockAdjustment', 12, NULL, 1, 1, '2026-11-29 18:42:54'),
(124, 12, NULL, 1, 'sale_out', 'out', 4.0000, 18.0000, 18.0000, 18.0000, 'SaleOrder', 108, NULL, 1, 1, '2026-11-29 19:43:56'),
(125, 8, NULL, 1, 'sale_out', 'out', 1.0000, 48.0000, 48.0000, 48.0000, 'SaleOrder', 108, NULL, 1, 1, '2026-11-29 19:43:56'),
(126, 1, NULL, 1, 'sale_out', 'out', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleOrder', 109, NULL, 1, 2, '2026-11-30 12:55:55'),
(127, 3, NULL, 1, 'sale_out', 'out', 3.0000, 60.0000, 60.0000, 60.0000, 'SaleOrder', 109, NULL, 1, 2, '2026-11-30 12:55:55'),
(128, 1, NULL, 1, 'sale_return_in', 'in', 1.0000, 4500.0000, 4500.0000, 4500.0000, 'SaleReturn', 3, NULL, 1, 1, '2026-12-01 13:20:26');

--
-- القوادح `stock_movements`
--
DELIMITER $$
CREATE TRIGGER `trg_stock_movements_prevent_delete` BEFORE DELETE ON `stock_movements` FOR EACH ROW BEGIN
                SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'stock_movements is an immutable ledger and cannot be deleted.';
            END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_stock_movements_prevent_update` BEFORE UPDATE ON `stock_movements` FOR EACH ROW BEGIN
                SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'stock_movements is an immutable ledger and cannot be updated.';
            END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- بنية الجدول `taxes`
--

CREATE TABLE `taxes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `rate` decimal(5,2) NOT NULL,
  `type` enum('percentage','fixed') NOT NULL DEFAULT 'percentage',
  `tax_type` enum('vat_output','vat_input','other') NOT NULL DEFAULT 'vat_output',
  `account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `taxes`
--

INSERT INTO `taxes` (`id`, `name`, `rate`, `type`, `tax_type`, `account_id`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'ضريبة القيمة المضافة 15%', 15.00, 'percentage', 'vat_output', NULL, 1, '2026-10-21 21:49:12', '2026-10-21 21:49:12');

-- --------------------------------------------------------

--
-- بنية الجدول `treasuries`
--

CREATE TABLE `treasuries` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `branch_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `treasuries`
--

INSERT INTO `treasuries` (`id`, `branch_id`, `name`, `account_id`, `is_default`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'الخزينة الرئيسية', 4, 1, 1, '2026-10-21 21:49:12', '2026-10-21 21:49:12');

-- --------------------------------------------------------

--
-- بنية الجدول `units`
--

CREATE TABLE `units` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `symbol` varchar(20) DEFAULT NULL,
  `base_unit_id` bigint(20) UNSIGNED DEFAULT NULL,
  `operator` enum('*','/') NOT NULL DEFAULT '*',
  `operation_value` decimal(18,4) DEFAULT NULL,
  `allow_decimal` tinyint(1) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `units`
--

INSERT INTO `units` (`id`, `name`, `symbol`, `base_unit_id`, `operator`, `operation_value`, `allow_decimal`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'حبه', NULL, NULL, '*', NULL, 1, 1, '2026-10-22 13:00:29', '2026-10-22 13:00:29'),
(2, 'كرتون', NULL, 1, '*', 24.0000, 1, 1, '2026-10-24 17:51:22', '2026-10-24 17:51:22');

-- --------------------------------------------------------

--
-- بنية الجدول `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `username` varchar(60) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `branch_id` bigint(20) UNSIGNED DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `allow_login` tinyint(1) NOT NULL DEFAULT 1,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `last_login_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `username`, `phone`, `email_verified_at`, `password`, `branch_id`, `is_active`, `allow_login`, `must_change_password`, `last_login_at`, `remember_token`, `deleted_at`, `created_at`, `updated_at`) VALUES
(1, 'مدير النظام', 'admin@erp.local', NULL, NULL, NULL, '$2y$12$EG152ike/I0xz6Wo9fgX8OWk.8Jn1MagNDMpe6BoGbRryD/ZPklom', 1, 1, 1, 0, '2026-12-02 17:38:37', 'oPhWj09TA9K1hJHU1SzlQTQg8n6yPDdRDzc1R91mpB5xqF14pT3OnUGW0uVL', NULL, '2026-10-21 21:49:13', '2026-12-02 17:38:37'),
(2, 'كاشير فرع 1', 'cashier1@erp.local', 'cashier1', NULL, NULL, '$2y$12$PAzSq9J5guDk8oq2eGb7Deudgf312bN1ue4bzOZK.OHRRk/WQ8zym', 1, 1, 1, 0, '2026-11-30 12:46:07', NULL, NULL, '2026-11-25 19:12:37', '2026-11-30 12:46:07'),
(3, 'مدير فرع 1', 'branch_manager1@erp.local', 'branch_manager1', NULL, NULL, '$2y$12$6tgFbohC5vnXi.P3ztS43.7pFXQgG9zI5fu2gqhEEQ48L.L.ymtXG', 1, 1, 1, 0, '2026-11-29 16:58:24', NULL, NULL, '2026-11-25 19:12:38', '2026-11-29 16:58:24'),
(4, 'أمين مخزن فرع 1', 'storekeeper1@erp.local', 'storekeeper1', NULL, NULL, '$2y$12$ZvnJVBBg/.EyDNG13YjbKeaaurge1wYctbYplqG/y9GWw7vw3a4km', 1, 1, 1, 0, '2026-11-30 12:13:23', 'zsbsNPdL9IMudB72XdVU6qb6sWdPdQGqo8dc3F1eFzPc9QwTO8TcoNTV6u5N', NULL, '2026-11-25 19:12:39', '2026-11-30 12:13:23'),
(5, 'أمين مخزن فرع 2', 'storekeeper2@erp.local', 'storekeeper2', '736165711', NULL, '$2y$12$qRxB8kSUlU8HIjoQiSjjmech4sdAkiK9zu8xQKsu7j8XuozDT6oo6', 2, 1, 1, 0, '2026-11-25 20:04:06', NULL, NULL, '2026-11-25 19:12:40', '2026-11-25 20:04:59'),
(6, 'محاسب', 'accountant@erp.local', 'accountant', NULL, NULL, '$2y$12$cJ6N.7tSHY5EqN3GWQ/AauDHfRYI2Nl8WnW9ZazF1.UdW2ed7FjIe', NULL, 1, 1, 0, '2026-11-28 13:03:28', NULL, NULL, '2026-11-25 19:12:40', '2026-11-28 13:03:28');

-- --------------------------------------------------------

--
-- بنية الجدول `variation_templates`
--

CREATE TABLE `variation_templates` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(191) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `variation_templates`
--

INSERT INTO `variation_templates` (`id`, `name`, `created_at`, `updated_at`) VALUES
(1, 'ازرق', '2026-10-26 13:05:53', '2026-10-27 14:41:42'),
(2, 'اللون الاحمر', '2026-10-27 14:41:15', '2026-10-27 14:41:15');

-- --------------------------------------------------------

--
-- بنية الجدول `variation_template_values`
--

CREATE TABLE `variation_template_values` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `variation_template_id` bigint(20) UNSIGNED NOT NULL,
  `value` varchar(191) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `variation_template_values`
--

INSERT INTO `variation_template_values` (`id`, `variation_template_id`, `value`, `created_at`, `updated_at`) VALUES
(2, 2, 'احمر بني داكن', '2026-10-27 14:41:15', '2026-10-27 14:41:15'),
(3, 2, 'احمر غامق', '2026-10-27 14:41:15', '2026-10-27 14:41:15'),
(4, 1, 'ازرق باهت', '2026-10-27 14:41:42', '2026-10-27 14:41:42');

-- --------------------------------------------------------

--
-- بنية الجدول `warehouses`
--

CREATE TABLE `warehouses` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `branch_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `code` varchar(20) NOT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `warehouses`
--

INSERT INTO `warehouses` (`id`, `branch_id`, `name`, `code`, `is_default`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'المخزن الرئيسي', 'WH-MAIN', 1, 1, '2026-10-21 21:49:12', '2026-10-21 21:49:12');

-- --------------------------------------------------------

--
-- بنية الجدول `warranties`
--

CREATE TABLE `warranties` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `duration_months` smallint(6) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `warranties`
--

INSERT INTO `warranties` (`id`, `name`, `duration_months`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'ضمان 6 اشهور', 6, NULL, 1, '2026-10-22 13:01:46', '2026-10-22 13:01:46'),
(2, 'ضمان ثلاث سنوات', 36, NULL, 1, '2026-10-23 18:33:15', '2026-10-23 18:33:15');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `accounts`
--
ALTER TABLE `accounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `accounts_code_unique` (`code`),
  ADD KEY `accounts_parent_id_foreign` (`parent_id`);

--
-- Indexes for table `bank_accounts`
--
ALTER TABLE `bank_accounts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `bank_accounts_account_id_foreign` (`account_id`),
  ADD KEY `bank_accounts_branch_id_index` (`branch_id`);

--
-- Indexes for table `branches`
--
ALTER TABLE `branches`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `branches_code_unique` (`code`),
  ADD KEY `branches_business_id_foreign` (`business_id`);

--
-- Indexes for table `brands`
--
ALTER TABLE `brands`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `businesses`
--
ALTER TABLE `businesses`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_expiration_index` (`expiration`);

--
-- Indexes for table `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_locks_expiration_index` (`expiration`);

--
-- Indexes for table `contacts`
--
ALTER TABLE `contacts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `contacts_code_unique` (`code`),
  ADD KEY `contacts_contact_group_id_foreign` (`contact_group_id`),
  ADD KEY `contacts_representative_id_foreign` (`representative_id`),
  ADD KEY `contacts_selling_price_group_id_foreign` (`selling_price_group_id`),
  ADD KEY `contacts_type_contact_group_id_index` (`type`,`contact_group_id`),
  ADD KEY `contacts_type_is_active_deleted_at_index` (`type`,`is_active`,`deleted_at`),
  ADD KEY `contacts_last_visit_branch_id_foreign` (`last_visit_branch_id`),
  ADD KEY `contacts_next_visit_date_index` (`next_visit_date`);

--
-- Indexes for table `contact_groups`
--
ALTER TABLE `contact_groups`
  ADD PRIMARY KEY (`id`),
  ADD KEY `contact_groups_selling_price_group_id_foreign` (`selling_price_group_id`);

--
-- Indexes for table `contact_ledger_entries`
--
ALTER TABLE `contact_ledger_entries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `contact_ledger_entries_fiscal_year_id_foreign` (`fiscal_year_id`),
  ADD KEY `contact_ledger_entries_contact_id_date_fiscal_year_id_index` (`contact_id`,`date`,`fiscal_year_id`);

--
-- Indexes for table `contact_visits`
--
ALTER TABLE `contact_visits`
  ADD PRIMARY KEY (`id`),
  ADD KEY `contact_visits_representative_id_foreign` (`representative_id`),
  ADD KEY `contact_visits_user_id_foreign` (`user_id`),
  ADD KEY `contact_visits_contact_date_idx` (`contact_id`,`visit_date`),
  ADD KEY `contact_visits_next_date_idx` (`next_visit_date`),
  ADD KEY `contact_visits_branch_next_date_idx` (`branch_id`,`next_visit_date`);

--
-- Indexes for table `cost_centers`
--
ALTER TABLE `cost_centers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `cost_centers_code_unique` (`code`),
  ADD KEY `cost_centers_parent_id_foreign` (`parent_id`);

--
-- Indexes for table `currencies`
--
ALTER TABLE `currencies`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `currencies_code_unique` (`code`);

--
-- Indexes for table `damaged_stock`
--
ALTER TABLE `damaged_stock`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `damaged_stock_reference_number_unique` (`reference_number`),
  ADD KEY `damaged_stock_fiscal_year_id_foreign` (`fiscal_year_id`),
  ADD KEY `damaged_stock_branch_id_foreign` (`branch_id`),
  ADD KEY `damaged_stock_warehouse_id_foreign` (`warehouse_id`),
  ADD KEY `damaged_stock_created_by_foreign` (`created_by`);

--
-- Indexes for table `damaged_stock_lines`
--
ALTER TABLE `damaged_stock_lines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `damaged_stock_lines_damaged_stock_id_foreign` (`damaged_stock_id`),
  ADD KEY `damaged_stock_lines_product_id_foreign` (`product_id`),
  ADD KEY `damaged_stock_lines_variation_id_foreign` (`variation_id`),
  ADD KEY `damaged_stock_lines_serial_id_foreign` (`serial_id`);

--
-- Indexes for table `discounts`
--
ALTER TABLE `discounts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `discounts_is_active_applies_to_target_id_index` (`is_active`,`applies_to`,`target_id`),
  ADD KEY `discounts_branch_id_foreign` (`branch_id`),
  ADD KEY `discounts_brand_id_foreign` (`brand_id`),
  ADD KEY `discounts_category_id_foreign` (`category_id`),
  ADD KEY `discounts_selling_price_group_id_foreign` (`selling_price_group_id`);

--
-- Indexes for table `document_sequences`
--
ALTER TABLE `document_sequences`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `document_sequences_branch_id_fiscal_year_id_doc_type_unique` (`branch_id`,`fiscal_year_id`,`doc_type`),
  ADD KEY `document_sequences_fiscal_year_id_foreign` (`fiscal_year_id`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

--
-- Indexes for table `fiscal_years`
--
ALTER TABLE `fiscal_years`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `fiscal_years_business_id_start_date_unique` (`business_id`,`start_date`),
  ADD KEY `fiscal_years_closed_by_foreign` (`closed_by`);

--
-- Indexes for table `import_batches`
--
ALTER TABLE `import_batches`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `import_batches_batch_number_unique` (`batch_number`),
  ADD KEY `import_batches_user_id_foreign` (`user_id`),
  ADD KEY `import_batches_warehouse_id_foreign` (`warehouse_id`),
  ADD KEY `import_batches_branch_id_file_hash_index` (`branch_id`,`file_hash`);

--
-- Indexes for table `inventory_transfers`
--
ALTER TABLE `inventory_transfers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `inventory_transfers_transfer_number_unique` (`transfer_number`),
  ADD KEY `inventory_transfers_fiscal_year_id_foreign` (`fiscal_year_id`),
  ADD KEY `inventory_transfers_from_warehouse_id_foreign` (`from_warehouse_id`),
  ADD KEY `inventory_transfers_to_warehouse_id_foreign` (`to_warehouse_id`),
  ADD KEY `inventory_transfers_created_by_foreign` (`created_by`),
  ADD KEY `inventory_transfers_received_by_foreign` (`received_by`);

--
-- Indexes for table `inventory_transfer_lines`
--
ALTER TABLE `inventory_transfer_lines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `inventory_transfer_lines_inventory_transfer_id_foreign` (`inventory_transfer_id`),
  ADD KEY `inventory_transfer_lines_product_id_foreign` (`product_id`),
  ADD KEY `inventory_transfer_lines_variation_id_foreign` (`variation_id`),
  ADD KEY `inventory_transfer_lines_serial_id_foreign` (`serial_id`),
  ADD KEY `inventory_transfer_lines_unit_id_foreign` (`unit_id`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indexes for table `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `journal_entries`
--
ALTER TABLE `journal_entries`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `journal_entries_entry_number_unique` (`entry_number`),
  ADD UNIQUE KEY `uq_je_journalable_subtype` (`journalable_type`,`journalable_id`,`entry_subtype`),
  ADD KEY `journal_entries_fiscal_year_id_foreign` (`fiscal_year_id`),
  ADD KEY `journal_entries_posted_by_foreign` (`posted_by`),
  ADD KEY `journal_entries_created_by_foreign` (`created_by`),
  ADD KEY `journal_entries_journalable_type_journalable_id_index` (`journalable_type`,`journalable_id`),
  ADD KEY `journal_entries_date_status_fiscal_year_id_index` (`date`,`status`,`fiscal_year_id`),
  ADD KEY `journal_entries_branch_id_index` (`branch_id`),
  ADD KEY `journal_entries_reversed_entry_id_foreign` (`reversed_entry_id`);

--
-- Indexes for table `journal_lines`
--
ALTER TABLE `journal_lines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `journal_lines_account_id_foreign` (`account_id`),
  ADD KEY `journal_lines_contact_id_foreign` (`contact_id`),
  ADD KEY `journal_lines_journal_entry_id_account_id_index` (`journal_entry_id`,`account_id`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `model_has_permissions`
--
ALTER TABLE `model_has_permissions`
  ADD PRIMARY KEY (`permission_id`,`model_id`,`model_type`),
  ADD KEY `model_has_permissions_model_id_model_type_index` (`model_id`,`model_type`);

--
-- Indexes for table `model_has_roles`
--
ALTER TABLE `model_has_roles`
  ADD PRIMARY KEY (`role_id`,`model_id`,`model_type`),
  ADD KEY `model_has_roles_model_id_model_type_index` (`model_id`,`model_type`);

--
-- Indexes for table `opening_stocks`
--
ALTER TABLE `opening_stocks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `opening_stocks_fiscal_year_id_foreign` (`fiscal_year_id`),
  ADD KEY `opening_stocks_branch_id_foreign` (`branch_id`),
  ADD KEY `opening_stocks_created_by_foreign` (`created_by`);

--
-- Indexes for table `opening_stock_lines`
--
ALTER TABLE `opening_stock_lines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `opening_stock_lines_opening_stock_id_foreign` (`opening_stock_id`),
  ADD KEY `opening_stock_lines_product_id_foreign` (`product_id`),
  ADD KEY `opening_stock_lines_variation_id_foreign` (`variation_id`),
  ADD KEY `opening_stock_lines_warehouse_id_foreign` (`warehouse_id`),
  ADD KEY `opening_stock_lines_serial_id_foreign` (`serial_id`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `payment_methods`
--
ALTER TABLE `payment_methods`
  ADD PRIMARY KEY (`id`),
  ADD KEY `payment_methods_account_id_foreign` (`account_id`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `permissions_name_guard_name_unique` (`name`,`guard_name`);

--
-- Indexes for table `pos_sessions`
--
ALTER TABLE `pos_sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pos_sessions_session_number_unique` (`session_number`),
  ADD KEY `pos_sessions_warehouse_id_foreign` (`warehouse_id`),
  ADD KEY `pos_sessions_treasury_id_foreign` (`treasury_id`),
  ADD KEY `pos_sessions_fiscal_year_id_foreign` (`fiscal_year_id`),
  ADD KEY `pos_sessions_branch_id_status_index` (`branch_id`,`status`),
  ADD KEY `pos_sessions_user_id_index` (`user_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `products_sku_unique` (`sku`),
  ADD KEY `products_brand_id_foreign` (`brand_id`),
  ADD KEY `products_unit_id_foreign` (`unit_id`),
  ADD KEY `products_purchase_unit_id_foreign` (`purchase_unit_id`),
  ADD KEY `products_warranty_id_foreign` (`warranty_id`),
  ADD KEY `products_tax_id_foreign` (`tax_id`),
  ADD KEY `products_income_account_id_foreign` (`income_account_id`),
  ADD KEY `products_cogs_account_id_foreign` (`cogs_account_id`),
  ADD KEY `products_inventory_account_id_foreign` (`inventory_account_id`),
  ADD KEY `products_sku_index` (`sku`),
  ADD KEY `products_barcode_index` (`barcode`),
  ADD KEY `products_category_id_brand_id_tracking_type_index` (`category_id`,`brand_id`,`tracking_type`),
  ADD KEY `products_sub_category_id_foreign` (`sub_category_id`),
  ADD KEY `products_item_no_index` (`item_no`),
  ADD KEY `products_supplier_product_code_index` (`supplier_product_code`),
  ADD KEY `products_egscode_index` (`egscode`),
  ADD KEY `products_is_active_deleted_at_index` (`is_active`,`deleted_at`);

--
-- Indexes for table `product_categories`
--
ALTER TABLE `product_categories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_categories_parent_id_foreign` (`parent_id`);

--
-- Indexes for table `product_price_group_prices`
--
ALTER TABLE `product_price_group_prices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ppgp_prod_group_var_unique` (`product_id`,`selling_price_group_id`,`variation_key`),
  ADD KEY `product_price_group_prices_variation_id_foreign` (`variation_id`),
  ADD KEY `product_price_group_prices_selling_price_group_id_foreign` (`selling_price_group_id`);

--
-- Indexes for table `product_rack_locations`
--
ALTER TABLE `product_rack_locations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `product_rack_locations_product_id_warehouse_id_unique` (`product_id`,`warehouse_id`),
  ADD KEY `product_rack_locations_warehouse_id_foreign` (`warehouse_id`);

--
-- Indexes for table `product_serials`
--
ALTER TABLE `product_serials`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `product_serials_serial_number_unique` (`serial_number`),
  ADD UNIQUE KEY `product_serials_imei1_unique` (`imei1`),
  ADD UNIQUE KEY `product_serials_imei2_unique` (`imei2`),
  ADD KEY `product_serials_product_id_foreign` (`product_id`),
  ADD KEY `product_serials_variation_id_foreign` (`variation_id`),
  ADD KEY `product_serials_warehouse_id_foreign` (`warehouse_id`),
  ADD KEY `product_serials_status_warehouse_id_product_id_index` (`status`,`warehouse_id`,`product_id`);

--
-- Indexes for table `product_variations`
--
ALTER TABLE `product_variations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `product_variations_sku_unique` (`sku`),
  ADD KEY `product_variations_product_id_foreign` (`product_id`);

--
-- Indexes for table `purchase_line_serials`
--
ALTER TABLE `purchase_line_serials`
  ADD PRIMARY KEY (`id`),
  ADD KEY `purchase_line_serials_serial_id_foreign` (`serial_id`),
  ADD KEY `purchase_line_serials_purchase_order_line_id_serial_id_index` (`purchase_order_line_id`,`serial_id`);

--
-- Indexes for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `purchase_orders_order_number_unique` (`order_number`),
  ADD KEY `purchase_orders_fiscal_year_id_foreign` (`fiscal_year_id`),
  ADD KEY `purchase_orders_branch_id_foreign` (`branch_id`),
  ADD KEY `purchase_orders_warehouse_id_foreign` (`warehouse_id`),
  ADD KEY `purchase_orders_user_id_foreign` (`user_id`),
  ADD KEY `purchase_orders_contact_id_date_fiscal_year_id_index` (`contact_id`,`date`,`fiscal_year_id`),
  ADD KEY `purchase_orders_purchase_request_id_foreign` (`purchase_request_id`);

--
-- Indexes for table `purchase_order_lines`
--
ALTER TABLE `purchase_order_lines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `purchase_order_lines_purchase_order_id_foreign` (`purchase_order_id`),
  ADD KEY `purchase_order_lines_product_id_foreign` (`product_id`),
  ADD KEY `purchase_order_lines_variation_id_foreign` (`variation_id`),
  ADD KEY `purchase_order_lines_unit_id_foreign` (`unit_id`),
  ADD KEY `purchase_order_lines_tax_id_foreign` (`tax_id`),
  ADD KEY `purchase_order_lines_purchase_request_line_id_foreign` (`purchase_request_line_id`);

--
-- Indexes for table `purchase_payments`
--
ALTER TABLE `purchase_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `purchase_payments_payment_method_id_foreign` (`payment_method_id`),
  ADD KEY `purchase_payments_treasury_id_foreign` (`treasury_id`),
  ADD KEY `purchase_payments_bank_account_id_foreign` (`bank_account_id`),
  ADD KEY `purchase_payments_created_by_foreign` (`created_by`),
  ADD KEY `purchase_payments_purchase_order_id_date_index` (`purchase_order_id`,`date`);

--
-- Indexes for table `purchase_requests`
--
ALTER TABLE `purchase_requests`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `purchase_requests_request_number_unique` (`request_number`),
  ADD KEY `purchase_requests_supplier_id_foreign` (`supplier_id`),
  ADD KEY `purchase_requests_branch_id_foreign` (`branch_id`),
  ADD KEY `purchase_requests_warehouse_id_foreign` (`warehouse_id`),
  ADD KEY `purchase_requests_fiscal_year_id_foreign` (`fiscal_year_id`),
  ADD KEY `purchase_requests_created_by_foreign` (`created_by`);

--
-- Indexes for table `purchase_request_lines`
--
ALTER TABLE `purchase_request_lines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `purchase_request_lines_purchase_request_id_foreign` (`purchase_request_id`),
  ADD KEY `purchase_request_lines_product_id_foreign` (`product_id`),
  ADD KEY `purchase_request_lines_variation_id_foreign` (`variation_id`);

--
-- Indexes for table `purchase_returns`
--
ALTER TABLE `purchase_returns`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `purchase_returns_return_number_unique` (`return_number`),
  ADD KEY `purchase_returns_fiscal_year_id_foreign` (`fiscal_year_id`),
  ADD KEY `purchase_returns_original_purchase_id_foreign` (`original_purchase_id`),
  ADD KEY `purchase_returns_contact_id_foreign` (`contact_id`),
  ADD KEY `purchase_returns_branch_id_foreign` (`branch_id`),
  ADD KEY `purchase_returns_warehouse_id_foreign` (`warehouse_id`),
  ADD KEY `purchase_returns_user_id_foreign` (`user_id`);

--
-- Indexes for table `purchase_return_lines`
--
ALTER TABLE `purchase_return_lines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `purchase_return_lines_purchase_return_id_foreign` (`purchase_return_id`),
  ADD KEY `purchase_return_lines_original_line_id_foreign` (`original_line_id`),
  ADD KEY `purchase_return_lines_product_id_foreign` (`product_id`),
  ADD KEY `purchase_return_lines_variation_id_foreign` (`variation_id`);

--
-- Indexes for table `purchase_return_line_serials`
--
ALTER TABLE `purchase_return_line_serials`
  ADD PRIMARY KEY (`id`),
  ADD KEY `purchase_return_line_serials_serial_id_foreign` (`serial_id`),
  ADD KEY `prl_serials_idx` (`purchase_return_line_id`,`serial_id`);

--
-- Indexes for table `quotations`
--
ALTER TABLE `quotations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `quotations_quotation_number_unique` (`quotation_number`),
  ADD KEY `quotations_fiscal_year_id_foreign` (`fiscal_year_id`),
  ADD KEY `quotations_branch_id_foreign` (`branch_id`),
  ADD KEY `quotations_warehouse_id_foreign` (`warehouse_id`),
  ADD KEY `quotations_user_id_foreign` (`user_id`),
  ADD KEY `quotations_contact_id_date_status_branch_id_index` (`contact_id`,`date`,`status`,`branch_id`);

--
-- Indexes for table `quotation_lines`
--
ALTER TABLE `quotation_lines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `quotation_lines_product_id_foreign` (`product_id`),
  ADD KEY `quotation_lines_variation_id_foreign` (`variation_id`),
  ADD KEY `quotation_lines_unit_id_foreign` (`unit_id`),
  ADD KEY `quotation_lines_quotation_id_product_id_index` (`quotation_id`,`product_id`);

--
-- Indexes for table `representatives`
--
ALTER TABLE `representatives`
  ADD PRIMARY KEY (`id`),
  ADD KEY `representatives_user_id_foreign` (`user_id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `roles_name_guard_name_unique` (`name`,`guard_name`);

--
-- Indexes for table `role_has_permissions`
--
ALTER TABLE `role_has_permissions`
  ADD PRIMARY KEY (`permission_id`,`role_id`),
  ADD KEY `role_has_permissions_role_id_foreign` (`role_id`);

--
-- Indexes for table `sale_drafts`
--
ALTER TABLE `sale_drafts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sale_drafts_draft_number_unique` (`draft_number`),
  ADD KEY `sale_drafts_fiscal_year_id_foreign` (`fiscal_year_id`),
  ADD KEY `sale_drafts_branch_id_foreign` (`branch_id`),
  ADD KEY `sale_drafts_warehouse_id_foreign` (`warehouse_id`),
  ADD KEY `sale_drafts_user_id_foreign` (`user_id`),
  ADD KEY `sale_drafts_contact_id_date_branch_id_index` (`contact_id`,`date`,`branch_id`);

--
-- Indexes for table `sale_draft_lines`
--
ALTER TABLE `sale_draft_lines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sale_draft_lines_product_id_foreign` (`product_id`),
  ADD KEY `sale_draft_lines_variation_id_foreign` (`variation_id`),
  ADD KEY `sale_draft_lines_unit_id_foreign` (`unit_id`),
  ADD KEY `sale_draft_lines_sale_draft_id_product_id_index` (`sale_draft_id`,`product_id`);

--
-- Indexes for table `sale_line_serials`
--
ALTER TABLE `sale_line_serials`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sale_line_serials_sale_order_line_id_serial_id_index` (`sale_order_line_id`,`serial_id`),
  ADD KEY `sale_line_serials_serial_id_index` (`serial_id`);

--
-- Indexes for table `sale_orders`
--
ALTER TABLE `sale_orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sale_orders_order_number_unique` (`order_number`),
  ADD KEY `sale_orders_fiscal_year_id_foreign` (`fiscal_year_id`),
  ADD KEY `sale_orders_pos_session_id_foreign` (`pos_session_id`),
  ADD KEY `sale_orders_warehouse_id_foreign` (`warehouse_id`),
  ADD KEY `sale_orders_user_id_foreign` (`user_id`),
  ADD KEY `sale_orders_representative_id_foreign` (`representative_id`),
  ADD KEY `sale_orders_shipping_company_id_foreign` (`shipping_company_id`),
  ADD KEY `sale_orders_discount_id_foreign` (`discount_id`),
  ADD KEY `sale_orders_source_draft_id_foreign` (`source_draft_id`),
  ADD KEY `sale_orders_source_quotation_id_foreign` (`source_quotation_id`),
  ADD KEY `so_search_idx` (`contact_id`,`date`,`status`,`payment_status`,`fiscal_year_id`),
  ADD KEY `sale_orders_branch_id_date_index` (`branch_id`,`date`),
  ADD KEY `sale_orders_cost_center_id_foreign` (`cost_center_id`),
  ADD KEY `sale_orders_selling_price_group_id_foreign` (`selling_price_group_id`),
  ADD KEY `sale_orders_import_batch_id_foreign` (`import_batch_id`),
  ADD KEY `so_branch_metrics_covering_idx` (`branch_id`,`deleted_at`,`payment_status`,`total_amount`,`paid_amount`);

--
-- Indexes for table `sale_order_lines`
--
ALTER TABLE `sale_order_lines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sale_order_lines_product_id_foreign` (`product_id`),
  ADD KEY `sale_order_lines_variation_id_foreign` (`variation_id`),
  ADD KEY `sale_order_lines_discount_id_foreign` (`discount_id`),
  ADD KEY `sale_order_lines_unit_id_foreign` (`unit_id`),
  ADD KEY `sale_order_lines_tax_id_foreign` (`tax_id`),
  ADD KEY `sale_order_lines_sale_order_id_product_id_index` (`sale_order_id`,`product_id`);

--
-- Indexes for table `sale_payments`
--
ALTER TABLE `sale_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sale_payments_pos_session_id_foreign` (`pos_session_id`),
  ADD KEY `sale_payments_payment_method_id_foreign` (`payment_method_id`),
  ADD KEY `sale_payments_treasury_id_foreign` (`treasury_id`),
  ADD KEY `sale_payments_bank_account_id_foreign` (`bank_account_id`),
  ADD KEY `sale_payments_created_by_foreign` (`created_by`),
  ADD KEY `sale_payments_sale_order_id_date_pos_session_id_index` (`sale_order_id`,`date`,`pos_session_id`);

--
-- Indexes for table `sale_returns`
--
ALTER TABLE `sale_returns`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sale_returns_return_number_unique` (`return_number`),
  ADD KEY `sale_returns_fiscal_year_id_foreign` (`fiscal_year_id`),
  ADD KEY `sale_returns_branch_id_foreign` (`branch_id`),
  ADD KEY `sale_returns_warehouse_id_foreign` (`warehouse_id`),
  ADD KEY `sale_returns_user_id_foreign` (`user_id`),
  ADD KEY `sale_returns_original_sale_id_date_status_index` (`original_sale_id`,`date`,`status`),
  ADD KEY `sale_returns_contact_id_date_index` (`contact_id`,`date`);

--
-- Indexes for table `sale_return_lines`
--
ALTER TABLE `sale_return_lines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sale_return_lines_original_line_id_foreign` (`original_line_id`),
  ADD KEY `sale_return_lines_product_id_foreign` (`product_id`),
  ADD KEY `sale_return_lines_variation_id_foreign` (`variation_id`),
  ADD KEY `sale_return_lines_unit_id_foreign` (`unit_id`),
  ADD KEY `sale_return_lines_sale_return_id_product_id_index` (`sale_return_id`,`product_id`);

--
-- Indexes for table `sale_return_line_serials`
--
ALTER TABLE `sale_return_line_serials`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sale_return_line_serials_sale_return_line_id_serial_id_index` (`sale_return_line_id`,`serial_id`),
  ADD KEY `sale_return_line_serials_serial_id_index` (`serial_id`);

--
-- Indexes for table `sale_return_payments`
--
ALTER TABLE `sale_return_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sale_return_payments_payment_method_id_foreign` (`payment_method_id`),
  ADD KEY `sale_return_payments_user_id_foreign` (`user_id`),
  ADD KEY `sale_return_payments_sale_return_id_date_index` (`sale_return_id`,`date`);

--
-- Indexes for table `selling_price_groups`
--
ALTER TABLE `selling_price_groups`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `serial_events`
--
ALTER TABLE `serial_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `serial_events_from_warehouse_id_foreign` (`from_warehouse_id`),
  ADD KEY `serial_events_to_warehouse_id_foreign` (`to_warehouse_id`),
  ADD KEY `serial_events_created_by_foreign` (`created_by`),
  ADD KEY `serial_events_serial_id_created_at_index` (`serial_id`,`created_at`),
  ADD KEY `serial_events_reference_type_reference_id_index` (`reference_type`,`reference_id`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `shipments`
--
ALTER TABLE `shipments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `shipments_shipping_company_id_foreign` (`shipping_company_id`),
  ADD KEY `shipments_sale_order_id_status_index` (`sale_order_id`,`status`);

--
-- Indexes for table `shipping_companies`
--
ALTER TABLE `shipping_companies`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `stock_adjustments`
--
ALTER TABLE `stock_adjustments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `stock_adjustments_adjustment_number_unique` (`adjustment_number`),
  ADD KEY `stock_adjustments_fiscal_year_id_foreign` (`fiscal_year_id`),
  ADD KEY `stock_adjustments_branch_id_foreign` (`branch_id`),
  ADD KEY `stock_adjustments_warehouse_id_foreign` (`warehouse_id`),
  ADD KEY `stock_adjustments_created_by_foreign` (`created_by`),
  ADD KEY `stock_adjustments_contact_id_foreign` (`contact_id`),
  ADD KEY `stock_adjustments_cost_center_id_foreign` (`cost_center_id`);

--
-- Indexes for table `stock_adjustment_lines`
--
ALTER TABLE `stock_adjustment_lines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `stock_adjustment_lines_stock_adjustment_id_foreign` (`stock_adjustment_id`),
  ADD KEY `stock_adjustment_lines_product_id_foreign` (`product_id`),
  ADD KEY `stock_adjustment_lines_variation_id_foreign` (`variation_id`),
  ADD KEY `stock_adjustment_lines_serial_id_foreign` (`serial_id`);

--
-- Indexes for table `stock_balances`
--
ALTER TABLE `stock_balances`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sb_prod_wh_var_unique` (`product_id`,`warehouse_id`,`variation_key`),
  ADD KEY `stock_balances_variation_id_foreign` (`variation_id`),
  ADD KEY `stock_balances_warehouse_id_foreign` (`warehouse_id`);

--
-- Indexes for table `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `stock_movements_variation_id_foreign` (`variation_id`),
  ADD KEY `stock_movements_warehouse_id_foreign` (`warehouse_id`),
  ADD KEY `stock_movements_serial_id_foreign` (`serial_id`),
  ADD KEY `stock_movements_fiscal_year_id_foreign` (`fiscal_year_id`),
  ADD KEY `stock_movements_created_by_foreign` (`created_by`),
  ADD KEY `stock_movements_product_id_variation_id_warehouse_id_index` (`product_id`,`variation_id`,`warehouse_id`),
  ADD KEY `stock_movements_type_index` (`type`),
  ADD KEY `stock_movements_created_at_index` (`created_at`),
  ADD KEY `stock_movements_reference_type_reference_id_index` (`reference_type`,`reference_id`);

--
-- Indexes for table `taxes`
--
ALTER TABLE `taxes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `taxes_account_id_foreign` (`account_id`);

--
-- Indexes for table `treasuries`
--
ALTER TABLE `treasuries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `treasuries_account_id_foreign` (`account_id`),
  ADD KEY `treasuries_branch_id_index` (`branch_id`);

--
-- Indexes for table `units`
--
ALTER TABLE `units`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `units_name_unique` (`name`),
  ADD KEY `units_base_unit_id_foreign` (`base_unit_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD UNIQUE KEY `users_username_unique` (`username`),
  ADD KEY `users_branch_id_foreign` (`branch_id`);

--
-- Indexes for table `variation_templates`
--
ALTER TABLE `variation_templates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `variation_templates_name_unique` (`name`);

--
-- Indexes for table `variation_template_values`
--
ALTER TABLE `variation_template_values`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `var_tpl_val_unique` (`variation_template_id`,`value`);

--
-- Indexes for table `warehouses`
--
ALTER TABLE `warehouses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `warehouses_code_unique` (`code`),
  ADD KEY `warehouses_branch_id_index` (`branch_id`);

--
-- Indexes for table `warranties`
--
ALTER TABLE `warranties`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `accounts`
--
ALTER TABLE `accounts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `bank_accounts`
--
ALTER TABLE `bank_accounts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `branches`
--
ALTER TABLE `branches`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `brands`
--
ALTER TABLE `brands`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `businesses`
--
ALTER TABLE `businesses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `contacts`
--
ALTER TABLE `contacts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=72;

--
-- AUTO_INCREMENT for table `contact_groups`
--
ALTER TABLE `contact_groups`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `contact_ledger_entries`
--
ALTER TABLE `contact_ledger_entries`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=71;

--
-- AUTO_INCREMENT for table `contact_visits`
--
ALTER TABLE `contact_visits`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `cost_centers`
--
ALTER TABLE `cost_centers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `currencies`
--
ALTER TABLE `currencies`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `damaged_stock`
--
ALTER TABLE `damaged_stock`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `damaged_stock_lines`
--
ALTER TABLE `damaged_stock_lines`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `discounts`
--
ALTER TABLE `discounts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `document_sequences`
--
ALTER TABLE `document_sequences`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `fiscal_years`
--
ALTER TABLE `fiscal_years`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `import_batches`
--
ALTER TABLE `import_batches`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `inventory_transfers`
--
ALTER TABLE `inventory_transfers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `inventory_transfer_lines`
--
ALTER TABLE `inventory_transfer_lines`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `journal_entries`
--
ALTER TABLE `journal_entries`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `journal_lines`
--
ALTER TABLE `journal_lines`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=110;

--
-- AUTO_INCREMENT for table `opening_stocks`
--
ALTER TABLE `opening_stocks`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `opening_stock_lines`
--
ALTER TABLE `opening_stock_lines`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `payment_methods`
--
ALTER TABLE `payment_methods`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=226;

--
-- AUTO_INCREMENT for table `pos_sessions`
--
ALTER TABLE `pos_sessions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `product_categories`
--
ALTER TABLE `product_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `product_price_group_prices`
--
ALTER TABLE `product_price_group_prices`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `product_rack_locations`
--
ALTER TABLE `product_rack_locations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `product_serials`
--
ALTER TABLE `product_serials`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `product_variations`
--
ALTER TABLE `product_variations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `purchase_line_serials`
--
ALTER TABLE `purchase_line_serials`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `purchase_order_lines`
--
ALTER TABLE `purchase_order_lines`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `purchase_payments`
--
ALTER TABLE `purchase_payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `purchase_requests`
--
ALTER TABLE `purchase_requests`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `purchase_request_lines`
--
ALTER TABLE `purchase_request_lines`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `purchase_returns`
--
ALTER TABLE `purchase_returns`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `purchase_return_lines`
--
ALTER TABLE `purchase_return_lines`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `purchase_return_line_serials`
--
ALTER TABLE `purchase_return_line_serials`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `quotations`
--
ALTER TABLE `quotations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `quotation_lines`
--
ALTER TABLE `quotation_lines`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `representatives`
--
ALTER TABLE `representatives`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `sale_drafts`
--
ALTER TABLE `sale_drafts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `sale_draft_lines`
--
ALTER TABLE `sale_draft_lines`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `sale_line_serials`
--
ALTER TABLE `sale_line_serials`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sale_orders`
--
ALTER TABLE `sale_orders`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=111;

--
-- AUTO_INCREMENT for table `sale_order_lines`
--
ALTER TABLE `sale_order_lines`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=105;

--
-- AUTO_INCREMENT for table `sale_payments`
--
ALTER TABLE `sale_payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `sale_returns`
--
ALTER TABLE `sale_returns`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `sale_return_lines`
--
ALTER TABLE `sale_return_lines`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `sale_return_line_serials`
--
ALTER TABLE `sale_return_line_serials`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sale_return_payments`
--
ALTER TABLE `sale_return_payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `selling_price_groups`
--
ALTER TABLE `selling_price_groups`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `serial_events`
--
ALTER TABLE `serial_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `shipments`
--
ALTER TABLE `shipments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `shipping_companies`
--
ALTER TABLE `shipping_companies`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `stock_adjustments`
--
ALTER TABLE `stock_adjustments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `stock_adjustment_lines`
--
ALTER TABLE `stock_adjustment_lines`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `stock_balances`
--
ALTER TABLE `stock_balances`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `stock_movements`
--
ALTER TABLE `stock_movements`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=129;

--
-- AUTO_INCREMENT for table `taxes`
--
ALTER TABLE `taxes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `treasuries`
--
ALTER TABLE `treasuries`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `units`
--
ALTER TABLE `units`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `variation_templates`
--
ALTER TABLE `variation_templates`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `variation_template_values`
--
ALTER TABLE `variation_template_values`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `warehouses`
--
ALTER TABLE `warehouses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `warranties`
--
ALTER TABLE `warranties`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- قيود الجداول المُلقاة.
--

--
-- قيود الجداول `accounts`
--
ALTER TABLE `accounts`
  ADD CONSTRAINT `accounts_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `accounts` (`id`);

--
-- قيود الجداول `bank_accounts`
--
ALTER TABLE `bank_accounts`
  ADD CONSTRAINT `bank_accounts_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`),
  ADD CONSTRAINT `bank_accounts_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`);

--
-- قيود الجداول `branches`
--
ALTER TABLE `branches`
  ADD CONSTRAINT `branches_business_id_foreign` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`);

--
-- قيود الجداول `contacts`
--
ALTER TABLE `contacts`
  ADD CONSTRAINT `contacts_contact_group_id_foreign` FOREIGN KEY (`contact_group_id`) REFERENCES `contact_groups` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `contacts_last_visit_branch_id_foreign` FOREIGN KEY (`last_visit_branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `contacts_representative_id_foreign` FOREIGN KEY (`representative_id`) REFERENCES `representatives` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `contacts_selling_price_group_id_foreign` FOREIGN KEY (`selling_price_group_id`) REFERENCES `selling_price_groups` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `contact_groups`
--
ALTER TABLE `contact_groups`
  ADD CONSTRAINT `contact_groups_selling_price_group_id_foreign` FOREIGN KEY (`selling_price_group_id`) REFERENCES `selling_price_groups` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `contact_ledger_entries`
--
ALTER TABLE `contact_ledger_entries`
  ADD CONSTRAINT `contact_ledger_entries_contact_id_foreign` FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `contact_ledger_entries_fiscal_year_id_foreign` FOREIGN KEY (`fiscal_year_id`) REFERENCES `fiscal_years` (`id`);

--
-- قيود الجداول `contact_visits`
--
ALTER TABLE `contact_visits`
  ADD CONSTRAINT `contact_visits_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `contact_visits_contact_id_foreign` FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `contact_visits_representative_id_foreign` FOREIGN KEY (`representative_id`) REFERENCES `representatives` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `contact_visits_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `cost_centers`
--
ALTER TABLE `cost_centers`
  ADD CONSTRAINT `cost_centers_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `cost_centers` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `damaged_stock`
--
ALTER TABLE `damaged_stock`
  ADD CONSTRAINT `damaged_stock_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `damaged_stock_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `damaged_stock_fiscal_year_id_foreign` FOREIGN KEY (`fiscal_year_id`) REFERENCES `fiscal_years` (`id`),
  ADD CONSTRAINT `damaged_stock_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`);

--
-- قيود الجداول `damaged_stock_lines`
--
ALTER TABLE `damaged_stock_lines`
  ADD CONSTRAINT `damaged_stock_lines_damaged_stock_id_foreign` FOREIGN KEY (`damaged_stock_id`) REFERENCES `damaged_stock` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `damaged_stock_lines_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `damaged_stock_lines_serial_id_foreign` FOREIGN KEY (`serial_id`) REFERENCES `product_serials` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `damaged_stock_lines_variation_id_foreign` FOREIGN KEY (`variation_id`) REFERENCES `product_variations` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `discounts`
--
ALTER TABLE `discounts`
  ADD CONSTRAINT `discounts_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `discounts_brand_id_foreign` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `discounts_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `product_categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `discounts_selling_price_group_id_foreign` FOREIGN KEY (`selling_price_group_id`) REFERENCES `selling_price_groups` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `document_sequences`
--
ALTER TABLE `document_sequences`
  ADD CONSTRAINT `document_sequences_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `document_sequences_fiscal_year_id_foreign` FOREIGN KEY (`fiscal_year_id`) REFERENCES `fiscal_years` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `fiscal_years`
--
ALTER TABLE `fiscal_years`
  ADD CONSTRAINT `fiscal_years_business_id_foreign` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fiscal_years_closed_by_foreign` FOREIGN KEY (`closed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `import_batches`
--
ALTER TABLE `import_batches`
  ADD CONSTRAINT `import_batches_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `import_batches_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `import_batches_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `inventory_transfers`
--
ALTER TABLE `inventory_transfers`
  ADD CONSTRAINT `inventory_transfers_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `inventory_transfers_fiscal_year_id_foreign` FOREIGN KEY (`fiscal_year_id`) REFERENCES `fiscal_years` (`id`),
  ADD CONSTRAINT `inventory_transfers_from_warehouse_id_foreign` FOREIGN KEY (`from_warehouse_id`) REFERENCES `warehouses` (`id`),
  ADD CONSTRAINT `inventory_transfers_received_by_foreign` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `inventory_transfers_to_warehouse_id_foreign` FOREIGN KEY (`to_warehouse_id`) REFERENCES `warehouses` (`id`);

--
-- قيود الجداول `inventory_transfer_lines`
--
ALTER TABLE `inventory_transfer_lines`
  ADD CONSTRAINT `inventory_transfer_lines_inventory_transfer_id_foreign` FOREIGN KEY (`inventory_transfer_id`) REFERENCES `inventory_transfers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `inventory_transfer_lines_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `inventory_transfer_lines_serial_id_foreign` FOREIGN KEY (`serial_id`) REFERENCES `product_serials` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `inventory_transfer_lines_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`),
  ADD CONSTRAINT `inventory_transfer_lines_variation_id_foreign` FOREIGN KEY (`variation_id`) REFERENCES `product_variations` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `journal_entries`
--
ALTER TABLE `journal_entries`
  ADD CONSTRAINT `journal_entries_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `journal_entries_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `journal_entries_fiscal_year_id_foreign` FOREIGN KEY (`fiscal_year_id`) REFERENCES `fiscal_years` (`id`),
  ADD CONSTRAINT `journal_entries_posted_by_foreign` FOREIGN KEY (`posted_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `journal_entries_reversed_entry_id_foreign` FOREIGN KEY (`reversed_entry_id`) REFERENCES `journal_entries` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `journal_lines`
--
ALTER TABLE `journal_lines`
  ADD CONSTRAINT `journal_lines_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`),
  ADD CONSTRAINT `journal_lines_contact_id_foreign` FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`id`),
  ADD CONSTRAINT `journal_lines_journal_entry_id_foreign` FOREIGN KEY (`journal_entry_id`) REFERENCES `journal_entries` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `model_has_permissions`
--
ALTER TABLE `model_has_permissions`
  ADD CONSTRAINT `model_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `model_has_roles`
--
ALTER TABLE `model_has_roles`
  ADD CONSTRAINT `model_has_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `opening_stocks`
--
ALTER TABLE `opening_stocks`
  ADD CONSTRAINT `opening_stocks_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `opening_stocks_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `opening_stocks_fiscal_year_id_foreign` FOREIGN KEY (`fiscal_year_id`) REFERENCES `fiscal_years` (`id`);

--
-- قيود الجداول `opening_stock_lines`
--
ALTER TABLE `opening_stock_lines`
  ADD CONSTRAINT `opening_stock_lines_opening_stock_id_foreign` FOREIGN KEY (`opening_stock_id`) REFERENCES `opening_stocks` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `opening_stock_lines_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `opening_stock_lines_serial_id_foreign` FOREIGN KEY (`serial_id`) REFERENCES `product_serials` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `opening_stock_lines_variation_id_foreign` FOREIGN KEY (`variation_id`) REFERENCES `product_variations` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `opening_stock_lines_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`);

--
-- قيود الجداول `payment_methods`
--
ALTER TABLE `payment_methods`
  ADD CONSTRAINT `payment_methods_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`);

--
-- قيود الجداول `pos_sessions`
--
ALTER TABLE `pos_sessions`
  ADD CONSTRAINT `pos_sessions_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `pos_sessions_fiscal_year_id_foreign` FOREIGN KEY (`fiscal_year_id`) REFERENCES `fiscal_years` (`id`),
  ADD CONSTRAINT `pos_sessions_treasury_id_foreign` FOREIGN KEY (`treasury_id`) REFERENCES `treasuries` (`id`),
  ADD CONSTRAINT `pos_sessions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `pos_sessions_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`);

--
-- قيود الجداول `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_brand_id_foreign` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`),
  ADD CONSTRAINT `products_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `product_categories` (`id`),
  ADD CONSTRAINT `products_cogs_account_id_foreign` FOREIGN KEY (`cogs_account_id`) REFERENCES `accounts` (`id`),
  ADD CONSTRAINT `products_income_account_id_foreign` FOREIGN KEY (`income_account_id`) REFERENCES `accounts` (`id`),
  ADD CONSTRAINT `products_inventory_account_id_foreign` FOREIGN KEY (`inventory_account_id`) REFERENCES `accounts` (`id`),
  ADD CONSTRAINT `products_purchase_unit_id_foreign` FOREIGN KEY (`purchase_unit_id`) REFERENCES `units` (`id`),
  ADD CONSTRAINT `products_sub_category_id_foreign` FOREIGN KEY (`sub_category_id`) REFERENCES `product_categories` (`id`),
  ADD CONSTRAINT `products_tax_id_foreign` FOREIGN KEY (`tax_id`) REFERENCES `taxes` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `products_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`),
  ADD CONSTRAINT `products_warranty_id_foreign` FOREIGN KEY (`warranty_id`) REFERENCES `warranties` (`id`);

--
-- قيود الجداول `product_categories`
--
ALTER TABLE `product_categories`
  ADD CONSTRAINT `product_categories_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `product_categories` (`id`);

--
-- قيود الجداول `product_price_group_prices`
--
ALTER TABLE `product_price_group_prices`
  ADD CONSTRAINT `product_price_group_prices_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `product_price_group_prices_selling_price_group_id_foreign` FOREIGN KEY (`selling_price_group_id`) REFERENCES `selling_price_groups` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `product_price_group_prices_variation_id_foreign` FOREIGN KEY (`variation_id`) REFERENCES `product_variations` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `product_rack_locations`
--
ALTER TABLE `product_rack_locations`
  ADD CONSTRAINT `product_rack_locations_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `product_rack_locations_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `product_serials`
--
ALTER TABLE `product_serials`
  ADD CONSTRAINT `product_serials_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `product_serials_variation_id_foreign` FOREIGN KEY (`variation_id`) REFERENCES `product_variations` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `product_serials_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`);

--
-- قيود الجداول `product_variations`
--
ALTER TABLE `product_variations`
  ADD CONSTRAINT `product_variations_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `purchase_line_serials`
--
ALTER TABLE `purchase_line_serials`
  ADD CONSTRAINT `purchase_line_serials_purchase_order_line_id_foreign` FOREIGN KEY (`purchase_order_line_id`) REFERENCES `purchase_order_lines` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `purchase_line_serials_serial_id_foreign` FOREIGN KEY (`serial_id`) REFERENCES `product_serials` (`id`);

--
-- قيود الجداول `purchase_orders`
--
ALTER TABLE `purchase_orders`
  ADD CONSTRAINT `purchase_orders_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `purchase_orders_contact_id_foreign` FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`id`),
  ADD CONSTRAINT `purchase_orders_fiscal_year_id_foreign` FOREIGN KEY (`fiscal_year_id`) REFERENCES `fiscal_years` (`id`),
  ADD CONSTRAINT `purchase_orders_purchase_request_id_foreign` FOREIGN KEY (`purchase_request_id`) REFERENCES `purchase_requests` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `purchase_orders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `purchase_orders_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`);

--
-- قيود الجداول `purchase_order_lines`
--
ALTER TABLE `purchase_order_lines`
  ADD CONSTRAINT `purchase_order_lines_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `purchase_order_lines_purchase_order_id_foreign` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `purchase_order_lines_purchase_request_line_id_foreign` FOREIGN KEY (`purchase_request_line_id`) REFERENCES `purchase_request_lines` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `purchase_order_lines_tax_id_foreign` FOREIGN KEY (`tax_id`) REFERENCES `taxes` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `purchase_order_lines_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`),
  ADD CONSTRAINT `purchase_order_lines_variation_id_foreign` FOREIGN KEY (`variation_id`) REFERENCES `product_variations` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `purchase_payments`
--
ALTER TABLE `purchase_payments`
  ADD CONSTRAINT `purchase_payments_bank_account_id_foreign` FOREIGN KEY (`bank_account_id`) REFERENCES `bank_accounts` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `purchase_payments_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `purchase_payments_payment_method_id_foreign` FOREIGN KEY (`payment_method_id`) REFERENCES `payment_methods` (`id`),
  ADD CONSTRAINT `purchase_payments_purchase_order_id_foreign` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `purchase_payments_treasury_id_foreign` FOREIGN KEY (`treasury_id`) REFERENCES `treasuries` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `purchase_requests`
--
ALTER TABLE `purchase_requests`
  ADD CONSTRAINT `purchase_requests_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `purchase_requests_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `purchase_requests_fiscal_year_id_foreign` FOREIGN KEY (`fiscal_year_id`) REFERENCES `fiscal_years` (`id`),
  ADD CONSTRAINT `purchase_requests_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `contacts` (`id`),
  ADD CONSTRAINT `purchase_requests_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`);

--
-- قيود الجداول `purchase_request_lines`
--
ALTER TABLE `purchase_request_lines`
  ADD CONSTRAINT `purchase_request_lines_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `purchase_request_lines_purchase_request_id_foreign` FOREIGN KEY (`purchase_request_id`) REFERENCES `purchase_requests` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `purchase_request_lines_variation_id_foreign` FOREIGN KEY (`variation_id`) REFERENCES `product_variations` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `purchase_returns`
--
ALTER TABLE `purchase_returns`
  ADD CONSTRAINT `purchase_returns_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `purchase_returns_contact_id_foreign` FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`id`),
  ADD CONSTRAINT `purchase_returns_fiscal_year_id_foreign` FOREIGN KEY (`fiscal_year_id`) REFERENCES `fiscal_years` (`id`),
  ADD CONSTRAINT `purchase_returns_original_purchase_id_foreign` FOREIGN KEY (`original_purchase_id`) REFERENCES `purchase_orders` (`id`),
  ADD CONSTRAINT `purchase_returns_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `purchase_returns_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`);

--
-- قيود الجداول `purchase_return_lines`
--
ALTER TABLE `purchase_return_lines`
  ADD CONSTRAINT `purchase_return_lines_original_line_id_foreign` FOREIGN KEY (`original_line_id`) REFERENCES `purchase_order_lines` (`id`),
  ADD CONSTRAINT `purchase_return_lines_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `purchase_return_lines_purchase_return_id_foreign` FOREIGN KEY (`purchase_return_id`) REFERENCES `purchase_returns` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `purchase_return_lines_variation_id_foreign` FOREIGN KEY (`variation_id`) REFERENCES `product_variations` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `purchase_return_line_serials`
--
ALTER TABLE `purchase_return_line_serials`
  ADD CONSTRAINT `purchase_return_line_serials_purchase_return_line_id_foreign` FOREIGN KEY (`purchase_return_line_id`) REFERENCES `purchase_return_lines` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `purchase_return_line_serials_serial_id_foreign` FOREIGN KEY (`serial_id`) REFERENCES `product_serials` (`id`);

--
-- قيود الجداول `quotations`
--
ALTER TABLE `quotations`
  ADD CONSTRAINT `quotations_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `quotations_contact_id_foreign` FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `quotations_fiscal_year_id_foreign` FOREIGN KEY (`fiscal_year_id`) REFERENCES `fiscal_years` (`id`),
  ADD CONSTRAINT `quotations_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `quotations_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `quotation_lines`
--
ALTER TABLE `quotation_lines`
  ADD CONSTRAINT `quotation_lines_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `quotation_lines_quotation_id_foreign` FOREIGN KEY (`quotation_id`) REFERENCES `quotations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `quotation_lines_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`),
  ADD CONSTRAINT `quotation_lines_variation_id_foreign` FOREIGN KEY (`variation_id`) REFERENCES `product_variations` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `representatives`
--
ALTER TABLE `representatives`
  ADD CONSTRAINT `representatives_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `role_has_permissions`
--
ALTER TABLE `role_has_permissions`
  ADD CONSTRAINT `role_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `role_has_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `sale_drafts`
--
ALTER TABLE `sale_drafts`
  ADD CONSTRAINT `sale_drafts_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `sale_drafts_contact_id_foreign` FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `sale_drafts_fiscal_year_id_foreign` FOREIGN KEY (`fiscal_year_id`) REFERENCES `fiscal_years` (`id`),
  ADD CONSTRAINT `sale_drafts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `sale_drafts_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`);

--
-- قيود الجداول `sale_draft_lines`
--
ALTER TABLE `sale_draft_lines`
  ADD CONSTRAINT `sale_draft_lines_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `sale_draft_lines_sale_draft_id_foreign` FOREIGN KEY (`sale_draft_id`) REFERENCES `sale_drafts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `sale_draft_lines_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`),
  ADD CONSTRAINT `sale_draft_lines_variation_id_foreign` FOREIGN KEY (`variation_id`) REFERENCES `product_variations` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `sale_line_serials`
--
ALTER TABLE `sale_line_serials`
  ADD CONSTRAINT `sale_line_serials_sale_order_line_id_foreign` FOREIGN KEY (`sale_order_line_id`) REFERENCES `sale_order_lines` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `sale_line_serials_serial_id_foreign` FOREIGN KEY (`serial_id`) REFERENCES `product_serials` (`id`);

--
-- قيود الجداول `sale_orders`
--
ALTER TABLE `sale_orders`
  ADD CONSTRAINT `sale_orders_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `sale_orders_contact_id_foreign` FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `sale_orders_cost_center_id_foreign` FOREIGN KEY (`cost_center_id`) REFERENCES `cost_centers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `sale_orders_discount_id_foreign` FOREIGN KEY (`discount_id`) REFERENCES `discounts` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `sale_orders_fiscal_year_id_foreign` FOREIGN KEY (`fiscal_year_id`) REFERENCES `fiscal_years` (`id`),
  ADD CONSTRAINT `sale_orders_import_batch_id_foreign` FOREIGN KEY (`import_batch_id`) REFERENCES `import_batches` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `sale_orders_pos_session_id_foreign` FOREIGN KEY (`pos_session_id`) REFERENCES `pos_sessions` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `sale_orders_representative_id_foreign` FOREIGN KEY (`representative_id`) REFERENCES `representatives` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `sale_orders_selling_price_group_id_foreign` FOREIGN KEY (`selling_price_group_id`) REFERENCES `selling_price_groups` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `sale_orders_shipping_company_id_foreign` FOREIGN KEY (`shipping_company_id`) REFERENCES `shipping_companies` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `sale_orders_source_draft_id_foreign` FOREIGN KEY (`source_draft_id`) REFERENCES `sale_drafts` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `sale_orders_source_quotation_id_foreign` FOREIGN KEY (`source_quotation_id`) REFERENCES `quotations` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `sale_orders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `sale_orders_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`);

--
-- قيود الجداول `sale_order_lines`
--
ALTER TABLE `sale_order_lines`
  ADD CONSTRAINT `sale_order_lines_discount_id_foreign` FOREIGN KEY (`discount_id`) REFERENCES `discounts` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `sale_order_lines_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `sale_order_lines_sale_order_id_foreign` FOREIGN KEY (`sale_order_id`) REFERENCES `sale_orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `sale_order_lines_tax_id_foreign` FOREIGN KEY (`tax_id`) REFERENCES `taxes` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `sale_order_lines_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`),
  ADD CONSTRAINT `sale_order_lines_variation_id_foreign` FOREIGN KEY (`variation_id`) REFERENCES `product_variations` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `sale_payments`
--
ALTER TABLE `sale_payments`
  ADD CONSTRAINT `sale_payments_bank_account_id_foreign` FOREIGN KEY (`bank_account_id`) REFERENCES `bank_accounts` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `sale_payments_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `sale_payments_payment_method_id_foreign` FOREIGN KEY (`payment_method_id`) REFERENCES `payment_methods` (`id`),
  ADD CONSTRAINT `sale_payments_pos_session_id_foreign` FOREIGN KEY (`pos_session_id`) REFERENCES `pos_sessions` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `sale_payments_sale_order_id_foreign` FOREIGN KEY (`sale_order_id`) REFERENCES `sale_orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `sale_payments_treasury_id_foreign` FOREIGN KEY (`treasury_id`) REFERENCES `treasuries` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `sale_returns`
--
ALTER TABLE `sale_returns`
  ADD CONSTRAINT `sale_returns_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `sale_returns_contact_id_foreign` FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `sale_returns_fiscal_year_id_foreign` FOREIGN KEY (`fiscal_year_id`) REFERENCES `fiscal_years` (`id`),
  ADD CONSTRAINT `sale_returns_original_sale_id_foreign` FOREIGN KEY (`original_sale_id`) REFERENCES `sale_orders` (`id`),
  ADD CONSTRAINT `sale_returns_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `sale_returns_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`);

--
-- قيود الجداول `sale_return_lines`
--
ALTER TABLE `sale_return_lines`
  ADD CONSTRAINT `sale_return_lines_original_line_id_foreign` FOREIGN KEY (`original_line_id`) REFERENCES `sale_order_lines` (`id`),
  ADD CONSTRAINT `sale_return_lines_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `sale_return_lines_sale_return_id_foreign` FOREIGN KEY (`sale_return_id`) REFERENCES `sale_returns` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `sale_return_lines_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`),
  ADD CONSTRAINT `sale_return_lines_variation_id_foreign` FOREIGN KEY (`variation_id`) REFERENCES `product_variations` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `sale_return_line_serials`
--
ALTER TABLE `sale_return_line_serials`
  ADD CONSTRAINT `sale_return_line_serials_sale_return_line_id_foreign` FOREIGN KEY (`sale_return_line_id`) REFERENCES `sale_return_lines` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `sale_return_line_serials_serial_id_foreign` FOREIGN KEY (`serial_id`) REFERENCES `product_serials` (`id`);

--
-- قيود الجداول `sale_return_payments`
--
ALTER TABLE `sale_return_payments`
  ADD CONSTRAINT `sale_return_payments_payment_method_id_foreign` FOREIGN KEY (`payment_method_id`) REFERENCES `payment_methods` (`id`),
  ADD CONSTRAINT `sale_return_payments_sale_return_id_foreign` FOREIGN KEY (`sale_return_id`) REFERENCES `sale_returns` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `sale_return_payments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `serial_events`
--
ALTER TABLE `serial_events`
  ADD CONSTRAINT `serial_events_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `serial_events_from_warehouse_id_foreign` FOREIGN KEY (`from_warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `serial_events_serial_id_foreign` FOREIGN KEY (`serial_id`) REFERENCES `product_serials` (`id`),
  ADD CONSTRAINT `serial_events_to_warehouse_id_foreign` FOREIGN KEY (`to_warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `shipments`
--
ALTER TABLE `shipments`
  ADD CONSTRAINT `shipments_sale_order_id_foreign` FOREIGN KEY (`sale_order_id`) REFERENCES `sale_orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `shipments_shipping_company_id_foreign` FOREIGN KEY (`shipping_company_id`) REFERENCES `shipping_companies` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `stock_adjustments`
--
ALTER TABLE `stock_adjustments`
  ADD CONSTRAINT `stock_adjustments_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `stock_adjustments_contact_id_foreign` FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `stock_adjustments_cost_center_id_foreign` FOREIGN KEY (`cost_center_id`) REFERENCES `cost_centers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `stock_adjustments_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `stock_adjustments_fiscal_year_id_foreign` FOREIGN KEY (`fiscal_year_id`) REFERENCES `fiscal_years` (`id`),
  ADD CONSTRAINT `stock_adjustments_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`);

--
-- قيود الجداول `stock_adjustment_lines`
--
ALTER TABLE `stock_adjustment_lines`
  ADD CONSTRAINT `stock_adjustment_lines_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `stock_adjustment_lines_serial_id_foreign` FOREIGN KEY (`serial_id`) REFERENCES `product_serials` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `stock_adjustment_lines_stock_adjustment_id_foreign` FOREIGN KEY (`stock_adjustment_id`) REFERENCES `stock_adjustments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `stock_adjustment_lines_variation_id_foreign` FOREIGN KEY (`variation_id`) REFERENCES `product_variations` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `stock_balances`
--
ALTER TABLE `stock_balances`
  ADD CONSTRAINT `stock_balances_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `stock_balances_variation_id_foreign` FOREIGN KEY (`variation_id`) REFERENCES `product_variations` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `stock_balances_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`);

--
-- قيود الجداول `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD CONSTRAINT `stock_movements_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `stock_movements_fiscal_year_id_foreign` FOREIGN KEY (`fiscal_year_id`) REFERENCES `fiscal_years` (`id`),
  ADD CONSTRAINT `stock_movements_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `stock_movements_serial_id_foreign` FOREIGN KEY (`serial_id`) REFERENCES `product_serials` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `stock_movements_variation_id_foreign` FOREIGN KEY (`variation_id`) REFERENCES `product_variations` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `stock_movements_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`);

--
-- قيود الجداول `taxes`
--
ALTER TABLE `taxes`
  ADD CONSTRAINT `taxes_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `treasuries`
--
ALTER TABLE `treasuries`
  ADD CONSTRAINT `treasuries_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`),
  ADD CONSTRAINT `treasuries_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`);

--
-- قيود الجداول `units`
--
ALTER TABLE `units`
  ADD CONSTRAINT `units_base_unit_id_foreign` FOREIGN KEY (`base_unit_id`) REFERENCES `units` (`id`);

--
-- قيود الجداول `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `variation_template_values`
--
ALTER TABLE `variation_template_values`
  ADD CONSTRAINT `variation_template_values_variation_template_id_foreign` FOREIGN KEY (`variation_template_id`) REFERENCES `variation_templates` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `warehouses`
--
ALTER TABLE `warehouses`
  ADD CONSTRAINT `warehouses_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
