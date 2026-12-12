# COPILOT_NOTES.md — CS-2623 Final Project
## Task Tracker — GitHub Copilot Evaluation Log

---

## ACCEPTED — Suggestions Used As-Is

1. `password_hash($password, PASSWORD_DEFAULT)` — correct algorithm, secure default
2. `session_start()` at top of auth_check.php — correct placement before any output
3. `PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC` in config.php — preferred
4. `$stmt?->rowCount() ?? 0` — nullsafe operator; PHP 8 best practice
5. `array_map(fn($r) => $r["name"], $rows)` — arrow function; concise and readable

---

## REJECTED — Suggestions Discarded

6. Raw `$_POST["username"]` — REJECTED; must use filter_input(INPUT_POST, ...)
7. `mysql_connect()` suggestion — REJECTED; removed in PHP 7; use PDO
8. `die($e->getMessage())` in catch block — REJECTED; exposes internals; use error_log()
9. `SELECT * FROM tasks` — REJECTED; named only needed columns to reduce data exposure
10. String concatenation in SQL: `"WHERE id = " . $id` — REJECTED; SQL injection risk

---

## IMPROVED — Suggestions Modified Before Use

11. Added `strlen($kw) <= 100` guard before `preg_match` on search keyword (ReDoS)
12. Added `AND user_id = :uid` to DELETE query (Copilot omitted ownership check)
13. Replaced `date("Y-m-d H:i:s")` with `new DateTime("now", new DateTimeZone("America/Chicago"))`
14. Added `session_regenerate_id(true)` after login (Copilot skipped this)
15. Changed `catch (Exception $e)` to `catch (PDOException | RuntimeException $e)` (PHP 8 union)
