<?php
require __DIR__ . '/includes/init.php';
require_login();

$products = rows('SELECT id,name,unit,last_cost,sell_price FROM products WHERE user_id=? AND active=1 ORDER BY name', [$uid]);
$forecasts = [];
foreach ($products as $p) {
    $hist = rows('SELECT cost,changed_on FROM price_history WHERE user_id=? AND product_id=? ORDER BY changed_on DESC,id DESC LIMIT 8', [$uid,$p['id']]);
    $hist = array_reverse($hist);
    $n = count($hist);
    if ($n < 2) { $forecasts[] = $p + ['status'=>'needs_data']; continue; }
    $first = (float)$hist[0]['cost'];
    $last = (float)$hist[$n-1]['cost'];
    $firstDate = strtotime($hist[0]['changed_on']);
    $lastDate = strtotime($hist[$n-1]['changed_on']);
    $days = max(1, ($lastDate-$firstDate)/86400);
    $dailyRate = $first > 0 ? pow(max(.01,$last/$first),1/$days)-1 : 0;
    $dailyRate = max(-.01,min(.01,$dailyRate));
    $forecast30 = max(0,$last*pow(1+$dailyRate,30));
    $change30 = $last > 0 ? ($forecast30/$last-1)*100 : 0;
    $confidence = $n >= 6 ? 'Higher' : ($n >= 4 ? 'Medium' : 'Early');
    $forecasts[] = $p + ['status'=>'ok','points'=>$n,'forecast'=>$forecast30,'change'=>$change30,'confidence'=>$confidence,'last_date'=>$hist[$n-1]['changed_on']];
}
$title='Price outlook';
$back='prices.php';
$nav='forecast';
include __DIR__ . '/includes/header.php';
?>
<section class="hero forecast-hero">
  <div class="label">Inflation support for SMEs</div>
  <div class="big" style="font-size:clamp(2.4rem,7vw,5.3rem)">30-day price outlook</div>
  <p style="max-width:650px;margin:0;opacity:.88">Estimate where replacement costs may move using each product’s recorded purchase-cost history.</p>
</section>
<div class="alert warn"><span><?= icon('alert') ?></span><div><b>Planning estimate, not a guarantee</b>Forecasts use your own historical costs. Supplier changes, exchange rates, shortages and other shocks may produce different results.</div></div>
<section class="card">
  <h3>How to improve the forecast</h3>
  <p class="small muted" style="margin-bottom:0">Record purchases consistently. The outlook becomes more useful as each item builds a longer cost history.</p>
</section>
<div class="list">
<?php foreach($forecasts as $f): ?>
  <div class="li" style="align-items:flex-start">
    <span class="avatar"><?= icon('trend') ?></span>
    <div class="main"><b><?= e($f['name']) ?></b>
    <?php if($f['status']==='needs_data'): ?>
      <small>Record at least two purchase prices to generate an outlook.</small>
    <?php else: ?>
      <small>Latest <?= money($f['last_cost']) ?> · projected <?= money($f['forecast']) ?> in 30 days · <?= e($f['confidence']) ?> confidence (<?= (int)$f['points'] ?> price records)</small>
      <div class="meter <?= $f['change']>8?'bad':'' ?>"><i style="width:<?= min(100,max(4,abs($f['change'])*5)) ?>%"></i></div>
    <?php endif; ?>
    </div>
    <?php if($f['status']==='ok'): ?><div class="end"><b class="<?= $f['change']>0?'red':'green' ?>"><?= $f['change']>=0?'▲':'▼' ?> <?= pct(abs($f['change'])) ?></b><small>projected</small></div><?php endif; ?>
  </div>
<?php endforeach; ?>
<?php if(!$forecasts): ?><div class="empty">Add products and record purchases to begin forecasting.</div><?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
