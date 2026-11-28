<?php
require __DIR__ . '/includes/init.php';
require_login();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'void') {
    $pdo = db();
    $pdo->beginTransaction();
    $s = row('SELECT * FROM sales WHERE id=? AND user_id=? FOR UPDATE', [(int)post('id'), $uid]);
    // Money received when the sale was made (later customer payments are recorded separately)
    $atSale = $s ? (float)val("SELECT COALESCE(SUM(amount),0) FROM cash_movements WHERE user_id=? AND kind='sale' AND ref_id=?", [$uid, $s['id']]) : 0;
    if (!$s) {
        $pdo->rollBack();
        flash('That sale was not found.', 'err');
    } elseif ($s['paid'] - $atSale > 0.005) {
        $pdo->rollBack();
        flash('Sale #' . $s['id'] . ' cannot be undone: the customer has already paid ' . money($s['paid'] - $atSale) . ' towards it since.', 'err');
    } else {
        foreach (rows('SELECT * FROM sale_items WHERE sale_id=?', [$s['id']]) as $it) {
            // Put the goods back at the cost they left at, so stock value is restored exactly
            $p = row('SELECT qty, avg_cost FROM products WHERE id=? FOR UPDATE', [$it['product_id']]);
            $oldQ = max(0, (float)$p['qty']);
            $newQ = $oldQ + (float)$it['qty'];
            $avg = ($oldQ * (float)$p['avg_cost'] + (float)$it['qty'] * (float)$it['cost']) / $newQ;
            q('UPDATE products SET qty=?, avg_cost=? WHERE id=?', [$newQ, $avg, $it['product_id']]);
        }
        q("DELETE FROM cash_movements WHERE user_id=? AND kind='sale' AND ref_id=?", [$uid, $s['id']]);
        q('DELETE FROM sales WHERE id=?', [$s['id']]);
        $pdo->commit();
        flash('Sale #' . $s['id'] . ' of ' . money($s['total']) . ' undone. The goods are back in stock' . ($atSale > 0 ? ' and ' . money($atSale) . ' removed from ' . account_label($s['account']) : '') . '.');
    }
    redirect('sales.php?' . http_build_query(['from' => post('from'), 'to' => post('to')]));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date    = parse_date(post('date'), today());
    $account = post('account') === 'momo' ? 'momo' : 'cash';
    $paid    = max(0, num(post('paid')));
    $custId  = (int)post('customer_id');
    $newCust = post('new_customer');
    $due     = parse_date(post('due_date'));
    $note    = mb_substr(post('note'), 0, 200);

    $items = [];
    foreach ((array)($_POST['product_id'] ?? []) as $i => $pid) {
        $pid = (int)$pid; $qn = num($_POST['qty'][$i] ?? 0); $pr = num($_POST['price'][$i] ?? 0);
        if ($pid && $qn > 0) $items[] = [$pid, $qn, max(0, $pr)];
    }
    if (!$items) $errors[] = 'Add at least one item with a quantity.';

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $total = 0; $costTotal = 0; $lines = []; $need = [];
            foreach ($items as [$pid, $qn, $pr]) {
                $p = row('SELECT * FROM products WHERE id=? AND user_id=? FOR UPDATE', [$pid, $uid]);
                if (!$p) throw new RuntimeException('One of the items was not found.');
                $need[$pid] = ($need[$pid] ?? 0) + $qn;
                if ($need[$pid] > (float)$p['qty'] + 0.001)
                    throw new RuntimeException("Not enough {$p['name']} in stock. Only " . qtyf($p['qty']) . " {$p['unit']} left.");
                $total += round($qn * $pr, 2);
                $costTotal += $qn * (float)$p['avg_cost'];
                $lines[] = [$pid, $qn, $pr, (float)$p['avg_cost']];
            }
            $total = round($total, 2);
            $costTotal = round($costTotal, 2);
            $paid = min($paid, $total);

            if ($custId && !val('SELECT id FROM customers WHERE id=? AND user_id=?', [$custId, $uid])) $custId = 0;
            if ($newCust !== '') {
                q('INSERT INTO customers (user_id, name, phone) VALUES (?,?,?)', [$uid, mb_substr($newCust, 0, 100), norm_phone(post('new_customer_phone')) ?: null]);
                $custId = last_id();
            }
            if ($paid < $total && !$custId) throw new RuntimeException('This sale is not fully paid. Choose or add the customer who owes the balance.');
            if ($paid < $total && !$due) $due = date('Y-m-d', strtotime($date . ' +7 days'));
            if ($paid >= $total) $due = null;

            q('INSERT INTO sales (user_id, customer_id, sale_date, total, cost_total, paid, account, due_date, note) VALUES (?,?,?,?,?,?,?,?,?)',
                [$uid, $custId ?: null, $date, $total, $costTotal, $paid, $account, $due, $note ?: null]);
            $saleId = last_id();
            foreach ($lines as [$pid, $qn, $pr, $cost]) {
                q('INSERT INTO sale_items (sale_id, product_id, qty, price, cost) VALUES (?,?,?,?,?)', [$saleId, $pid, $qn, $pr, $cost]);
                q('UPDATE products SET qty = qty - ? WHERE id=?', [$qn, $pid]);
            }
            move_money($uid, $date, $account, $paid, 'sale', $saleId, 'Sale #' . $saleId);
            $pdo->commit();
            flash('Sale of ' . money($total) . ' recorded' . ($paid < $total ? ' — ' . money($total - $paid) . ' on credit.' : '.'));
            redirect(isset($_POST['again']) ? 'sales.php?new=1' : 'sales.php');
        } catch (RuntimeException $e) {
            $pdo->rollBack();
            $errors[] = $e->getMessage();
        }
    }
    $_GET['new'] = 1;
}

