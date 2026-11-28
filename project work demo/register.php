<?php
require __DIR__ . '/includes/init.php';
if (uid() && user()) redirect('index.php');

$errors = [];
$f = ['name' => '', 'business' => '', 'phone' => '', 'opening_cash' => '', 'opening_momo' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($f as $k => $_) $f[$k] = post($k);
    $f['phone'] = norm_phone($f['phone']);
    $pw = (string)($_POST['password'] ?? '');
    if ($f['name'] === '') $errors[] = 'Enter your name.';
    if ($f['business'] === '') $errors[] = 'Enter your shop or business name.';
    if (strlen(preg_replace('/\D/', '', $f['phone'])) < 9) $errors[] = 'Enter a valid phone number.';
    if (strlen($pw) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($pw !== ($_POST['password2'] ?? '')) $errors[] = 'The two passwords do not match.';
    if (!$errors && val('SELECT id FROM users WHERE phone = ?', [$f['phone']])) $errors[] = 'An account with this phone number already exists.';

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        q('INSERT INTO users (name, business, phone, password_hash) VALUES (?,?,?,?)',
            [$f['name'], $f['business'], $f['phone'], password_hash($pw, PASSWORD_DEFAULT)]);
        $id = last_id();
        foreach (['cash' => num($f['opening_cash']), 'momo' => num($f['opening_momo'])] as $acc => $amt) {
            if ($amt > 0) {
                q('INSERT INTO equity (user_id, entry_date, type, amount, account, note) VALUES (?,?,?,?,?,?)',
                    [$id, today(), 'capital', $amt, $acc, 'Opening balance']);
                move_money($id, today(), $acc, $amt, 'capital', last_id(), 'Opening balance');
            }
        }
        $pdo->commit();
        session_regenerate_id(true);
        $_SESSION['uid'] = $id;
        flash('Welcome! Next, add the goods you sell under Stock.');
        redirect('index.php');
    }
}
$title = 'Create account';
$bare = true;
include __DIR__ . '/includes/header.php';
?>
<div class="auth">
  <div class="brand">
    <div class="logo"><?= icon('shop') ?></div>
    <h1>Create your account</h1>
    <p>Takes one minute. Your records stay private.</p>
  </div>
  <form method="post" class="card form">
    <?= csrf_field() ?>
    <?php foreach ($errors as $er): ?><div class="flash err"><?= e($er) ?></div><?php endforeach; ?>
    <label>Your name<input name="name" required value="<?= e($f['name']) ?>" autocomplete="name"></label>
    <label>Shop / business name<input name="business" required value="<?= e($f['business']) ?>" placeholder="e.g. Auntie Ama Provisions"></label>
    <label>Phone number<input name="phone" type="tel" inputmode="tel" required value="<?= e($f['phone']) ?>" autocomplete="tel"></label>
    <div class="row2">
      <label>Password<input name="password" type="password" minlength="6" required autocomplete="new-password"></label>
      <label>Repeat password<input name="password2" type="password" minlength="6" required autocomplete="new-password"></label>
    </div>
    <fieldset>
      <legend>Money you have for the business today</legend>
      <div class="row2">
        <label>Cash (<?= CURRENCY ?>)<input name="opening_cash" type="number" step="0.01" min="0" inputmode="decimal" value="<?= e($f['opening_cash']) ?>" placeholder="0.00"></label>
        <label>Mobile Money (<?= CURRENCY ?>)<input name="opening_momo" type="number" step="0.01" min="0" inputmode="decimal" value="<?= e($f['opening_momo']) ?>" placeholder="0.00"></label>
      </div>
    </fieldset>
    <button class="btn primary block">Create account</button>
  </form>
  <p class="center muted">Already have an account? <a href="login.php">Log in</a></p>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
