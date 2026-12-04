<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('mechanic');   // change to 'mechanic' or 'customer' in the other two files
$page_title = 'Dashboard';
require __DIR__ . '/../includes/header.php'; ?>
<div class="card"><h3>Welcome, <?= e(user()['name']) ?></h3><p>Login and role access work. The real dashboard comes in the next stage.</p></div>
<?php require __DIR__ . '/../includes/footer.php';