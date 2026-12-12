<?php
declare(strict_types=1);
require __DIR__ . '/auth_check.php';

/*
 * dashboard.php - CS2623 Final Project (Task Tracker) - Author: Fraire, Fidel
 * PROTECTED. The user's tasks with status/priority filters (GET), a title
 * keyword search, due dates in America/Chicago with overdue rows
 * highlighted, Edit/Delete links, the task count and a welcome message.
 */
require __DIR__ . '/config.php';
require __DIR__ . '/includes/functions.php';

// Filters: anything not in the allowed list means "All"
$status = (string) filter_input(INPUT_GET, 'status', FILTER_UNSAFE_RAW);
if (!in_array($status, STATUSES, true)) {
    $status = '';
}
$priority = (string) filter_input(INPUT_GET, 'priority', FILTER_UNSAFE_RAW);
if (!in_array($priority, PRIORITIES, true)) {
    $priority = '';
}

// Keyword: strlen guard BEFORE preg_match
$kw      = trim((string) filter_input(INPUT_GET, 'kw', FILTER_UNSAFE_RAW));
$kwError = '';
if ($kw !== '' && !(strlen($kw) > 0 && strlen($kw) <= 100 && preg_match('/^[\p{L}\p{N}\s\-_.,\'!?]+$/u', $kw))) {
    $kwError = 'Search must be 1-100 letters, numbers, spaces or basic punctuation.';
    $kw = '';
}

$tasks     = [];
$loadError = '';
$stmt      = null;

try {
    // One fixed query: each filter is a named placeholder plus an "all" flag
    $stmt = $pdo->prepare(
        "SELECT t.id, t.title, t.priority, t.status, t.due_date, c.name AS category
           FROM tasks t
           LEFT JOIN categories c ON c.id = t.category_id
          WHERE t.user_id = :uid
            AND (:status_all = 1 OR t.status = :status)
            AND (:priority_all = 1 OR t.priority = :priority)
          ORDER BY t.due_date IS NULL, t.due_date, t.id"
    );
    $stmt->execute([
        'uid'          => $_SESSION['user_id'],
        'status_all'   => $status === '' ? 1 : 0,
        'status'       => $status,
        'priority_all' => $priority === '' ? 1 : 0,
        'priority'     => $priority,
    ]);
    $tasks = $stmt->fetchAll();
} catch (PDOException | RuntimeException $e) {
    error_log("Dashboard load failed: " . $e->getMessage());
    $loadError = 'Your tasks could not be loaded right now. Please try again.';
} finally {
    $stmt = null;
}

// Keyword search on the title (case-insensitive)
if ($kw !== '') {
    $tasks = array_filter(
        $tasks,
        fn($row) => str_contains(strtolower($row['title']), strtolower($kw))
    );
}

// Apollo timezone - every date shown is America/Chicago
$tz    = new DateTimeZone("America/Chicago");
$today = new DateTime("today", $tz);

$page_title = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<h1>Welcome, <?= htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8') ?>!</h1>

<?php if ($loadError !== ''): ?>
    <p class="alert"><?= htmlspecialchars($loadError, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<form class="filters" method="get" action="dashboard.php">
    <div class="field">
        <label for="kw">Search titles</label>
        <input type="text" id="kw" name="kw" value="<?= htmlspecialchars($kw, ENT_QUOTES, 'UTF-8') ?>">
        <?php if ($kwError !== ''): ?>
            <span class="error"><?= htmlspecialchars($kwError, ENT_QUOTES, 'UTF-8') ?></span>
        <?php endif; ?>
    </div>
    <div class="field">
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="">All</option>
            <?php foreach (STATUSES as $s): ?>
                <option value="<?= htmlspecialchars($s, ENT_QUOTES, 'UTF-8') ?>" <?= $status === $s ? 'selected' : '' ?>><?= htmlspecialchars(status_label($s), ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="priority">Priority</label>
        <select id="priority" name="priority">
            <option value="">All</option>
            <?php foreach (PRIORITIES as $p): ?>
                <option value="<?= htmlspecialchars($p, ENT_QUOTES, 'UTF-8') ?>" <?= $priority === $p ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst($p), ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn">Filter</button>
    <a href="dashboard.php">Clear</a>
</form>

<p><?= htmlspecialchars((string) count($tasks), ENT_QUOTES, 'UTF-8') ?> task(s)</p>

<?php if ($tasks): ?>
<table class="task-table">
    <thead>
        <tr>
            <th>ID</th>
            <th>Title</th>
            <th>Category</th>
            <th>Priority</th>
            <th>Status</th>
            <th>Due</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($tasks as $row): ?>
        <?php
        $dueText = '';
        $overdue = false;
        if ($row['due_date'] !== null) {
            $due     = new DateTime($row['due_date'], $tz);
            $diff    = date_diff($today, $due);
            $overdue = ($diff->invert === 1 && $row['status'] !== 'done');
            $dueText = $due->format('M j, Y');
        }
        ?>
        <tr class="<?= $overdue ? 'overdue' : '' ?>">
            <td><?= htmlspecialchars('#' . str_pad((string) $row['id'], 4, '0', STR_PAD_LEFT), ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars(string: $row['title'], flags: ENT_QUOTES, encoding: 'UTF-8') ?></td>
            <td><?= htmlspecialchars($row['category'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
            <td><span class="badge <?= htmlspecialchars(priority_class($row['priority']), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(strtoupper($row['priority']), ENT_QUOTES, 'UTF-8') ?></span></td>
            <td><?= htmlspecialchars(status_label($row['status']), ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars($dueText, ENT_QUOTES, 'UTF-8') ?><?= $overdue ? ' <strong>(overdue)</strong>' : '' ?></td>
            <td>
                <a href="task_edit.php?id=<?= htmlspecialchars((string) $row['id'], ENT_QUOTES, 'UTF-8') ?>">Edit</a>
                <a href="task_delete.php?id=<?= htmlspecialchars((string) $row['id'], ENT_QUOTES, 'UTF-8') ?>">Delete</a>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php else: ?>
    <p>No tasks found.</p>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
