<?php
// Expects: bootstrap.php loaded and (optionally) $pageTitle set.
$pageTitle = $pageTitle ?? 'UniFlow';
$script    = basename($_SERVER['SCRIPT_NAME']);
$current   = ['project.php' => 'projects.php'][$script] ?? $script;
$nav = [
    ['dashboard.php',      'dashboard.php', 'Dashboard',      'grid'],
    ['pages/tasks.php',    'tasks.php',     'My Tasks',       'check-square'],
    ['pages/courses.php',  'courses.php',   'My Courses',     'book'],
    ['pages/calendar.php', 'calendar.php',  'Calendar',       'calendar'],
    ['pages/projects.php', 'projects.php',  'Group Projects', 'users'],
    ['pages/progress.php', 'progress.php',  'My Progress',    'trending-up'],
];
$fullName = $_SESSION['full_name'] ?? 'Student';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="color-scheme" content="light dark">
  <title><?= e($pageTitle) ?> | UniFlow</title>
  <script src="<?= url('assets/js/theme.js') ?>"></script>
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<div class="app-shell">
  <aside class="sidebar" id="sidebar" aria-label="Main navigation">
    <a class="brand" href="<?= url('dashboard.php') ?>"><span class="brand-mark">U</span><span>UniFlow</span></a>
    <div class="nav-label">WORKSPACE</div>
    <nav class="nav-links">
      <?php foreach ($nav as [$href, $file, $label, $ic]): ?>
        <a href="<?= url($href) ?>" <?= $current === $file ? 'class="active" aria-current="page"' : '' ?>><?= icon($ic) ?><span><?= e($label) ?></span></a>
      <?php endforeach; ?>
    </nav>
    <form class="sidebar-bottom" method="post" action="<?= url('logout.php') ?>">
      <?= csrf_field() ?>
      <button type="submit" class="nav-button"><?= icon('log-out') ?><span>Log out</span></button>
    </form>
  </aside>
  <div class="sidebar-backdrop" id="sidebarBackdrop"></div>
  <div class="main-area">
    <header class="topbar">
      <button class="icon-btn menu-toggle" id="menuToggle" type="button" aria-label="Open menu" aria-controls="sidebar" aria-expanded="false"><?= icon('menu', 22) ?></button>
      <div class="topbar-spacer"></div>
      <button class="icon-btn" id="themeToggle" type="button" aria-label="Switch light/dark theme"><?= icon('moon') ?></button>
      <span class="topbar-user"><?= e($fullName) ?></span>
      <span class="avatar" aria-hidden="true"><?= e(initial($fullName)) ?></span>
    </header>
    <main class="page-content" id="main">
      <?php foreach (take_flashes() as $f): ?>
        <div class="alert <?= e($f['type']) ?>" role="<?= $f['type'] === 'error' ? 'alert' : 'status' ?>"><?= e($f['message']) ?></div>
      <?php endforeach; ?>
