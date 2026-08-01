<?php
require_once __DIR__ . '/config/config.php';

if (!empty($_SESSION['student_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uid = strtoupper(trim($_POST['uid'] ?? ''));
    $name = trim($_POST['name'] ?? '');
    $reg_number = trim($_POST['reg_number'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($uid === '' || $name === '' || $reg_number === '' || $username === '' || $password === '') {
        $error = 'Please tap your card and fill in every field.';
    } elseif (!preg_match('/^[A-Za-z0-9]+$/', $uid)) {
        $error = 'Card UID looks invalid. Please tap your card again.';
    } elseif (strlen($password) < 6) {
        $error = 'Password should be at least 6 characters.';
    } else {
        $check = $pdo->prepare("SELECT id FROM students WHERE uid = ? OR username = ?");
        $check->execute([$uid, $username]);
        $existing = $check->fetch();

        if ($existing) {
            $error = 'That card is already registered, or that username is taken.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $ins = $pdo->prepare("INSERT INTO students (uid, name, reg_number, username, password) VALUES (?, ?, ?, ?, ?)");
            $ins->execute([$uid, $name, $reg_number, $username, $hash]);
            $pdo->exec("UPDATE pending_scan SET uid = NULL, scanned_at = NULL WHERE id = 1");
            $success = "Account created! You can log in now.";
        }
    }
}

$pageTitle = 'Register';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Register — <?= htmlspecialchars(SITE_TITLE) ?></title>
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
    <nav class="topnav"><a href="login.php">Log in</a></nav>
  </div>
</div>

<main class="page" style="max-width:900px;">
  <div class="section-head">
    <div>
      <h1>Create your account</h1>
      <p>Tap your RFID card on the reader at the trash bin, then set up your login.</p>
    </div>
  </div>

  <?php if ($success): ?><p class="notice notice-ok"><?= htmlspecialchars($success) ?> <a href="login.php" style="color:var(--gold-soft);font-weight:700;">Go to login &rarr;</a></p><?php endif; ?>
  <?php if ($error): ?><p class="notice notice-error"><?= htmlspecialchars($error) ?></p><?php endif; ?>

  <?php if (!$success): ?>
  <div class="register-grid">
    <div class="scan-panel glass">
      <div class="scan-ring" id="scanRing">Waiting for<br>card tap&hellip;</div>
      <div class="scan-uid" id="scanUid">&nbsp;</div>
      <div class="scan-hint">Tap your RFID card on the reader at the trash bin. This detects automatically &mdash; no need to refresh.</div>
    </div>

    <div class="form-panel glass">
      <h2>Your details</h2>
      <p class="hint">Card UID fills in automatically once detected.</p>
      <form method="post" class="form-grid" id="registerForm">
        <label>Card UID
          <input type="text" name="uid" id="uidInput" placeholder="Tap your card on the reader" required readonly>
        </label>
        <label>Full Name
          <input type="text" name="name" placeholder="e.g. Mohammad Aqeemy Bin Mohd Azzahari" required>
        </label>
        <label>Registration Number
          <input type="text" name="reg_number" placeholder="e.g. 07DTK24F1010" required>
        </label>
        <label>Username
          <input type="text" name="username" placeholder="Choose a username" required autocomplete="username">
        </label>
        <label>Password
          <input type="password" name="password" placeholder="At least 6 characters" required minlength="6" autocomplete="new-password">
        </label>
        <button type="submit" class="btn-primary">Create account</button>
      </form>
    </div>
  </div>
  <?php endif; ?>
</main>

<div class="sitefooter">Trash Point Collector &middot; Jabatan Kejuruteraan Elektrik, Politeknik Kota Kinabalu</div>

<script src="assets/js/register.js"></script>
</body>
</html>
