<?php
require_once __DIR__ . '/../includes/auth.php'; require_role('customer');
$cid = customer_id(); $pdo = db();
$cnt = function($sql) use ($pdo, $cid){ $s = $pdo->prepare($sql); $s->execute([$cid]); return (int)$s->fetchColumn(); };
$vehicles = $cnt('SELECT COUNT(*) FROM vehicles WHERE customer_id=?');
$upcoming = $cnt("SELECT COUNT(*) FROM appointments a JOIN vehicles v ON v.id=a.vehicle_id WHERE v.customer_id=? AND a.status IN ('Pending','Approved') AND a.appt_date>=CURDATE()");
$active = $cnt("SELECT COUNT(*) FROM job_cards j JOIN vehicles v ON v.id=j.vehicle_id WHERE v.customer_id=? AND j.status NOT IN ('Completed','Delivered')");
$unpaid = $cnt("SELECT COUNT(*) FROM invoices i JOIN job_cards j ON j.id=i.job_card_id JOIN vehicles v ON v.id=j.vehicle_id WHERE v.customer_id=? AND i.payment_status='Unpaid'");
$jobs = $pdo->prepare('SELECT j.*, v.registration_no, v.make, v.model FROM job_cards j JOIN vehicles v ON v.id=j.vehicle_id WHERE v.customer_id=? ORDER BY j.id DESC LIMIT 5');
$jobs->execute([$cid]); $jobs = $jobs->fetchAll();
$due = $pdo->prepare('SELECT m.*, v.registration_no FROM maintenance_records m JOIN vehicles v ON v.id=m.vehicle_id WHERE v.customer_id=? AND m.next_due_date IS NOT NULL AND m.next_due_date<=DATE_ADD(CURDATE(), INTERVAL 30 DAY) ORDER BY m.next_due_date');
$due->execute([$cid]); $due = $due->fetchAll();
$page_title = 'Dashboard'; require __DIR__ . '/../includes/header.php'; ?>
<div class="stats">
<div class="stat"><b><?= $vehicles ?></b><span>My vehicles</span></div><div class="stat"><b><?= $upcoming ?></b><span>Upcoming appointments</span></div>
<div class="stat"><b><?= $active ?></b><span>Jobs in progress</span></div><div class="stat"><b><?= $unpaid ?></b><span>Unpaid invoices</span></div></div>
<div class="card"><h3>Need help with a warning light?</h3><p>Take a photo of your dashboard or describe the problem. The AI will explain it, tell you how urgent it is and draft a service request.</p>
<a class="btn" href="report_problem.php">Report a problem</a> <a class="btn ghost" href="book_appointment.php">Book an appointment</a></div>
<?php if ($due): ?><div class="alert warn"><b>Maintenance reminders:</b> <?php foreach ($due as $d): ?><?= e($d['registration_no']) ?>: <?= e($d['service_type']) ?> due <?= e($d['next_due_date']) ?>. <?php endforeach; ?></div><?php endif; ?>
<div class="card"><h3>Recent jobs</h3><div class="table-wrap"><table><tr><th>Job</th><th>Vehicle</th><th>Complaint</th><th>Status</th></tr>
<?php foreach ($jobs as $j): ?><tr><td><a href="../job.php?id=<?= $j['id'] ?>"><?= e($j['job_no']) ?></a></td><td><?= e($j['registration_no'] . ' ' . $j['make'] . ' ' . $j['model']) ?></td><td><?= e(mb_strimwidth($j['complaint'] ?? '', 0, 70, '...')) ?></td><td><?= badge($j['status']) ?></td></tr>
<?php endforeach; if (!$jobs): ?><tr><td colspan="4" class="muted">No jobs yet.</td></tr><?php endif; ?></table></div></div>
<?php require __DIR__ . '/../includes/footer.php';