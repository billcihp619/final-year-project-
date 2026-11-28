<?php
require __DIR__ . '/includes/init.php';
require_login();

/* Standard stock units receive a consistent icon and accent colour. */
$unitTypes = [
    'pcs'=>['Pieces','◫','#5b4ce6'], 'bag'=>['Bag','🛍️','#f79009'],
    'box'=>['Box','📦','#6172f3'], 'crate'=>['Crate','🧺','#12b76a'],
    'bottle'=>['Bottle','🧴','#0ba5ec'], 'carton'=>['Carton','🥛','#ee46bc'],
    'kg'=>['Kilogram','⚖️','#875bf7'], 'litre'=>['Litre','💧','#2e90fa'],
    'pack'=>['Pack','🧩','#15b79e'], 'roll'=>['Roll','🧻','#f04438'],
    'custom'=>['Other','🏷️','#667085']
];
function unit_key(string $unit, array $types): string { $key=mb_strtolower(trim($unit)); return isset($types[$key])?$key:'custom'; }
function unit_visual(string $unit, array $types): array { $key=unit_key($unit,$types); return [$types[$key][1],$types[$key][2],$key]; }

$errors = [];
$id = (int)($_GET['id'] ?? 0);
$p = $id ? row('SELECT * FROM products WHERE id=? AND user_id=?', [$id, $uid]) : null;
if ($id && !$p) redirect('products.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');
    if ($action === 'save') {
        $name = mb_substr(post('name'), 0, 120);
        $choice = post('unit_choice','pcs');
        $unit = $choice === 'custom' ? mb_substr(post('unit_custom'),0,20) : $choice;
        if (!isset($unitTypes[$choice])) $choice='custom';
        $unit = trim($unit) ?: 'pcs';
        $sell = max(0, num(post('sell_price')));
        $reorder = max(0, num(post('reorder_level')));
        if ($name === '') $errors[] = 'Enter the item name.';
        if (!$errors && $p) {
            q('UPDATE products SET name=?, unit=?, sell_price=?, reorder_level=? WHERE id=? AND user_id=?', [$name,$unit,$sell,$reorder,$id,$uid]);
            flash('Item updated.'); redirect('products.php');
        } elseif (!$errors) {
            $cost=max(0,num(post('cost'))); $qty=max(0,num(post('qty'))); $pdo=db(); $pdo->beginTransaction();
            q('INSERT INTO products (user_id,name,unit,qty,avg_cost,last_cost,cost_changed_at,sell_price,reorder_level) VALUES (?,?,?,?,?,?,?,?,?)',[$uid,$name,$unit,$qty,$cost,$cost,today(),$sell,$reorder]);
            $pid=last_id(); q('INSERT INTO price_history (user_id,product_id,cost,changed_on) VALUES (?,?,?,?)',[$uid,$pid,$cost,today()]);
            if($qty*$cost>0) q('INSERT INTO equity (user_id,entry_date,type,amount,account,note) VALUES (?,?,?,?,?,?)',[$uid,today(),'capital',round($qty*$cost,2),'none','Opening stock: '.$name]);
            $pdo->commit(); flash("$name added."); redirect(isset($_POST['again'])?'products.php?new=1':'products.php');
        }
    } elseif ($action==='loss'&&$p) {
        $lq=num(post('loss_qty'));
        if($lq<=0||$lq>(float)$p['qty'])$errors[]='Enter a quantity between 0 and '.qtyf($p['qty']).'.';
        else{$pdo=db();$pdo->beginTransaction();q('UPDATE products SET qty=qty-? WHERE id=?',[$lq,$id]);q('INSERT INTO expenses (user_id,expense_date,category,amount,account,note) VALUES (?,?,?,?,?,?)',[$uid,today(),'Stock loss',round($lq*$p['avg_cost'],2),'none',qtyf($lq).' '.$p['unit'].' '.$p['name'].': '.mb_substr(post('reason'),0,120)]);$pdo->commit();flash('Stock loss recorded.');redirect('products.php?id='.$id);}
    } elseif($action==='hide'&&$p){q('UPDATE products SET active=1-active WHERE id=?',[$id]);redirect('products.php');}
}

