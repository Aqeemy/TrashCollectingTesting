<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' — ' : '' ?><?= htmlspecialchars(SITE_TITLE) ?></title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
</head>
<body>
<div class="topbar">
  <div class="topbar-inner glass">
    <div class="brand">
      <img src="assets/images/logo.png" alt="" class="brand-logo">
      <div>
        <div class="brand-mark">Trash Point Collector</div>
        <div class="brand-sub">Jabatan Kejuruteraan Elektrik &middot; Politeknik Kota Kinabalu</div>
      </div>
    </div>
    <?php if (!empty($_SESSION['student_id'])): ?>
    <nav class="topnav">
      <a href="dashboard.php" class="active">Dashboard</a>
      <a href="logout.php" class="logout-link">Log out</a>
    </nav>
    <?php endif; ?>
  </div>
</div>
<main class="page">
