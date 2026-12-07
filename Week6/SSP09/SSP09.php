<?php
declare(strict_types=1);

session_start();

/*
 * SSP09.php: CS2623 Week 6 SSP09 Frosty Word Guessing Game, by Fraire, Fidel
 * Self-processing form: the player guesses one letter per turn. Right letters
 * are revealed in the hidden word; wrong (or repeated) letters build Frosty
 * one piece at a time. All game state lives in 12 session variables.
 */

// filter_input(INPUT_SERVER) returns NULL on some servers (e.g. php -S),
// so fall back to $_SERVER for the request method
$method = filter_input(INPUT_SERVER, "REQUEST_METHOD") ?? $_SERVER["REQUEST_METHOD"] ?? "GET";

// New Game: clear the game and redirect (Post-Redirect-Get)
if ($method === "POST" && filter_input(INPUT_POST, "action") === "new_game") {
    foreach (["secretWord", "secretWord_hint", "secretWord_array", "secretWord_len",
              "guess_secretWord", "guess_count", "guess_count_wrong", "guess_tracked",
              "guess_image", "guess_letter", "game_lastGuess", "game_started"] as $key) {
        unset($_SESSION[$key]);
    }
    header("Location: SSP09.php");
    exit;
}

// Secret words (all 7+ letters, stored UPPERCASE) and their hints
$frosty_words = [
    "BLIZZARD"  => "Winter weather category",
    "AVALANCHE" => "Snow crashing down a mountainside",
    "EARMUFFS"  => "Keep your ears warm outside",
    "SNOWPLOW"  => "Truck that clears the roads after a storm",
    "REINDEER"  => "Animals that pull a sleigh",
    "FROSTBITE" => "Skin injury from extreme cold",
];

// Initialization (only if a game has not started yet)
if (!isset($_SESSION["secretWord"])) {
    $words = array_keys($frosty_words);
    $pick  = $words[random_int(0, count($words) - 1)];

    $_SESSION["secretWord"]        = strtoupper($pick);
    $_SESSION["secretWord_hint"]   = $frosty_words[$pick];
    $_SESSION["secretWord_array"]  = str_split(strtoupper($_SESSION["secretWord"]));
    $_SESSION["secretWord_len"]    = strlen($_SESSION["secretWord"]);
    $_SESSION["guess_secretWord"]  = str_repeat("_", $_SESSION["secretWord_len"]);
    $_SESSION["guess_count"]       = 0;
    $_SESSION["guess_count_wrong"] = 0;
    $_SESSION["guess_tracked"]     = "";
    $_SESSION["guess_image"]       = 0;
    $_SESSION["guess_letter"]      = "";
    // Apollo UTC fix: always use DateTimeZone
    $now = new DateTime("now", new DateTimeZone("America/Chicago"));
    $_SESSION["game_lastGuess"]    = $now->format("Y-m-d H:i:s");
    $_SESSION["game_started"]      = $now->format("Y-m-d H:i:s");
}

// Load session values into variables
$secretWord        = $_SESSION["secretWord"]        ?? "BLIZZARD";
$secretWord_hint   = $_SESSION["secretWord_hint"]   ?? "";
$secretWord_array  = $_SESSION["secretWord_array"]  ?? [];
$secretWord_len    = $_SESSION["secretWord_len"]    ?? 0;
$guess_secretWord  = $_SESSION["guess_secretWord"]  ?? str_repeat("_", $secretWord_len);
$guess_count       = $_SESSION["guess_count"]       ?? 0;
$guess_count_wrong = $_SESSION["guess_count_wrong"] ?? 0;
$guess_tracked     = $_SESSION["guess_tracked"]     ?? "";
$guess_image       = $_SESSION["guess_image"]       ?? 0;
$guess_letter      = $_SESSION["guess_letter"]      ?? "";
$game_lastGuess    = $_SESSION["game_lastGuess"]    ?? "";
$game_started      = $_SESSION["game_started"]      ?? "";

$error_message = "";
$game_output   = "";   // HTML printed by frosty_guessing() / frosty_round()

// Handle form submission
if ($method === "POST") {
    // Read and sanitize the guessed letter (never read $_POST directly)
    $raw          = filter_input(INPUT_POST, "frosty_letter_guess", FILTER_SANITIZE_SPECIAL_CHARS) ?? "";
    $guess_letter = strtoupper(trim($raw));

    require_once "functions/functions_SSP09.php";

    // Validate: must be a single alphabetic character
    if (ctype_alpha($guess_letter) && strlen($guess_letter) === 1) {
        if ($guess_image >= FROSTY_MAX_IMAGE) {
            $error_message = "Frosty is already built. Click New Game to play again.";
        } else {
            // The functions echo HTML, and this code runs before <!DOCTYPE html>,
            // so capture the output and print it inside <main> below
            ob_start();
            frosty_guessing(
                $secretWord, $secretWord_hint, $guess_secretWord,
                $guess_letter, $guess_tracked, $guess_count,
                $guess_count_wrong, $game_started, $game_lastGuess,
                $secretWord_len, $secretWord_array, $guess_image
            );
            $game_output = ob_get_clean();
        }
    } else {
        $error_message = "Please enter a single letter from A to Z.";
    }
}

