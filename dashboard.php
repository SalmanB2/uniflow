<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
$uid   = current_user_id();
$today = date('Y-m-d');

// Task counters (personal tasks + project tasks assigned to me)
$stmt = $pdo->prepare(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(t.status = 'Completed'), 0)   AS completed,
            COALESCE(SUM(t.status = 'In Progress'), 0) AS in_progress,
            COALESCE(SUM(t.status = 'Pending'), 0)     AS pending,
            COALESCE(SUM(t.status <> 'Completed' AND t.due_date IS NOT NULL AND DATE(t.due_date) < ?), 0) AS overdue
     FROM tasks t WHERE " . task_scope('t')
);
$stmt->execute([$today, $uid, $uid]);
$s = array_map('intval', $stmt->fetch());
$open = $s['pending'] + $s['in_progress'];

$stmt = $pdo->prepare('SELECT COUNT(*) FROM courses WHERE user_id = ?');
$stmt->execute([$uid]);
$courseCount = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare(
    'SELECT COUNT(*) FROM projects p WHERE p.created_by = ?
        OR EXISTS (SELECT 1 FROM project_members m WHERE m.project_id = p.project_id AND m.user_id = ?)'
);
$stmt->execute([$uid, $uid]);
$projectCount = (int)$stmt->fetchColumn();

// Next deadlines (not completed)
$stmt = $pdo->prepare(
    "SELECT t.title, t.status, t.priority, t.due_date, c.course_name
     FROM tasks t LEFT JOIN courses c ON c.course_id = t.course_id AND c.user_id = ?
     WHERE " . task_scope('t') . " AND t.status <> 'Completed'
     ORDER BY (t.due_date IS NULL), t.due_date, t.created_at DESC LIMIT 6"
);
$stmt->execute([$uid, $uid, $uid]);
$upcoming = $stmt->fetchAll();

// Events in the next 7 days
$stmt = $pdo->prepare(
    'SELECT title, event_type, start_time FROM events
     WHERE user_id = ? AND start_time >= ? AND start_time < ? ORDER BY start_time LIMIT 5'
);
$stmt->execute([$uid, date('Y-m-d 00:00:00'), date('Y-m-d 00:00:00', strtotime('+8 days'))]);
$events = $stmt->fetchAll();

$pageTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
$hour  = (int)date('G');
$greet = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
?>
<div class="page-heading">
  <div>
    <p class="eyebrow">STUDENT WORKSPACE</p>
    <h1><?= $greet ?>, <?= e($_SESSION['full_name']) ?>!</h1>
    <p class="muted">Here is an overview of your academic activities.</p>
  </div>
  <a class="btn btn-primary" href="<?= url('pages/tasks.php') ?>"><?= icon('plus', 16) ?> Add a task</a>
</div>

<div class="stats-grid">
  <article class="stat-card"><span class="stat-icon blue"><?= icon('check-square') ?></span><p class="muted">Open tasks</p><strong><?= $open ?></strong></article>
  <article class="stat-card"><span class="stat-icon green"><?= icon('check') ?></span><p class="muted">Completed</p><strong><?= $s['completed'] ?></strong></article>
  <article class="stat-card"><span class="stat-icon red"><?= icon('alert') ?></span><p class="muted">Overdue</p><strong class="<?= $s['overdue'] ? 'text-danger' : '' ?>"><?= $s['overdue'] ?></strong></article>
  <article class="stat-card"><span class="stat-icon purple"><?= icon('book') ?></span><p class="muted">My courses</p><strong><?= $courseCount ?></strong></article>
</div>

<div class="content-grid">
  <section class="panel" aria-labelledby="up-h">
    <div class="panel-heading">
      <div><h2 id="up-h">Upcoming deadlines</h2><p class="muted"><?= pct($s['completed'], $s['total']) ?>% of all your tasks are complete</p></div>
      <a href="<?= url('pages/tasks.php') ?>" class="text-link">View all</a>
    </div>
    <?php if (!$upcoming): ?>
      <div class="empty-state"><?= $s['total'] ? 'Nothing left to do – nice work! 🎉' : 'No tasks yet. Add your first task to get started.' ?></div>
    <?php else: ?>
      <div class="task-list">
        <?php foreach ($upcoming as $t): [$dueClass, $dueText] = due_info($t['due_date'], $t['status']); ?>
          <div class="task-row">
            <div>
              <strong><?= e($t['title']) ?></strong>
              <p class="muted small"><?= e($t['course_name'] ?: 'No course') ?> · <span class="<?= $dueClass ?>"><?= e($dueText) ?></span></p>
            </div>
            <span class="status <?= status_class($t['status']) ?>"><?= e($t['status']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <div>
    <section class="panel" aria-labelledby="ev-h">
      <div class="panel-heading">
        <div><h2 id="ev-h">Next 7 days</h2><p class="muted">Classes, exams and personal events</p></div>
        <a href="<?= url('pages/calendar.php') ?>" class="text-link">Calendar</a>
      </div>
      <?php if (!$events): ?>
        <div class="empty-state compact">No events this week.</div>
      <?php else: ?>
        <div class="task-list">
          <?php foreach ($events as $ev): ?>
            <div class="task-row">
              <div><strong><?= e($ev['title']) ?></strong><p class="muted small"><?= e(date('D, M j · g:i A', strtotime($ev['start_time']))) ?></p></div>
              <span class="tag event-<?= strtolower(e($ev['event_type'])) ?>"><?= e($ev['event_type']) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <section class="panel">
      <h2>Quick links</h2>
      <div class="quick-links">
        <a href="<?= url('pages/courses.php') ?>"><span class="ql"><?= icon('book', 16) ?> Manage courses</span><span class="arrow">→</span></a>
        <a href="<?= url('pages/projects.php') ?>"><span class="ql"><?= icon('users', 16) ?> Group projects</span><span class="arrow">→</span></a>
        <a href="<?= url('pages/progress.php') ?>"><span class="ql"><?= icon('trending-up', 16) ?> View progress</span><span class="arrow">→</span></a>
      </div>
      <div class="mini-note"><strong><?= $projectCount ?></strong> group project(s) connected to your account.</div>
    </section>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
