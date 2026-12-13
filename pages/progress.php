<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();
$uid   = current_user_id();
$today = date('Y-m-d');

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
$percent = pct($s['completed'], $s['total']);

$stmt = $pdo->prepare(
    "SELECT c.course_name, COUNT(t.task_id) AS total, COALESCE(SUM(t.status = 'Completed'), 0) AS completed
     FROM courses c
     LEFT JOIN tasks t ON t.course_id = c.course_id AND " . task_scope('t') . "
     WHERE c.user_id = ?
     GROUP BY c.course_id, c.course_name ORDER BY c.course_name"
);
$stmt->execute([$uid, $uid, $uid]);
$courseStats = $stmt->fetchAll();

$stmt = $pdo->prepare(
    "SELECT t.priority, COUNT(*) AS n FROM tasks t WHERE " . task_scope('t') . " AND t.status <> 'Completed' GROUP BY t.priority"
);
$stmt->execute([$uid, $uid]);
$byPriority = array_column($stmt->fetchAll(), 'n', 'priority');

$pageTitle = 'My Progress';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
  <div><p class="eyebrow">WORKSPACE</p><h1>My Progress</h1><p class="muted">A simple view of your task completion.</p></div>
</div>

<div class="stats-grid">
  <article class="stat-card"><p class="muted">Total tasks</p><strong><?= $s['total'] ?></strong></article>
  <article class="stat-card"><p class="muted">Completed</p><strong><?= $s['completed'] ?></strong></article>
  <article class="stat-card"><p class="muted">Overdue</p><strong class="<?= $s['overdue'] ? 'text-danger' : '' ?>"><?= $s['overdue'] ?></strong></article>
  <article class="stat-card"><p class="muted">Completion rate</p><strong><?= $percent ?>%</strong></article>
</div>

<section class="panel" aria-labelledby="ov-h">
  <h2 id="ov-h">Overall task completion</h2>
  <div class="progress-track large stacked" role="progressbar" aria-valuenow="<?= $percent ?>" aria-valuemin="0" aria-valuemax="100" aria-label="Overall completion">
    <span class="seg-done" style="width:<?= pct($s['completed'], $s['total']) ?>%"></span>
    <span class="seg-progress" style="width:<?= pct($s['in_progress'], $s['total']) ?>%"></span>
  </div>
  <p class="legend small muted">
    <span><i class="dot dot-done"></i> Completed <?= $s['completed'] ?></span>
    <span><i class="dot dot-progress"></i> In progress <?= $s['in_progress'] ?></span>
    <span><i class="dot dot-pending"></i> Pending <?= $s['pending'] ?></span>
  </p>
</section>

<div class="content-grid">
  <section class="panel" aria-labelledby="cw-h">
    <h2 id="cw-h">Course-wise progress</h2>
    <?php if (!$courseStats): ?>
      <div class="empty-state">Add courses and link tasks to them to see course progress.</div>
    <?php else: ?>
      <div class="task-list">
        <?php foreach ($courseStats as $c): $p = pct((int)$c['completed'], (int)$c['total']); ?>
          <div>
            <div class="row-between"><strong><?= e($c['course_name']) ?></strong><span class="muted small"><?= $p ?>%</span></div>
            <div class="progress-track" role="progressbar" aria-valuenow="<?= $p ?>" aria-valuemin="0" aria-valuemax="100" aria-label="<?= e($c['course_name']) ?> progress"><span style="width:<?= $p ?>%"></span></div>
            <p class="muted small"><?= (int)$c['completed'] ?> of <?= (int)$c['total'] ?> tasks completed</p>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <section class="panel" aria-labelledby="pr-h">
    <h2 id="pr-h">Open tasks by priority</h2>
    <div class="task-list">
      <?php foreach (TASK_PRIORITIES as $p): ?>
        <div class="task-row"><span class="badge priority-<?= strtolower($p) ?>"><?= $p ?></span><strong><?= (int)($byPriority[$p] ?? 0) ?></strong></div>
      <?php endforeach; ?>
    </div>
  </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
