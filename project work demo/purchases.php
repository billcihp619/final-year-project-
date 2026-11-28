<?php
require __DIR__ . '/includes/init.php';
require_login();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'void') {
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pu = row('SELECT * FROM purchases WHERE id=? AND user_id=? FOR UPDATE', [(int)post('id'), $uid]);
        if (!$pu) throw new RuntimeException('That purchase was not found.');
        // Money paid when the purchase was made (later supplier payments are recorded separately)
        $atBuy = -(float)val("SELECT COALESCE(SUM(amount),0) FROM cash_movements WHERE user_id=? AND kind='purchase' AND ref_id=?", [$uid, $pu['id']]);
        if ($pu['paid'] - $atBuy > 0.005)
            throw new RuntimeException('Purchase #' . $pu['id'] . ' cannot be undone: you have already paid the supplier ' . money($pu['paid'] - $atBuy) . ' towards it since.');

        $items = rows('SELECT * FROM purchase_items WHERE purchase_id=?', [$pu['id']]);
        $need = [];
        foreach ($items as $it) $need[$it['product_id']] = ($need[$it['product_id']] ?? 0) + (float)$it['qty'];
        foreach ($need as $pid => $qn) {
            $p = row('SELECT name, unit, qty FROM products WHERE id=? FOR UPDATE', [$pid]);
            if ((float)$p['qty'] + 0.001 < $qn)
                throw new RuntimeException("Purchase #{$pu['id']} cannot be undone: only " . qtyf($p['qty']) . " {$p['unit']} of {$p['name']} are left and some may already be sold. Record the extra as a stock loss instead.");
        }
        foreach ($items as $it) {
            // Take the goods out at the cost they came in at, so stock value is restored exactly
            $p = row('SELECT qty, avg_cost FROM products WHERE id=?', [$it['product_id']]);
            $newQ = round((float)$p['qty'] - (float)$it['qty'], 2);
            $avg = $newQ > 0 ? max(0, ((float)$p['qty'] * (float)$p['avg_cost'] - (float)$it['qty'] * (float)$it['cost']) / $newQ) : (float)$p['avg_cost'];
            q('UPDATE products SET qty=?, avg_cost=? WHERE id=?', [$newQ, $avg, $it['product_id']]);
        }
        // Remove any cost change this purchase caused, then reset latest/previous cost from what remains
        q('DELETE FROM price_history WHERE purchase_id=? AND user_id=?', [$pu['id'], $uid]);
        foreach (array_keys($need) as $pid) {
            $h = rows('SELECT cost, changed_on FROM price_history WHERE product_id=? ORDER BY changed_on DESC, id DESC LIMIT 2', [$pid]);
            if ($h) q('UPDATE products SET last_cost=?, prev_cost=?, cost_changed_at=? WHERE id=?', [$h[0]['cost'], $h[1]['cost'] ?? null, $h[0]['changed_on'], $pid]);
        }
        q("DELETE FROM cash_movements WHERE user_id=? AND kind='purchase' AND ref_id=?", [$uid, $pu['id']]);
        q('DELETE FROM purchases WHERE id=?', [$pu['id']]);
        $pdo->commit();
        flash('Purchase #' . $pu['id'] . ' of ' . money($pu['total']) . ' undone. The goods are out of stock' . ($atBuy > 0 ? ' and ' . money($atBuy) . ' is back in ' . account_label($pu['account']) : '') . '.');
    } catch (RuntimeException $e) {
        $pdo->rollBack();
        flash($e->getMessage(), 'err');
    }
    redirect('purchases.php?' . http_build_query(['from' => post('from'), 'to' => post('to')]));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date    = parse_date(post('date'), today());
    $account = post('account') === 'momo' ? 'momo' : 'cash';
    $paid    = max(0, num(post('paid')));
    $supId   = (int)post('supplier_id');
    $newSup  = post('new_supplier');
    $due     = parse_date(post('due_date'));
    $note    = mb_substr(post('note'), 0, 200);

    $items = [];
    foreach ((array)($_POST['product_id'] ?? []) as $i => $pid) {
        $pid = (int)$pid; $qn = num($_POST['qty'][$i] ?? 0); $c = num($_POST['price'][$i] ?? 0);
        if ($pid && $qn > 0) $items[] = [$pid, $qn, max(0, $c)];
    }
    if (!$items) $errors[] = 'Add at least one item with a quantity.';

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $total = 0;
            foreach ($items as [$pid, $qn, $c]) {
                if (!val('SELECT id FROM products WHERE id=? AND user_id=?', [$pid, $uid])) throw new RuntimeException('One of the items was not found.');
                $total += round($qn * $c, 2);
            }
            $total = round($total, 2);
            $paid = min($paid, $total);

            if ($supId && !val('SELECT id FROM suppliers WHERE id=? AND user_id=?', [$supId, $uid])) $supId = 0;
            if ($newSup !== '') {
                q('INSERT INTO suppliers (user_id, name, phone) VALUES (?,?,?)', [$uid, mb_substr($newSup, 0, 100), norm_phone(post('new_supplier_phone')) ?: null]);
                $supId = last_id();
            }
            if ($paid < $total && !$supId) throw new RuntimeException('This purchase is not fully paid. Choose or add the supplier you owe.');
            if ($paid < $total && !$due) $due = date('Y-m-d', strtotime($date . ' +14 days'));
            if ($paid >= $total) $due = null;

            q('INSERT INTO purchases (user_id, supplier_id, purchase_date, total, paid, account, due_date, note) VALUES (?,?,?,?,?,?,?,?)',
                [$uid, $supId ?: null, $date, $total, $paid, $account, $due, $note ?: null]);
            $purId = last_id();
            foreach ($items as [$pid, $qn, $c]) {
                $p = row('SELECT * FROM products WHERE id=? FOR UPDATE', [$pid]);
                q('INSERT INTO purchase_items (purchase_id, product_id, qty, cost) VALUES (?,?,?,?)', [$purId, $pid, $qn, $c]);
                // Weighted average cost keeps stock value and cost of sales correct
                $oldQ = max(0, (float)$p['qty']);
                $avg = ($oldQ + $qn) > 0 ? ($oldQ * (float)$p['avg_cost'] + $qn * $c) / ($oldQ + $qn) : $c;
                if (abs($c - (float)$p['last_cost']) >= 0.005) {
                    q('UPDATE products SET qty=qty+?, avg_cost=?, prev_cost=last_cost, last_cost=?, cost_changed_at=? WHERE id=?', [$qn, $avg, $c, $date, $pid]);
                    q('INSERT INTO price_history (user_id, product_id, cost, changed_on, purchase_id) VALUES (?,?,?,?,?)', [$uid, $pid, $c, $date, $purId]);
                } else {
                    q('UPDATE products SET qty=qty+?, avg_cost=? WHERE id=?', [$qn, $avg, $pid]);
                }
            }
            move_money($uid, $date, $account, -$paid, 'purchase', $purId, 'Purchase #' . $purId);
            $pdo->commit();
            flash('Purchase of ' . money($total) . ' recorded' . ($paid < $total ? ' — you owe ' . money($total - $paid) . '.' : '.'));
            redirect('purchases.php');
        } catch (RuntimeException $e) {
            $pdo->rollBack();
            $errors[] = $e->getMessage();
        }
    }
    $_GET['new'] = 1;
}

