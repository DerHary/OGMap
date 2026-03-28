-- OGMap database bootstrap
-- Creates the database and the tables required by the current application code.
-- Safe to run on a fresh database and harmless to re-run for existing tables.

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE DATABASE IF NOT EXISTS `ogmap`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE `ogmap`;

-- Alliance master data imported from OGame scans.
CREATE TABLE IF NOT EXISTS `alliances` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `universe` varchar(50) NOT NULL,
  `ogame_alliance_id` bigint(20) UNSIGNED NOT NULL,
  `alliance_name` varchar(100) DEFAULT NULL,
  `alliance_tag` varchar(30) DEFAULT NULL,
  `last_updated` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_alliance` (`universe`, `ogame_alliance_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Player master data imported from OGame scans.
-- Status is stored as a raw flag string such as 'i', 'v', or 'vi' to match the uploader.
CREATE TABLE IF NOT EXISTS `players` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `universe` varchar(50) NOT NULL,
  `ogame_player_id` bigint(20) UNSIGNED NOT NULL,
  `player_name` varchar(100) NOT NULL,
  `status` varchar(16) NOT NULL DEFAULT '',
  `alliance_id` bigint(20) UNSIGNED DEFAULT NULL,
  `last_seen` timestamp NULL DEFAULT NULL,
  `last_updated` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_player` (`universe`, `ogame_player_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Per-position planet records, including moon and cached image metadata.
CREATE TABLE IF NOT EXISTS `planets` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `universe` varchar(50) NOT NULL,
  `galaxy` tinyint(3) UNSIGNED NOT NULL,
  `system` smallint(5) UNSIGNED NOT NULL,
  `position` tinyint(3) UNSIGNED NOT NULL,
  `planet_name` varchar(100) DEFAULT NULL,
  `planet_type` enum('planet', 'colony', 'empty', 'debris') DEFAULT 'planet',
  `planet_image` varchar(100) DEFAULT NULL,
  `planet_image_url` varchar(512) DEFAULT NULL,
  `has_moon` tinyint(1) NOT NULL DEFAULT 0,
  `moon_image` varchar(100) DEFAULT NULL,
  `moon_image_url` varchar(512) DEFAULT NULL,
  `debris_metal` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `debris_crystal` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `player_id` bigint(20) UNSIGNED DEFAULT NULL,
  `alliance_id` bigint(20) UNSIGNED DEFAULT NULL,
  `last_updated` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_coords` (`universe`, `galaxy`, `system`, `position`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Scan history for uploaded galaxy/system reads.
CREATE TABLE IF NOT EXISTS `scan_log` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `universe` varchar(50) NOT NULL,
  `galaxy` tinyint(3) UNSIGNED NOT NULL,
  `system` smallint(5) UNSIGNED NOT NULL,
  `scanned_at` timestamp NULL DEFAULT current_timestamp(),
  `scanned_by` bigint(20) UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
