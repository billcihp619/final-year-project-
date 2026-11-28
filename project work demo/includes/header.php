<?php
$u = uid() ? user() : null;
$bare = $bare ?? false;
$nav = $nav ?? '';
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#00004e">
<title><?= e($title ?? APP_NAME) ?> · <?= APP_NAME ?></title>
<link rel="icon" href="assets/icon.svg" type="image/svg+xml">
<link rel="stylesheet" href="assets/style.css">
<link rel="stylesheet" href="assets/theme.css">
<link rel="stylesheet" href="assets/cinematic.css">
<link rel="stylesheet" href="assets/dramatic.css">
<link rel="stylesheet" href="assets/upsa.css">
</head>
<body class="<?= $bare ? 'bare' : 'app' ?>">
<?php if (!$bare): ?>
<aside class="desktop-sidebar" aria-label="Desktop navigation">
  <div class="side-brand"><span class="side-mark">SW</span><div><b><?= APP_NAME ?></b><small>SME Capital Intelligence</small></div></div>
  <nav class="side-nav">
    <?php $sideItems=[
      'home'=>['index.php','home','Dashboard'],
      'sell'=>['sales.php?new=1','sell','New sale'],
      'stock'=>['products.php','box','Products & stock'],
      'purchases'=>['purchases.php','truck','Purchases'],
      'customers'=>['customers.php','users','Customers'],
      'suppliers'=>['suppliers.php','shop','Suppliers'],
      'money'=>['cash.php','wallet','Cash & MoMo'],
      'forecast'=>['forecast.php','trend','Price outlook'],
      'reports'=>['reports.php','chart','Reports'],
      'more'=>['more.php','more','More tools']
    ]; foreach($sideItems as $k=>[$href,$ic,$label]): ?>
      <a href="<?= $href ?>" class="<?= $nav===$k?'on':'' ?>"><?= icon($ic) ?><span><?= $label ?></span></a>
    <?php endforeach; ?>
  </nav>
  <div class="side-foot">UPSA-inspired navy and gold interface<br>Working capital management for SMEs</div>
</aside>
<header class="topbar">
  <?php if (!empty($back)): ?><a class="icon-btn" href="<?= e($back) ?>" aria-label="Back"><?= icon('back') ?></a><?php endif; ?>
  <div class="tb-title"><h1><?= e($title ?? APP_NAME) ?></h1><?php if (empty($back) && $u): ?><small><?= e($u['business']) ?></small><?php endif; ?></div>
  <?= $actions ?? '' ?>
</header>
<?php endif; ?>
<main class="wrap">
<?php foreach ($_SESSION['flash'] ?? [] as [$t, $m]): ?><div class="flash <?= e($t) ?>" role="status"><?= e($m) ?></div><?php endforeach; unset($_SESSION['flash']); ?>
