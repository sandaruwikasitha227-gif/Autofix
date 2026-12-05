<?php
require_once 'includes/auth.php'; require_login();
$u = user();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'profile') {
        $name = clean($_POST['name'] ?? '', 100);
        if ($name === '') flash('Name cannot be empty.', 'err');
        else {
            db()->prepare('UPDATE users SET name=? WHERE id=?')->execute([$name, $u['id']]); $_SESSION['user']['name'] = $name;
            if ($u['role'] === 'customer') db()->prepare('UPDATE customers SET phone=?, address=? WHERE user_id=?')->execute([clean($_POST['phone'] ?? '', 30), clean($_POST['address'] ?? ''), $u['id']]);
            flash('Profile updated.');
        }
    } else {
        $s = db()->prepare('SELECT password FROM users WHERE id=?'); $s->execute([$u['id']]);
        if (!password_verify($_POST['current'] ?? '', $s->fetchColumn())) flash('Current password is wrong.', 'err');
        elseif (strlen($_POST['new'] ?? '') < 8) flash('New password must be at least 8 characters.', 'err');
        elseif ($_POST['new'] !== ($_POST['new2'] ?? '')) flash('New passwords do not match.', 'err');
        else { db()->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($_POST['new'], PASSWORD_DEFAULT), $u['id']]); flash('Password changed.'); }
    }
    redirect('/profile.php');
}
$c = null;
if ($u['role'] === 'customer') { $q = db()->prepare('SELECT * FROM customers WHERE user_id=?'); $q->execute([$u['id']]); $c = $q->fetch(); }
$page_title = 'My profile'; require 'includes/header.php'; ?>
<div class="grid2">
<form class="card" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="profile"><h3>Profile</h3>
  <label>Name<input name="name" value="<?= e($u['name']) ?>" required></label>
  <label>Email<input value="<?= e($u['email']) ?>" disabled></label>
  <?php if ($c): ?><label>Phone<input name="phone" value="<?= e($c['phone']) ?>"></label><label>Address<input name="address" value="<?= e($c['address']) ?>"></label><?php endif; ?>
  <button class="btn">Save</button></form>
<form class="card" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="password"><h3>Change password</h3>
  <label>Current password<input type="password" name="current" required></label>
  <label>New password<input type="password" name="new" required></label>
  <label>Confirm new password<input type="password" name="new2" required></label>
  <button class="btn">Change password</button></form>
</div>
<?php require 'includes/footer.php';