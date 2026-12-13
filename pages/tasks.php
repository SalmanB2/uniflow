<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();
$uid   = current_user_id();
$error = '';

// ---- my courses (for the dropdowns) ----
$stmt = $pdo->prepare('SELECT course_id, course_name FROM courses WHERE user_id = ? ORDER BY course_name');
$stmt->execute([$uid]);
$courses   = $stmt->fetchAll();
$courseIds = array_map('intval', array_column($courses, 'course_id'));

// ---- current filters (kept after every action) ----
$fStatus   = in_array(get('status'), TASK_STATUSES, true) ? get('status') : '';
$fPriority = in_array(get('priority'), TASK_PRIORITIES, true) ? get('priority') : '';
$fCourse   = (int)get('course');
$fQuery    = get('q');
if (str_len($fQuery) > 100) $fQuery = '';

function tasks_url(array $extra = []): string {
    global $fStatus, $fPriority, $fCourse, $fQuery;
    $qs = array_filter(['status' => $fStatus, 'priority' => $fPriority, 'course' => $fCourse ?: '', 'q' => $fQuery] + $extra, 'strlen');
    return url('pages/tasks.php') . ($qs ? '?' . http_build_query($qs) : '');
}

/** Reads + validates the add/edit form. Returns [values, error message]. */
function read_task_form(array $courseIds): array {
    $f = [
        'title'       => post('title'),
        'description' => post('description'),
        'priority'    => post('priority') ?: 'Medium',
        'course_id'   => (int)post('course_id'),
        'due_date'    => post('due_date'),
    ];
    $err = '';
    if ($f['title'] === '')                                         $err = 'Task title is required.';
    elseif (str_len($f['title']) > 200)                             $err = 'Task title must be 200 characters or fewer.';
    elseif (str_len($f['description']) > 2000)                      $err = 'Description must be 2000 characters or fewer.';
    elseif (!in_array($f['priority'], TASK_PRIORITIES, true))       $err = 'Choose a valid priority.';
    elseif ($f['due_date'] !== '' && !valid_date($f['due_date']))   $err = 'Enter a valid due date.';
    elseif ($f['course_id'] && !in_array($f['course_id'], $courseIds, true)) $err = 'Choose one of your own courses.';
    return [$f, $err];
}

$form    = ['title' => '', 'description' => '', 'priority' => 'Medium', 'course_id' => 0, 'due_date' => ''];
$editing = 0;

// ---- actions ----
if (is_post()) {
    $action = post('action');
    $taskId = (int)post('task_id');

    if ($action === 'add' || $action === 'update') {
        [$form, $error] = read_task_form($courseIds);
        if (!$error) {
            $due = $form['due_date'] !== '' ? $form['due_date'] . ' 00:00:00' : null;
            if ($action === 'add') {
                $pdo->prepare("INSERT INTO tasks (user_id, course_id, title, description, priority, status, due_date) VALUES (?, ?, ?, ?, ?, 'Pending', ?)")
                    ->execute([$uid, $form['course_id'] ?: null, $form['title'], $form['description'], $form['priority'], $due]);
                flash('success', 'Task added.');
            } else {
                $pdo->prepare('UPDATE tasks SET course_id = ?, title = ?, description = ?, priority = ?, due_date = ? WHERE task_id = ? AND user_id = ? AND project_id IS NULL')
                    ->execute([$form['course_id'] ?: null, $form['title'], $form['description'], $form['priority'], $due, $taskId, $uid]);
                flash('success', 'Task updated.');
            }
            header('Location: ' . tasks_url());
            exit;
        }
        if ($action === 'update') $editing = $taskId;      // stay in edit mode and show the error
    } elseif ($action === 'status' && $taskId) {
        $status = post('status');
        if (in_array($status, TASK_STATUSES, true)) {
            $pdo->prepare('UPDATE tasks SET status = ? WHERE task_id = ? AND (user_id = ? OR assigned_to = ?)')
                ->execute([$status, $taskId, $uid, $uid]);
            flash('success', 'Status changed to “' . $status . '”.');
        }
        header('Location: ' . tasks_url());
        exit;
    } elseif ($action === 'delete' && $taskId) {
        $pdo->prepare('DELETE FROM tasks WHERE task_id = ? AND user_id = ? AND project_id IS NULL')->execute([$taskId, $uid]);
        flash('success', 'Task deleted.');
        header('Location: ' . tasks_url());
        exit;
    }
}

