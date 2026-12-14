<?php $pageTitle = $pageTitle ?? 'UniFlow'; ?>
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
<body class="auth-body">
<main class="auth-card">
  <a class="brand auth-brand" href="<?= url() ?>"><span class="brand-mark">U</span><span>UniFlow</span></a>
