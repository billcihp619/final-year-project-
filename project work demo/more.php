<?php
require __DIR__ . '/includes/init.php';
require_login();
$u = user();
$title = 'More';
$nav = 'more';
include __DIR__ . '/includes/header.php';
$links = [
    ['purchases.php', 'truck', 'Purchases', 'Stock bought from suppliers'],
    ['expenses.php', 'receipt', 'Expenses', 'Transport, rent, wages and utilities'],
    ['customers.php', 'users', 'Customers', 'Receivables and customer records'],
    ['suppliers.php', 'shop', 'Suppliers', 'Payables and supplier records'],
    ['sales.php', 'sell', 'Sales history', 'All past sales'],
    ['prices.php', 'trend', 'Prices & restock', 'Rising costs and what to buy'],
    ['forecast.php', 'trend', 'Price outlook', '30-day replacement-cost projections'],
    ['reports.php', 'chart', 'Reports', 'Profit, financial position and cash flow'],
    ['cash.php', 'wallet', 'Cash book', 'Money in and out'],
];
?>
<section class="card" style="display:flex;gap:12px;align-items:center"><div class="avatar"><?= e(mb_strtoupper(mb_substr($u['name'],0,1))) ?></div><div><b><?= e($u['name']) ?></b><div class="small muted"><?= e($u['business']) ?> · <?= e($u['phone']) ?></div></div></section>
<div class="list"><?php foreach($links as [$href,$ic,$label,$sub]): ?><a class="li" href="<?= $href ?>"><span class="avatar"><?= icon($ic) ?></span><div class="main"><b><?= $label ?></b><small><?= $sub ?></small></div><?= icon('right') ?></a><?php endforeach; ?></div>
<form method="post" action="logout.php"><?= csrf_field() ?><button class="btn block danger"><?= icon('logout') ?>Log out</button></form>
<p class="center small muted"><?= APP_NAME ?> · Working Capital Intelligence for SMEs</p>
<?php include __DIR__ . '/includes/footer.php'; ?>
