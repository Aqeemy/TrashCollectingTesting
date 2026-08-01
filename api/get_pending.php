<?php
/**
 * Polled by register.php (JS) to check if an unregistered card was just
 * tapped on the ESP32 reader. Public on purpose — registration itself is
 * public. Only ever reveals a UID that isn't linked to anyone yet, and
 * only within the last 30 seconds so stale scans don't linger.
 */
require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json');

$row = $pdo->query("SELECT uid, scanned_at FROM pending_scan WHERE id = 1")->fetch();

if ($row && $row['uid'] && strtotime($row['scanned_at']) > time() - 30) {
    echo json_encode(['uid' => $row['uid'], 'scanned_at' => $row['scanned_at']]);
} else {
    echo json_encode(['uid' => null]);
}