$isNew = isset($_GET['new']);
if ($isNew) {
    $products  = rows('SELECT id, name, unit, qty, last_cost, sell_price FROM products WHERE user_id=? AND active=1 ORDER BY name', [$uid]);
    $suppliers = rows('SELECT id, name FROM suppliers WHERE user_id=? ORDER BY name', [$uid]);
    $title = 'Buy stock';
    $back = 'purchases.php';
} else {
    $from = parse_date($_GET['from'] ?? '', date('Y-m-01'));
    $to   = parse_date($_GET['to'] ?? '', today());
    $list = rows('SELECT p.*, s.name sname, (SELECT GROUP_CONCAT(pr.name SEPARATOR ", ") FROM purchase_items pi JOIN products pr ON pr.id=pi.product_id WHERE pi.purchase_id=p.id) items
                  FROM purchases p LEFT JOIN suppliers s ON s.id=p.supplier_id
                  WHERE p.user_id=? AND p.purchase_date BETWEEN ? AND ? ORDER BY p.purchase_date DESC, p.id DESC', [$uid, $from, $to]);
    $sum = array_sum(array_column($list, 'total'));
    $title = 'Purchases';
    $back = 'more.php';
    $actions = '<a class="act" href="purchases.php?new=1">' . icon('plus') . 'New</a>';
}
$nav = 'more';
include __DIR__ . '/includes/header.php';
?>

<?php if ($isNew): ?>
  <?php foreach ($errors as $er): ?><div class="flash err"><?= e($er) ?></div><?php endforeach; ?>
  <?php if (!$products): ?>
    <div class="card empty">Add the item to your stock list first.<br><br><a class="btn primary" href="products.php?new=1"><?= icon('plus') ?>Add item</a></div>
  <?php else: ?>
  <template id="item-row">
    <div class="item">
      <button type="button" class="remove" aria-label="Remove item"><?= icon('x') ?></button>
      <label>Item
        <select name="product_id[]" required>
          <option value="">Choose item…</option>
          <?php foreach ($products as $p): ?>
            <option value="<?= $p['id'] ?>" data-price="<?= e($p['last_cost']) ?>"
              data-hint="<?= e('Last cost ' . money($p['last_cost']) . ' · sells ' . money($p['sell_price'])) ?>"><?= e($p['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <div class="row2">
        <label>Quantity<input name="qty[]" type="number" step="0.01" min="0.01" inputmode="decimal" value="1" required></label>
        <label>Cost each (<?= CURRENCY ?>)<input name="price[]" type="number" step="0.01" min="0" inputmode="decimal" required></label>
      </div>
      <div class="linefoot"><span class="hint"></span><b class="line"></b></div>
    </div>
  </template>

  <form method="post" class="card form" data-items="purchase">
    <?= csrf_field() ?>
    <div class="items"></div>
    <button type="button" class="btn small add-item"><?= icon('plus') ?>Add another item</button>
    <p class="small muted">New item? <a href="products.php?new=1">Add it to stock first</a>.</p>
    <div class="totalbar"><span>Total</span><span data-total></span></div>

    <div class="row2">
      <label>Amount paid now (<?= CURRENCY ?>)<input name="paid" type="number" step="0.01" min="0" inputmode="decimal"></label>
      <label>Paid with<?= account_select() ?></label>
    </div>
    <p class="small" style="margin:-4px 0 12px"><button type="button" class="btn small" data-unpaid>Bought on credit</button></p>

    <div class="credit-box" hidden>
      <p>You will owe <b data-owe></b> to the supplier.</p>
      <label>Supplier
        <select name="supplier_id">
          <option value="">Choose supplier…</option>
          <?php foreach ($suppliers as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?>
        </select>
      </label>
      <div class="row2">
        <label>…or new supplier name<input name="new_supplier"></label>
        <label>Phone<input name="new_supplier_phone" type="tel" inputmode="tel"></label>
      </div>
      <label>Pay by<input name="due_date" type="date" value="<?= date('Y-m-d', strtotime('+14 days')) ?>"></label>
    </div>

    <div class="row2">
      <label>Date<input name="date" type="date" value="<?= today() ?>" max="<?= today() ?>"></label>
      <label>Note (optional)<input name="note" maxlength="200"></label>
    </div>
    <button class="btn primary block">Save purchase</button>
  </form>
  <?php endif; ?>

<?php else: ?>
  <form class="filters card noprint" method="get">
    <label>From<input class="input" type="date" name="from" value="<?= e($from) ?>"></label>
    <label>To<input class="input" type="date" name="to" value="<?= e($to) ?>"></label>
    <button class="btn">Show</button>
  </form>
  <p class="muted small"><?= count($list) ?> purchases · total <b><?= money($sum) ?></b></p>
  <div class="list">
    <?php foreach ($list as $r): $owed = $r['total'] - $r['paid']; ?>
      <div class="li">
        <div class="main"><b><?= e($r['items'] ?: 'Purchase #' . $r['id']) ?></b>
          <small><?= nice_date($r['purchase_date']) ?> · <?= $r['paid'] > 0 ? account_label($r['account']) : 'Credit' ?><?= $r['sname'] ? ' · ' . e($r['sname']) : '' ?></small></div>
        <div class="end"><b><?= money($r['total']) ?></b><?php if ($owed > 0): ?><small class="red">you owe <?= money($owed) ?></small><?php endif; ?>
          <form method="post" class="noprint undo">
            <?= csrf_field() ?><input type="hidden" name="action" value="void"><input type="hidden" name="id" value="<?= $r['id'] ?>">
            <input type="hidden" name="from" value="<?= e($from) ?>"><input type="hidden" name="to" value="<?= e($to) ?>">
            <button class="btn tiny danger" data-confirm="Undo purchase #<?= $r['id'] ?> of <?= e(money($r['total'])) ?>? The goods are taken out of stock and the payment is reversed. To correct it, record the purchase again.">Undo</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if (!$list): ?><div class="empty">No purchases in this period.</div><?php endif; ?>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
