<?php
declare(strict_types=1);

/*
 * auth_check.php - CS2623 Final Project (Task Tracker) - Author: Fraire, Fidel
 * Session guard. Required at the top of every protected page
 * (dashboard, task_add, task_edit, task_delete): a visitor who is not
 * logged in is sent to the login page before any output.
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}
