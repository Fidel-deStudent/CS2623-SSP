<?php
declare(strict_types=1);

/*
 * ex19-01.php - CS2623 SSP10 Exercise 19-01 (Ch19) - Author: Fraire, Fidel
 * Self-processing form that validates a username, email, US phone number,
 * ZIP code and URL. filter_var() handles email and URL (built in, RFC based);
 * preg_match() handles the three custom formats. Every custom pattern is a
 * string literal anchored with ^ and $, and every value is length-checked
 * with strlen() BEFORE it reaches preg_match() (ReDoS guard). All POST reads
 * go through filter_input() and all output goes through htmlspecialchars().
 */

// ── Limits and patterns ─────────────────────────────────────────
// Longest value each field may have. Checked before any regex runs, so a
// huge string never reaches the regex engine.
const MAX_USERNAME = 20;
const MAX_EMAIL    = 254;   // longest address allowed by RFC 5321
const MAX_PHONE    = 20;
const MAX_ZIP      = 10;    // 12345-6789
const MAX_URL      = 2048;

// Patterns are string literals; user input is never used as a pattern.
// ^ and $ anchor the whole value. The D modifier stops $ from also matching
// just before a trailing newline, so "abc\n" can't slip through.
const USERNAME_PATTERN = '/^[a-zA-Z0-9]{3,20}$/D';
// Area code in parentheses or not, a US area code never starts with 0 or 1,
// and the parts may be separated by one dash, dot or space:
// 555-867-5309, (555)867-5309, (555) 867-5309, 555.867.5309, 5558675309
const PHONE_PATTERN    = '/^(\([2-9]\d{2}\)|[2-9]\d{2})[-. ]?\d{3}[-. ]?\d{4}$/D';
// 12345 or 12345-6789
const ZIP_PATTERN      = '/^\d{5}(-\d{4})?$/D';

// ── Validators ──────────────────────────────────────────────────
// The form and the pattern test table below both use these, so the table
// shows exactly what the form accepts.

function is_valid_username(string $value): bool
{
    // ReDoS guard first, then the anchored pattern
    return strlen($value) <= MAX_USERNAME
        && preg_match(USERNAME_PATTERN, $value) === 1;
}

/**
 * FILTER_SANITIZE_EMAIL silently deletes characters that can't be in an
 * address, so "ann smith@x.com" would become "annsmith@x.com" and pass.
 * $typed is the value as entered; if sanitizing changed it, it's rejected.
 */
function is_valid_email(string $sanitized, string $typed): bool
{
    return strlen($typed) <= MAX_EMAIL
        && $sanitized === $typed
        && filter_var($sanitized, FILTER_VALIDATE_EMAIL) !== false;
}

function is_valid_phone(string $value): bool
{
    return strlen($value) <= MAX_PHONE
        && preg_match(PHONE_PATTERN, $value) === 1;
}

function is_valid_zip(string $value): bool
{
    return strlen($value) <= MAX_ZIP
        && preg_match(ZIP_PATTERN, $value) === 1;
}

/**
 * FILTER_VALIDATE_URL also accepts schemes like javascript: and ftp:, so the
 * scheme must be http or https as well. Same sanitize check as the email.
 */