$isNew = isset($_GET['new']);

if ($isNew) {
    $products  = rows('SELECT id, name, unit, qty, sell_price FROM products WHERE user_id=? AND active=1 ORDER BY name', [$uid]);
    $customers = rows('SELECT id, name FROM customers WHERE user_id=? ORDER BY name', [$uid]);
    $title = 'New sale';
    $back = 'sales.php';
    $nav = 'sell';
} else {
    $from = parse_date($_GET['from'] ?? '', date('Y-m-01'));
    $to   = parse_date($_GET['to'] ?? '', today());
    $sales = rows('SELECT s.*, c.name cname, (SELECT GROUP_CONCAT(CONCAT(p.name, " ×", TRIM(TRAILING "." FROM TRIM(TRAILING "0" FROM si.qty))) SEPARATOR ", ")
                   FROM sale_items si JOIN products p ON p.id=si.product_id WHERE si.sale_id=s.id) items
                   FROM sales s LEFT JOIN customers c ON c.id=s.customer_id
                   WHERE s.user_id=? AND s.sale_date BETWEEN ? AND ? ORDER BY s.sale_date DESC, s.id DESC', [$uid, $from, $to]);
    $sum = array_sum(array_column($sales, 'total'));
    $title = 'Sales';
    $back = 'index.php';
    $nav = 'sell';
    $actions = '<a class="act" href="sales.php?new=1">' . icon('plus') . 'New</a>';
}
include __DIR__ . '/includes/header.php';
?>

