</main>
<?php if (empty($bare)):
  $nav = $nav ?? '';
  $items = [
    'home'  => ['index.php', 'home', 'Home'],
    'sell'  => ['sales.php?new=1', 'sell', 'Sell'],
    'stock' => ['products.php', 'box', 'Stock'],
    'money' => ['cash.php', 'wallet', 'Money'],
    'more'  => ['more.php', 'more', 'More'],
  ];
?>
<nav class="bottomnav" aria-label="Main">
  <?php foreach ($items as $k => [$href, $ic, $label]): ?>
    <a href="<?= $href ?>" class="<?= $nav === $k ? 'on' : '' ?>"<?= $nav === $k ? ' aria-current="page"' : '' ?>><?= icon($ic) ?><span><?= $label ?></span></a>
  <?php endforeach; ?>
</nav>
<?php endif; ?>
<script src="assets/app.js"></script>
<script src="assets/theme.js"></script>
<script src="assets/cinematic.js"></script>
<script src="assets/dramatic.js"></script>
<?php if (($nav ?? '') === 'home'): ?>
<link rel="stylesheet" href="assets/dashboard-charts.css">
<script src="assets/dashboard-charts.js"></script>
<?php endif; ?>
</body>
</html>
