<?php
require __DIR__ . '/includes/init.php';
require_login();
$u = user();

$from = parse_date($_GET['from'] ?? '', date('Y-m-01'));
$to   = parse_date($_GET['to'] ?? '', today());
if ($from > $to) [$from, $to] = [$to, $from];

// ---- Income statement for the period ----
$revenue = (float)val('SELECT COALESCE(SUM(total),0) FROM sales WHERE user_id=? AND sale_date BETWEEN ? AND ?', [$uid, $from, $to]);
$cogs    = (float)val('SELECT COALESCE(SUM(cost_total),0) FROM sales WHERE user_id=? AND sale_date BETWEEN ? AND ?', [$uid, $from, $to]);
$expCats = rows('SELECT category, SUM(amount) s FROM expenses WHERE user_id=? AND expense_date BETWEEN ? AND ? GROUP BY category ORDER BY s DESC', [$uid, $from, $to]);
$expTotal = array_sum(array_column($expCats, 's'));
$gross = $revenue - $cogs;
$net = $gross - $expTotal;

// ---- Cash flow summary for the period ----
$flows = rows('SELECT kind, SUM(CASE WHEN amount>0 THEN amount ELSE 0 END) i, SUM(CASE WHEN amount<0 THEN -amount ELSE 0 END) o
               FROM cash_movements WHERE user_id=? AND move_date BETWEEN ? AND ? AND kind<>"transfer" GROUP BY kind', [$uid, $from, $to]);
$opening = (float)val('SELECT COALESCE(SUM(amount),0) FROM cash_movements WHERE user_id=? AND move_date<?', [$uid, $from]);
$closing = (float)val('SELECT COALESCE(SUM(amount),0) FROM cash_movements WHERE user_id=? AND move_date<=?', [$uid, $to]);
$kinds = ['sale' => 'Cash sales', 'receipt' => 'Money collected from customers', 'capital' => 'Money added by owner',
          'purchase' => 'Stock bought (paid)', 'supplier_payment' => 'Payments to suppliers', 'expense' => 'Expenses paid', 'drawing' => 'Money taken by owner'];

// ---- Statement of financial position (today) ----
$bal   = balances($uid);
$stock = (float)val('SELECT COALESCE(SUM(qty*avg_cost),0) FROM products WHERE user_id=?', [$uid]);
$recv  = (float)val('SELECT COALESCE(SUM(total-paid),0) FROM sales WHERE user_id=?', [$uid]);
$pay   = (float)val('SELECT COALESCE(SUM(total-paid),0) FROM purchases WHERE user_id=?', [$uid]);
$capital  = (float)val('SELECT COALESCE(SUM(amount),0) FROM equity WHERE user_id=? AND type="capital"', [$uid]);
$drawings = (float)val('SELECT COALESCE(SUM(amount),0) FROM equity WHERE user_id=? AND type="drawing"', [$uid]);
$allProfit = (float)val('SELECT COALESCE(SUM(total-cost_total),0) FROM sales WHERE user_id=?', [$uid])
           - (float)val('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE user_id=?', [$uid]);
$assets = $bal['cash'] + $bal['momo'] + $stock + $recv;
$equity = $capital - $drawings + $allProfit;

// ---- Working capital ratios ----
$wc = $assets - $pay;
$ratio = $pay > 0 ? $assets / $pay : null;
$margin = $revenue > 0 ? $gross / $revenue * 100 : null;

$title = 'Reports';
$back = 'index.php';
$nav = 'more';
$actions = '<button class="act" onclick="print()">' . icon('print') . 'Print</button>';
include __DIR__ . '/includes/header.php';
?>
<form class="filters card noprint" method="get">
  <label>From<input class="input" type="date" name="from" value="<?= e($from) ?>"></label>
  <label>To<input class="input" type="date" name="to" value="<?= e($to) ?>"></label>
  <button class="btn">Show</button>
</form>
<div class="pills noprint">
  <a href="?from=<?= today() ?>&to=<?= today() ?>">Today</a>
  <a href="?from=<?= date('Y-m-d', strtotime('monday this week')) ?>&to=<?= today() ?>">This week</a>
  <a href="?from=<?= date('Y-m-01') ?>&to=<?= today() ?>">This month</a>
  <a href="?from=<?= date('Y-m-01', strtotime('first day of last month')) ?>&to=<?= date('Y-m-t', strtotime('last day of last month')) ?>">Last month</a>
  <a href="?from=<?= date('Y-01-01') ?>&to=<?= today() ?>">This year</a>
</div>

<div class="stats">
  <div class="stat"><span>Net profit</span><b class="<?= $net < 0 ? 'red' : 'green' ?>"><?= money($net) ?></b><small>this period</small></div>
  <div class="stat"><span>Gross margin</span><b><?= $margin === null ? '—' : pct($margin) ?></b><small>profit on goods sold</small></div>
  <div class="stat"><span>Working capital</span><b><?= money($wc) ?></b><small>today</small></div>
  <div class="stat"><span>Current ratio</span><b><?= $ratio === null ? '—' : number_format($ratio, 2) ?></b><small>assets ÷ debts (2+ is healthy)</small></div>
</div>

<section class="card">
  <div class="statement-head"><h2><?= e($u['business']) ?></h2><p>Income Statement</p><p><?= nice_date($from) ?> to <?= nice_date($to) ?></p></div>
  <table class="table">
    <tr><td>Sales revenue</td><td class="num"><?= money($revenue) ?></td></tr>
    <tr><td>Less: Cost of goods sold</td><td class="num">(<?= money($cogs) ?>)</td></tr>
    <tr class="sub"><td>Gross profit</td><td class="num"><?= money($gross) ?></td></tr>
    <tr class="head"><td colspan="2">Operating expenses</td></tr>
    <?php foreach ($expCats as $c): ?><tr><td class="ind"><?= e($c['category']) ?></td><td class="num"><?= money($c['s']) ?></td></tr><?php endforeach; ?>
    <?php if (!$expCats): ?><tr><td class="ind muted">None</td><td class="num">—</td></tr><?php endif; ?>
    <tr class="sub"><td>Total expenses</td><td class="num">(<?= money($expTotal) ?>)</td></tr>
    <tr class="total"><td>Net <?= $net < 0 ? 'loss' : 'profit' ?></td><td class="num <?= $net < 0 ? 'red' : '' ?>"><?= money($net) ?></td></tr>
  </table>
</section>

<section class="card">
  <div class="statement-head"><h2><?= e($u['business']) ?></h2><p>Statement of Financial Position</p><p>as at <?= nice_date(today()) ?></p></div>
  <table class="table">
    <tr class="head"><td colspan="2">Current assets</td></tr>
    <tr><td class="ind">Inventory (stock at cost)</td><td class="num"><?= money($stock) ?></td></tr>
    <tr><td class="ind">Receivables (customers owe)</td><td class="num"><?= money($recv) ?></td></tr>
    <tr><td class="ind">Cash</td><td class="num"><?= money($bal['cash']) ?></td></tr>
    <tr><td class="ind">Mobile Money</td><td class="num"><?= money($bal['momo']) ?></td></tr>
    <tr class="sub"><td>Total assets</td><td class="num"><?= money($assets) ?></td></tr>
    <tr class="head"><td colspan="2">Current liabilities</td></tr>
    <tr><td class="ind">Payables (owed to suppliers)</td><td class="num"><?= money($pay) ?></td></tr>
    <tr class="total"><td>Net assets</td><td class="num"><?= money($assets - $pay) ?></td></tr>
    <tr class="head"><td colspan="2">Owner's equity</td></tr>
    <tr><td class="ind">Capital introduced</td><td class="num"><?= money($capital) ?></td></tr>
    <tr><td class="ind">Add: Profit to date</td><td class="num"><?= money($allProfit) ?></td></tr>
    <tr><td class="ind">Less: Drawings</td><td class="num">(<?= money($drawings) ?>)</td></tr>
    <tr class="total"><td>Total equity</td><td class="num"><?= money($equity) ?></td></tr>
  </table>
  <?php if (abs($equity - ($assets - $pay)) > 0.05): ?><p class="small red">Note: equity and net assets differ by <?= money($equity - ($assets - $pay)) ?>.</p><?php endif; ?>
</section>

<section class="card">
  <div class="statement-head"><h2>Cash Flow Summary</h2><p><?= nice_date($from) ?> to <?= nice_date($to) ?> · Cash + Mobile Money</p></div>
  <table class="table">
    <tr class="sub"><td>Opening balance</td><td class="num"><?= money($opening) ?></td></tr>
    <tr class="head"><td colspan="2">Money in</td></tr>
    <?php foreach ($flows as $fl): if ($fl['i'] > 0): ?><tr><td class="ind"><?= e($kinds[$fl['kind']] ?? $fl['kind']) ?></td><td class="num"><?= money($fl['i']) ?></td></tr><?php endif; endforeach; ?>
    <tr class="head"><td colspan="2">Money out</td></tr>
    <?php foreach ($flows as $fl): if ($fl['o'] > 0): ?><tr><td class="ind"><?= e($kinds[$fl['kind']] ?? $fl['kind']) ?></td><td class="num">(<?= money($fl['o']) ?>)</td></tr><?php endif; endforeach; ?>
    <tr class="total"><td>Closing balance</td><td class="num"><?= money($closing) ?></td></tr>
  </table>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
