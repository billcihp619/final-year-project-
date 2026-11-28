<?php
require __DIR__ . '/includes/init.php';
require_login();
$u = user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('action') === 'margin') {
        $m = min(90, max(0, num(post('target_margin'))));
        q('UPDATE users SET target_margin=? WHERE id=?', [$m, $uid]);
        flash('Target profit margin set to ' . pct($m) . '.');
    } elseif (post('action') === 'price') {
        $p = num(post('sell_price'));
        if ($p > 0) {
            q('UPDATE products SET sell_price=? WHERE id=? AND user_id=?', [$p, (int)post('id'), $uid]);
            flash('Selling price updated to ' . money($p) . '.');
        }
    }
    redirect('prices.php');
}

$target = (float)$u['target_margin'];
$products = rows('SELECT * FROM products WHERE user_id=? AND active=1 ORDER BY name', [$uid]);
$bal = balances($uid);
$money = $bal['cash'] + $bal['momo'];
$dueSoon = (float)val('SELECT COALESCE(SUM(total-paid),0) FROM purchases WHERE user_id=? AND total>paid AND due_date<=?', [$uid, date('Y-m-d', strtotime('+7 days'))]);
$free = $money - $dueSoon;

// Average daily units sold over the last 14 days, to size restock quantities
$velocity = [];
foreach (rows('SELECT si.product_id, SUM(si.qty) q FROM sale_items si JOIN sales s ON s.id=si.sale_id WHERE s.user_id=? AND s.sale_date>=? GROUP BY si.product_id',
              [$uid, date('Y-m-d', strtotime('-13 days'))]) as $r) $velocity[$r['product_id']] = $r['q'] / 14;

$restock = [];
foreach ($products as $p) {
    if ($p['reorder_level'] <= 0 || $p['qty'] > $p['reorder_level']) continue;
    $perDay = $velocity[$p['id']] ?? 0;
    // Buy enough for ~2 weeks of sales, at least back to twice the warning level
    $want = max($p['reorder_level'] * 2, ceil($perDay * 14)) - $p['qty'];
    $want = max(1, ceil($want));
    $restock[] = $p + ['want' => $want, 'cost' => $want * $p['last_cost'], 'perDay' => $perDay];
}
$restockTotal = array_sum(array_column($restock, 'cost'));

function suggested(float $cost, float $margin): float {
    if ($margin >= 100) return $cost;
    return ceil($cost / (1 - $margin / 100) * 10) / 10; // round up to the nearest 10 pesewas
}

$title = 'Prices & restock';
$back = 'index.php';
$nav = 'stock';
include __DIR__ . '/includes/header.php';
?>
<section class="card" id="restock">
  <h3>Restock planner</h3>
  <?php if (!$restock): ?>
    <p class="small muted" style="margin:0">No items are at their low-stock level. 👍</p>
  <?php else: ?>
    <table class="table">
      <tr><th>Item</th><th class="num">Left</th><th class="num">Buy</th><th class="num">Cost now</th></tr>
      <?php foreach ($restock as $r): ?>
        <tr><td><?= e($r['name']) ?><?php if ($r['perDay'] > 0): ?><br><span class="hint">sells ~<?= qtyf($r['perDay']) ?>/day</span><?php endif; ?></td>
          <td class="num red"><?= qtyf($r['qty']) ?></td><td class="num"><?= qtyf($r['want']) ?> <?= e($r['unit']) ?></td><td class="num"><?= money($r['cost']) ?></td></tr>
      <?php endforeach; ?>
      <tr class="total"><td colspan="3">Total restock cost (at latest prices)</td><td class="num"><?= money($restockTotal) ?></td></tr>
    </table>
    <table class="table" style="margin-top:10px">
      <tr><td>Money available (Cash + MoMo)</td><td class="num"><?= money($money) ?></td></tr>
      <tr><td>Less: supplier payments due in 7 days</td><td class="num">(<?= money($dueSoon) ?>)</td></tr>
      <tr class="sub"><td>Free to spend on stock</td><td class="num"><?= money($free) ?></td></tr>
    </table>
    <?php if ($free >= $restockTotal): ?>
      <div class="alert info" style="margin-top:10px"><?= icon('box') ?><div><b>You can afford this restock.</b><?= money($free - $restockTotal) ?> will be left over.</div></div>
    <?php else: ?>
      <div class="alert bad" style="margin-top:10px"><?= icon('alert') ?><div><b>Short by <?= money($restockTotal - $free) ?></b>Buy the fastest-selling items first, collect money owed by customers, or ask a supplier for credit.</div></div>
    <?php endif; ?>
    <p style="margin:12px 0 0"><a class="btn primary small" href="purchases.php?new=1"><?= icon('truck') ?>Record a purchase</a></p>
  <?php endif; ?>
</section>

<form method="post" class="card form">
  <?= csrf_field() ?><input type="hidden" name="action" value="margin">
  <h3>Price watch</h3>
  <p class="small muted" style="margin-top:0">When the cost of an item goes up, your old selling price may no longer give you profit. Suggested prices keep your target margin on the <b>latest</b> cost.</p>
  <div style="display:flex;gap:8px;align-items:end">
    <label style="flex:1;margin:0">Target profit margin (%)<input name="target_margin" type="number" step="0.5" min="0" max="90" value="<?= e($target) ?>"></label>
    <button class="btn">Set</button>
  </div>
</form>

<div class="list">
  <?php foreach ($products as $p):
    $cost = (float)$p['last_cost']; $sell = (float)$p['sell_price'];
    $m = $sell > 0 ? ($sell - $cost) / $sell * 100 : 0;
    $sug = suggested($cost, $target);
    $change = $p['prev_cost'] > 0 ? ($cost / $p['prev_cost'] - 1) * 100 : null;
    $tooLow = $m < $target - 0.5;
  ?>
    <div class="li" style="flex-wrap:wrap">
      <div class="main">
        <b><?= e($p['name']) ?>
          <?php if ($change !== null && abs($change) >= 0.1): ?><span class="badge <?= $change > 0 ? 'red' : 'green' ?>">cost <?= $change > 0 ? '▲' : '▼' ?> <?= pct(abs($change)) ?></span><?php endif; ?></b>
        <small>Cost <?= money($cost) ?><?= $p['prev_cost'] > 0 ? ' (was ' . money($p['prev_cost']) . ')' : '' ?> · Sells <?= money($sell) ?> · Margin <span class="<?= $tooLow ? 'red' : 'green' ?>"><?= pct($m) ?></span></small>
      </div>
      <?php if ($tooLow && $sug > $sell): ?>
        <form method="post" class="end">
          <?= csrf_field() ?><input type="hidden" name="action" value="price"><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="sell_price" value="<?= e($sug) ?>">
          <small>Suggested</small><button class="btn small primary"><?= money($sug) ?></button>
        </form>
      <?php else: ?>
        <div class="end"><span class="badge green">OK</span></div>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
  <?php if (!$products): ?><div class="empty">No items yet.</div><?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
