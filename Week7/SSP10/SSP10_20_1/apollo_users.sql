-- apollo_users.sql - CS2623 SSP10 Exercise 20-01 - Author: Fraire, Fidel
-- The users table and sample rows for Apollo. Import it into the database the
-- instructor created (with db_import.php). Unlike setup.sql it has no
-- CREATE DATABASE, USE or CREATE USER, which the Apollo account can't run.

DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name   VARCHAR(100) NOT NULL,
    active TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- One inactive row (filtered out by WHERE active = 1) and one row with HTML
-- in it to show that htmlspecialchars() prints it as text
INSERT INTO users (name, active) VALUES
    ('Ada Lovelace', 1),
    ('Grace Hopper', 1),
    ('Alan Turing', 0),
    ('Pat O''Neil', 1),
    ('<b>Escaped</b> & safe', 1);