<?php if ($isNew): ?>
  <?php foreach ($errors as $er): ?><div class="flash err"><?= e($er) ?></div><?php endforeach; ?>
  <?php if (!$products): ?>
    <div class="card empty">You have no goods yet.<br><br><a class="btn primary" href="products.php?new=1"><?= icon('plus') ?>Add your first item</a></div>
  <?php else: ?>
  <template id="item-row">
    <div class="item">
      <button type="button" class="remove" aria-label="Remove item"><?= icon('x') ?></button>
      <label>Item
        <select name="product_id[]" required>
          <option value="">Choose item…</option>
          <?php foreach ($products as $p): ?>
            <option value="<?= $p['id'] ?>" data-price="<?= e($p['sell_price']) ?>" data-stock="<?= e($p['qty']) ?>"
              data-hint="<?= e(qtyf($p['qty']) . ' ' . $p['unit'] . ' in stock') ?>"<?= $p['qty'] <= 0 ? ' disabled' : '' ?>>
              <?= e($p['name']) ?><?= $p['qty'] <= 0 ? ' (out of stock)' : '' ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <div class="row2">
        <label>Quantity<input name="qty[]" type="number" step="0.01" min="0.01" inputmode="decimal" value="1" required></label>
        <label>Price each (<?= CURRENCY ?>)<input name="price[]" type="number" step="0.01" min="0" inputmode="decimal" required></label>
      </div>
      <div class="linefoot"><span class="hint"></span><b class="line"></b></div>
    </div>
  </template>

  <form method="post" class="card form" data-items="sale">
    <?= csrf_field() ?>
    <div class="items"></div>
    <button type="button" class="btn small add-item"><?= icon('plus') ?>Add another item</button>
    <div class="totalbar"><span>Total</span><span data-total></span></div>

    <div class="row2">
      <label>Amount paid now (<?= CURRENCY ?>)<input name="paid" type="number" step="0.01" min="0" inputmode="decimal"></label>
      <label>Paid with<?= account_select() ?></label>
    </div>
    <p class="small" style="margin:-4px 0 12px"><button type="button" class="btn small" data-unpaid>Customer will pay later (credit)</button></p>

    <div class="credit-box" hidden>
      <p><b data-owe></b> will be owed by the customer.</p>
      <label>Customer
        <select name="customer_id">
          <option value="">Choose customer…</option>
          <?php foreach ($customers as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
      </label>
      <div class="row2">
        <label>…or new customer name<input name="new_customer" placeholder="Name"></label>
        <label>Phone<input name="new_customer_phone" type="tel" inputmode="tel"></label>
      </div>
      <label>Promised to pay by<input name="due_date" type="date" value="<?= date('Y-m-d', strtotime('+7 days')) ?>"></label>
    </div>

    <div class="row2">
      <label>Date<input name="date" type="date" value="<?= today() ?>" max="<?= today() ?>"></label>
      <label>Note (optional)<input name="note" maxlength="200"></label>
    </div>
    <div class="btns">
      <button class="btn primary" style="flex:1">Save sale</button>
      <button class="btn" name="again" value="1">Save &amp; new</button>
    </div>
  </form>
  <?php endif; ?>

<?php else: ?>
  <form class="filters card noprint" method="get">
    <label>From<input class="input" type="date" name="from" value="<?= e($from) ?>"></label>
    <label>To<input class="input" type="date" name="to" value="<?= e($to) ?>"></label>
    <button class="btn">Show</button>
  </form>
  <p class="muted small"><?= count($sales) ?> sales · total <b><?= money($sum) ?></b></p>
  <div class="list">
    <?php foreach ($sales as $s): $owed = $s['total'] - $s['paid']; ?>
      <div class="li">
        <div class="main">
          <b><?= e($s['items'] ?: 'Sale #' . $s['id']) ?></b>
          <small><?= nice_date($s['sale_date']) ?> · <?= $s['paid'] > 0 ? account_label($s['account']) : 'Credit' ?><?= $s['cname'] ? ' · ' . e($s['cname']) : '' ?></small>
        </div>
        <div class="end"><b><?= money($s['total']) ?></b>
          <?php if ($owed > 0): ?><small class="red">owes <?= money($owed) ?></small><?php endif; ?>
          <form method="post" class="noprint undo">
            <?= csrf_field() ?><input type="hidden" name="action" value="void"><input type="hidden" name="id" value="<?= $s['id'] ?>">
            <input type="hidden" name="from" value="<?= e($from) ?>"><input type="hidden" name="to" value="<?= e($to) ?>">
            <button class="btn tiny danger" data-confirm="Undo sale #<?= $s['id'] ?> of <?= e(money($s['total'])) ?>? The goods go back into stock and the money is removed. To correct it, record the sale again.">Undo</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if (!$sales): ?><div class="empty">No sales in this period.</div><?php endif; ?>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