// ---- edit mode (?edit=ID) ----
if (!is_post() && ($editId = (int)get('edit'))) {
    $stmt = $pdo->prepare('SELECT * FROM tasks WHERE task_id = ? AND user_id = ? AND project_id IS NULL');
    $stmt->execute([$editId, $uid]);
    if ($row = $stmt->fetch()) {
        $editing = $editId;
        $form = [
            'title' => $row['title'], 'description' => (string)$row['description'], 'priority' => $row['priority'],
            'course_id' => (int)$row['course_id'], 'due_date' => $row['due_date'] ? substr($row['due_date'], 0, 10) : '',
        ];
    }
}

// ---- task list ----
$where  = [task_scope('t')];
$params = [$uid, $uid, $uid];                        // 1st = course join, then the scope
if ($fStatus)   { $where[] = 't.status = ?';    $params[] = $fStatus; }
if ($fPriority) { $where[] = 't.priority = ?';  $params[] = $fPriority; }
if ($fCourse)   { $where[] = 't.course_id = ?'; $params[] = $fCourse; }
if ($fQuery !== '') {
    $where[] = '(t.title LIKE ? OR t.description LIKE ?)';
    $like = '%' . addcslashes($fQuery, '%_\\') . '%';
    array_push($params, $like, $like);
}
$stmt = $pdo->prepare(
    'SELECT t.*, c.course_name, p.project_name
     FROM tasks t
     LEFT JOIN courses c  ON c.course_id = t.course_id AND c.user_id = ?
     LEFT JOIN projects p ON p.project_id = t.project_id
     WHERE ' . implode(' AND ', $where) . "
     ORDER BY (t.status = 'Completed'), (t.due_date IS NULL), t.due_date, t.created_at DESC LIMIT 300"
);
$stmt->execute($params);
$tasks = $stmt->fetchAll();
$filtered = $fStatus || $fPriority || $fCourse || $fQuery !== '';

$pageTitle = 'My Tasks';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
  <div><p class="eyebrow">WORKSPACE</p><h1>My Tasks</h1><p class="muted">Create and track your academic tasks and assignments.</p></div>
</div>
<?php if ($error): ?><div class="alert error" role="alert"><?= e($error) ?></div><?php endif; ?>

