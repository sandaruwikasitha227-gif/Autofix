<?php
require_once __DIR__ . '/../includes/auth.php'; require_role('customer');
$cid = customer_id(); $pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $act = $_POST['action'] ?? '';
    if ($act === 'save') {
        $reg = strtoupper(clean($_POST['registration_no'] ?? '', 20)); $make = clean($_POST['make'] ?? '', 50); $model = clean($_POST['model'] ?? '', 50);
        $year = (int)($_POST['year'] ?? 0); $engine = clean($_POST['engine_type'] ?? '', 40); $mileage = max(0, (int)($_POST['mileage'] ?? 0)); $id = (int)($_POST['id'] ?? 0);
        if ($reg === '' || $make === '' || $model === '') flash('Registration number, make and model are required.', 'err');
        elseif ($year && ($year < 1950 || $year > (int)date('Y') + 1)) flash('Enter a valid year.', 'err');
        else {
            try {
                if ($id) { $pdo->prepare('UPDATE vehicles SET registration_no=?,make=?,model=?,year=?,engine_type=?,mileage=? WHERE id=? AND customer_id=?')->execute([$reg,$make,$model,$year ?: null,$engine,$mileage,$id,$cid]); flash('Vehicle updated.'); }
                else { $pdo->prepare('INSERT INTO vehicles (customer_id,registration_no,make,model,year,engine_type,mileage) VALUES (?,?,?,?,?,?,?)')->execute([$cid,$reg,$make,$model,$year ?: null,$engine,$mileage]); flash('Vehicle added.'); }
            } catch (PDOException $ex) { flash('That registration number already exists.', 'err'); }
        }
    } elseif ($act === 'delete') {
        $pdo->prepare('DELETE FROM vehicles WHERE id=? AND customer_id=?')->execute([(int)$_POST['id'], $cid]); flash('Vehicle deleted.');
    }
    redirect('/customer/my_vehicles.php');
}
$edit = null;
if (isset($_GET['edit'])) { $s = $pdo->prepare('SELECT * FROM vehicles WHERE id=? AND customer_id=?'); $s->execute([(int)$_GET['edit'], $cid]); $edit = $s->fetch() ?: null; }
$list = $pdo->prepare('SELECT * FROM vehicles WHERE customer_id=? ORDER BY id DESC'); $list->execute([$cid]); $list = $list->fetchAll();
$page_title = 'My vehicles'; require __DIR__ . '/../includes/header.php'; ?>
<div class="grid2">
<form class="card" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
<h3><?= $edit ? 'Edit vehicle' : 'Add a vehicle' ?></h3>
<label>Registration number<input name="registration_no" required value="<?= e($edit['registration_no'] ?? '') ?>"></label>
<div class="inline"><label>Make<input name="make" required value="<?= e($edit['make'] ?? '') ?>"></label><label>Model<input name="model" required value="<?= e($edit['model'] ?? '') ?>"></label></div>
<div class="inline"><label>Year<input type="number" name="year" value="<?= e($edit['year'] ?? '') ?>"></label><label>Engine type<input name="engine_type" placeholder="1.8L Petrol" value="<?= e($edit['engine_type'] ?? '') ?>"></label><label>Mileage (km)<input type="number" name="mileage" value="<?= e($edit['mileage'] ?? '') ?>"></label></div>
<button class="btn"><?= $edit ? 'Save changes' : 'Add vehicle' ?></button> <?php if ($edit): ?><a class="btn ghost" href="my_vehicles.php">Cancel</a><?php endif; ?></form>
<div class="card"><h3>My vehicles</h3><div class="table-wrap"><table><tr><th>Reg. no</th><th>Vehicle</th><th>Engine</th><th>Mileage</th><th></th></tr>
<?php foreach ($list as $v): ?><tr><td><?= e($v['registration_no']) ?></td><td><?= e($v['make'] . ' ' . $v['model'] . ' ' . $v['year']) ?></td><td><?= e($v['engine_type']) ?></td><td><?= number_format((int)$v['mileage']) ?> km</td>
<td><a class="btn small ghost" href="?edit=<?= $v['id'] ?>">Edit</a>
<form method="post" style="display:inline" data-confirm="Delete this vehicle and its history?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $v['id'] ?>"><button class="small red">Delete</button></form></td></tr>
<?php endforeach; if (!$list): ?><tr><td colspan="5" class="muted">No vehicles yet. Add your first one.</td></tr><?php endif; ?></table></div></div></div>
<?php require __DIR__ . '/../includes/footer.php';