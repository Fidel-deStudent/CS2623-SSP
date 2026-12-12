<?php
declare(strict_types=1);

/*
 * functions.php - CS2623 Final Project (Task Tracker) - Author: Fraire, Fidel
 * Shared by the task pages: the custom TaskException, the allowed
 * priority/status values, the match labels, the category list and the
 * task-form validation used by task_add.php and task_edit.php.
 */

// Custom exception: extends RuntimeException and passes $previous on
class TaskException extends RuntimeException
{
    public function __construct(string $msg, int $code = 0, ?Throwable $prev = null)
    {
        parent::__construct($msg, $code, $prev);
    }
}

const PRIORITIES = ['low', 'medium', 'high'];
const STATUSES   = ['pending', 'in_progress', 'done'];

/** Display text for a status value. */
function status_label(string $status): string
{
    return match ($status) {
        'pending'     => 'Pending',
        'in_progress' => 'In Progress',
        'done'        => 'Done',
        default       => 'Unknown',
    };
}

/** CSS class for a priority badge. */
function priority_class(string $priority): string
{
    return match ($priority) {
        'high'   => 'badge-high',
        'medium' => 'badge-medium',
        'low'    => 'badge-low',
        default  => 'badge-none',
    };
}

/** All categories as [id => name] for the dropdown (arrow functions). */
function load_categories(PDO $pdo): array
{
    $stmt = $pdo->prepare("SELECT id, name FROM categories ORDER BY name");
    $stmt->execute();
    $rows = $stmt->fetchAll();

    $ids   = array_map(fn($r) => (int) $r['id'], $rows);
    $names = array_map(fn($r) => $r['name'], $rows);

    return $rows ? array_combine($ids, $names) : [];
}

/**
 * Reads and validates the task form. Returns [$values, $errors]:
 * $values for the sticky form, $errors keyed by field name.
 */
function read_task_form(array $categories): array
{
    $title       = trim((string) filter_input(INPUT_POST, 'title', FILTER_UNSAFE_RAW));
    $description = trim((string) filter_input(INPUT_POST, 'description', FILTER_UNSAFE_RAW));
    $priority    = (string) filter_input(INPUT_POST, 'priority', FILTER_UNSAFE_RAW);
    $status      = (string) filter_input(INPUT_POST, 'status', FILTER_UNSAFE_RAW);
    $due_date    = trim((string) filter_input(INPUT_POST, 'due_date', FILTER_UNSAFE_RAW));
    $category_id = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);

    $errors = [];

    // Title: strlen 1-200
    if (!(strlen($title) >= 1 && strlen($title) <= 200)) {
        $errors['title'] = 'Title is required and must be 200 characters or fewer.';
    }

    // Category: empty ("None") or an id from the categories table
    if (!is_int($category_id) || !array_key_exists($category_id, $categories)) {
        $category_id = null;
    }

    // Priority and status: in_array against the allowed values
    if (!in_array($priority, PRIORITIES, true)) {
        $errors['priority'] = 'Choose low, medium or high.';
        $priority = 'medium';
    }
    if (!in_array($status, STATUSES, true)) {
        $errors['status'] = 'Choose pending, in progress or done.';
        $status = 'pending';
    }

    // Due date: optional; DateTime::createFromFormat('Y-m-d', ...)
    if ($due_date !== '') {
        $parsed = DateTime::createFromFormat('Y-m-d', $due_date);
        if ($parsed === false || $parsed->format('Y-m-d') !== $due_date) {
            $errors['due_date'] = 'Enter a valid date (YYYY-MM-DD).';
        }
    }

    $values = compact('title', 'description', 'priority', 'status', 'due_date', 'category_id');
    return [$values, $errors];
}
