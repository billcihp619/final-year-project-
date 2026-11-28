<?php
require __DIR__ . '/includes/init.php';
if (uid() && user()) redirect('index.php');

$err = '';
$phone = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = norm_phone(post('phone'));
    $u = row('SELECT * FROM users WHERE phone = ?', [$phone]);
    if ($u && password_verify((string)($_POST['password'] ?? ''), $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$u['id'];
        redirect('index.php');
    }
    $err = 'Wrong phone number or password.';
}
$title = 'Log in';
$bare = true;
include __DIR__ . '/includes/header.php';
?>
<div class="auth">
  <div class="brand">
    <div class="logo"><?= icon('shop') ?></div>
    <h1><?= APP_NAME ?></h1>
    <p><?= APP_TAGLINE ?> for small shops</p>
  </div>
  <form method="post" class="card form">
    <?= csrf_field() ?>
    <?php if ($err): ?><div class="flash err"><?= e($err) ?></div><?php endif; ?>
    <label>Phone number<input name="phone" type="tel" inputmode="tel" autocomplete="username" required value="<?= e($phone) ?>" placeholder="024 000 0000"></label>
    <label>Password<input name="password" type="password" autocomplete="current-password" required></label>
    <button class="btn primary block">Log in</button>
  </form>
  <p class="center muted">New here? <a href="register.php">Create an account</a></p>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
