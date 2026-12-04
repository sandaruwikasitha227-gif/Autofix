<?php
// Usage: $page_title = 'Dashboard'; require '../includes/header.php';
$u = user();
$role = $u['role'] ?? null;
$nav = [
 'admin' => ['dashboard'=>'Dashboard','users'=>'Users','vehicles'=>'Vehicles','appointments'=>'Appointments','job_cards'=>'Job cards','inventory'=>'Inventory','invoices'=>'Invoices','reports'=>'Reports','ai_assistant'=>'AI assistant'],
 'mechanic' => ['dashboard'=>'Dashboard','jobs'=>'My jobs','repair_guides'=>'Fault codes','ai_assistant'=>'AI assistant'],
 'customer' => ['dashboard'=>'Dashboard','my_vehicles'=>'My vehicles','report_problem'=>'Report a problem','book_appointment'=>'Book appointment','my_appointments'=>'My appointments','service_history'=>'Service history','invoices'=>'Invoices','ai_assistant'=>'AI assistant'],
][$role] ?? [];
$unread = 0;
if ($u) { $q = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0'); $q->execute([$u['id']]); $unread = (int)$q->fetchColumn(); }
$cur = basename($_SERVER['SCRIPT_NAME'], '.php');
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($page_title ?? 'AutoFix') ?> | AutoFix</title>
<link rel="icon" href="<?= BASE_URL ?>/assets/images/icon.svg">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head><body>
<div class="layout">
<aside class="sidebar">
  <a class="brand" href="<?= BASE_URL ?>/"><img src="<?= BASE_URL ?>/assets/images/icon.svg" alt="AutoFix"><span>AutoFix</span></a>
  <nav>
  <?php foreach ($nav as $file => $label): ?>
    <a class="<?= $cur === $file ? 'active' : '' ?>" href="<?= BASE_URL . "/$role/$file.php" ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
  </nav>
  <div class="side-foot">
    <a href="<?= BASE_URL ?>/notifications.php">Notifications<?php if ($unread): ?> <span class="count"><?= $unread ?></span><?php endif; ?></a>
    <a href="<?= BASE_URL ?>/profile.php">My profile</a>
    <a href="<?= BASE_URL ?>/logout.php">Log out</a>
  </div>
</aside>
<main class="content">
  <div class="topbar"><h1><?= e($page_title ?? '') ?></h1><span class="who"><?= e($u['name'] ?? '') ?> <em><?= e($role) ?></em></span></div>
  <?php if ($f = flash()): ?><div class="alert <?= e($f[1]) ?>"><?= e($f[0]) ?></div><?php endif; ?>