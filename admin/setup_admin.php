<?php
/**
 * Run this ONCE in your browser
 * (e.g. http://localhost/trash-reward-system/admin/setup_admin.php)
 * to create your first staff login. Delete this file afterwards.
 */
require_once __DIR__ . '/../config/config.php';

$message = '';
$done = false;
$existingCount = $pdo->query("SELECT COUNT(*) AS c FROM admin_users")->fetch()['c'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $message = 'Please fill in both fields.';
    } elseif (strlen($password) < 6) {
        $message = 'Password should be at least 6 characters.';
    } else {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("INSERT INTO admin_users (username, password) VALUES (?, ?)
                                ON DUPLICATE KEY UPDATE password = VALUES(password)");
        $stmt->execute([$username, $hash]);
        $done = true;
        $message = "Admin account '$username' is ready. Delete setup_admin.php now.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Setup Admin — <?= htmlspecialchars(SITE_TITLE) ?></title>
<link rel="stylesheet" href="../assets/css/style.css">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
</head>
<body class="auth-page">
  <div class="badge-card glass">
    <div class="badge-notch"></div>
    <img src="../assets/images/logo.png" alt="" class="badge-logo">
    <h1 class="brand-mark">Admin Setup</h1>
    <p class="auth-sub">Create the first staff login</p>

    <?php if ($existingCount > 0 && !$done): ?>
      <p class="notice notice-warn"><?= (int)$existingCount ?> admin account(s) already exist.</p>
    <?php endif; ?>
    <?php if ($message): ?>
      <p class="notice <?= $done ? 'notice-ok' : 'notice-warn' ?>"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <?php if (!$done): ?>
    <form method="post" class="auth-form">
      <label>Username<input type="text" name="username" required autofocus></label>
      <label>Password<input type="password" name="password" required minlength="6"></label>
      <button type="submit" class="btn-primary">Create admin account</button>
    </form>
    <?php else: ?>
      <a class="btn-primary" href="login.php">Go to admin login</a>
    <?php endif; ?>
  </div>
</body>
</html>
