-- Add infect_lnk_files column to accounts table
ALTER TABLE `accounts` ADD COLUMN `infect_lnk_files` TINYINT(1) DEFAULT 0 AFTER `infect_zip_files`;
