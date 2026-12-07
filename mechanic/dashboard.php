<?php
require_once __DIR__ . '/../includes/auth.php'; require_role('mechanic');
$pdo = db(); $mid = mechanic_id();
$cnt = function($sql) use ($pdo, $mid){ $s = $pdo->prepare($sql); $s->execute([$mid]); return (int)$s->fetchColumn(); };
$stats = [
 ['Waiting to start', $cnt("SELECT COUNT(*) FROM job_cards WHERE mechanic_id=? AND status='Assigned'")],
 ['Diagnosing', $cnt("SELECT COUNT(*) FROM job_cards WHERE mechanic_id=? AND status='Diagnosing'")],
 ['In repair', $cnt("SELECT COUNT(*) FROM job_cards WHERE mechanic_id=? AND status='In Repair'")],
 ['Completed this month', $cnt("SELECT COUNT(*) FROM job_cards WHERE mechanic_id=? AND status IN ('Completed','Delivered') AND completed_at>=DATE_FORMAT(CURDATE(),'%Y-%m-01')")],
];
$jobs = $pdo->prepare("SELECT j.*, v.registration_no, v.make, v.model, c.urgency FROM job_cards j JOIN vehicles v ON v.id=j.vehicle_id LEFT JOIN complaints c ON c.id=j.complaint_id
  WHERE j.mechanic_id=? AND j.status NOT IN ('Completed','Delivered') ORDER BY FIELD(c.urgency,'stop_driving','book_soon','monitor'), j.id");
$jobs->execute([$mid]); $jobs = $jobs->fetchAll();
$page_title = 'Dashboard'; require __DIR__ . '/../includes/header.php'; ?>
<div class="stats"><?php foreach ($stats as [$label, $val]): ?><div class="stat"><b><?= $val ?></b><span><?= e($label) ?></span></div><?php endforeach; ?></div>
<div class="card"><h3>My active jobs</h3><div class="table-wrap"><table><tr><th>Job</th><th>Vehicle</th><th>Complaint</th><th>AI urgency</th><th>Status</th></tr>
<?php foreach ($jobs as $j): ?><tr><td><a href="../job.php?id=<?= $j['id'] ?>"><?= e($j['job_no']) ?></a></td><td><?= e($j['registration_no'] . ' ' . $j['make'] . ' ' . $j['model']) ?></td>
<td><?= e(mb_strimwidth($j['complaint'] ?? '', 0, 90, '...')) ?></td><td><?= $j['urgency'] ? badge($j['urgency']) : '' ?></td><td><?= badge($j['status']) ?></td></tr>
<?php endforeach; if (!$jobs): ?><tr><td colspan="5" class="muted">No active jobs assigned to you.</td></tr><?php endif; ?></table></div>
<p><a class="btn small" href="jobs.php">All my jobs</a></p></div>
<?php require __DIR__ . '/../includes/footer.php';