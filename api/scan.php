<?php
/**
 * Called by the ESP32 every time a card is tapped at the trash bin.
 *
 * Expects POST (form-encoded or JSON) with:
 *   uid          - RFID card UID, e.g. "A1B2C3D4"
 *   weight_grams - measured trash weight in grams (float)
 *
 * Responds with JSON the ESP32 can show on Serial / an LCD:
 *   { status: "success", name, reg_number, points_earned, total_points }
 *   { status: "unregistered", uid }
 *   { status: "error", message }
 */
require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json');

$input = $_POST;
if (empty($input)) {
    $raw = file_get_contents('php://input');
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) $input = $decoded;
}

$uid = isset($input['uid']) ? strtoupper(trim($input['uid'])) : '';
$weight = isset($input['weight_grams']) ? floatval($input['weight_grams']) : 0;

if ($uid === '') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Missing uid']);
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM students WHERE uid = ?");
$stmt->execute([$uid]);
$student = $stmt->fetch();

if (!$student) {
    // Not registered yet — remember it so register.php can pick it up
    $pdo->prepare("UPDATE pending_scan SET uid = ?, scanned_at = NOW() WHERE id = 1")
        ->execute([$uid]);

    echo json_encode(['status' => 'unregistered', 'uid' => $uid]);
    exit;
}

$points = (int) round($weight * POINTS_PER_GRAM);

$pdo->prepare("INSERT INTO logs (student_id, weight_grams, points_earned) VALUES (?, ?, ?)")
    ->execute([$student['id'], $weight, $points]);

$pdo->prepare("UPDATE students SET total_points = total_points + ?, total_weight_grams = total_weight_grams + ? WHERE id = ?")
    ->execute([$points, $weight, $student['id']]);

$updated = $pdo->prepare("SELECT total_points, total_weight_grams FROM students WHERE id = ?");
$updated->execute([$student['id']]);
$row = $updated->fetch();

echo json_encode([
    'status' => 'success',
    'name' => $student['name'],
    'reg_number' => $student['reg_number'],
    'weight_grams' => $weight,
    'points_earned' => $points,
    'total_points' => (int) $row['total_points'],
    'total_weight_grams' => (float) $row['total_weight_grams'],
]);
