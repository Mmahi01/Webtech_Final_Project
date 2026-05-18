<?php
// api/jobs.php — AJAX endpoints for Task 2 (toggle) & Task 3 (search/filter)

require_once BASE_PATH . '/config/helpers.php';

$parts    = explode('/', trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/'));
$prefix   = trim(BASE_URL, '/');
if ($prefix) {
    $parts = array_slice($parts, count(explode('/', $prefix)));
}
// parts: [api, jobs, {id}, {action}]
$jobId    = isset($parts[2]) && is_numeric($parts[2]) ? (int)$parts[2] : null;
$action   = $parts[3] ?? null;
$method   = $_SERVER['REQUEST_METHOD'];

$jobModel = new Job();

// POST /api/jobs/{id}/toggle — TASK 2
if ($method === 'POST' && $jobId && $action === 'toggle') {
    requireRole('employer');
    $newStatus = $jobModel->toggleStatus($jobId, $_SESSION['user_id']);
    if ($newStatus === false) {
        jsonResponse(['error' => 'Not found or unauthorized'], 403);
    }
    jsonResponse(['status' => $newStatus]);
}

// GET /api/jobs/search?q=… — TASK 3 keyword search
if ($method === 'GET' && isset($_GET['q'])) {
    requireRole('seeker');
    $jobs = $jobModel->getActiveJobs(['q' => trim($_GET['q'])]);
    jsonResponse(['jobs' => $jobs]);
}

// GET /api/jobs?category_id=&type=&location=&salary= — TASK 3 filters
if ($method === 'GET') {
    requireRole('seeker');
    $filters = [
        'category_id' => (int)($_GET['category_id'] ?? 0),
        'type'        => trim($_GET['type']         ?? ''),
        'location'    => trim($_GET['location']     ?? ''),
        'salary'      => trim($_GET['salary']       ?? ''),
        'q'           => trim($_GET['q']            ?? ''),
    ];
    $jobs = $jobModel->getActiveJobs(array_filter($filters));
    jsonResponse(['jobs' => $jobs]);
}

jsonResponse(['error' => 'Invalid request'], 400);
