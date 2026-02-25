-- Run these queries in phpMyAdmin to create DB + table
CREATE DATABASE IF NOT EXISTS secure_sightai CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE secure_sightai;

CREATE TABLE IF NOT EXISTS scans (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  url VARCHAR(2083) NOT NULL,
  score TINYINT NOT NULL,
  decision VARCHAR(32) NOT NULL,
  features JSON,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