<div class="content-grid task-page-grid">
  <section class="panel" aria-labelledby="form-h">
    <h2 id="form-h"><?= $editing ? 'Edit task' : 'Add a task' ?></h2>
    <form method="post" action="<?= e(tasks_url()) ?>" class="form-stack compact">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="<?= $editing ? 'update' : 'add' ?>">
      <?php if ($editing): ?><input type="hidden" name="task_id" value="<?= $editing ?>"><?php endif; ?>
      <label>Task title
        <input name="title" required maxlength="200" placeholder="e.g. Complete project report" value="<?= e($form['title']) ?>">
      </label>
      <label>Description
        <textarea name="description" rows="3" maxlength="2000" placeholder="Optional details"><?= e($form['description']) ?></textarea>
      </label>
      <label>Course
        <select name="course_id">
          <option value="0">No course selected</option>
          <?php foreach ($courses as $c): ?>
            <option value="<?= (int)$c['course_id'] ?>" <?= (int)$form['course_id'] === (int)$c['course_id'] ? 'selected' : '' ?>><?= e($c['course_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <div class="two-fields">
        <label>Priority
          <select name="priority">
            <?php foreach (TASK_PRIORITIES as $p): ?><option <?= $form['priority'] === $p ? 'selected' : '' ?>><?= $p ?></option><?php endforeach; ?>
          </select>
        </label>
        <label>Due date <input type="date" name="due_date" value="<?= e($form['due_date']) ?>"></label>
      </div>
      <div class="btn-row">
        <button type="submit" class="btn btn-primary"><?= $editing ? 'Save changes' : 'Save task' ?></button>
        <?php if ($editing): ?><a class="btn btn-secondary" href="<?= e(tasks_url()) ?>">Cancel</a><?php endif; ?>
      </div>
      <?php if (!$courses): ?><p class="muted small">Tip: <a class="text-link" href="<?= url('pages/courses.php') ?>">add a course</a> first to link tasks to it.</p><?php endif; ?>
    </form>
  </section>

  <section class="panel" aria-labelledby="list-h">
    <div class="panel-heading">
      <div><h2 id="list-h">Task list</h2><p class="muted"><?= count($tasks) ?> task(s) shown</p></div>
    </div>
    <form method="get" class="filter-bar" role="search">
      <input type="search" name="q" value="<?= e($fQuery) ?>" placeholder="Search tasks…" aria-label="Search tasks">
      <select name="status" aria-label="Filter by status" data-autosubmit>
        <option value="">All statuses</option>
        <?php foreach (TASK_STATUSES as $s): ?><option <?= $fStatus === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
      </select>
      <select name="priority" aria-label="Filter by priority" data-autosubmit>
        <option value="">Any priority</option>
        <?php foreach (TASK_PRIORITIES as $p): ?><option <?= $fPriority === $p ? 'selected' : '' ?>><?= $p ?></option><?php endforeach; ?>
      </select>
      <select name="course" aria-label="Filter by course" data-autosubmit>
        <option value="">All courses</option>
        <?php foreach ($courses as $c): ?><option value="<?= (int)$c['course_id'] ?>" <?= $fCourse === (int)$c['course_id'] ? 'selected' : '' ?>><?= e($c['course_name']) ?></option><?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-secondary btn-small">Search</button>
      <?php if ($filtered): ?><a class="text-link" href="<?= url('pages/tasks.php') ?>">Clear</a><?php endif; ?>
    </form>

    <?php if (!$tasks): ?>
      <div class="empty-state"><?= $filtered ? 'No tasks match these filters.' : 'No tasks yet. Add your first task using the form.' ?></div>
    <?php else: ?>
      <div class="task-list">
        <?php foreach ($tasks as $t): [$dueClass, $dueText] = due_info($t['due_date'], $t['status']); $done = $t['status'] === 'Completed'; ?>
          <div class="task-row task-row-wrap <?= $done ? 'is-done' : '' ?>">
            <div class="task-main">
              <strong><?= e($t['title']) ?></strong>
              <p class="muted small">
                <?= e($t['course_name'] ?: 'No course') ?>
                · <span class="badge priority-<?= strtolower(e($t['priority'])) ?>"><?= e($t['priority']) ?></span>
                · <span class="<?= $dueClass ?>"><?= e($dueText) ?></span>
                <?php if ($t['project_name']): ?>· <span class="tag"><?= e($t['project_name']) ?></span><?php endif; ?>
              </p>
              <?php if (trim((string)$t['description']) !== ''): ?><p class="task-desc small"><?= e($t['description']) ?></p><?php endif; ?>
            </div>
            <div class="task-actions">
              <form method="post" action="<?= e(tasks_url()) ?>">
                <?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="task_id" value="<?= (int)$t['task_id'] ?>">
                <select name="status" data-autosubmit aria-label="Status of <?= e($t['title']) ?>">
                  <?php foreach (TASK_STATUSES as $s): ?><option <?= $t['status'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
                </select>
              </form>
              <?php if (!$t['project_id']): ?>
                <a class="btn btn-secondary btn-small" href="<?= e(tasks_url(['edit' => (int)$t['task_id']])) ?>" aria-label="Edit <?= e($t['title']) ?>"><?= icon('edit', 14) ?></a>
                <form method="post" action="<?= e(tasks_url()) ?>" data-confirm="Delete this task? This cannot be undone.">
                  <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="task_id" value="<?= (int)$t['task_id'] ?>">
                  <button type="submit" class="btn btn-danger btn-small" aria-label="Delete <?= e($t['title']) ?>"><?= icon('trash', 14) ?></button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
