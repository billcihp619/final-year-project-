<?php
require __DIR__ . '/includes/init.php';
require_login();
$u = user();
$title = 'More';
$nav = 'more';
include __DIR__ . '/includes/header.php';
$links = [
    ['purchases.php', 'truck', 'Purchases', 'Stock you bought'],
    ['expenses.php', 'receipt', 'Expenses', 'Transport, rent, electricity…'],
    ['customers.php', 'users', 'Customers', 'Who owes you'],
    ['suppliers.php', 'shop', 'Suppliers', 'Who you owe'],
    ['sales.php', 'sell', 'Sales history', 'All past sales'],
    ['prices.php', 'trend', 'Prices & restock', 'Rising costs and what to buy'],
    ['reports.php', 'chart', 'Reports', 'Profit, financial position, cash flow'],
    ['cash.php', 'wallet', 'Cash book', 'Money in and out'],
];
?>
<section class="card" style="display:flex;gap:12px;align-items:center">
  <div class="avatar"><?= e(mb_strtoupper(mb_substr($u['name'], 0, 1))) ?></div>
  <div><b><?= e($u['name']) ?></b><div class="small muted"><?= e($u['business']) ?> · <?= e($u['phone']) ?></div></div>
</section>
<div class="list">
  <?php foreach ($links as [$href, $ic, $label, $sub]): ?>
    <a class="li" href="<?= $href ?>"><span class="avatar"><?= icon($ic) ?></span><div class="main"><b><?= $label ?></b><small><?= $sub ?></small></div><?= icon('right') ?></a>
  <?php endforeach; ?>
</div>
<form method="post" action="logout.php">
  <?= csrf_field() ?>
  <button class="btn block danger"><?= icon('logout') ?>Log out</button>
</form>
<p class="center small muted"><?= APP_NAME ?> · <?= APP_TAGLINE ?></p>
<?php include __DIR__ . '/includes/footer.php'; ?>
