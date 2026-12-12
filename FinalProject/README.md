# Task Tracker — CS-2623 Final Project

Personal task tracker in PHP 8 and MySQL (PDO). Users register, log in, and
add, edit, delete, filter and search their tasks.

**Author:** Fidel Fraire · CS-2623 PHP and MySQL · Fall 2026

## Local setup (XAMPP)

1. Put the `FinalProject/` folder in `htdocs`.
2. Start Apache and MySQL in the XAMPP Control Panel.
3. As root, create the database and app account:
   `mysql -u root < sql/setup_local.sql`
4. Create the tables and seed the categories:
   `mysql -u root cs2623_final < sql/schema.sql`
   (or import both files in phpMyAdmin).
5. Open <http://localhost/CS2623-SSP/FinalProject/>.

The local database settings are at the top of `config.php`.

## Apollo setup

1. Create `config_apollo.php` next to `config.php` that returns the
   instructor-issued account. It is git-ignored and uploaded by FTP only:
   ```php
   <?php
   declare(strict_types=1);
   return ['host' => 'localhost', 'dbname' => '...', 'user' => '...', 'password' => '...'];
   ```
2. Upload the folder with FileZilla.
3. Import `sql/schema.sql` with the instructor's `db_import.php`, then delete `db_import.php`.
