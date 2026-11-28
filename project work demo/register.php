<?php
require __DIR__.'/includes/init.php';
if(uid()&&user())redirect('index.php');
$errors=[];$f=['name'=>'','business'=>'','phone_local'=>'','opening_cash'=>'','opening_momo'=>''];
if($_SERVER['REQUEST_METHOD']==='POST'){
 foreach($f as $k=>$_)$f[$k]=post($k);
 $phone=norm_phone($f['phone_local']);$pw=(string)($_POST['password']??'');
 if(!valid_person_name($f['name']))$errors[]='Name must use letters, spaces, apostrophes or hyphens only.';
 if(!valid_business_name($f['business']))$errors[]='Enter a valid business name using letters and numbers.';
 if($phone==='')$errors[]='Enter the 9 digits after +233, without the leading zero.';
 if(strlen($pw)<8||!preg_match('/[A-Za-z]/',$pw)||!preg_match('/\d/',$pw))$errors[]='Password must be at least 8 characters and include a letter and a number.';
 if($pw!==($_POST['password2']??''))$errors[]='The two passwords do not match.';
 if(!$errors&&val('SELECT id FROM users WHERE phone=?',[$phone]))$errors[]='An account with this phone number already exists.';
 if(!$errors){$pdo=db();$pdo->beginTransaction();q('INSERT INTO users(name,business,phone,password_hash)VALUES(?,?,?,?)',[$f['name'],$f['business'],$phone,password_hash($pw,PASSWORD_DEFAULT)]);$id=last_id();foreach(['cash'=>num($f['opening_cash']),'momo'=>num($f['opening_momo'])]as$acc=>$amt){if($amt>0){q('INSERT INTO equity(user_id,entry_date,type,amount,account,note)VALUES(?,?,?,?,?,?)',[$id,today(),'capital',$amt,$acc,'Opening balance']);move_money($id,today(),$acc,$amt,'capital',last_id(),'Opening balance');}}$pdo->commit();session_regenerate_id(true);$_SESSION['uid']=$id;flash('Welcome! Next, add the goods you sell under Stock.');redirect('index.php');}
}
$title='Create account';$bare=true;include __DIR__.'/includes/header.php';?>
<div class="auth"><div class="brand"><div class="logo"><?=icon('shop')?></div><h1>Create your account</h1><p>Secure working-capital tools for SMEs.</p></div>
<form method="post" class="card form"><?=csrf_field()?><?php foreach($errors as$er):?><div class="flash err"><?=e($er)?></div><?php endforeach;?>
<label>Your name<input name="name" required minlength="2" maxlength="100" pattern="[A-Za-zÀ-ÖØ-öø-ÿ .'-]+" value="<?=e($f['name'])?>" autocomplete="name" placeholder="e.g. Ama Mensah"></label>
<label>Business name<input name="business" required maxlength="120" value="<?=e($f['business'])?>" placeholder="e.g. Ama Trading Enterprise"></label>
<label>Ghana phone number<div class="phone-field"><span>+233</span><input name="phone_local" type="tel" inputmode="numeric" pattern="[0-9]{9}" minlength="9" maxlength="9" required value="<?=e($f['phone_local'])?>" autocomplete="tel-national" placeholder="241234567"></div><small class="hint">Enter exactly 9 digits after +233. Do not start with 0.</small></label>
<div class="row2"><label>Password<input name="password" type="password" minlength="8" pattern="(?=.*[A-Za-z])(?=.*[0-9]).{8,}" required autocomplete="new-password"><span class="hint">8+ characters with a letter and number.</span></label><label>Repeat password<input name="password2" type="password" minlength="8" required autocomplete="new-password"></label></div>
<fieldset><legend>Opening business money</legend><div class="row2"><label>Cash (<?=CURRENCY?>)<input name="opening_cash" type="number" step="0.01" min="0" value="<?=e($f['opening_cash'])?>" placeholder="0.00"></label><label>Mobile Money (<?=CURRENCY?>)<input name="opening_momo" type="number" step="0.01" min="0" value="<?=e($f['opening_momo'])?>" placeholder="0.00"></label></div></fieldset>
<button class="btn primary block">Create account</button></form><p class="center muted">Already registered? <a href="login.php">Log in</a></p></div><?php include __DIR__.'/includes/footer.php';?>