$isForm=isset($_GET['new'])||$p;
if(!$isForm){$list=rows('SELECT * FROM products WHERE user_id=? ORDER BY active DESC,name',[$uid]);$total=array_sum(array_map(fn($r)=>$r['qty']*$r['avg_cost'],$list));}
$title=$p?$p['name']:(isset($_GET['new'])?'Add item':'Stock');$back=$isForm?'products.php':'index.php';$nav='stock';
if(!$isForm)$actions='<a class="act" href="products.php?new=1">'.icon('plus').'Add</a>';
include __DIR__.'/includes/header.php';foreach($errors as$er)echo'<div class="flash err">'.e($er).'</div>';
$currentUnit=$p['unit']??'pcs';$currentKey=unit_key($currentUnit,$unitTypes);$currentVisual=$unitTypes[$currentKey];
?>
<?php if($isForm): ?>
<form method="post" class="card form">
  <?=csrf_field()?><input type="hidden" name="action" value="save">
  <div class="visual-form-head"><div class="visual-form-icon" data-unit-preview><?=e($currentVisual[1])?></div><div><h3 style="margin:0"><?=$p?'Edit product':'Create a visual product'?></h3><span class="small muted">Choose a unit icon so stock is faster to scan.</span></div></div>
  <label>Item name<input name="name" required maxlength="120" value="<?=e($p['name']??'')?>" placeholder="e.g. Rice 5kg bag"></label>
  <fieldset><legend>Product unit or package type</legend>
    <div class="unit-picker" data-unit-picker>
      <?php foreach($unitTypes as$key=>[$label,$glyph,$color]): ?>
      <label class="unit-option"><input type="radio" name="unit_choice" value="<?=e($key)?>" <?=$currentKey===$key?'checked':''?>><span class="unit-card"><span class="unit-glyph"><?=e($glyph)?></span><strong><?=e($label)?></strong></span></label>
      <?php endforeach; ?>
    </div>
    <div class="custom-unit-wrap <?=$currentKey==='custom'?'show':''?>" data-custom-unit-wrap><label>Custom unit<input name="unit_custom" maxlength="20" value="<?=$currentKey==='custom'?e($currentUnit):''?>" placeholder="e.g. tray, sachet, bundle"></label></div>
  </fieldset>
  <div class="row2"><label>Selling price (<?=CURRENCY?>)<input name="sell_price" type="number" step="0.01" min="0" required value="<?=e($p['sell_price']??'')?>"></label><label>Warn me at<input name="reorder_level" type="number" step="0.01" min="0" value="<?=e($p['reorder_level']??'5')?>"></label></div>
  <?php if(!$p): ?><div class="row2"><label>Cost price each (<?=CURRENCY?>)<input name="cost" type="number" step="0.01" min="0" required></label><label>Quantity in shop now<input name="qty" type="number" step="0.01" min="0" value="0"></label></div><?php else: ?><p class="small muted">In stock: <b><?=qtyf($p['qty'])?> <?=e($p['unit'])?></b> · Average cost <?=money($p['avg_cost'])?> · Latest cost <?=money($p['last_cost'])?>.</p><?php endif; ?>
  <div class="btns"><button class="btn primary" style="flex:1">Save product</button><?php if(!$p):?><button class="btn" name="again" value="1">Save & add another</button><?php endif;?></div>
</form>
<?php if($p): ?><form method="post" class="card form"><?=csrf_field()?><input type="hidden" name="action" value="loss"><h3>Damaged, expired or missing stock</h3><div class="row2"><label>Quantity lost<input name="loss_qty" type="number" step="0.01" min="0.01" max="<?=e($p['qty'])?>" required></label><label>Reason<input name="reason" maxlength="120" placeholder="e.g. expired"></label></div><button class="btn danger" data-confirm="Remove this stock and record it as a loss?">Record loss</button></form><form method="post" class="noprint"><?=csrf_field()?><input type="hidden" name="action" value="hide"><button class="btn small"><?=$p['active']?'Stop selling this item':'Sell this item again'?></button></form><?php endif; ?>
<?php else: ?>
<p class="muted small"><?=count($list)?> items · stock value <b><?=money($total)?></b></p><div class="searchbar"><input class="input" type="search" placeholder="Search products" data-filter="#plist"></div>
<div class="product-list" id="plist">
<?php foreach($list as$r):$low=$r['reorder_level']>0&&$r['qty']<=$r['reorder_level'];[$glyph,$color,$key]=unit_visual($r['unit'],$unitTypes);?>
<a class="product-card <?=$low?'is-low':''?>" style="--unit-color:<?=e($color)?>" href="products.php?id=<?=$r['id']?>" data-name="<?=e(mb_strtolower($r['name']))?>"><span class="stock-orbit"></span><div class="product-icon"><?=e($glyph)?></div><div class="product-meta"><b><?=e($r['name'])?> <?php if(!$r['active']):?><span class="badge">hidden</span><?php elseif($low):?><span class="badge red">low</span><?php endif;?></b><small>Cost <?=money($r['last_cost'])?> · Sells <?=money($r['sell_price'])?></small><span class="unit-chip"><?=e($glyph)?> <?=e($r['unit'])?></span></div><div class="product-stock"><b class="<?=$low?'red':''?>"><?=qtyf($r['qty'])?></b><small>in stock</small></div></a>
<?php endforeach;?><?php if(!$list):?><div class="empty">No products yet. Tap <b>Add</b> to create the first visual stock card.</div><?php endif;?></div>
<?php endif; ?>
<script src="assets/product-visuals.js"></script>
<?php include __DIR__.'/includes/footer.php'; ?>
