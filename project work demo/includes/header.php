<?php
$u = uid() ? user() : null;
$bare = $bare ?? false;
$nav = $nav ?? '';
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#111322">
<title><?= e($title ?? APP_NAME) ?> · <?= APP_NAME ?></title>
<script>(function(){try{var t=localStorage.getItem('shopwise-theme');document.documentElement.dataset.theme=(t==='light'||t==='dark')?t:(matchMedia('(prefers-color-scheme:dark)').matches?'dark':'light')}catch(e){}})();</script>
<link rel="icon" href="assets/icon.svg" type="image/svg+xml">
<link rel="stylesheet" href="assets/style.css">
<link rel="stylesheet" href="assets/studio.css">
<link rel="stylesheet" href="assets/mobile-theme.css">
<?php if ($nav === 'home'): ?><link rel="stylesheet" href="assets/dashboard-charts.css"><?php endif; ?>
</head>
<body class="<?= $bare ? 'bare' : 'app' ?>">
<?php if (!$bare): ?>
<aside class="desktop-sidebar" id="app-sidebar" aria-label="Main navigation">
  <div class="side-brand"><span class="side-mark">SW</span><div><b><?= APP_NAME ?></b><small>Capital intelligence for SMEs</small></div></div>
  <nav class="side-nav">
    <?php $sideItems=[
      'home'=>['index.php','home','Dashboard'],'sell'=>['sales.php?new=1','sell','New sale'],
      'stock'=>['products.php','box','Products & stock'],'purchases'=>['purchases.php','truck','Purchases'],
      'money'=>['cash.php','wallet','Cash & MoMo'],'forecast'=>['forecast.php','trend','Price outlook'],
      'scenario'=>['scenario.php','chart','What-if simulator'],'exposure'=>['exposure.php','alert','Inflation exposure'],
      'quotes'=>['supplier_quotes.php','shop','Supplier quotes'],'reports'=>['reports.php','chart','Reports'],
      'more'=>['more.php','more','More tools']
    ]; foreach($sideItems as $k=>[$href,$ic,$label]): ?>
      <a href="<?= $href ?>" class="<?= $nav===$k?'on':'' ?>"<?= $nav===$k?' aria-current="page"':'' ?>><?= icon($ic) ?><span><?= $label ?></span></a>
    <?php endforeach; ?>
  </nav><div class="side-foot">ShopWise · Working-capital decision support</div>
</aside>
<div class="sidebar-scrim" data-sidebar-scrim></div>
<header class="topbar">
  <button class="icon-btn menu-btn" type="button" data-menu-toggle aria-controls="app-sidebar" aria-label="Open navigation"><?= icon('more') ?></button>
  <?php if (!empty($back)): ?><a class="icon-btn" href="<?= e($back) ?>" aria-label="Back"><?= icon('back') ?></a><?php endif; ?>
  <div class="tb-title"><h1><?= e($title ?? APP_NAME) ?></h1><?php if (empty($back) && $u): ?><small><?= e($u['business']) ?></small><?php endif; ?></div>
  <?= $actions ?? '' ?>
  <button class="icon-btn theme-toggle" type="button" data-theme-toggle aria-label="Change colour mode">☾</button>
</header>
<?php endif; ?>
<main class="wrap">
<?php foreach ($_SESSION['flash'] ?? [] as [$t,$m]): ?><div class="flash <?= e($t) ?>" role="status"><?= e($m) ?></div><?php endforeach; unset($_SESSION['flash']); ?>
