<?php
// Shared page for customers (receivables) and suppliers (payables).
// Set $type = 'customer' or 'supplier' before including.
$C = $type === 'customer'
    ? ['tbl' => 'customers', 'doc' => 'sales', 'fk' => 'customer_id', 'date' => 'sale_date', 'page' => 'customers.php',
       'title' => 'Customers', 'one' => 'Customer', 'owes' => 'owes you', 'sign' => 1, 'kind' => 'receipt',
       'payverb' => 'Receive payment', 'paid' => 'received from', 'doclabel' => 'Sale', 'total' => 'Customers owe you']
    : ['tbl' => 'suppliers', 'doc' => 'purchases', 'fk' => 'supplier_id', 'date' => 'purchase_date', 'page' => 'suppliers.php',
       'title' => 'Suppliers', 'one' => 'Supplier', 'owes' => 'you owe', 'sign' => -1, 'kind' => 'supplier_payment',
       'payverb' => 'Pay supplier', 'paid' => 'paid to', 'doclabel' => 'Purchase', 'total' => 'You owe suppliers'];

$errors = [];
$id = (int)($_GET['id'] ?? 0);
$party = $id ? row("SELECT * FROM {$C['tbl']} WHERE id=? AND user_id=?", [$id, $uid]) : null;
if ($id && !$party) redirect($C['page']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');
    if ($action === 'add' || ($action === 'edit' && $party)) {
        $name = mb_substr(post('name'), 0, 100);
        $phone = norm_phone(post('phone')) ?: null;
        if ($name === '') $errors[] = 'Enter a name.';
        if (!$errors) {
            if ($action === 'add') { q("INSERT INTO {$C['tbl']} (user_id, name, phone) VALUES (?,?,?)", [$uid, $name, $phone]); $id = last_id(); }
            else q("UPDATE {$C['tbl']} SET name=?, phone=? WHERE id=?", [$name, $phone, $id]);
            flash('Saved.');
            redirect($C['page'] . '?id=' . $id);
        }
    } elseif ($action === 'pay' && $party) {
        $amt = num(post('amount'));
        $acc = post('account') === 'momo' ? 'momo' : 'cash';
        $date = parse_date(post('date'), today());
        $pdo = db();
        $pdo->beginTransaction();
        $open = rows("SELECT id, total, paid FROM {$C['doc']} WHERE user_id=? AND {$C['fk']}=? AND total>paid ORDER BY due_date, id FOR UPDATE", [$uid, $id]);
        $bal = round(array_sum(array_map(fn($d) => $d['total'] - $d['paid'], $open)), 2);
        if ($amt <= 0 || $amt > $bal + 0.001) {
            $pdo->rollBack();
            $errors[] = 'Enter an amount between 0 and ' . money($bal) . '.';
        } else {
            // Apply the payment to the oldest unpaid records first
            $left = $amt;
            foreach ($open as $d) {
                if ($left <= 0) break;
                $apply = min($left, round($d['total'] - $d['paid'], 2));
                q("UPDATE {$C['doc']} SET paid = paid + ? WHERE id=?", [$apply, $d['id']]);
                $left = round($left - $apply, 2);
            }
            q('INSERT INTO payments (user_id, party_type, party_id, amount, account, pay_date, note) VALUES (?,?,?,?,?,?,?)',
                [$uid, $type, $id, $amt, $acc, $date, mb_substr(post('note'), 0, 200) ?: null]);
            move_money($uid, $date, $acc, $C['sign'] * $amt, $C['kind'], last_id(), ($type === 'customer' ? 'Payment from ' : 'Payment to ') . $party['name']);
            $pdo->commit();
            flash(money($amt) . ' ' . $C['paid'] . ' ' . $party['name'] . '.');
            redirect($C['page'] . '?id=' . $id);
        }
    }
}

