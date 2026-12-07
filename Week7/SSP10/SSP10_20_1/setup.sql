-- setup.sql - CS2623 SSP10 Exercise 20-01 - Author: Fraire, Fidel
-- Creates the testdb database, a users table with sample rows, and a
-- dbuser account that can only SELECT from that one table (least privilege).
-- Run once as root, e.g. in phpMyAdmin (SQL tab) or:
--   mysql -u root -p < setup.sql
-- Running it again resets the users table to the sample rows.

CREATE DATABASE IF NOT EXISTS testdb
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE testdb;

DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name   VARCHAR(100) NOT NULL,
    active TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id)
) ENGINE = InnoDB;

-- One inactive row (filtered out by WHERE active = 1) and one row with HTML
-- in it to show that htmlspecialchars() prints it as text
INSERT INTO users (name, active) VALUES
    ('Ada Lovelace', 1),
    ('Grace Hopper', 1),
    ('Alan Turing', 0),
    ('Pat O''Neil', 1),
    ('<b>Escaped</b> & safe', 1);

CREATE USER IF NOT EXISTS 'dbuser'@'localhost' IDENTIFIED BY 'dbpassword';
GRANT SELECT ON testdb.users TO 'dbuser'@'localhost';
