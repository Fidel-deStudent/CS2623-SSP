<?php
declare(strict_types=1);
require __DIR__ . '/auth_check.php';

/*
 * task_edit.php - CS2623 Final Project (Task Tracker) - Author: Fraire, Fidel
 * PROTECTED. Edit-task form + handler: task loaded with an ownership check,
 * form pre-filled, PDO UPDATE with named placeholders, updated_at = NOW(),
 * WHERE id = :id AND user_id = :uid, $stmt?->rowCount() ?? 0.
 */
require __DIR__ . '/config.php';
require __DIR__ . '/includes/functions.php';

$taskId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!is_int($taskId)) {
    header("Location: dashboard.php");
    exit;
}

$errors = [];
$stmt   = null;

try {
    $stmt = $pdo->prepare(
        "SELECT id, category_id, title, description, priority, status, due_date
           FROM tasks
          WHERE id = :id AND user_id = :uid"
    );
    $stmt->execute(['id' => $taskId, 'uid' => $_SESSION['user_id']]);
    $task = $stmt->fetch();

    $categories = load_categories($pdo);
} catch (PDOException $e) {
    error_log("Task load failed: " . $e->getMessage());
    header("Location: dashboard.php");
    exit;
} finally {
    $stmt = null;
}

// Not found, or not this user's task
if ($task === false) {
    header("Location: dashboard.php");
    exit;
}

$values = [
    'title'       => $task['title'],
    'description' => (string) $task['description'],
    'category_id' => $task['category_id'] !== null ? (int) $task['category_id'] : null,
    'priority'    => $task['priority'],
    'status'      => $task['status'],
    'due_date'    => (string) $task['due_date'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$values, $errors] = read_task_form($categories);

    if (!$errors) {
        try {
            try {
                $stmt = $pdo->prepare(
                    "UPDATE tasks
                        SET category_id = :cat, title = :title, description = :desc,
                            priority = :priority, status = :status, due_date = :due,
                            updated_at = NOW()
                      WHERE id = :id AND user_id = :uid"
                );
                $stmt->execute([
                    'cat'      => $values['category_id'] ?: null,
                    'title'    => $values['title'],
                    'desc'     => $values['description'],
                    'priority' => $values['priority'],
                    'status'   => $values['status'],
                    'due'      => $values['due_date'] ?: null,
                    'id'       => $taskId,
                    'uid'      => $_SESSION['user_id'],
                ]);
                $count = $stmt?->rowCount() ?? 0;
            } catch (PDOException $e) {
                error_log("Task update failed: " . $e->getMessage());
                throw new TaskException("Could not save task. Please try again.", 500, $e);
            } finally {
                $stmt = null;
            }

            if ($count === 0) {
                throw new TaskException("Task not updated for this user.", 404);
            }

            header("Location: dashboard.php");
            exit;
        } catch (TaskException $e) {
            error_log("TaskException in task_edit.php: " . $e->getMessage());
            $errors['form'] = 'Could not save task. Please try again.';
        }
    }
}

$page_title  = 'Edit Task';
$formAction  = 'task_edit.php?id=' . $taskId;
$submitLabel = 'Save Changes';
require __DIR__ . '/includes/header.php';
?>
<h1>Edit Task</h1>

<?php if (isset($errors['form'])): ?>
    <p class="alert"><?= htmlspecialchars($errors['form'], ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<?php require __DIR__ . '/includes/task_form.php'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