// First visit, refresh (GET) or rejected guess: show the current state
if ($game_output === "") {
    require_once "functions/functions_SSP09.php";
    ob_start();
    frosty_round(
        $_SESSION["game_started"], $_SESSION["game_lastGuess"], $_SESSION["secretWord_len"],
        $_SESSION["secretWord_hint"], $_SESSION["guess_count"], $_SESSION["guess_count_wrong"],
        $_SESSION["guess_tracked"], $_SESSION["guess_image"], $_SESSION["guess_secretWord"]
    );
    $game_output = ob_get_clean();
}

// Game is over when every letter is revealed or Frosty is fully built
$game_won  = !str_contains($_SESSION["guess_secretWord"], "_");
$game_lost = !$game_won && $_SESSION["guess_image"] >= FROSTY_MAX_IMAGE;

// Footer date: Apollo runs UTC, so convert to America/Chicago
$modified = new DateTime("@" . filemtime(__FILE__));
$modified->setTimezone(new DateTimeZone("America/Chicago"));
$last_modified = $modified->format("F j, Y, g:i a");

// HTML FORM
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CS2623 SSP09 Frosty Game: Fraire</title>

    <!-- Shared site styles from SSP01, then the Week 6 styles -->
    <link rel="stylesheet" href="../../SSP01/main.css">
    <link rel="stylesheet" href="../CSS/week6.css">
</head>
<body>
<header>
    <h1>CS2623 Server-Side Programming</h1>
</header>

<!-- Top navigation: same 12 buttons as the home page (SSP01) -->
<nav id="top-nav">
    <a href="../../SSP01/index.php">Home</a>
    <a href="../../SSP02/SSP02.php">SSP02</a>
    <a href="../../Week2/SSP03/index.php">SSP03</a>
    <a href="../../Week2/SSP04/index.php">SSP04</a>
    <a href="../../Week3/SSP05/index.html">SSP05</a>
    <a href="../../Week4/SSP06/index.html">SSP06</a>
    <a href="../../Week4/SSP07/index.html">SSP07</a>
    <a href="../../Week5/SSP08/index.html">SSP08</a>
    <a href="../../Week5/SSP09/index.html">SSP09</a>
    <a href="../../Week7/SSP10/index.html">SSP10</a>
    <a href="../../SSP11/SSP11.php">SSP11</a>
    <a href="../../SSP12/SSP12.php">SSP12</a>
</nav>

<main>
    <h2>Frosty Word Game</h2>
    <p class="center">Guess the winter word one letter at a time. Every wrong or
        repeated letter adds a piece to Frosty. Finish the word before
        Frosty is fully built!</p>

    <?php if ($error_message !== ""): ?>
    <p class="error"><?= htmlspecialchars($error_message, ENT_QUOTES, "UTF-8") ?></p>
    <?php endif; ?>

    <?php if (!$game_won && !$game_lost): ?>
    <form method="post" action="SSP09.php" class="guess-form">
        <label for="frosty_letter_guess">Guess a letter:</label>
        <input type="text" id="frosty_letter_guess" name="frosty_letter_guess"
               maxlength="1" pattern="[A-Za-z]" title="One letter, A to Z"
               required autocomplete="off" autofocus>
        <button type="submit">Guess</button>
    </form>
    <?php elseif ($game_lost): ?>
    <p class="error">The secret word was
        <strong><?= htmlspecialchars($_SESSION["secretWord"], ENT_QUOTES, "UTF-8") ?></strong>.</p>
    <?php endif; ?>

    <?= $game_output /* built only from htmlspecialchars()-escaped values in functions_SSP09.php */ ?>

    <form method="post" action="SSP09.php" class="new-game-form">
        <input type="hidden" name="action" value="new_game">
        <button type="submit">New Game</button>
    </form>
</main>

<footer>
    <p>Last modified: <?= htmlspecialchars($last_modified, ENT_QUOTES, "UTF-8") ?></p>
    <p>Disclaimer: Oklahoma City Community College does not necessarily
        endorse the content or the respective links of this web page.</p>
</footer>
</body>
</html>
