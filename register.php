<?php
require_once 'includes/auth.php';
if (user()) redirect(dashboard_path(user()['role']));
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = clean($_POST['name'] ?? '', 100); $email = clean($_POST['email'] ?? '', 150); $phone = clean($_POST['phone'] ?? '', 30);
    $address = clean($_POST['address'] ?? ''); $pw = $_POST['password'] ?? '';
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Enter your name and a valid email.';
    elseif (strlen($pw) < 8) $error = 'Password must be at least 8 characters.';
    elseif ($pw !== ($_POST['password2'] ?? '')) $error = 'Passwords do not match.';
    else {
        $c = db()->prepare('SELECT COUNT(*) FROM users WHERE email=?'); $c->execute([$email]);
        if ($c->fetchColumn()) $error = 'That email is already registered.';
        else {
            $pdo = db(); $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO users (name,email,password,role) VALUES (?,?,?,"customer")')->execute([$name, $email, password_hash($pw, PASSWORD_DEFAULT)]);
            $uid = (int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO customers (user_id,phone,address) VALUES (?,?,?)')->execute([$uid, $phone, $address]);
            $pdo->commit();
            flash('Account created. You can log in now.');
            redirect('/login.php');
        }
    }
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Register | AutoFix</title><link rel="icon" href="assets/images/icon.svg"><link rel="stylesheet" href="assets/css/style.css"></head>
<body class="public"><div class="auth-box">
<a href="index.php"><img class="auth-logo" src="assets/images/logo.svg" alt="AutoFix"></a>
<h2>Create a customer account</h2>
<?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?>
  <label>Full name<input name="name" required value="<?= e($_POST['name'] ?? '') ?>"></label>
  <label>Email<input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"></label>
  <label>Phone<input name="phone" value="<?= e($_POST['phone'] ?? '') ?>"></label>
  <label>Address<input name="address" value="<?= e($_POST['address'] ?? '') ?>"></label>
  <label>Password (8+ characters)<input type="password" name="password" required></label>
  <label>Confirm password<input type="password" name="password2" required></label>
  <button class="btn" type="submit">Register</button>
</form>
<p class="small">Already registered? <a href="login.php">Log in</a></p>
</div></body></html>