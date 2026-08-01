<?php
require_once __DIR__ . '/auth.php';

$students = $pdo->query("SELECT * FROM students ORDER BY total_points DESC, created_at DESC")->fetchAll();
$totals = $pdo->query("SELECT COUNT(*) AS c, COALESCE(SUM(total_points),0) AS p, COALESCE(SUM(total_weight_grams),0) AS w FROM students")->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Overview — <?= htmlspecialchars(SITE_TITLE) ?></title>
<link rel="stylesheet" href="../assets/css/style.css">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
</head>
<body>
<div class="topbar">
  <div class="topbar-inner glass">
    <div class="brand">
      <img src="../assets/images/logo.png" alt="" class="brand-logo">
      <div>
        <div class="brand-mark">Admin Overview</div>
        <div class="brand-sub">Jabatan Kejuruteraan Elektrik &middot; Politeknik Kota Kinabalu</div>
      </div>
    </div>
    <nav class="topnav">
      <a href="logout.php" class="logout-link">Log out</a>
    </nav>
  </div>
</div>
<main class="page">

  <div class="section-head">
    <div><h1>All students</h1><p>Overview across every registered account.</p></div>
  </div>

  <div class="stat-row">
    <div class="stat-tile glass"><div class="stat-label">Registered students</div><div class="stat-value"><?= (int)$totals['c'] ?></div></div>
    <div class="stat-tile glass"><div class="stat-label">Total points awarded</div><div class="stat-value gold"><?= (int)$totals['p'] ?></div></div>
    <div class="stat-tile glass"><div class="stat-label">Total trash collected</div><div class="stat-value teal"><?= number_format($totals['w']/1000, 2) ?> kg</div></div>
  </div>

  <div class="table-wrap glass">
    <table>
      <thead><tr><th>Name</th><th>Reg. Number</th><th>Username</th><th>Weight</th><th>Points</th><th>Joined</th></tr></thead>
      <tbody>
        <?php if (!$students): ?>
          <tr><td colspan="6" class="empty-state">No students registered yet.</td></tr>
        <?php else: foreach ($students as $s): ?>
          <tr>
            <td><?= htmlspecialchars($s['name']) ?></td>
            <td class="mono"><?= htmlspecialchars($s['reg_number']) ?></td>
            <td class="mono"><?= htmlspecialchars($s['username']) ?></td>
            <td><?= number_format($s['total_weight_grams']/1000, 2) ?> kg</td>
            <td><span class="points-pill"><?= (int)$s['total_points'] ?> pts</span></td>
            <td class="mono"><?= date('d M Y', strtotime($s['created_at'])) ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>

</main>
<div class="sitefooter">Trash Point Collector &middot; Admin Overview</div>
</body>
</html>
