<?php
require __DIR__.'/includes/init.php';
if(uid()&&user())redirect('index.php');
$err='';$phoneLocal='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $phoneLocal=post('phone_local');$phone=norm_phone($phoneLocal);$u=$phone?row('SELECT * FROM users WHERE phone=?',[$phone]):null;
 if(!$u&&$phone){$legacy='0'.substr($phone,4);$u=row('SELECT * FROM users WHERE phone=?',[$legacy]);}
 if($u&&password_verify((string)($_POST['password']??''),$u['password_hash'])){session_regenerate_id(true);$_SESSION['uid']=(int)$u['id'];redirect('index.php');}
 $err=$phone===''?'Enter exactly 9 digits after +233.':'Wrong phone number or password.';
}
$title='Log in';$bare=true;include __DIR__.'/includes/header.php';?>
<div class="auth"><div class="brand"><div class="logo"><?=icon('shop')?></div><h1><?=APP_NAME?></h1><p><?=APP_TAGLINE?></p></div><form method="post" class="card form"><?=csrf_field()?><?php if($err):?><div class="flash err"><?=e($err)?></div><?php endif;?>
<label>Ghana phone number<div class="phone-field"><span>+233</span><input name="phone_local" type="tel" inputmode="numeric" pattern="[0-9]{9}" minlength="9" maxlength="9" required value="<?=e($phoneLocal)?>" autocomplete="username" placeholder="241234567"></div></label>
<label>Password<input name="password" type="password" minlength="8" required autocomplete="current-password"></label><button class="btn primary block">Log in</button></form><p class="center muted">New here? <a href="register.php">Create an account</a></p></div><?php include __DIR__.'/includes/footer.php';?>
