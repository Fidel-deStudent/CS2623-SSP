<?php
declare(strict_types=1);

/*
 * ex20-01.php - CS2623 SSP10 Exercise 20-01 (Ch20) - Author: Fraire, Fidel
 * Error handling demo. Four scenarios run on every page load:
 *   1. PDO connection in try/catch (PDOException) that logs with error_log()
 *      and rethrows as the custom DatabaseException (with $previous)
 *   2. Prepared query in try/catch/finally; finally releases the statement
 *   3. Nullsafe operator: $pdo?->query() when the connection may be null
 *   4. File read in try with a PHP 8 union catch
 *      (PDOException | RuntimeException) and fclose() in finally
 * Exception messages only ever go to error_log(). The browser sees one of
 * two fixed, generic messages, and the page always finishes loading.
 * The scenario pickers (GET) can break the database name or point at a
 * missing file, so the error paths can be seen on purpose.
 */

// Production error settings (Ch20 Copilot slide): log everything, display
// nothing, so even a PHP warning can't put internal details on the page
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

// ── Custom exceptions ───────────────────────────────────────────
// Both extend RuntimeException (not Exception) and pass $previous along,
// so the original PDOException is kept for the log.
class DatabaseException extends RuntimeException
{
    public function __construct(
        string $message,
        int $code = 0,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }
}

class FileReadException extends RuntimeException
{
}

// The only error text the user ever sees
const DB_ERROR_MESSAGE   = 'A database error occurred. Please try again.';
const FILE_ERROR_MESSAGE = 'The requested resource is temporarily unavailable.';

// ── Scenario pickers (allowlists, never raw input) ──────────────
$dbScenarios = [
    'normal' => 'Normal connection (testdb)',
    'broken' => 'Broken connection (database that does not exist)',
];
$fileScenarios = [
    'sample'  => 'data/sample.txt (exists)',
    'missing' => 'data/missing.txt (does not exist)',
];
// The user only picks a key; the file path comes from this array
$filePaths = [
    'sample'  => __DIR__ . '/data/sample.txt',
    'missing' => __DIR__ . '/data/missing.txt',
];

$dbChoice = filter_input(INPUT_GET, 'db');
if (!is_string($dbChoice) || !array_key_exists($dbChoice, $dbScenarios)) {
    $dbChoice = 'normal';
}
$fileChoice = filter_input(INPUT_GET, 'file');
if (!is_string($fileChoice) || !array_key_exists($fileChoice, $fileScenarios)) {
    $fileChoice = 'sample';
}

$config = require __DIR__ . '/db_config.php';
if ($dbChoice === 'broken') {
    $config['dbname'] = 'ssp10_no_such_database';
}

/**
 * Opens the PDO connection. A PDOException is logged, then rethrown as a
 * DatabaseException with the original exception attached as $previous.
 */
function connect_db(array $config): PDO
{
    $dsn = "mysql:host={$config['host']};port={$config['port']};"
         . "dbname={$config['dbname']};charset=utf8mb4";
    try {
        // A short timeout so a down server doesn't hang the page
        $pdo = new PDO($dsn, $config['user'], $config['password'], [PDO::ATTR_TIMEOUT => 3]);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        return $pdo;
    } catch (PDOException $e) {
        error_log("DB connection failed: " . $e->getMessage());
        throw new DatabaseException("Database unavailable", 503, $e);
    }
}

// ── 1. PDO connection ───────────────────────────────────────────
$pdo         = null;
$connMessage = '';
try {
    $pdo = connect_db($config);
} catch (DatabaseException $e) {
    // Already logged inside connect_db(). No die(): $pdo stays null and
    // the rest of the page still runs.
    error_log("Page continued without a database (code " . $e->getCode() . ")");
    $connMessage = DB_ERROR_MESSAGE;
}

// ── 2. Query with try/catch/finally ─────────────────────────────
$rows         = [];
$queryMessage = '';
$queryRan     = false;
$stmt         = null;
if ($pdo !== null) {
    try {
        $queryRan = true;
        $stmt = $pdo->prepare("SELECT id, name FROM users WHERE active = :active ORDER BY id");
        $stmt->execute(["active" => 1]);
        $rows = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Query error: " . $e->getMessage());
        $rows = [];
        $queryMessage = DB_ERROR_MESSAGE;
    } finally {
        // Cleanup: unset statement; connection stays open for page lifetime
        $stmt = null;
    }
}

// ── 3. Nullsafe operator (PHP 8) ────────────────────────────────
// When $pdo is null, ?-> skips the call and gives null instead of a fatal
// "call to a member function on null" error.
$count        = 0;
$countMessage = '';
try {
    $result = $pdo?->query("SELECT COUNT(*) FROM users");
    $count  = (int) ($result?->fetchColumn() ?? 0);
} catch (PDOException $e) {
    error_log("Count query error: " . $e->getMessage());
    $countMessage = DB_ERROR_MESSAGE;
} finally {
    $result = null;
}

