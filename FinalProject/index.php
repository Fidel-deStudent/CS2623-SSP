<?php
declare(strict_types=1);

/*
 * index.php - CS2623 Final Project (Task Tracker) - Author: Fraire, Fidel
 * Entry point: logged-in users go to the dashboard, everyone else to login.
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }

header("Location: " . (isset($_SESSION["user_id"]) ? "dashboard.php" : "login.php"));
exit;
