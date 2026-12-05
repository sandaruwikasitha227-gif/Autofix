<?php
require_once __DIR__ . '/../includes/auth.php'; require_role('customer');
$cid = customer_id(); $pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $s = $pdo->prepare("UPDATE appointments a JOIN vehicles v ON v.id=a.vehicle_id SET a.status='Cancel Requested' WHERE a.id=? AND v.customer_id=? AND a.status IN ('Pending','Approved')");
    $s->execute([(int)$_POST['id'], $cid]);
    if ($s->rowCount()) { notify_role('admin', user()['name'] . ' asked to cancel an appointment.', '/admin/appointments.php'); flash('Cancellation requested.'); }
    redirect('/customer/my_appointments.php');
}
$q = $pdo->prepare('SELECT a.*, v.registration_no, v.make, v.model, u.name AS mech FROM appointments a JOIN vehicles v ON v.id=a.vehicle_id LEFT JOIN mechanics m ON m.id=a.mechanic_id LEFT JOIN users u ON u.id=m.user_id WHERE v.customer_id=? ORDER BY a.appt_date DESC, a.id DESC');
$q->execute([$cid]); $rows = $q->fetchAll();
$page_title = 'My appointments'; require __DIR__ . '/../includes/header.php'; ?>
<div class="card"><div class="table-wrap"><table><tr><th>Date</th><th>Vehicle</th><th>Service</th><th>Problem</th><th>Urgency</th><th>Mechanic</th><th>Status</th><th></th></tr>
<?php foreach ($rows as $a): ?><tr><td><?= e($a['appt_date'] . ' ' . substr($a['appt_time'], 0, 5)) ?></td><td><?= e($a['registration_no']) ?></td><td><?= e($a['service_category']) ?></td>
<td><?= e(mb_strimwidth($a['problem'] ?? '', 0, 80, '...')) ?></td><td><?= $a['urgency'] ? badge($a['urgency']) : '' ?></td><td><?= e($a['mech'] ?? '-') ?></td><td><?= badge($a['status']) ?></td>
<td><?php if (in_array($a['status'], ['Pending','Approved'], true)): ?><form method="post" data-confirm="Request cancellation?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $a['id'] ?>"><button class="small red">Request cancel</button></form><?php endif; ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="8" class="muted">No appointments yet.</td></tr><?php endif; ?></table></div></div>
<?php require __DIR__ . '/../includes/footer.php';