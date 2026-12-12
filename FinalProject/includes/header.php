<?php
declare(strict_types=1);

/*
 * header.php - CS2623 Final Project (Task Tracker) - Author: Fraire, Fidel
 * session_start(), DOCTYPE and the navigation.
 * Set $page_title before including.
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$page_title = $page_title ?? 'Task Tracker';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?> | Task Tracker</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="site-header">
    <div class="wrap header-inner">
        <a class="brand" href="index.php">Task Tracker</a>
        <nav class="site-nav">
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="dashboard.php">Dashboard</a>
                <a href="task_add.php">Add Task</a>
                <a href="logout.php">Log Out</a>
            <?php else: ?>
                <a href="login.php">Log In</a>
                <a href="register.php">Register</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="wrap">
