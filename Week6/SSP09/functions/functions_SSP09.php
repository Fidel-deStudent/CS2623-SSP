<?php
declare(strict_types=1);

/*
 * functions_SSP09.php: CS2623 SSP09 Frosty Word Guessing Game, by Fraire, Fidel
 * frosty_guessing() processes one guessed letter and saves the new game
 * state to the session; frosty_round() prints the game state and the
 * Frosty image for the current number of wrong guesses.
 */

// Highest Frosty image number (images/frosty0.png .. frosty6.png).
// When $guess_image reaches it, Frosty is fully built and the game is over.
const FROSTY_MAX_IMAGE = 6;

function frosty_guessing(
    string $secretWord,
    string $secretWord_hint,
    string $guess_secretWord,
    string $guess_letter,
    string $guess_tracked,
    int    $guess_count,
    int    $guess_count_wrong,
    string $game_started,
    string $game_lastGuess,
    int    $secretWord_len,
    array  $secretWord_array,
    int    $guess_image
): void {
    $guess_found = "N";

    // Apollo runs UTC, so always give DateTime a timezone
    $now            = new DateTime("now", new DateTimeZone("America/Chicago"));
    $game_lastGuess = $now->format("Y-m-d H:i:s");

    $letter_html = htmlspecialchars($guess_letter, ENT_QUOTES, "UTF-8");

    // Case 1: Letter already guessed (penalize repeat guesses)
    if (str_contains($guess_tracked, $guess_letter)) {
        $guess_count_wrong++;
        $guess_image++;
        echo "<p class='info'>You already guessed <strong>" . $letter_html
            . "</strong>. A repeat guess counts as a wrong guess.</p>";

    // Case 2: Winning guess, $guess_secretWord has no underscores left
    } elseif (str_replace("_", "", $guess_secretWord) === $secretWord) {
        // Word is already solved, so no further guess processing
        echo "<p class='success'><strong>You won! The word was: "
            . htmlspecialchars($secretWord, ENT_QUOTES, "UTF-8") . "</strong></p>";

    // Case 3: Letter NOT in the secret word
    } elseif (!str_contains($secretWord, $guess_letter)) {
        $guess_tracked .= $guess_letter;
        $guess_count_wrong++;
        $guess_image++;
        echo "<p class='error'>Sorry, there is no <strong>" . $letter_html
            . "</strong> in the secret word.</p>";

    // Case 4 (else): Letter IS in the secret word, so reveal every occurrence
    } else {
        for ($i = 0; $i < $secretWord_len; $i++) {
            if ($secretWord_array[$i] === $guess_letter) {
                $guess_found = "Y";
                if ($i === 0) {
                    // Position 0: replace first char, keep the rest
                    $guess_secretWord = $guess_letter . substr($guess_secretWord, 1);
                } else {
                    // Mid-word: stitch left + letter + right
                    $guess_secretWord = substr($guess_secretWord, 0, $i)
                        . $guess_letter
                        . substr($guess_secretWord, $i + 1);
                }
            }
        }
        // Track correct letters too, so a repeat of one is caught by Case 1
        // and "Guessed letters" lists every letter tried
        $guess_tracked .= $guess_letter;
        if ($guess_found === "Y") {
            echo "<p class='success'>Yes! <strong>" . $letter_html
                . "</strong> is in the secret word.</p>";
        }
    }

    $guess_count++;

    // Update ALL session variables that can change during a guess
    $_SESSION["guess_secretWord"]  = $guess_secretWord;
    $_SESSION["guess_count"]       = $guess_count;
    $_SESSION["guess_count_wrong"] = $guess_count_wrong;
    $_SESSION["guess_tracked"]     = $guess_tracked;
    $_SESSION["guess_image"]       = $guess_image;
    $_SESSION["guess_letter"]      = $guess_letter;
    $_SESSION["game_lastGuess"]    = $game_lastGuess;

    // Call display function
    frosty_round(
        $game_started, $game_lastGuess, $secretWord_len,
        $secretWord_hint, $guess_count, $guess_count_wrong,
        $guess_tracked, $guess_image, $guess_secretWord
    );
}

function frosty_round(
    string $game_started,
    string $game_lastGuess,
    int    $secretWord_len,
    string $secretWord_hint,
    int    $guess_count,
    int    $guess_count_wrong,
    string $guess_tracked,
    int    $guess_image,
    string $guess_secretWord
): void {
    // Right answers = non-underscore characters revealed so far
    $right_count = strlen(str_replace("_", "", $guess_secretWord));

    // Show the hidden word with spaces between letters: B _ I Z Z _ _ D
    $word_spaced = implode(" ", str_split($guess_secretWord));

    // Never point at an image that doesn't exist
    $image_number = min($guess_image, FROSTY_MAX_IMAGE);

    echo "<div class='game-status'>";
    echo "<div class='game-stats'>";
    echo "<p>Game started: " . htmlspecialchars($game_started, ENT_QUOTES, "UTF-8") . "</p>";
    echo "<p>Last guess: " . htmlspecialchars($guess_count === 0 ? "No guesses yet" : $game_lastGuess, ENT_QUOTES, "UTF-8") . "</p>";
    echo "<hr>";
    echo "<p><strong>Secret word hint:</strong> " . htmlspecialchars($secretWord_hint, ENT_QUOTES, "UTF-8") . "</p>";
    echo "<p><strong>Secret word length:</strong> " . htmlspecialchars((string)$secretWord_len, ENT_QUOTES, "UTF-8") . "</p>";
    echo "<p><strong>Current word:</strong> <span class='word'>" . htmlspecialchars($word_spaced, ENT_QUOTES, "UTF-8") . "</span></p>";
    echo "<p><strong>Total guesses:</strong> " . htmlspecialchars((string)$guess_count, ENT_QUOTES, "UTF-8") . "</p>";
    echo "<p><strong>Wrong guesses:</strong> " . htmlspecialchars((string)$guess_count_wrong, ENT_QUOTES, "UTF-8")
        . " of " . htmlspecialchars((string)FROSTY_MAX_IMAGE, ENT_QUOTES, "UTF-8") . "</p>";
    echo "<p><strong>Right answers:</strong> " . htmlspecialchars((string)$right_count, ENT_QUOTES, "UTF-8") . "</p>";
    echo "<p><strong>Guessed letters:</strong> " . htmlspecialchars($guess_tracked === "" ? "None yet" : implode(" ", str_split($guess_tracked)), ENT_QUOTES, "UTF-8") . "</p>";

    // Win: every letter revealed. Lose: Frosty fully built.
    if (!str_contains($guess_secretWord, "_")) {
        echo "<p class='success'><strong>You won! The word was: "
            . htmlspecialchars($guess_secretWord, ENT_QUOTES, "UTF-8") . "</strong></p>";
    } elseif ($guess_image >= FROSTY_MAX_IMAGE) {
        echo "<p class='error'><strong>Frosty is fully built. Game over!</strong></p>";
    }
    echo "</div>";

    // Dynamic Frosty image: $guess_image selects the current image
    $img = "images/frosty" . $image_number . ".png";
    echo "<figure class='frosty'>";
    echo "<figcaption><strong>Frosty is currently at:</strong></figcaption>";
    echo "<img src='" . htmlspecialchars($img, ENT_QUOTES, "UTF-8") . "' alt='Frosty stage "
        . htmlspecialchars((string)$image_number, ENT_QUOTES, "UTF-8") . " of "
        . htmlspecialchars((string)FROSTY_MAX_IMAGE, ENT_QUOTES, "UTF-8") . "' width='300' height='360'>";
    echo "</figure>";
    echo "</div>";
}
