<?php
require_once __DIR__ . '/../config/config.php';

if (!empty($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'Incorrect username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Staff Login — <?= htmlspecialchars(SITE_TITLE) ?></title>
<link rel="stylesheet" href="../assets/css/style.css">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
</head>
<body class="auth-page">
  <div class="badge-card glass">
    <div class="badge-notch"></div>
    <img src="../assets/images/logo.png" alt="" class="badge-logo">
    <span class="brand-mark">Staff Login</span>
    <p class="auth-sub">Admin overview &mdash; Trash Point Collector</p>

    <?php if ($error): ?><p class="notice notice-error"><?= htmlspecialchars($error) ?></p><?php endif; ?>

    <form method="post" class="auth-form">
      <label>Username<input type="text" name="username" required autofocus></label>
      <label>Password<input type="password" name="password" required></label>
      <button type="submit" class="btn-primary">Log in</button>
    </form>
    <p class="auth-link">Student? <a href="../login.php">Log in here</a></p>
  </div>
</body>
</html>
