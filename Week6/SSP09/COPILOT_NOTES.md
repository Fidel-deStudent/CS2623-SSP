# COPILOT_NOTES.md: Week 6 / SSP09 Frosty Game

## ACCEPTED
- `str_split($secretWord)` to build `$secretWord_array` for the letter-by-letter compare
- `str_repeat("_", $secretWord_len)` for the starting hidden word
- `str_contains()` for the already-guessed and in-word checks

## IMPROVED
- `date("Y-m-d H:i:s")` → `new DateTime("now", new DateTimeZone("America/Chicago"))`, because Apollo runs on UTC
- `filter_input(INPUT_POST, "frosty_letter_guess")` → `strtoupper(trim(...))` plus a `ctype_alpha()` single-letter check, because Copilot left out normalization and a lowercase letter never matched the uppercase word

## REJECTED
- `$_SESSION["guess_letter"] = $_POST["frosty_letter_guess"]`, because it stores unvalidated user input. I read it with `filter_input()` and validated it first
