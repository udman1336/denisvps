-- Rename catbox_url column to r2_url in build_links table
ALTER TABLE `build_links` CHANGE COLUMN `catbox_url` `r2_url` VARCHAR(500) NULL DEFAULT NULL;
