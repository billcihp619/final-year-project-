<?php
require __DIR__ . '/includes/init.php';
require_login();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');
    $amt = num(post('amount'));
    $date = parse_date(post('date'), today());
    $acc = post('account') === 'momo' ? 'momo' : 'cash';
    $note = mb_substr(post('note'), 0, 200);
    if ($amt <= 0) $errors[] = 'Enter an amount.';
    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        if ($action === 'capital' || $action === 'drawing') {
            q('INSERT INTO equity (user_id, entry_date, type, amount, account, note) VALUES (?,?,?,?,?,?)', [$uid, $date, $action, $amt, $acc, $note ?: null]);
            $label = $action === 'capital' ? 'Money added by owner' : 'Money taken by owner';
            move_money($uid, $date, $acc, $action === 'capital' ? $amt : -$amt, $action, last_id(), $label . ($note ? ': ' . $note : ''));
            flash($label . ': ' . money($amt) . '.');
        } elseif ($action === 'transfer') {
            $to = $acc === 'cash' ? 'momo' : 'cash';
            move_money($uid, $date, $acc, -$amt, 'transfer', null, 'Moved to ' . account_label($to));
            move_money($uid, $date, $to, $amt, 'transfer', null, 'Moved from ' . account_label($acc));
            flash(money($amt) . ' moved from ' . account_label($acc) . ' to ' . account_label($to) . '.');
        }
        $pdo->commit();
        redirect('cash.php');
    }
}

$bal = balances($uid);
$f = $_GET['acc'] ?? 'all';
$where = in_array($f, ['cash', 'momo'], true) ? ' AND account=' . db()->quote($f) : '';
$from = parse_date($_GET['from'] ?? '', date('Y-m-01'));
$to   = parse_date($_GET['to'] ?? '', today());
$moves = rows("SELECT * FROM cash_movements WHERE user_id=? AND move_date BETWEEN ? AND ? $where ORDER BY move_date DESC, id DESC", [$uid, $from, $to]);
$in = array_sum(array_filter(array_column($moves, 'amount'), fn($a) => $a > 0));
$out = -array_sum(array_filter(array_column($moves, 'amount'), fn($a) => $a < 0));

// Payments due soon, for short-term cash planning
$dueOut = (float)val('SELECT COALESCE(SUM(total-paid),0) FROM purchases WHERE user_id=? AND total>paid AND due_date<=?', [$uid, date('Y-m-d', strtotime('+7 days'))]);
$dueIn  = (float)val('SELECT COALESCE(SUM(total-paid),0) FROM sales WHERE user_id=? AND total>paid AND due_date<=?', [$uid, date('Y-m-d', strtotime('+7 days'))]);
$kinds = ['sale' => 'Sale', 'purchase' => 'Purchase', 'expense' => 'Expense', 'receipt' => 'Customer paid', 'supplier_payment' => 'Paid supplier', 'capital' => 'Owner added', 'drawing' => 'Owner took', 'transfer' => 'Transfer'];

$title = 'Money';
$nav = 'money';
include __DIR__ . '/includes/header.php';
foreach ($errors as $er) echo '<div class="flash err">' . e($er) . '</div>';
?>
<section class="hero">
  <div class="label">Total money available</div>
  <div class="big"><?= money($bal['cash'] + $bal['momo']) ?></div>
  <div class="split">
    <div><span>Cash</span><b><?= money($bal['cash']) ?></b></div>
    <div><span>Mobile Money</span><b><?= money($bal['momo']) ?></b></div>
  </div>
</section>

<section class="card">
  <h3>Next 7 days</h3>
  <table class="table">
    <tr><td>Money you have now</td><td class="num"><?= money($bal['cash'] + $bal['momo']) ?></td></tr>
    <tr><td>+ Customers due to pay you</td><td class="num green"><?= money($dueIn) ?></td></tr>
    <tr><td>− Supplier payments due</td><td class="num red"><?= money($dueOut) ?></td></tr>
    <tr class="total"><td>Expected money left</td><td class="num <?= $bal['cash'] + $bal['momo'] + $dueIn - $dueOut < 0 ? 'red' : '' ?>"><?= money($bal['cash'] + $bal['momo'] + $dueIn - $dueOut) ?></td></tr>
  </table>
</section>

<details class="card form">
  <summary><b>Add money, take money out, or move between Cash and MoMo</b></summary>
  <form method="post" style="margin-top:12px">
    <?= csrf_field() ?>
    <label>What happened?
      <select name="action">
        <option value="capital">I put my own money into the business</option>
        <option value="drawing">I took money out for personal / home use</option>
        <option value="transfer">I moved money between Cash and MoMo</option>
      </select>
    </label>
    <div class="row2">
      <label>Amount (<?= CURRENCY ?>)<input name="amount" type="number" step="0.01" min="0.01" inputmode="decimal" required></label>
      <label>Date<input name="date" type="date" value="<?= today() ?>" max="<?= today() ?>"></label>
    </div>
    <label>From / into<?= account_select() ?><span class="hint">For a transfer, choose where the money came FROM.</span></label>
    <label>Note (optional)<input name="note" maxlength="200"></label>
    <button class="btn primary block">Save</button>
  </form>
</details>

<h2>Cash book</h2>
<div class="pills">
  <?php foreach (['all' => 'All', 'cash' => 'Cash', 'momo' => 'MoMo'] as $k => $l): ?>
    <a class="<?= $f === $k ? 'on' : '' ?>" href="?acc=<?= $k ?>&from=<?= e($from) ?>&to=<?= e($to) ?>"><?= $l ?></a>
  <?php endforeach; ?>
</div>
<form class="filters card noprint" method="get">
  <input type="hidden" name="acc" value="<?= e($f) ?>">
  <label>From<input class="input" type="date" name="from" value="<?= e($from) ?>"></label>
  <label>To<input class="input" type="date" name="to" value="<?= e($to) ?>"></label>
  <button class="btn">Show</button>
</form>
<p class="small muted">Money in <b class="green"><?= money($in) ?></b> · Money out <b class="red"><?= money($out) ?></b></p>
<div class="list">
  <?php foreach ($moves as $m): ?>
    <div class="li">
      <div class="main"><b><?= e($m['description'] ?: ($kinds[$m['kind']] ?? $m['kind'])) ?></b><small><?= nice_date($m['move_date']) ?> · <?= account_label($m['account']) ?> · <?= e($kinds[$m['kind']] ?? $m['kind']) ?></small></div>
      <div class="end"><b class="<?= $m['amount'] < 0 ? 'red' : 'green' ?>"><?= $m['amount'] < 0 ? '− ' : '+ ' ?><?= money(abs($m['amount'])) ?></b></div>
    </div>
  <?php endforeach; ?>
  <?php if (!$moves): ?><div class="empty">No money movements in this period.</div><?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
