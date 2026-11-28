<?php
require __DIR__ . '/includes/init.php';
require_login();
$u = user();

$bal   = balances($uid);
$money = $bal['cash'] + $bal['momo'];
$stock = (float)val('SELECT COALESCE(SUM(qty*avg_cost),0) FROM products WHERE user_id=?', [$uid]);
$repl  = (float)val('SELECT COALESCE(SUM(qty*last_cost),0) FROM products WHERE user_id=?', [$uid]);
$recv  = (float)val('SELECT COALESCE(SUM(total-paid),0) FROM sales WHERE user_id=?', [$uid]);
$pay   = (float)val('SELECT COALESCE(SUM(total-paid),0) FROM purchases WHERE user_id=?', [$uid]);
$wc    = $money + $stock + $recv - $pay;

$t = today();
$tSales = (float)val('SELECT COALESCE(SUM(total),0) FROM sales WHERE user_id=? AND sale_date=?', [$uid, $t]);
$tCogs  = (float)val('SELECT COALESCE(SUM(cost_total),0) FROM sales WHERE user_id=? AND sale_date=?', [$uid, $t]);
$tExp   = (float)val('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE user_id=? AND expense_date=?', [$uid, $t]);
$tCount = (int)val('SELECT COUNT(*) FROM sales WHERE user_id=? AND sale_date=?', [$uid, $t]);
$tProfit = $tSales - $tCogs - $tExp;

// Last 7 days: sales vs expenses
$from = date('Y-m-d', strtotime('-6 days'));
$days = [];
for ($i = 6; $i >= 0; $i--) $days[date('Y-m-d', strtotime("-$i days"))] = ['s' => 0, 'x' => 0];
foreach (rows('SELECT sale_date d, SUM(total) v FROM sales WHERE user_id=? AND sale_date>=? GROUP BY sale_date', [$uid, $from]) as $r) $days[$r['d']]['s'] = (float)$r['v'];
foreach (rows('SELECT expense_date d, SUM(amount) v FROM expenses WHERE user_id=? AND expense_date>=? GROUP BY expense_date', [$uid, $from]) as $r) $days[$r['d']]['x'] = (float)$r['v'];
$max = max(1, max(array_map(fn($d) => max($d['s'], $d['x']), $days)));
$wkSales = array_sum(array_column($days, 's'));

