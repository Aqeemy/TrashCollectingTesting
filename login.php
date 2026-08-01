<?php
require_once __DIR__ . '/config/config.php';

if (!empty($_SESSION['student_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM students WHERE username = ?");
    $stmt->execute([$username]);
    $student = $stmt->fetch();

    if ($student && password_verify($password, $student['password'])) {
        $_SESSION['student_id'] = $student['id'];
        $_SESSION['student_name'] = $student['name'];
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
<title>Log in — <?= htmlspecialchars(SITE_TITLE) ?></title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
</head>
<body class="auth-page">
  <div class="badge-card glass">
    <div class="badge-notch"></div>
    <img src="assets/images/logo.png" alt="" class="badge-logo">
    <span class="brand-mark">Trash Point Collector</span>
    <p class="auth-sub"><?= htmlspecialchars(SITE_SUBTITLE) ?></p>

    <?php if ($error): ?>
      <p class="notice notice-error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="post" class="auth-form">
      <label>Username
        <input type="text" name="username" required autofocus autocomplete="username">
      </label>
      <label>Password
        <input type="password" name="password" required autocomplete="current-password">
      </label>
      <button type="submit" class="btn-primary">Log in</button>
    </form>

    <p class="auth-link">New here? <a href="register.php">Create an account</a></p>
  </div>
</body>
</html>
