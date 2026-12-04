<?php
require_once 'includes/auth.php';
if (user()) redirect(dashboard_path(user()['role']));
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $s = db()->prepare('SELECT * FROM users WHERE email=?'); $s->execute([clean($_POST['email'] ?? '', 150)]); $row = $s->fetch();
    if ($row && password_verify($_POST['password'] ?? '', $row['password'])) {
        if (!$row['is_active']) { $error = 'This account is deactivated. Please contact the garage.'; }
        else {
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int)$row['id'], 'name' => $row['name'], 'email' => $row['email'], 'role' => $row['role']];
            redirect(dashboard_path($row['role']));
        }
    } else { $error = 'Incorrect email or password.'; }
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Log in | AutoFix</title><link rel="icon" href="assets/images/icon.svg"><link rel="stylesheet" href="assets/css/style.css"></head>
<body class="public"><div class="auth-box">
<a href="index.php"><img class="auth-logo" src="assets/images/logo.svg" alt="AutoFix"></a>
<h2>Log in</h2>
<?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
<?php if ($f = flash()): ?><div class="alert <?= e($f[1]) ?>"><?= e($f[0]) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?>
  <label>Email<input type="email" name="email" required autofocus></label>
  <label>Password<input type="password" name="password" required></label>
  <button class="btn" type="submit">Log in</button>
</form>
<p class="small">No account? <a href="register.php">Register as a customer</a></p>
<p class="small muted">Demo: admin@autofix.test, mechanic@autofix.test, customer@autofix.test. Password: Password@123</p>
</div></body></html>