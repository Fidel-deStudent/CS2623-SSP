<?php
declare(strict_types=1);
require __DIR__ . '/auth_check.php';

/*
 * task_delete.php - CS2623 Final Project (Task Tracker) - Author: Fraire, Fidel
 * PROTECTED. GET: confirmation page. POST: DELETE with
 * WHERE id = :id AND user_id = :uid, then a rowCount() check.
 */
require __DIR__ . '/config.php';

// POST: delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $task_id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

    if (is_int($task_id)) {
        $stmt = null;
        try {
            $stmt = $pdo->prepare(
                "DELETE FROM tasks WHERE id = :id AND user_id = :uid"
            );
            $stmt->execute(["id" => $task_id, "uid" => $_SESSION["user_id"]]);
            if ($stmt->rowCount() === 0) {
                // Task not found or doesn't belong to this user
                error_log("Unauthorized delete attempt by user_id " . $_SESSION["user_id"]);
            }
        } catch (PDOException | RuntimeException $e) {
            error_log("Task delete failed: " . $e->getMessage());
        } finally {
            $stmt = null;
        }
    }

    header("Location: dashboard.php");
    exit;
}

// GET: confirmation
$task_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$task    = false;

if (is_int($task_id)) {
    $stmt = null;
    try {
        $stmt = $pdo->prepare("SELECT id, title FROM tasks WHERE id = :id AND user_id = :uid");
        $stmt->execute(['id' => $task_id, 'uid' => $_SESSION['user_id']]);
        $task = $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Delete confirmation load failed: " . $e->getMessage());
    } finally {
        $stmt = null;
    }
}

if ($task === false) {
    header("Location: dashboard.php");
    exit;
}

$page_title = 'Delete Task';
require __DIR__ . '/includes/header.php';
?>
<section class="card">
    <h1>Delete Task</h1>
    <p>Are you sure you want to delete <strong><?= htmlspecialchars($task['title'], ENT_QUOTES, 'UTF-8') ?></strong>?</p>

    <form method="post" action="task_delete.php">
        <input type="hidden" name="id" value="<?= htmlspecialchars((string) $task['id'], ENT_QUOTES, 'UTF-8') ?>">
        <button type="submit" class="btn btn-danger">Delete</button>
        <a href="dashboard.php">Cancel</a>
    </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
