-- setup_local.sql - CS2623 Final Project (Task Tracker) - Author: Fraire, Fidel
-- LOCAL XAMPP ONLY. Run once as root (phpMyAdmin SQL tab, or
--   mysql -u root < sql/setup_local.sql
-- then run sql/schema.sql against cs2623_final).
-- Creates the database and a least-privilege account that can only read and
-- write rows in cs2623_final: no DROP, ALTER or GRANT.

CREATE DATABASE IF NOT EXISTS cs2623_final
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE USER IF NOT EXISTS 'final_user'@'localhost' IDENTIFIED BY 'final_password';
GRANT SELECT, INSERT, UPDATE, DELETE ON cs2623_final.* TO 'final_user'@'localhost';
