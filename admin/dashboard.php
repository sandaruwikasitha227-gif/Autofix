<?php
require_once __DIR__ . '/../includes/auth.php'; require_role('admin');
$pdo = db();
$n = fn($sql) => (int)$pdo->query($sql)->fetchColumn();
$stats = [
 ['Customers', $n("SELECT COUNT(*) FROM customers")], ['Vehicles', $n("SELECT COUNT(*) FROM vehicles")],
 ['Appointments today', $n("SELECT COUNT(*) FROM appointments WHERE appt_date=CURDATE() AND status IN ('Pending','Approved')")],
 ['Awaiting approval', $n("SELECT COUNT(*) FROM appointments WHERE status IN ('Pending','Cancel Requested')")],
 ['Active jobs', $n("SELECT COUNT(*) FROM job_cards WHERE status NOT IN ('Completed','Delivered')")],
 ['Ready to invoice', $n("SELECT COUNT(*) FROM job_cards j LEFT JOIN invoices i ON i.job_card_id=j.id WHERE j.status IN ('Completed','Delivered') AND i.id IS NULL")],
 ['Low stock parts', $n("SELECT COUNT(*) FROM parts WHERE quantity<=reorder_level")], ['Unpaid invoices', $n("SELECT COUNT(*) FROM invoices WHERE payment_status='Unpaid'")],
];
$upcoming = $pdo->query("SELECT a.*, v.registration_no, v.make, v.model, u.name AS customer FROM appointments a JOIN vehicles v ON v.id=a.vehicle_id JOIN customers c ON c.id=v.customer_id JOIN users u ON u.id=c.user_id
  WHERE a.status IN ('Pending','Approved','Cancel Requested') AND a.appt_date>=CURDATE() ORDER BY a.appt_date, a.appt_time LIMIT 10")->fetchAll();
$low = $pdo->query('SELECT * FROM parts WHERE quantity<=reorder_level ORDER BY quantity LIMIT 8')->fetchAll();
$page_title = 'Dashboard'; require __DIR__ . '/../includes/header.php'; ?>
<div class="stats"><?php foreach ($stats as [$label, $val]): ?><div class="stat"><b><?= $val ?></b><span><?= e($label) ?></span></div><?php endforeach; ?></div>
<div class="grid2">
<div class="card"><h3>Upcoming appointments</h3><div class="table-wrap"><table><tr><th>When</th><th>Customer</th><th>Vehicle</th><th>Urgency</th><th>Status</th></tr>
<?php foreach ($upcoming as $a): ?><tr><td><?= e($a['appt_date'] . ' ' . substr($a['appt_time'], 0, 5)) ?></td><td><?= e($a['customer']) ?></td><td><?= e($a['registration_no']) ?></td><td><?= $a['urgency'] ? badge($a['urgency']) : '' ?></td><td><?= badge($a['status']) ?></td></tr>
<?php endforeach; if (!$upcoming): ?><tr><td colspan="5" class="muted">Nothing scheduled.</td></tr><?php endif; ?></table></div>
<p><a class="btn small" href="appointments.php">Manage appointments</a></p></div>
<div class="card"><h3>Low stock</h3><?php if (!$low): ?><p class="muted">All parts are above their reorder level.</p><?php else: ?><div class="table-wrap"><table><tr><th>Part</th><th>In stock</th><th>Reorder at</th></tr>
<?php foreach ($low as $p): ?><tr><td><?= e($p['part_name']) ?></td><td><?= (int)$p['quantity'] ?></td><td><?= (int)$p['reorder_level'] ?></td></tr><?php endforeach; ?></table></div><?php endif; ?>
<p><a class="btn small" href="inventory.php">Open inventory</a></p></div></div>
<?php require __DIR__ . '/../includes/footer.php';