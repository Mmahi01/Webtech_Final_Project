<?php
// api/applications.php — v2 with email notification on status change
require_once BASE_PATH . '/config/helpers.php';

$parts  = explode('/', trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/'));
$prefix = trim(BASE_URL, '/');
if ($prefix) $parts = array_slice($parts, count(explode('/', $prefix)));
$appId  = isset($parts[2]) && is_numeric($parts[2]) ? (int)$parts[2] : null;
$method = $_SERVER['REQUEST_METHOD'];

// PUT /api/applications/{id} — update status + email notification
if ($method === 'PUT' && $appId) {
    requireRole('employer');
    $body   = json_decode(file_get_contents('php://input'), true);
    $status = $body['status'] ?? '';
    $appModel = new Application();
    $ok       = $appModel->updateStatus($appId, $status);
    if (!$ok) jsonResponse(['error' => 'Invalid status'], 400);

    // Send email notification to seeker
    try {
        $db   = getDB();
        $stmt = $db->prepare(
            "SELECT u.email, u.name, j.title AS job_title
             FROM applications a
             JOIN users u ON a.seeker_id = u.id
             JOIN jobs j  ON a.job_id    = j.id
             WHERE a.id = ?");
        $stmt->execute([$appId]);
        $row = $stmt->fetch();
        if ($row) sendStatusEmail($row['email'], $row['name'], $row['job_title'], $status);
    } catch (Exception $e) { /* silently fail — email is non-critical */ }

    jsonResponse(['ok' => true, 'status' => $status]);
}

jsonResponse(['error' => 'Not found'], 404);
