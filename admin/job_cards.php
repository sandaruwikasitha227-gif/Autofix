<?php
require_once __DIR__ . '/../includes/auth.php'; require_role('admin');
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $vid = (int)($_POST['vehicle_id'] ?? 0); $mid = (int)($_POST['mechanic_id'] ?? 0) ?: null; $complaint = clean($_POST['complaint'] ?? '', 1000);
    $v = $pdo->prepare('SELECT v.registration_no, c.user_id FROM vehicles v JOIN customers c ON c.id=v.customer_id WHERE v.id=?'); $v->execute([$vid]); $v = $v->fetch();
    if (!$v || $complaint === '') flash('Choose a vehicle and enter the complaint.', 'err');
    else {
        $no = next_number('JC', 'job_cards', 'job_no');
        $pdo->prepare('INSERT INTO job_cards (job_no,vehicle_id,mechanic_id,complaint,status) VALUES (?,?,?,?,?)')->execute([$no, $vid, $mid, $complaint, $mid ? 'Assigned' : 'Pending']);
        $jid = (int)$pdo->lastInsertId();
        notify((int)$v['user_id'], "A job card $no was opened for {$v['registration_no']}.", '/job.php?id=' . $jid);
        if ($mid) { $mu = $pdo->prepare('SELECT user_id FROM mechanics WHERE id=?'); $mu->execute([$mid]); notify((int)$mu->fetchColumn(), "New job assigned: $no", '/job.php?id=' . $jid); }
        flash("Job card $no created."); redirect('/job.php?id=' . $jid);
    }
}
$status = $_GET['status'] ?? '';
$sql = 'SELECT j.*, v.registration_no, v.make, v.model, cu.name AS customer, mu.name AS mechanic FROM job_cards j JOIN vehicles v ON v.id=j.vehicle_id JOIN customers c ON c.id=v.customer_id JOIN users cu ON cu.id=c.user_id LEFT JOIN mechanics m ON m.id=j.mechanic_id LEFT JOIN users mu ON mu.id=m.user_id';
$args = []; if (in_array($status, JOB_STATUSES, true)) { $sql .= ' WHERE j.status=?'; $args[] = $status; }
$q = $pdo->prepare($sql . ' ORDER BY j.id DESC LIMIT 200'); $q->execute($args); $rows = $q->fetchAll();
$vehicles = $pdo->query('SELECT v.id, v.registration_no, v.make, v.model, u.name AS owner FROM vehicles v JOIN customers c ON c.id=v.customer_id JOIN users u ON u.id=c.user_id ORDER BY v.registration_no')->fetchAll();
$mechs = $pdo->query('SELECT m.id, u.name FROM mechanics m JOIN users u ON u.id=m.user_id WHERE u.is_active=1 ORDER BY u.name')->fetchAll();
$page_title = 'Job cards'; require __DIR__ . '/../includes/header.php'; ?>
<details class="card"><summary><b>Open a job card for a walk-in customer</b></summary><form method="post" style="margin-top:12px"><?= csrf_field() ?>
<div class="inline"><label>Vehicle<select name="vehicle_id" required><?php foreach ($vehicles as $v): ?><option value="<?= $v['id'] ?>"><?= e($v['registration_no'] . ' - ' . $v['make'] . ' ' . $v['model'] . ' (' . $v['owner'] . ')') ?></option><?php endforeach; ?></select></label>
<label>Mechanic<select name="mechanic_id"><option value="">Assign later</option><?php foreach ($mechs as $m): ?><option value="<?= $m['id'] ?>"><?= e($m['name']) ?></option><?php endforeach; ?></select></label></div>
<label>Customer complaint<textarea name="complaint" required></textarea></label><button class="btn">Create job card</button></form></details>
<p><a class="btn small <?= $status === '' ? '' : 'ghost' ?>" href="job_cards.php">All</a><?php foreach (JOB_STATUSES as $s): ?> <a class="btn small <?= $status === $s ? '' : 'ghost' ?>" href="?status=<?= urlencode($s) ?>"><?= e($s) ?></a><?php endforeach; ?></p>
<div class="card"><div class="table-wrap"><table><tr><th>Job</th><th>Vehicle</th><th>Customer</th><th>Complaint</th><th>Mechanic</th><th>Status</th><th>Opened</th></tr>
<?php foreach ($rows as $j): ?><tr><td><a href="../job.php?id=<?= $j['id'] ?>"><?= e($j['job_no']) ?></a></td><td><?= e($j['registration_no'] . ' ' . $j['make'] . ' ' . $j['model']) ?></td><td><?= e($j['customer']) ?></td>
<td><?= e(mb_strimwidth($j['complaint'] ?? '', 0, 80, '...')) ?></td><td><?= e($j['mechanic'] ?? '-') ?></td><td><?= badge($j['status']) ?></td><td><?= e(substr($j['created_at'], 0, 10)) ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="7" class="muted">No job cards found.</td></tr><?php endif; ?></table></div></div>
<?php require __DIR__ . '/../includes/footer.php';