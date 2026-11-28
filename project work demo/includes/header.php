<?php
$u = uid() ? user() : null;
$bare = $bare ?? false;
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#4f46e5">
<title><?= e($title ?? APP_NAME) ?> · <?= APP_NAME ?></title>
<link rel="icon" href="assets/icon.svg" type="image/svg+xml">
<link rel="stylesheet" href="assets/style.css">
<link rel="stylesheet" href="assets/theme.css">
<link rel="stylesheet" href="assets/cinematic.css">
<link rel="stylesheet" href="assets/dramatic.css">
</head>
<body class="<?= $bare ? 'bare' : 'app' ?>">
<?php if (!$bare): ?>
<header class="topbar">
  <?php if (!empty($back)): ?>
    <a class="icon-btn" href="<?= e($back) ?>" aria-label="Back"><?= icon('back') ?></a>
  <?php endif; ?>
  <div class="tb-title">
    <h1><?= e($title ?? APP_NAME) ?></h1>
    <?php if (empty($back) && $u): ?><small><?= e($u['business']) ?></small><?php endif; ?>
  </div>
  <?= $actions ?? '' ?>
</header>
<?php endif; ?>
<main class="wrap">
<?php foreach ($_SESSION['flash'] ?? [] as [$t, $m]): ?>
  <div class="flash <?= e($t) ?>" role="status"><?= e($m) ?></div>
<?php endforeach; unset($_SESSION['flash']); ?>
