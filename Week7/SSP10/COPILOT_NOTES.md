# COPILOT_NOTES.md — SSP10 (Week 7)

## Ex 19-01 — Regular Expressions

### Accepted
- `filter_var($email, FILTER_VALIDATE_EMAIL)` — built-in, RFC-compliant, always preferred over a custom email regex
- `filter_var($url, FILTER_VALIDATE_URL)` — built-in and handles URL edge cases a hand-written pattern would miss

### Rejected
- `ereg()` / `eregi()` suggestion — removed in PHP 7; replaced with `preg_match()`

### Improved
- Added a `strlen()` guard BEFORE every `preg_match()` (username 20, phone 20, ZIP 10) — ReDoS guard, so a huge string never reaches the regex engine
- ZIP pattern: `/^d{5}(-d{4})?$/` matched the letter "d"; fixed to `/^\d{5}(-\d{4})?$/D` as in the rubric

## Ex 20-01 — Error Handling

### Accepted
- `try { } catch (PDOException $e)` — correct wrapping of the connection and the query
- `finally { fclose($handle); }` — guaranteed cleanup, runs whether or not an exception was thrown

### Rejected
- `catch (Exception $e) { die($e->getMessage()); }` — exposes internals and kills the page

### Improved
- Replaced `die()` with `error_log()` + a user-safe generic message ("A database error occurred. Please try again." / "The requested resource is temporarily unavailable.")
- Added `$pdo?->query()` nullsafe operator (Copilot used plain `->`), plus `$result?->fetchColumn() ?? 0`
