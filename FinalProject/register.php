<?php
declare(strict_types=1);

/*
 * register.php - CS2623 Final Project (Task Tracker) - Author: Fraire, Fidel
 * Registration form + handler: username (preg_match), email (filter_var),
 * password (preg_match), duplicate check, password_hash(), then
 * session_regenerate_id(true), session set, redirect to the dashboard.
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }

require __DIR__ . '/config.php';

$errors   = [];
$username = '';
$email    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) filter_input(INPUT_POST, 'username', FILTER_UNSAFE_RAW));
    $email    = trim((string) filter_input(INPUT_POST, 'email', FILTER_UNSAFE_RAW));
    $password = (string) filter_input(INPUT_POST, 'password', FILTER_UNSAFE_RAW);

    // Username: strlen guard, then the regex
    if (strlen($username) < 3 || strlen($username) > 20
        || !preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) {
        $errors['username'] = 'Username must be 3-20 letters, numbers or underscores.';
    }

    // Email: FILTER_VALIDATE_EMAIL, never a custom regex
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Enter a valid email address.';
    }

    // Password: at least one letter and one digit, min 8
    if (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', $password)) {
        $errors['password'] = 'Password needs at least 8 characters, including a letter and a digit.';
    }

    if (!$errors) {
        $stmt = null;
        try {
            // Duplicate checks before the INSERT
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :username");
            $stmt->execute(['username' => $username]);
            if ($stmt->fetch() !== false) {
                $errors['username'] = 'That username is already taken.';
            }

            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
            $stmt->execute(['email' => $email]);
            if ($stmt->fetch() !== false) {
                $errors['email'] = 'That email is already registered.';
            }

            if (!$errors) {
                $stmt = $pdo->prepare(
                    "INSERT INTO users (username, email, password_hash, created_at)
                     VALUES (:username, :email, :hash, NOW())"
                );
                $stmt->execute([
                    'username' => $username,
                    'email'    => $email,
                    'hash'     => password_hash($password, PASSWORD_DEFAULT),
                ]);

                session_regenerate_id(true);
                $_SESSION["user_id"]  = (int) $pdo->lastInsertId();
                $_SESSION["username"] = $username;

                header("Location: dashboard.php");
                exit;
            }
        } catch (PDOException $e) {
            error_log("Registration failed: " . $e->getMessage());
            $errors['form'] = 'Registration is unavailable right now. Please try again.';
        } finally {
            $stmt = null;
        }
    }
}

$page_title = 'Register';
require __DIR__ . '/includes/header.php';
?>
<section class="card auth-card">
    <h1>Register</h1>

    <?php if (isset($errors['form'])): ?>
        <p class="alert"><?= htmlspecialchars($errors['form'], ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form method="post" action="register.php">
        <div class="field">
            <label for="username">Username</label>
            <input type="text" id="username" name="username"
                   value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>">
            <?php if (isset($errors['username'])): ?>
                <span class="error"><?= htmlspecialchars($errors['username'], ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="email">Email</label>
            <input type="text" id="email" name="email"
                   value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>">
            <?php if (isset($errors['email'])): ?>
                <span class="error"><?= htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="password">Password</label>
            <input type="password" id="password" name="password">
            <?php if (isset($errors['password'])): ?>
                <span class="error"><?= htmlspecialchars($errors['password'], ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn">Register</button>
    </form>

    <p>Already have an account? <a href="login.php">Log in</a></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