// Alerts
$low = rows('SELECT id, name, qty, unit, reorder_level FROM products WHERE user_id=? AND active=1 AND reorder_level>0 AND qty<=reorder_level ORDER BY qty/reorder_level, name', [$uid]);
$overdue = rows('SELECT c.id, c.name, SUM(s.total-s.paid) bal, MIN(s.due_date) due FROM sales s JOIN customers c ON c.id=s.customer_id
                 WHERE s.user_id=? AND s.total>s.paid AND s.due_date<=? GROUP BY c.id, c.name ORDER BY due', [$uid, $t]);
$paySoon = rows('SELECT p2.id, p2.name, SUM(p.total-p.paid) bal, MIN(p.due_date) due FROM purchases p JOIN suppliers p2 ON p2.id=p.supplier_id
                 WHERE p.user_id=? AND p.total>p.paid AND p.due_date<=? GROUP BY p2.id, p2.name ORDER BY due', [$uid, date('Y-m-d', strtotime('+3 days'))]);
$rises = rows('SELECT name, prev_cost, last_cost FROM products WHERE user_id=? AND active=1 AND prev_cost>0 AND last_cost>prev_cost AND cost_changed_at>=?
               ORDER BY last_cost/prev_cost DESC LIMIT 3', [$uid, date('Y-m-d', strtotime('-30 days'))]);
$hasProducts = (bool)val('SELECT 1 FROM products WHERE user_id=? LIMIT 1', [$uid]);

$title = 'Hi, ' . explode(' ', $u['name'])[0];
$nav = 'home';
$actions = '<a class="act" href="reports.php">' . icon('chart') . 'Reports</a>';
include __DIR__ . '/includes/header.php';
?>

<section class="hero">
  <div class="label">Working capital (what the business is worth today)</div>
  <div class="big"><?= money($wc) ?></div>
  <div class="split">
    <div><span>Cash</span><b><?= money($bal['cash']) ?></b></div>
    <div><span>Mobile Money</span><b><?= money($bal['momo']) ?></b></div>
  </div>
</section>

<div class="stats">
  <a class="stat" href="products.php"><span>Stock value</span><b><?= money($stock) ?></b><small>at cost</small></a>
  <a class="stat" href="customers.php"><span>Customers owe you</span><b><?= money($recv) ?></b><small>receivables</small></a>
  <a class="stat" href="suppliers.php"><span>You owe suppliers</span><b class="<?= $pay > 0 ? 'red' : '' ?>"><?= money($pay) ?></b><small>payables</small></a>
  <a class="stat" href="sales.php"><span>Today's sales</span><b><?= money($tSales) ?></b><small><?= $tCount ?> sale<?= $tCount == 1 ? '' : 's' ?> · profit <?= money($tProfit) ?></small></a>
</div>

<?php if (!$hasProducts || $low || $overdue || $paySoon || $rises || $money < 0): ?>
<div class="alerts">
  <?php if (!$hasProducts): ?>
    <a class="alert info" href="products.php?new=1"><?= icon('box') ?><div><b>Start by adding your goods</b>Enter each item you sell, its cost and selling price.</div></a>
  <?php endif; ?>
  <?php if ($money < 0): ?>
    <a class="alert bad" href="cash.php"><?= icon('alert') ?><div><b>Your money balance is below zero</b>You may have spent money that was not recorded coming in. Record your opening cash under Money.</div></a>
  <?php endif; ?>
  <?php foreach ($overdue as $o): ?>
    <a class="alert bad" href="customers.php?id=<?= $o['id'] ?>"><?= icon('clock') ?><div><b><?= e($o['name']) ?> owes <?= money($o['bal']) ?></b>Promised to pay by <?= nice_date($o['due']) ?><?= $o['due'] < $t ? ' (overdue)' : ' (today)' ?></div></a>
  <?php endforeach; ?>
  <?php foreach ($paySoon as $p): ?>
    <a class="alert warn" href="suppliers.php?id=<?= $p['id'] ?>"><?= icon('clock') ?><div><b>Pay <?= e($p['name']) ?> <?= money($p['bal']) ?></b>Due <?= nice_date($p['due']) ?><?= $p['due'] < $t ? ' (overdue)' : '' ?></div></a>
  <?php endforeach; ?>
  <?php if ($low): ?>
    <a class="alert warn" href="prices.php#restock"><?= icon('box') ?><div><b><?= count($low) ?> item<?= count($low) > 1 ? 's' : '' ?> running low</b><?= e(implode(', ', array_map(fn($l) => $l['name'] . ' (' . qtyf($l['qty']) . ' left)', array_slice($low, 0, 4)))) ?><?= count($low) > 4 ? '…' : '' ?></div></a>
  <?php endif; ?>
  <?php foreach ($rises as $r): ?>
    <a class="alert warn" href="prices.php"><?= icon('trend') ?><div><b><?= e($r['name']) ?> cost went up <?= pct(($r['last_cost'] / $r['prev_cost'] - 1) * 100) ?></b><?= money($r['prev_cost']) ?> → <?= money($r['last_cost']) ?>. Check your selling price.</div></a>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="tiles">
  <a class="tile" href="sales.php?new=1"><?= icon('sell') ?>New sale</a>
  <a class="tile" href="purchases.php?new=1"><?= icon('truck') ?>Buy stock</a>
  <a class="tile" href="expenses.php"><?= icon('receipt') ?>Expense</a>
  <a class="tile" href="customers.php"><?= icon('users') ?>Customers</a>
  <a class="tile" href="suppliers.php"><?= icon('shop') ?>Suppliers</a>
  <a class="tile" href="products.php"><?= icon('box') ?>Stock</a>
  <a class="tile" href="cash.php"><?= icon('wallet') ?>Cash book</a>
  <a class="tile" href="prices.php"><?= icon('trend') ?>Prices &amp; restock</a>
  <a class="tile" href="reports.php"><?= icon('chart') ?>Reports</a>
</div>

<section class="card">
  <h3>Last 7 days <span class="muted small">· sales <?= money($wkSales) ?></span></h3>
  <div class="bars" role="img" aria-label="Daily sales and expenses for the last 7 days">
    <?php foreach ($days as $d => $v): ?>
      <div class="col" title="<?= nice_date($d) ?>: sales <?= money($v['s']) ?>, expenses <?= money($v['x']) ?>">
        <div class="pair">
          <div class="b s" style="height:<?= round($v['s'] / $max * 100, 1) ?>%"></div>
          <div class="b x" style="height:<?= round($v['x'] / $max * 100, 1) ?>%"></div>
        </div>
        <div class="d"><?= date('D', strtotime($d)) ?></div>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="legend"><span><i style="background:var(--green)"></i>Sales</span><span><i style="background:#f0a35e"></i>Expenses</span></div>
</section>

<?php if ($repl > $stock + 0.5): ?>
<section class="card">
  <h3>Inflation check</h3>
  <p class="small" style="margin:0">Your current stock cost you <b><?= money($stock) ?></b>, but buying the same goods again at today's prices would cost <b class="red"><?= money($repl) ?></b>
  — <?= money($repl - $stock) ?> more. Make sure your selling prices cover the new cost. <a href="prices.php">See prices</a></p>
</section>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
