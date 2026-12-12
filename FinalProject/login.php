<?php
declare(strict_types=1);

/*
 * login.php - CS2623 Final Project (Task Tracker) - Author: Fraire, Fidel
 * Login form + handler: filter_input(), password_verify(), one
 * "Invalid credentials" message, session_regenerate_id(true) before the
 * session is set, only user_id and username stored.
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }

require __DIR__ . '/config.php';

$error    = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) filter_input(INPUT_POST, 'username', FILTER_UNSAFE_RAW));
    $password = (string) filter_input(INPUT_POST, 'password', FILTER_UNSAFE_RAW);

    $stmt = null;
    try {
        $stmt = $pdo->prepare(
            "SELECT id, username, password_hash FROM users WHERE username = :username"
        );
        $stmt->execute(['username' => $username]);
        $row = $stmt->fetch();

        if ($row !== false && password_verify($password, $row["password_hash"])) {
            session_regenerate_id(true);
            $_SESSION["user_id"]  = (int) $row["id"];
            $_SESSION["username"] = $row["username"];

            header("Location: dashboard.php");
            exit;
        }
        $error = 'Invalid credentials';
    } catch (PDOException $e) {
        error_log("Login query failed: " . $e->getMessage());
        $error = 'Login is unavailable right now. Please try again.';
    } finally {
        $stmt = null;
    }
}

$page_title = 'Log In';
require __DIR__ . '/includes/header.php';
?>
<section class="card auth-card">
    <h1>Log In</h1>

    <?php if ($error !== ''): ?>
        <p class="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form method="post" action="login.php">
        <div class="field">
            <label for="username">Username</label>
            <input type="text" id="username" name="username"
                   value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>">
        </div>

        <div class="field">
            <label for="password">Password</label>
            <input type="password" id="password" name="password">
        </div>

        <button type="submit" class="btn">Log In</button>
    </form>

    <p>New here? <a href="register.php">Register</a></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
