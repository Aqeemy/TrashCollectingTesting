<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Dashboard';

$stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
$stmt->execute([$_SESSION['student_id']]);
$student = $stmt->fetch();

if (!$student) {
    // Shouldn't happen, but guard against a deleted account with a stale session
    session_destroy();
    header('Location: login.php');
    exit;
}

$logs = $pdo->prepare("SELECT * FROM logs WHERE student_id = ? ORDER BY scanned_at DESC LIMIT 15");
$logs->execute([$student['id']]);
$logs = $logs->fetchAll();

// Ring progress: scale against a rolling goal so the ring feels alive
// even for new accounts, rather than needing a fixed max.
$goal = max(500, ceil(($student['total_points'] + 1) / 100) * 100);
$pct = min(100, round(($student['total_points'] / $goal) * 100));
$circumference = 2 * M_PI * 64;
$offset = $circumference - ($pct / 100) * $circumference;

include __DIR__ . '/includes/header.php';
?>

<div class="section-head">
  <div>
    <h1>Welcome back, <?= htmlspecialchars($student['name']) ?></h1>
    <p>Registration No. <span class="mono"><?= htmlspecialchars($student['reg_number']) ?></span> &middot; Card <span class="mono"><?= htmlspecialchars($student['uid']) ?></span></p>
  </div>
</div>

<div class="ring-panel glass">
  <div class="points-ring-wrap">
    <svg viewBox="0 0 148 148" width="176" height="176">
      <defs>
        <linearGradient id="ringGradient" x1="0%" y1="0%" x2="100%" y2="100%">
          <stop offset="0%" stop-color="#F3D488" />
          <stop offset="100%" stop-color="#4FA8FF" />
        </linearGradient>
      </defs>
      <circle class="ring-track" cx="74" cy="74" r="64" />
      <circle class="ring-progress" cx="74" cy="74" r="64"
        stroke-dasharray="<?= $circumference ?>"
        stroke-dashoffset="<?= $offset ?>" />
    </svg>
    <div class="ring-center">
      <div class="ring-value"><?= (int)$student['total_points'] ?></div>
      <div class="ring-label">points</div>
    </div>
  </div>
  <div class="ring-side">
    <h2>Trash Point Collector</h2>
    <p>Every gram of trash you drop off at the bin earns you points. Tap your card at the reader each time — your total updates automatically.</p>
    <div class="stat-row" style="margin-bottom:0;">
      <div class="stat-tile glass">
        <div class="stat-label">Total points</div>
        <div class="stat-value gold"><?= (int)$student['total_points'] ?></div>
      </div>
      <div class="stat-tile glass">
        <div class="stat-label">Trash collected</div>
        <div class="stat-value teal"><?= number_format($student['total_weight_grams'] / 1000, 2) ?> kg</div>
      </div>
    </div>
  </div>
</div>

<div class="section-head">
  <div>
    <h1 style="font-size:1.15rem;">Recent activity</h1>
    <p>Your last 15 trash drop-offs.</p>
  </div>
</div>

<div class="table-wrap glass">
  <table>
    <thead>
      <tr><th>Weight</th><th>Points earned</th><th>Time</th></tr>
    </thead>
    <tbody>
      <?php if (!$logs): ?>
        <tr><td colspan="3" class="empty-state">No scans yet. Tap your card at the trash bin to start earning points.</td></tr>
      <?php else: foreach ($logs as $l): ?>
        <tr>
          <td><?= number_format($l['weight_grams'], 0) ?> g</td>
          <td><span class="points-pill">+<?= (int)$l['points_earned'] ?></span></td>
          <td class="mono"><?= date('d M Y, H:i', strtotime($l['scanned_at'])) ?></td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