function is_valid_url(string $sanitized, string $typed): bool
{
    if (strlen($typed) > MAX_URL || $sanitized !== $typed
        || filter_var($sanitized, FILTER_VALIDATE_URL) === false) {
        return false;
    }
    $scheme = strtolower((string) parse_url($sanitized, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https'], true);
}

// ── Read input safely (filter_input, never $_POST) ──────────────
$submitted = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';

$username = filter_input(INPUT_POST, "username", FILTER_SANITIZE_SPECIAL_CHARS) ?? "";
$email    = filter_input(INPUT_POST, "email",    FILTER_SANITIZE_EMAIL) ?? "";
$phone    = filter_input(INPUT_POST, "phone",    FILTER_SANITIZE_SPECIAL_CHARS) ?? "";
$zip      = filter_input(INPUT_POST, "zip",      FILTER_SANITIZE_SPECIAL_CHARS) ?? "";
$url      = filter_input(INPUT_POST, "url",      FILTER_SANITIZE_URL) ?? "";

// Email and URL as typed, to catch input that sanitizing changed (see above)
$emailTyped = filter_input(INPUT_POST, "email") ?? "";
$urlTyped   = filter_input(INPUT_POST, "url") ?? "";

// filter_input() returns false when a field is sent as an array (name[]=x),
// so anything that isn't a string becomes "". Surrounding spaces are trimmed.
[$username, $email, $phone, $zip, $url, $emailTyped, $urlTyped] = array_map(
    fn($v) => is_string($v) ? trim($v) : '',
    [$username, $email, $phone, $zip, $url, $emailTyped, $urlTyped]
);

// ── Validate ────────────────────────────────────────────────────
$errors = [];

if ($submitted) {
    if (!is_valid_username($username)) {
        $errors["username"] = "Username: 3–20 letters and digits only.";
    }
    if (!is_valid_email($email, $emailTyped)) {
        $errors["email"] = "A valid email address is required.";
    }
    if (!is_valid_phone($phone)) {
        $errors["phone"] = "Enter a valid US phone number (e.g. 555-867-5309 or (555) 867-5309).";
    }
    if (!is_valid_zip($zip)) {
        $errors["zip"] = "Enter a 5-digit or ZIP+4 code.";
    }
    if (!is_valid_url($url, $urlTyped)) {
        $errors["url"] = "Enter a valid URL (include https://).";
    }
}

$success = $submitted && $errors === [];

// Apollo runs UTC: always DateTime + America/Chicago, never bare date()
$now = new DateTime("now", new DateTimeZone("America/Chicago"));

// ── Pattern tests (valid and invalid samples) ───────────────────
// [field, sample, how to show the sample, expected result]
$tests = [
    ['Username', 'fidel2026',            'fidel2026',            true],
    ['Username', 'ab',                   'ab',                   false],
    ['Username', 'user_name',            'user_name',            false],
    ['Username', str_repeat('a', 21),    'a × 21 (too long)',    false],
    ['Username', "abc\n",                'abc\n',                false],
    ['Email',    'student@my.occc.edu',  'student@my.occc.edu',  true],
    ['Email',    'student@',             'student@',             false],
    ['Email',    'ann smith@occc.edu',   'ann smith@occc.edu',   false],
    ['Phone',    '555-867-5309',         '555-867-5309',         true],
    ['Phone',    '(555)867-5309',        '(555)867-5309',        true],
    ['Phone',    '(555) 867-5309',       '(555) 867-5309',       true],
    ['Phone',    '555.867.5309',         '555.867.5309',         true],
    ['Phone',    '5558675309',           '5558675309',           true],
    ['Phone',    '555-8675',             '555-8675',             false],
    ['Phone',    '(555-867-5309',        '(555-867-5309',        false],
    ['Phone',    '123-456-7890',         '123-456-7890',         false],
    ['Phone',    '555-867-5309 ext 12',  '555-867-5309 ext 12',  false],
    ['ZIP',      '73111',                '73111',                true],
    ['ZIP',      '73111-1234',           '73111-1234',           true],
    ['ZIP',      '7311',                 '7311',                 false],
    ['ZIP',      '73111-12',             '73111-12',             false],
    ['ZIP',      '73111 1234',           '73111 1234',           false],
    ['URL',      'https://www.occc.edu', 'https://www.occc.edu', true],
    ['URL',      'www.occc.edu',         'www.occc.edu',         false],
    ['URL',      'javascript:alert(1)',  'javascript:alert(1)',  false],
    ['URL',      'ftp://files.occc.edu', 'ftp://files.occc.edu', false],
];

$testRows = [];
foreach ($tests as [$field, $sample, $shown, $expected]) {
    $result = match ($field) {
        'Username' => is_valid_username($sample),
        'Email'    => is_valid_email(filter_var($sample, FILTER_SANITIZE_EMAIL), $sample),
        'Phone'    => is_valid_phone($sample),
        'ZIP'      => is_valid_zip($sample),
        'URL'      => is_valid_url(filter_var($sample, FILTER_SANITIZE_URL), $sample),
    };
    $testRows[] = [$field, $shown, $expected, $result];
}

$page_title = 'CS2623 SSP10 Ex 19-01: Fraire';
require_once __DIR__ . '/../../PHP/include_header.php';

/** Shorthand: escape a value for HTML output */
function e(string $value, bool $doubleEncode = true): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8', $doubleEncode);
}

// Values put back in the form after a failed submit. The three
// FILTER_SANITIZE_SPECIAL_CHARS fields already hold entities like &#39;, so
// they're escaped without double encoding; email and URL show what was typed.
$sticky = [
    'username' => e($username, false),
    'email'    => e($emailTyped),
    'phone'    => e($phone, false),
    'zip'      => e($zip, false),
    'url'      => e($urlTyped),
];
?>
    <h2>Exercise 19-01: Regular Expressions &amp; Validation</h2>

    <?php if ($errors !== []): ?>
    <div class="error">
        <p>Please fix the following:</p>
        <?php
        // Display (XSS-safe)
        foreach ($errors as $field => $msg) {
            echo "<p class='error'>" . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') . "</p>";
        }
        ?>
    </div>
    <?php endif; ?>

    <?php if ($success): ?>
    <p class="success">All five fields are valid.</p>
    <table>
        <tr><th>Field</th><th>Validated value</th></tr>
        <tr><td>Username</td><td><?= htmlspecialchars($username, ENT_QUOTES, "UTF-8") ?></td></tr>
        <tr><td>Email</td><td><?= htmlspecialchars($email, ENT_QUOTES, "UTF-8") ?></td></tr>
        <tr><td>Phone</td><td><?= htmlspecialchars($phone, ENT_QUOTES, "UTF-8") ?></td></tr>
        <tr><td>ZIP code</td><td><?= htmlspecialchars($zip, ENT_QUOTES, "UTF-8") ?></td></tr>
        <tr><td>URL</td><td><?= htmlspecialchars($url, ENT_QUOTES, "UTF-8") ?></td></tr>
        <tr><td>Submitted</td><td><?= htmlspecialchars($now->format("Y-m-d H:i:s T"), ENT_QUOTES, "UTF-8") ?></td></tr>
    </table>
    <?php endif; ?>

    <form method="post" action="ex19-01.php" novalidate>
        <fieldset>
            <legend>Registration</legend>

            <div class="form-row">
                <label for="username">Username:</label>
                <input type="text" id="username" name="username"
                       value="<?= $success ? '' : $sticky['username'] ?>" maxlength="20">
            </div>
            <p class="hint">3–20 letters and digits</p>

            <div class="form-row">
                <label for="email">Email:</label>
                <input type="text" id="email" name="email"
                       value="<?= $success ? '' : $sticky['email'] ?>" maxlength="254">
            </div>
            <p class="hint">e.g. student@my.occc.edu</p>

            <div class="form-row">
                <label for="phone">US phone:</label>
                <input type="text" id="phone" name="phone"
                       value="<?= $success ? '' : $sticky['phone'] ?>" maxlength="20">
            </div>
            <p class="hint">555-867-5309, (555) 867-5309 or 5558675309</p>

            <div class="form-row">
                <label for="zip">ZIP code:</label>
                <input type="text" id="zip" name="zip"
                       value="<?= $success ? '' : $sticky['zip'] ?>" maxlength="10">
            </div>
            <p class="hint">12345 or 12345-6789</p>

            <div class="form-row">
                <label for="url">Website URL:</label>
                <input type="text" id="url" name="url"
                       value="<?= $success ? '' : $sticky['url'] ?>" maxlength="2048">
            </div>
            <p class="hint">Include https:// (e.g. https://www.occc.edu)</p>
        </fieldset>

        <button type="submit">Validate</button>
    </form>

    <h3>Pattern tests</h3>
    <p class="info">Each sample below is run through the same validator the form
        uses. <strong>OK</strong> means the result matches what was expected.</p>
    <table>
        <tr><th>Field</th><th>Sample</th><th>Expected</th><th>Result</th><th>Check</th></tr>
        <?php foreach ($testRows as [$field, $shown, $expected, $result]): ?>
        <tr>
            <td><?= e($field) ?></td>
            <td><code><?= e($shown) ?></code></td>
            <td><?= $expected ? 'valid' : 'invalid' ?></td>
            <td><?= $result ? 'valid' : 'invalid' ?></td>
            <?php if ($result === $expected): ?>
            <td class="pass">OK</td>
            <?php else: ?>
            <td class="fail">FAIL</td>
            <?php endif; ?>
        </tr>
        <?php endforeach; ?>
    </table>

    <p class="center">Page generated: <?= htmlspecialchars($now->format("Y-m-d H:i:s T"), ENT_QUOTES, "UTF-8") ?></p>
<?php require_once __DIR__ . '/../../PHP/include_footer.php'; ?>
