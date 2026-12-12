<?php
declare(strict_types=1);

/*
 * logout.php - CS2623 Final Project (Task Tracker) - Author: Fraire, Fidel
 * unset($_SESSION) values + session_destroy(), then back to login.
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }

unset($_SESSION["user_id"], $_SESSION["username"]);
$_SESSION = [];
session_destroy();

header("Location: login.php");
exit;
