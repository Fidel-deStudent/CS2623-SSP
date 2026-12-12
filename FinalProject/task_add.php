<?php
declare(strict_types=1);
require __DIR__ . '/auth_check.php';

/*
 * task_add.php - CS2623 Final Project (Task Tracker) - Author: Fraire, Fidel
 * PROTECTED. Add-task form + handler: PDO INSERT with named placeholders,
 * created_at/updated_at = NOW(), TaskException on failure, sticky form.
 */
require __DIR__ . '/config.php';
require __DIR__ . '/includes/functions.php';

$errors     = [];
$categories = [];

try {
    $categories = load_categories($pdo);
} catch (PDOException $e) {
    error_log("Category load failed: " . $e->getMessage());
}

$values = [
    'title'       => '',
    'description' => '',
    'category_id' => null,
    'priority'    => 'medium',
    'status'      => 'pending',
    'due_date'    => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$values, $errors] = read_task_form($categories);

    if (!$errors) {
        try {
            try {
                $stmt = $pdo->prepare(
                    "INSERT INTO tasks (user_id, category_id, title, description, priority, status, due_date, created_at, updated_at)
                     VALUES (:uid, :cat, :title, :desc, :priority, :status, :due, NOW(), NOW())"
                );
                $stmt->execute([
                    "uid"      => $_SESSION["user_id"],
                    "cat"      => $values['category_id'] ?: null,
                    "title"    => $values['title'],
                    "desc"     => $values['description'],
                    "priority" => $values['priority'],
                    "status"   => $values['status'],
                    "due"      => $values['due_date'] ?: null,
                ]);
            } catch (PDOException $e) {
                error_log("Task insert failed: " . $e->getMessage());
                throw new TaskException("Could not save task. Please try again.", 500, $e);
            } finally {
                $stmt = null;
            }

            header("Location: dashboard.php");
            exit;
        } catch (TaskException $e) {
            error_log("TaskException in task_add.php: " . $e->getMessage());
            $errors['form'] = 'Could not save task. Please try again.';
        }
    }
}

$page_title  = 'Add Task';
$formAction  = 'task_add.php';
$submitLabel = 'Add Task';
require __DIR__ . '/includes/header.php';
?>
<h1>Add Task</h1>

<?php if (isset($errors['form'])): ?>
    <p class="alert"><?= htmlspecialchars($errors['form'], ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<?php require __DIR__ . '/includes/task_form.php'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
