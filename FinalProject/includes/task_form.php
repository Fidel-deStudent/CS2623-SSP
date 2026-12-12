<?php
declare(strict_types=1);

/*
 * task_form.php - CS2623 Final Project (Task Tracker) - Author: Fraire, Fidel
 * Form shared by task_add.php and task_edit.php.
 * Needs $values, $errors, $categories, $formAction and $submitLabel.
 */
?>
<form class="card" method="post" action="<?= htmlspecialchars($formAction, ENT_QUOTES, 'UTF-8') ?>">
    <div class="field">
        <label for="title">Title</label>
        <input type="text" id="title" name="title" value="<?= htmlspecialchars($values['title'], ENT_QUOTES, 'UTF-8') ?>">
        <?php if (isset($errors['title'])): ?>
            <span class="error"><?= htmlspecialchars($errors['title'], ENT_QUOTES, 'UTF-8') ?></span>
        <?php endif; ?>
    </div>

    <div class="field">
        <label for="description">Description (optional)</label>
        <textarea id="description" name="description" rows="4"><?= htmlspecialchars($values['description'], ENT_QUOTES, 'UTF-8') ?></textarea>
    </div>

    <div class="field">
        <label for="category_id">Category</label>
        <select id="category_id" name="category_id">
            <option value="">None</option>
            <?php foreach ($categories as $catId => $catName): ?>
                <option value="<?= htmlspecialchars((string) $catId, ENT_QUOTES, 'UTF-8') ?>" <?= $values['category_id'] === $catId ? 'selected' : '' ?>><?= htmlspecialchars($catName, ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="field">
        <label for="priority">Priority</label>
        <select id="priority" name="priority">
            <?php foreach (PRIORITIES as $p): ?>
                <option value="<?= htmlspecialchars($p, ENT_QUOTES, 'UTF-8') ?>" <?= $values['priority'] === $p ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst($p), ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['priority'])): ?>
            <span class="error"><?= htmlspecialchars($errors['priority'], ENT_QUOTES, 'UTF-8') ?></span>
        <?php endif; ?>
    </div>

    <div class="field">
        <label for="status">Status</label>
        <select id="status" name="status">
            <?php foreach (STATUSES as $s): ?>
                <option value="<?= htmlspecialchars($s, ENT_QUOTES, 'UTF-8') ?>" <?= $values['status'] === $s ? 'selected' : '' ?>><?= htmlspecialchars(status_label($s), ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['status'])): ?>
            <span class="error"><?= htmlspecialchars($errors['status'], ENT_QUOTES, 'UTF-8') ?></span>
        <?php endif; ?>
    </div>

    <div class="field">
        <label for="due_date">Due date</label>
        <input type="date" id="due_date" name="due_date" value="<?= htmlspecialchars($values['due_date'], ENT_QUOTES, 'UTF-8') ?>">
        <?php if (isset($errors['due_date'])): ?>
            <span class="error"><?= htmlspecialchars($errors['due_date'], ENT_QUOTES, 'UTF-8') ?></span>
        <?php endif; ?>
    </div>

    <button type="submit" class="btn"><?= htmlspecialchars($submitLabel, ENT_QUOTES, 'UTF-8') ?></button>
    <a href="dashboard.php">Cancel</a>
</form>
