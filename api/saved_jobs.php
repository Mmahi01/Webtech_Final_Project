<?php
// api/saved_jobs.php — AJAX bookmark toggle (Task 3)

require_once BASE_PATH . '/config/helpers.php';

$method = $_SERVER['REQUEST_METHOD'];

// POST /api/saved-jobs/toggle { job_id: 5 }
if ($method === 'POST') {
    requireRole('seeker');
    $body  = json_decode(file_get_contents('php://input'), true);
    $jobId = (int)($body['job_id'] ?? 0);

    if (!$jobId) jsonResponse(['error' => 'job_id required'], 400);

    $savedModel = new SavedJob();
    $result     = $savedModel->toggle($_SESSION['user_id'], $jobId);
    jsonResponse(['action' => $result]); // "saved" or "removed"
}

jsonResponse(['error' => 'Not found'], 404);
