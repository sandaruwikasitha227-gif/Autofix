<?php require_once 'includes/auth.php'; if (user()) redirect(dashboard_path(user()['role'])); ?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>AutoFix | Smart Garage Management</title><link rel="icon" href="assets/images/icon.svg"><link rel="stylesheet" href="assets/css/style.css"></head>
<body class="public">
<header class="hero">
  <img class="hero-logo" src="assets/images/logo.svg" alt="AutoFix">
  <h1>Garage management with built-in AI help</h1>
  <p>Book services, track repairs, and get plain-language help with warning lights. Mechanics get referenced diagnostic suggestions. Admins run the whole garage in one place.</p>
  <div class="hero-actions"><a class="btn" href="login.php">Log in</a><a class="btn ghost" href="register.php">Create customer account</a></div>
</header>
<section class="features">
  <div class="card"><h3>Customers</h3><p>Add vehicles, report a problem with a dashboard photo, book appointments and follow repair progress.</p></div>
  <div class="card"><h3>Mechanics</h3><p>See assigned jobs, run AI-assisted diagnosis from symptoms and OBD-II codes, and record the confirmed repair.</p></div>
  <div class="card"><h3>Administrators</h3><p>Manage bookings, mechanics, parts stock, invoices and monthly reports.</p></div>
</section>
<p class="note">AI suggestions are guidance only. A qualified mechanic must confirm every diagnosis.</p>
</body></html>