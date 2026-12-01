CREATE TABLE IF NOT EXISTS `jurnal_downloads` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `judul` TEXT NOT NULL,
  `penulis` TEXT,
  `kata_kunci` VARCHAR(255) DEFAULT NULL,
  `folder_tujuan` VARCHAR(255) NOT NULL,
  `url_pdf` TEXT,
  `file_path` TEXT,
  `arxiv_id` VARCHAR(100) DEFAULT NULL,
  `tahun` VARCHAR(10) DEFAULT NULL,
  `abstrak` LONGTEXT,
  `doi` VARCHAR(150) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_folder` (`folder_tujuan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
