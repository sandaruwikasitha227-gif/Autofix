<?php
require_once __DIR__ . '/../includes/auth.php'; require_role('customer');
$cid = customer_id(); $pdo = db();
$veh = $pdo->prepare('SELECT * FROM vehicles WHERE customer_id=?'); $veh->execute([$cid]); $veh = $veh->fetchAll();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $vid = (int)($_POST['vehicle_id'] ?? 0); $cat = $_POST['service_category'] ?? ''; $date = $_POST['appt_date'] ?? ''; $time = $_POST['appt_time'] ?? ''; $problem = clean($_POST['problem'] ?? '', 1000);
    $own = $pdo->prepare('SELECT COUNT(*) FROM vehicles WHERE id=? AND customer_id=?'); $own->execute([$vid, $cid]);
    if (!$own->fetchColumn()) flash('Choose one of your vehicles.', 'err');
    elseif (!in_array($cat, SERVICE_CATEGORIES, true)) flash('Choose a service category.', 'err');
    elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date < date('Y-m-d')) flash('Choose a date from today onwards.', 'err');
    elseif (!preg_match('/^\d{2}:\d{2}$/', $time)) flash('Choose a time.', 'err');
    else {
        $pdo->prepare('INSERT INTO appointments (vehicle_id,service_category,appt_date,appt_time,problem) VALUES (?,?,?,?,?)')->execute([$vid, $cat, $date, $time, $problem]);
        notify_role('admin', 'New appointment request from ' . user()['name'], '/admin/appointments.php');
        flash('Appointment requested. The garage will confirm it soon.'); redirect('/customer/my_appointments.php');
    }
}
$page_title = 'Book an appointment'; require __DIR__ . '/../includes/header.php'; ?>
<?php if (!$veh): ?><div class="alert warn">Add a vehicle first on the <a href="my_vehicles.php">My vehicles</a> page.</div><?php else: ?>
<form class="card" method="post" style="max-width:640px"><?= csrf_field() ?>
<label>Vehicle<select name="vehicle_id"><?php foreach ($veh as $v): ?><option value="<?= $v['id'] ?>"><?= e($v['registration_no'] . ' - ' . $v['make'] . ' ' . $v['model']) ?></option><?php endforeach; ?></select></label>
<label>Service category<select name="service_category"><?php foreach (SERVICE_CATEGORIES as $c): ?><option><?= e($c) ?></option><?php endforeach; ?></select></label>
<div class="inline"><label>Preferred date<input type="date" name="appt_date" min="<?= date('Y-m-d') ?>" required></label><label>Preferred time<input type="time" name="appt_time" value="09:00" required></label></div>
<label>Describe the problem<textarea name="problem" maxlength="1000" placeholder="What is the car doing? When does it happen?"></textarea></label>
<button class="btn">Request appointment</button> <a class="btn ghost" href="report_problem.php">Use AI to describe it instead</a></form>
<?php endif; require __DIR__ . '/../includes/footer.php';