// ── 4. File read with a PHP 8 union catch ───────────────────────
$path          = $filePaths[$fileChoice];
$handle        = false;
$data          = '';
$fileMessage   = '';
$handleOpened  = false;
$handleClosed  = false;
try {
    // Check first so fopen() doesn't raise a warning for a missing file
    if (!is_file($path) || !is_readable($path)) {
        throw new FileReadException("Cannot open file: " . basename($path));
    }
    $handle = fopen($path, "r");
    if ($handle === false) {
        throw new FileReadException("Cannot open file: " . basename($path));
    }
    $handleOpened = true;
    $data = fread($handle, 4096);
    if ($data === false) {
        throw new FileReadException("Cannot read file: " . basename($path));
    }
} catch (PDOException | RuntimeException $e) {
    error_log("Resource error: " . $e->getMessage());
    $data = "";
    $fileMessage = FILE_ERROR_MESSAGE;
} finally {
    // Runs whether or not an exception was thrown
    if (is_resource($handle)) {
        fclose($handle);
        $handleClosed = true;
    }
}

// Apollo runs UTC: always DateTime + America/Chicago, never bare date()
$now = new DateTime("now", new DateTimeZone("America/Chicago"));

$page_title = 'CS2623 SSP10 Ex 20-01: Fraire';
require_once __DIR__ . '/../../PHP/include_header.php';

/** Shorthand: escape a value for HTML output */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
    <h2>Exercise 20-01: Error Handling &amp; Exceptions</h2>

    <form method="get" action="ex20-01.php">
        <fieldset>
            <legend>Choose a scenario</legend>

            <div class="form-row">
                <label for="db">Database:</label>
                <select id="db" name="db">
                    <?php foreach ($dbScenarios as $key => $label): ?>
                    <option value="<?= e($key) ?>"<?= $key === $dbChoice ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-row">
                <label for="file">File:</label>
                <select id="file" name="file">
                    <?php foreach ($fileScenarios as $key => $label): ?>
                    <option value="<?= e($key) ?>"<?= $key === $fileChoice ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </fieldset>

        <button type="submit">Run</button>
    </form>

    <div class="demo-box">
        <h3>1. PDO connection: try/catch (PDOException)</h3>
        <?php if ($pdo !== null): ?>
        <p class="success">Connected to the database.</p>
        <?php else: ?>
        <p class="error"><?= e($connMessage) ?></p>
        <p>The PDOException was logged with <code>error_log()</code> and rethrown as a
            <code>DatabaseException</code>. The page caught it and kept going.</p>
        <?php endif; ?>
    </div>

    <div class="demo-box">
        <h3>2. Query: try/catch/finally</h3>
        <?php if (!$queryRan): ?>
        <p class="info">Skipped: there is no database connection.</p>
        <?php elseif ($queryMessage !== ''): ?>
        <p class="error"><?= e($queryMessage) ?></p>
        <?php elseif ($rows === []): ?>
        <p class="info">No active users found.</p>
        <?php else: ?>
        <table>
            <tr><th>ID</th><th>Name</th></tr>
            <?php
            // Display (always XSS-safe)
            foreach ($rows as $row) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars((string)$row["id"], ENT_QUOTES, "UTF-8") . "</td>";
                echo "<td>" . htmlspecialchars((string)$row["name"], ENT_QUOTES, "UTF-8") . "</td>";
                echo "</tr>";
            }
            ?>
        </table>
        <?php endif; ?>
        <?php if ($queryRan): ?>
        <p>The <code>finally</code> block set <code>$stmt = null</code> to release the statement.</p>
        <?php endif; ?>
    </div>

    <div class="demo-box">
        <h3>3. Nullsafe operator: <code>$pdo?-&gt;query()</code></h3>
        <?php if ($countMessage !== ''): ?>
        <p class="error"><?= e($countMessage) ?></p>
        <?php elseif ($pdo === null): ?>
        <p class="info"><code>$pdo</code> is null, so <code>?-&gt;</code> skipped the call
            and the count fell back to <?= e((string) $count) ?> instead of a fatal error.</p>
        <?php else: ?>
        <p class="success">Total users (active and inactive): <?= e((string) $count) ?></p>
        <?php endif; ?>
    </div>

    <div class="demo-box">
        <h3>4. File read: <code>catch (PDOException | RuntimeException $e)</code></h3>
        <?php if ($fileMessage !== ''): ?>
        <p class="error"><?= e($fileMessage) ?></p>
        <?php else: ?>
        <pre class="file-data"><?= e($data) ?></pre>
        <?php endif; ?>
        <p>File opened: <?= $handleOpened ? 'yes' : 'no' ?>.
            Closed by <code>fclose()</code> in <code>finally</code>: <?= $handleClosed ? 'yes' : 'no (nothing was open)' ?>.</p>
    </div>

    <p class="center">Page generated: <?= htmlspecialchars($now->format("Y-m-d H:i:s T"), ENT_QUOTES, "UTF-8") ?></p>
<?php require_once __DIR__ . '/../../PHP/include_footer.php'; ?>
