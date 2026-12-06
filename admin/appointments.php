<?php
require_once __DIR__ . '/../includes/auth.php'; require_role('admin');
$pdo = db();
function appt_info(PDO $pdo, int $id): ?array {
    $s = $pdo->prepare('SELECT a.*, v.registration_no, c.user_id AS customer_user FROM appointments a JOIN vehicles v ON v.id=a.vehicle_id JOIN customers c ON c.id=v.customer_id WHERE a.id=?');
    $s->execute([$id]); return $s->fetch() ?: null;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $act = $_POST['action'] ?? ''; $a = appt_info($pdo, (int)($_POST['id'] ?? 0));
    if (!$a) { flash('Appointment not found.', 'err'); redirect('/admin/appointments.php'); }
    if ($act === 'approve') {
        $mid = (int)($_POST['mechanic_id'] ?? 0); $date = $_POST['appt_date'] ?? ''; $time = $_POST['appt_time'] ?? '';
        $mech = $pdo->prepare('SELECT user_id FROM mechanics WHERE id=?'); $mech->execute([$mid]); $mechUser = $mech->fetchColumn();
        if (!$mechUser) flash('Choose a mechanic to assign.', 'err');
        elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}/', $time)) flash('Check the date and time.', 'err');
        else {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE appointments SET status='Approved', mechanic_id=?, appt_date=?, appt_time=? WHERE id=?")->execute([$mid, $date, $time, $a['id']]);
            $j = $pdo->prepare('SELECT id FROM job_cards WHERE appointment_id=?'); $j->execute([$a['id']]); $jid = $j->fetchColumn();
            if ($jid) $pdo->prepare("UPDATE job_cards SET mechanic_id=?, status=IF(status='Pending','Assigned',status) WHERE id=?")->execute([$mid, $jid]);
            else {
                $pdo->prepare('INSERT INTO job_cards (job_no,vehicle_id,mechanic_id,appointment_id,complaint_id,complaint,status) VALUES (?,?,?,?,?,?,"Assigned")')
                    ->execute([next_number('JC', 'job_cards', 'job_no'), $a['vehicle_id'], $mid, $a['id'], $a['complaint_id'], $a['problem'] ?: $a['service_category']]);
                $jid = $pdo->lastInsertId();
            }
            $pdo->commit();
            notify((int)$a['customer_user'], "Your appointment for {$a['registration_no']} on $date at " . substr($time, 0, 5) . ' was approved.', '/customer/my_appointments.php');
            notify((int)$mechUser, "New job assigned for {$a['registration_no']} on $date.", '/job.php?id=' . $jid);
            flash('Appointment approved, mechanic assigned and job card created.');
        }
    }
    if ($act === 'reject') {
        $pdo->prepare("UPDATE appointments SET status='Rejected' WHERE id=?")->execute([$a['id']]);
        notify((int)$a['customer_user'], "Your appointment request for {$a['registration_no']} could not be accepted. Please contact the garage.", '/customer/my_appointments.php'); flash('Appointment rejected.');
    }
    if ($act === 'cancel') {
        $pdo->prepare("UPDATE appointments SET status='Cancelled' WHERE id=?")->execute([$a['id']]);
        notify((int)$a['customer_user'], "Your appointment for {$a['registration_no']} was cancelled.", '/customer/my_appointments.php'); flash('Appointment cancelled.');
    }
    if ($act === 'keep') {
        $pdo->prepare("UPDATE appointments SET status='Approved' WHERE id=?")->execute([$a['id']]); flash('Cancellation request declined; appointment stays approved.');
    }
    redirect('/admin/appointments.php' . (!empty($_GET['status']) ? '?status=' . urlencode($_GET['status']) : ''));
}
$status = $_GET['status'] ?? '';
$sql = 'SELECT a.*, v.registration_no, v.make, v.model, u.name AS customer, mu.name AS mechanic FROM appointments a JOIN vehicles v ON v.id=a.vehicle_id JOIN customers c ON c.id=v.customer_id JOIN users u ON u.id=c.user_id LEFT JOIN mechanics m ON m.id=a.mechanic_id LEFT JOIN users mu ON mu.id=m.user_id';
$args = [];
if ($status !== '') { $sql .= ' WHERE a.status=?'; $args[] = $status; }
$q = $pdo->prepare($sql . ' ORDER BY FIELD(a.status,"Pending","Cancel Requested","Approved","Completed","Rejected","Cancelled"), a.appt_date, a.appt_time'); $q->execute($args); $rows = $q->fetchAll();
$mechs = $pdo->query('SELECT m.id, u.name FROM mechanics m JOIN users u ON u.id=m.user_id WHERE u.is_active=1 ORDER BY u.name')->fetchAll();
$page_title = 'Appointments'; require __DIR__ . '/../includes/header.php'; ?>
<p><a class="btn small <?= $status === '' ? '' : 'ghost' ?>" href="appointments.php">All</a>
<?php foreach (['Pending', 'Cancel Requested', 'Approved', 'Completed', 'Rejected', 'Cancelled'] as $s): ?> <a class="btn small <?= $status === $s ? '' : 'ghost' ?>" href="?status=<?= urlencode($s) ?>"><?= e($s) ?></a><?php endforeach; ?></p>
<div class="card"><div class="table-wrap"><table><tr><th>When</th><th>Customer / vehicle</th><th>Service and problem</th><th>Urgency</th><th>Mechanic</th><th>Status</th><th>Actions</th></tr>
<?php foreach ($rows as $a): ?><tr>
<td><?= e($a['appt_date']) ?><br><?= e(substr($a['appt_time'], 0, 5)) ?></td>
<td><?= e($a['customer']) ?><br><span class="small muted"><?= e($a['registration_no'] . ' ' . $a['make'] . ' ' . $a['model']) ?></span></td>
<td><b><?= e($a['service_category']) ?></b><br><span class="small"><?= e(mb_strimwidth($a['problem'] ?? '', 0, 110, '...')) ?></span></td>
<td><?= $a['urgency'] ? badge($a['urgency']) : '' ?></td><td><?= e($a['mechanic'] ?? '-') ?></td><td><?= badge($a['status']) ?></td>
<td><?php if (in_array($a['status'], ['Pending', 'Approved'], true)): ?>
<form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="approve"><input type="hidden" name="id" value="<?= $a['id'] ?>">
<select name="mechanic_id" required style="width:130px;margin:0"><option value="">Mechanic</option><?php foreach ($mechs as $m): ?><option value="<?= $m['id'] ?>" <?= (int)$m['id'] === (int)$a['mechanic_id'] ? 'selected' : '' ?>><?= e($m['name']) ?></option><?php endforeach; ?></select>
<input type="date" name="appt_date" value="<?= e($a['appt_date']) ?>" style="width:140px;margin:0"><input type="time" name="appt_time" value="<?= e(substr($a['appt_time'], 0, 5)) ?>" style="width:100px;margin:0">
<button class="small btn"><?= $a['status'] === 'Pending' ? 'Approve' : 'Update' ?></button></form>
<form method="post" style="margin-top:4px" data-confirm="Reject this appointment?"><?= csrf_field() ?><input type="hidden" name="action" value="reject"><input type="hidden" name="id" value="<?= $a['id'] ?>"><button class="small red">Reject</button></form>
<?php elseif ($a['status'] === 'Cancel Requested'): ?>
<form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $a['id'] ?>"><button class="small red" name="action" value="cancel">Confirm cancel</button> <button class="small ghost btn" name="action" value="keep">Keep</button></form>
<?php endif; ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="7" class="muted">No appointments found.</td></tr><?php endif; ?></table></div></div>
<?php require __DIR__ . '/../includes/footer.php';