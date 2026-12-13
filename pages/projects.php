<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();
$uid   = current_user_id();
$error = '';

$stmt = $pdo->prepare('SELECT course_id, course_name FROM courses WHERE user_id = ? ORDER BY course_name');
$stmt->execute([$uid]);
$courses   = $stmt->fetchAll();
$courseIds = array_map('intval', array_column($courses, 'course_id'));

$form = ['project_name' => '', 'description' => '', 'course_id' => 0, 'start_date' => '', 'deadline' => ''];

if (is_post() && post('action') === 'create') {
    $form = [
        'project_name' => post('project_name'), 'description' => post('description'),
        'course_id' => (int)post('course_id'), 'start_date' => post('start_date'), 'deadline' => post('deadline'),
    ];
    if ($form['project_name'] === '' || str_len($form['project_name']) > 200)      $error = 'Enter a project name (up to 200 characters).';
    elseif (str_len($form['description']) > 2000)                                  $error = 'Description must be 2000 characters or fewer.';
    elseif ($form['start_date'] !== '' && !valid_date($form['start_date']))        $error = 'Enter a valid start date.';
    elseif ($form['deadline'] !== '' && !valid_date($form['deadline']))            $error = 'Enter a valid deadline.';
    elseif ($form['start_date'] !== '' && $form['deadline'] !== '' && $form['deadline'] < $form['start_date']) $error = 'The deadline cannot be before the start date.';
    elseif ($form['course_id'] && !in_array($form['course_id'], $courseIds, true)) $error = 'Choose one of your own courses.';
    else {
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO projects (course_id, created_by, project_name, description, start_date, deadline) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$form['course_id'] ?: null, $uid, $form['project_name'], $form['description'] ?: null, $form['start_date'] ?: null, $form['deadline'] ?: null]);
        $pid = (int)$pdo->lastInsertId();
        $pdo->prepare('INSERT INTO project_members (project_id, user_id) VALUES (?, ?)')->execute([$pid, $uid]);
        $pdo->commit();
        flash('success', 'Project created. Now add your teammates.');
        redirect('pages/project.php?id=' . $pid);
    }
}

$stmt = $pdo->prepare(
    "SELECT p.*,
            (SELECT COUNT(*) FROM project_members m WHERE m.project_id = p.project_id) AS member_count,
            (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.project_id) AS task_count,
            (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.project_id AND t.status = 'Completed') AS done_count
     FROM projects p
     WHERE p.created_by = ? OR EXISTS (SELECT 1 FROM project_members m WHERE m.project_id = p.project_id AND m.user_id = ?)
     ORDER BY p.created_at DESC"
);
$stmt->execute([$uid, $uid]);
$projects = $stmt->fetchAll();

$pageTitle = 'Group Projects';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
  <div><p class="eyebrow">WORKSPACE</p><h1>Group Projects</h1><p class="muted">Create projects, invite registered classmates and share tasks.</p></div>
</div>
<?php if ($error): ?><div class="alert error" role="alert"><?= e($error) ?></div><?php endif; ?>

<div class="content-grid task-page-grid">
  <section class="panel" aria-labelledby="np-h">
    <h2 id="np-h">New project</h2>
    <form method="post" class="form-stack compact">
      <?= csrf_field() ?><input type="hidden" name="action" value="create">
      <label>Project name <input name="project_name" required maxlength="200" placeholder="e.g. Software Engineering final project" value="<?= e($form['project_name']) ?>"></label>
      <label>Description <textarea name="description" rows="2" maxlength="2000" placeholder="Optional"><?= e($form['description']) ?></textarea></label>
      <label>Course
        <select name="course_id">
          <option value="0">No course</option>
          <?php foreach ($courses as $c): ?><option value="<?= (int)$c['course_id'] ?>" <?= (int)$form['course_id'] === (int)$c['course_id'] ? 'selected' : '' ?>><?= e($c['course_name']) ?></option><?php endforeach; ?>
        </select>
      </label>
      <div class="two-fields">
        <label>Start date <input type="date" name="start_date" value="<?= e($form['start_date']) ?>"></label>
        <label>Deadline <input type="date" name="deadline" value="<?= e($form['deadline']) ?>"></label>
      </div>
      <button type="submit" class="btn btn-primary">Create project</button>
    </form>
  </section>

  <section class="panel" aria-labelledby="yp-h">
    <h2 id="yp-h">Your projects</h2>
    <?php if (!$projects): ?>
      <div class="empty-state">No group projects yet. Create one with the form.</div>
    <?php else: ?>
      <div class="course-grid">
        <?php foreach ($projects as $p): $pc = pct((int)$p['done_count'], (int)$p['task_count']); [$dc, $dt] = due_info($p['deadline'], $pc === 100 && $p['task_count'] ? 'Completed' : 'Pending'); ?>
          <a class="course-card card-link" href="<?= url('pages/project.php?id=' . (int)$p['project_id']) ?>">
            <span class="course-symbol"><?= icon('users') ?></span>
            <h3><?= e($p['project_name']) ?></h3>
            <p class="muted small"><?= e($p['description']) ?></p>
            <p class="small"><?= (int)$p['member_count'] ?> member(s) · <?= (int)$p['task_count'] ?> task(s)</p>
            <div class="progress-track" role="progressbar" aria-valuenow="<?= $pc ?>" aria-valuemin="0" aria-valuemax="100" aria-label="Project completion"><span style="width:<?= $pc ?>%"></span></div>
            <div class="course-footer">
              <span class="muted small"><?= $pc ?>% complete</span>
              <span class="tag <?= $dc ?>"><?= $p['deadline'] ? e($dt) : 'No deadline' ?></span>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
