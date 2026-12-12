-- schema.sql - CS2623 Final Project (Task Tracker) - Author: Fraire, Fidel
-- Creates the three tables from the assignment and seeds the categories.
-- No CREATE DATABASE / USE / GRANT lines, so the same file works:
--   * locally, after setup_local.sql has created cs2623_final, and
--   * on Apollo, imported into the instructor-issued database with db_import.php.
-- Running it again drops and recreates the tables (all data is lost).

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS tasks;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- Table 1: users
CREATE TABLE users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    email         VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at    DATETIME     NOT NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Table 2: categories
CREATE TABLE categories (
    id   INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(60) NOT NULL UNIQUE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Seed categories
INSERT INTO categories (name) VALUES
    ('Work'), ('School'), ('Personal'), ('Health'), ('Finance');

-- Table 3: tasks
CREATE TABLE tasks (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    category_id INT,
    title       VARCHAR(200) NOT NULL,
    description TEXT,
    priority    ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
    status      ENUM('pending','in_progress','done') NOT NULL DEFAULT 'pending',
    due_date    DATE,
    created_at  DATETIME NOT NULL,
    updated_at  DATETIME NOT NULL,
    FOREIGN KEY (user_id)     REFERENCES users(id)      ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
