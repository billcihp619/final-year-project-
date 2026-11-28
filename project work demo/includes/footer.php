</main>
<?php if (empty($bare)):
  $items=['home'=>['index.php','home','Home'],'sell'=>['sales.php?new=1','sell','Sell'],'stock'=>['products.php','box','Stock'],'forecast'=>['forecast.php','trend','Outlook'],'more'=>['more.php','more','More']];
?>
<nav class="bottomnav" aria-label="Mobile navigation">
  <?php foreach($items as $k=>[$href,$ic,$label]): ?><a href="<?= $href ?>" class="<?= $nav===$k?'on':'' ?>"<?= $nav===$k?' aria-current="page"':'' ?>><?= icon($ic) ?><span><?= $label ?></span></a><?php endforeach; ?>
</nav>
<?php endif; ?>
<script src="assets/app.js"></script>
<script src="assets/theme-mode.js"></script>
<script src="assets/studio.js"></script>
<?php if ($nav === 'home'): ?><script src="assets/dashboard-charts.js"></script><?php endif; ?>
<?php if ($bare): ?><button class="icon-btn theme-toggle" type="button" data-theme-toggle aria-label="Change colour mode" style="position:fixed;right:16px;top:16px;z-index:50">☾</button><?php endif; ?>
</body>
</html>
