<?php
require_once __DIR__ . '/../includes/auth.php'; require_role('admin');
$pdo = db(); $me = user()['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $act = $_POST['action'] ?? '';
    if ($act === 'create') {
        $name = clean($_POST['name'] ?? '', 100); $email = clean($_POST['email'] ?? '', 150); $role = $_POST['role'] ?? ''; $pw = $_POST['password'] ?? '';
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($role, ['admin', 'mechanic', 'customer'], true)) flash('Enter a name, a valid email and a role.', 'err');
        elseif (strlen($pw) < 8) flash('Password must be at least 8 characters.', 'err');
        else {
            $c = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email=?'); $c->execute([$email]);
            if ($c->fetchColumn()) flash('That email is already used.', 'err');
            else {
                $pdo->beginTransaction();
                $pdo->prepare('INSERT INTO users (name,email,password,role) VALUES (?,?,?,?)')->execute([$name, $email, password_hash($pw, PASSWORD_DEFAULT), $role]);
                $uid = (int)$pdo->lastInsertId();
                if ($role === 'mechanic') $pdo->prepare('INSERT INTO mechanics (user_id,specialization) VALUES (?,?)')->execute([$uid, clean($_POST['extra'] ?? '', 100)]);
                if ($role === 'customer') $pdo->prepare('INSERT INTO customers (user_id,phone) VALUES (?,?)')->execute([$uid, clean($_POST['extra'] ?? '', 30)]);
                $pdo->commit(); flash(ucfirst($role) . ' account created.');
            }
        }
    }
    if ($act === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === $me) flash('You cannot deactivate your own account.', 'err');
        else { $pdo->prepare('UPDATE users SET is_active = 1 - is_active WHERE id=?')->execute([$id]); flash('Account status changed.'); }
    }
    if ($act === 'reset') {
        $pw = $_POST['password'] ?? '';
        if (strlen($pw) < 8) flash('New password must be at least 8 characters.', 'err');
        else { $pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($pw, PASSWORD_DEFAULT), (int)$_POST['id']]); flash('Password reset.'); }
    }
    redirect('/admin/users.php' . (isset($_GET['role']) ? '?role=' . urlencode($_GET['role']) : ''));
}
$filter = $_GET['role'] ?? '';
$sql = 'SELECT u.*, m.specialization, c.phone FROM users u LEFT JOIN mechanics m ON m.user_id=u.id LEFT JOIN customers c ON c.user_id=u.id';
$args = [];
if (in_array($filter, ['admin', 'mechanic', 'customer'], true)) { $sql .= ' WHERE u.role=?'; $args[] = $filter; }
$q = $pdo->prepare($sql . ' ORDER BY u.role, u.name'); $q->execute($args); $users = $q->fetchAll();
$page_title = 'Users'; require __DIR__ . '/../includes/header.php'; ?>
<div class="grid2">
<form class="card" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="create"><h3>Create an account</h3>
<label>Full name<input name="name" required></label><label>Email<input type="email" name="email" required></label>
<div class="inline"><label>Role<select name="role"><option value="mechanic">Mechanic</option><option value="customer">Customer</option><option value="admin">Admin</option></select></label>
<label>Specialization or phone<input name="extra" placeholder="Engine and electrical"></label></div>
<label>Temporary password (8+ characters)<input type="password" name="password" required></label><button class="btn">Create account</button></form>
<div class="card"><h3>Filter</h3><p><a class="btn small <?= $filter === '' ? '' : 'ghost' ?>" href="users.php">All</a>
<?php foreach (['admin', 'mechanic', 'customer'] as $r): ?> <a class="btn small <?= $filter === $r ? '' : 'ghost' ?>" href="?role=<?= $r ?>"><?= ucfirst($r) ?>s</a><?php endforeach; ?></p>
<p class="muted small">Deactivated users cannot log in. Mechanics are created here by the admin; customers can also register themselves.</p></div></div>
<div class="card"><div class="table-wrap"><table><tr><th>Name</th><th>Email</th><th>Role</th><th>Details</th><th>Status</th><th>Actions</th></tr>
<?php foreach ($users as $u): ?><tr><td><?= e($u['name']) ?></td><td><?= e($u['email']) ?></td><td><?= e($u['role']) ?></td><td><?= e($u['specialization'] ?: $u['phone'] ?: '') ?></td>
<td><?= $u['is_active'] ? badge('Approved') : badge('Rejected') ?></td>
<td class="inline"><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="small ghost btn"><?= $u['is_active'] ? 'Deactivate' : 'Activate' ?></button></form>
<form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="reset"><input type="hidden" name="id" value="<?= $u['id'] ?>"><input type="password" name="password" placeholder="New password" style="width:130px;margin:0" required><button class="small btn">Reset</button></form></td></tr>
<?php endforeach; ?></table></div></div>
<?php require __DIR__ . '/../includes/footer.php';