if ($party) {
    $docs = rows("SELECT id, {$C['date']} d, total, paid, due_date FROM {$C['doc']} WHERE user_id=? AND {$C['fk']}=? ORDER BY {$C['date']} DESC, id DESC", [$uid, $id]);
    $pays = rows('SELECT * FROM payments WHERE user_id=? AND party_type=? AND party_id=? ORDER BY pay_date DESC, id DESC', [$uid, $type, $id]);
    $bal = array_sum(array_map(fn($d) => $d['total'] - $d['paid'], $docs));
    $nextDue = null;
    foreach ($docs as $d) if ($d['total'] > $d['paid'] && $d['due_date'] && (!$nextDue || $d['due_date'] < $nextDue)) $nextDue = $d['due_date'];
    $title = $party['name'];
    $back = $C['page'];
} else {
    $list = rows("SELECT x.*, COALESCE(SUM(d.total-d.paid),0) bal, MIN(CASE WHEN d.total>d.paid THEN d.due_date END) due
                  FROM {$C['tbl']} x LEFT JOIN {$C['doc']} d ON d.{$C['fk']}=x.id
                  WHERE x.user_id=? GROUP BY x.id ORDER BY bal DESC, x.name", [$uid]);
    $sum = array_sum(array_column($list, 'bal'));
    $title = $C['title'];
    $back = 'more.php';
}
$nav = 'more';
include __DIR__ . '/header.php';
foreach ($errors as $er) echo '<div class="flash err">' . e($er) . '</div>';
?>

<?php if ($party): ?>
  <section class="hero">
    <div class="label"><?= $type === 'customer' ? 'Owes you' : 'You owe' ?></div>
    <div class="big"><?= money($bal) ?></div>
    <?php if ($bal > 0 && $nextDue): ?><div class="small">Due <?= nice_date($nextDue) ?><?= $nextDue < today() ? ' — overdue' : '' ?></div><?php endif; ?>
    <?php if ($party['phone']): ?><div class="small" style="margin-top:6px"><a style="color:#fff" href="tel:<?= e($party['phone']) ?>">Call <?= e($party['phone']) ?></a></div><?php endif; ?>
  </section>

  <?php if ($bal > 0): ?>
  <form method="post" class="card form">
    <?= csrf_field() ?><input type="hidden" name="action" value="pay">
    <h3><?= $C['payverb'] ?></h3>
    <div class="row2">
      <label>Amount (<?= CURRENCY ?>)<input name="amount" type="number" step="0.01" min="0.01" max="<?= e(round($bal, 2)) ?>" inputmode="decimal" value="<?= e(round($bal, 2)) ?>" required></label>
      <label>Date<input name="date" type="date" value="<?= today() ?>" max="<?= today() ?>"></label>
    </div>
    <label><?= $type === 'customer' ? 'Received as' : 'Paid with' ?><?= account_select() ?></label>
    <label>Note (optional)<input name="note" maxlength="200"></label>
    <button class="btn primary block">Save payment</button>
  </form>
  <?php endif; ?>

  <h2>History</h2>
  <div class="list">
    <?php
    $hist = [];
    foreach ($docs as $d) $hist[] = [$d['d'], $C['doclabel'] . ' #' . $d['id'], $d['total'], $d['total'] > $d['paid'] ? 'Unpaid ' . money($d['total'] - $d['paid']) . ($d['due_date'] ? ' · due ' . nice_date($d['due_date']) : '') : 'Paid', $d['paid'] > 0 && $d['total'] > $d['paid'] ? 'amber' : ($d['total'] > $d['paid'] ? 'red' : 'green')];
    foreach ($pays as $p) $hist[] = [$p['pay_date'], 'Payment · ' . account_label($p['account']), -$p['amount'], $p['note'] ?? '', 'pay'];
    usort($hist, fn($a, $b) => strcmp($b[0], $a[0]));
    foreach ($hist as [$d, $label, $amt, $sub, $cls]): ?>
      <div class="li">
        <div class="main"><b><?= e($label) ?></b><small><?= nice_date($d) ?><?= $sub ? ' · ' . e($sub) : '' ?></small></div>
        <div class="end"><b class="<?= $cls === 'pay' ? 'green' : '' ?>"><?= $cls === 'pay' ? '− ' . money(-$amt) : money($amt) ?></b></div>
      </div>
    <?php endforeach; ?>
    <?php if (!$hist): ?><div class="empty">Nothing recorded yet.</div><?php endif; ?>
  </div>

  <form method="post" class="card form">
    <?= csrf_field() ?><input type="hidden" name="action" value="edit">
    <h3>Edit details</h3>
    <div class="row2">
      <label>Name<input name="name" required maxlength="100" value="<?= e($party['name']) ?>"></label>
      <label>Phone<input name="phone" type="tel" value="<?= e($party['phone']) ?>"></label>
    </div>
    <button class="btn">Save</button>
  </form>

<?php else: ?>
  <div class="stats" style="grid-template-columns:1fr">
    <div class="stat"><span><?= $C['total'] ?></span><b class="<?= $type === 'supplier' && $sum > 0 ? 'red' : '' ?>"><?= money($sum) ?></b></div>
  </div>
  <div class="searchbar"><input class="input" type="search" placeholder="Search <?= strtolower($C['title']) ?>" data-filter="#plist"></div>
  <div class="list" id="plist">
    <?php foreach ($list as $r): $late = $r['bal'] > 0 && $r['due'] && $r['due'] < today(); ?>
      <a class="li" href="<?= $C['page'] ?>?id=<?= $r['id'] ?>" data-name="<?= e(mb_strtolower($r['name'])) ?>">
        <div class="avatar"><?= e(mb_strtoupper(mb_substr($r['name'], 0, 1))) ?></div>
        <div class="main"><b><?= e($r['name']) ?></b><small><?= $r['bal'] > 0 && $r['due'] ? 'Due ' . nice_date($r['due']) : e($r['phone'] ?? '') ?></small></div>
        <div class="end"><?php if ($r['bal'] > 0): ?><b class="<?= $late ? 'red' : '' ?>"><?= money($r['bal']) ?></b><small><?= $late ? 'overdue' : $C['owes'] ?></small><?php else: ?><span class="badge green">settled</span><?php endif; ?></div>
      </a>
    <?php endforeach; ?>
    <?php if (!$list): ?><div class="empty">No <?= strtolower($C['title']) ?> yet. They are also added when you record <?= $type === 'customer' ? 'a credit sale' : 'a credit purchase' ?>.</div><?php endif; ?>
  </div>
  <form method="post" class="card form">
    <?= csrf_field() ?><input type="hidden" name="action" value="add">
    <h3>Add <?= strtolower($C['one']) ?></h3>
    <div class="row2">
      <label>Name<input name="name" required maxlength="100"></label>
      <label>Phone<input name="phone" type="tel" inputmode="tel"></label>
    </div>
    <button class="btn primary">Add</button>
  </form>
<?php endif; ?>

<?php include __DIR__ . '/footer.php'; ?>
