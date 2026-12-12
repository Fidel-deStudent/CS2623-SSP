<?php
declare(strict_types=1);

/*
 * footer.php - CS2623 Final Project (Task Tracker) - Author: Fraire, Fidel
 * Closes <main>, prints the copyright line and closes the document.
 * The year comes from DateTime in America/Chicago, never bare date().
 */
$footerYear = (new DateTime("now", new DateTimeZone("America/Chicago")))->format('Y');
?>
</main>
<footer class="site-footer">
    <div class="wrap">
        &copy; <?= htmlspecialchars($footerYear, ENT_QUOTES, 'UTF-8') ?> Fidel Fraire &middot; CS-2623 PHP and MySQL Final Project
    </div>
</footer>
</body>
</html>
