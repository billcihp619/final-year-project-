<?php
require __DIR__ . '/includes/init.php';
require_login();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('action') === 'delete') {
        $ex = row('SELECT * FROM expenses WHERE id=? AND user_id=? AND account<>"none"', [(int)post('id'), $uid]);
        if ($ex) {
            $pdo = db();
            $pdo->beginTransaction();
            q('DELETE FROM cash_movements WHERE user_id=? AND kind="expense" AND ref_id=?', [$uid, $ex['id']]);
            q('DELETE FROM expenses WHERE id=?', [$ex['id']]);
            $pdo->commit();
            flash('Expense deleted.');
        }
        redirect('expenses.php');
    }
    $date = parse_date(post('date'), today());
    $cat = post('category');
    if (!in_array($cat, EXPENSE_CATEGORIES, true)) $cat = 'Other';
    $amt = num(post('amount'));
    $acc = post('account') === 'momo' ? 'momo' : 'cash';
    $note = mb_substr(post('note'), 0, 200);
    if ($amt <= 0) $errors[] = 'Enter the amount spent.';
    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        q('INSERT INTO expenses (user_id, expense_date, category, amount, account, note) VALUES (?,?,?,?,?,?)', [$uid, $date, $cat, $amt, $acc, $note ?: null]);
        move_money($uid, $date, $acc, -$amt, 'expense', last_id(), $cat . ($note ? ': ' . $note : ''));
        $pdo->commit();
        flash(money($amt) . ' expense recorded.');
        redirect('expenses.php');
    }
}

$from = parse_date($_GET['from'] ?? '', date('Y-m-01'));
$to   = parse_date($_GET['to'] ?? '', today());
$list = rows('SELECT * FROM expenses WHERE user_id=? AND expense_date BETWEEN ? AND ? ORDER BY expense_date DESC, id DESC', [$uid, $from, $to]);
$byCat = rows('SELECT category, SUM(amount) s FROM expenses WHERE user_id=? AND expense_date BETWEEN ? AND ? GROUP BY category ORDER BY s DESC', [$uid, $from, $to]);
$sum = array_sum(array_column($list, 'amount'));

$title = 'Expenses';
$back = 'index.php';
$nav = 'more';
include __DIR__ . '/includes/header.php';
foreach ($errors as $er) echo '<div class="flash err">' . e($er) . '</div>';
?>
<form method="post" class="card form">
  <?= csrf_field() ?>
  <h3>Record money spent on the business</h3>
  <div class="row2">
    <label>Category
      <select name="category"><?php foreach (EXPENSE_CATEGORIES as $c): ?><option><?= e($c) ?></option><?php endforeach; ?></select>
    </label>
    <label>Amount (<?= CURRENCY ?>)<input name="amount" type="number" step="0.01" min="0.01" inputmode="decimal" required></label>
  </div>
  <label>Paid with<?= account_select() ?></label>
  <div class="row2">
    <label>Date<input name="date" type="date" value="<?= today() ?>" max="<?= today() ?>"></label>
    <label>Note (optional)<input name="note" maxlength="200"></label>
  </div>
  <p class="hint" style="margin-top:-4px">Money taken for personal or home use is not a business expense — record it as a <a href="cash.php">drawing</a>.</p>
  <button class="btn primary block">Save expense</button>
</form>

<form class="filters card noprint" method="get">
  <label>From<input class="input" type="date" name="from" value="<?= e($from) ?>"></label>
  <label>To<input class="input" type="date" name="to" value="<?= e($to) ?>"></label>
  <button class="btn">Show</button>
</form>

<?php if ($byCat): ?>
<section class="card">
  <h3>Where the money went · <?= money($sum) ?></h3>
  <?php foreach ($byCat as $c): ?>
    <div class="small" style="margin-top:8px;display:flex;justify-content:space-between"><span><?= e($c['category']) ?></span><b><?= money($c['s']) ?></b></div>
    <div class="meter"><i style="width:<?= round($c['s'] / max($sum, 0.01) * 100, 1) ?>%"></i></div>
  <?php endforeach; ?>
</section>
<?php endif; ?>

<div class="list">
  <?php foreach ($list as $x): ?>
    <div class="li">
      <div class="main"><b><?= e($x['category']) ?></b><small><?= nice_date($x['expense_date']) ?> · <?= account_label($x['account']) ?><?= $x['note'] ? ' · ' . e($x['note']) : '' ?></small></div>
      <div class="end"><b><?= money($x['amount']) ?></b>
        <?php if ($x['account'] !== 'none'): ?>
        <form method="post" class="noprint"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $x['id'] ?>">
          <button class="btn small danger" style="padding:2px 8px;margin-top:4px" data-confirm="Delete this expense?">Delete</button></form>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
  <?php if (!$list): ?><div class="empty">No expenses in this period.</div><?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
