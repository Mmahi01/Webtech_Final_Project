<?php
// api/rating.php — employer rating endpoint
require_once BASE_PATH . '/config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
requireRole('seeker');

$body       = json_decode(file_get_contents('php://input'), true);
$employerId = (int)($body['employer_id'] ?? 0);
$rating     = (int)($body['rating']      ?? 0);
$review     = trim($body['review']       ?? '');

if (!$employerId || $rating < 1 || $rating > 5) jsonResponse(['error' => 'Invalid data'], 400);

$appModel = new Application();
$appModel->saveRating($employerId, $_SESSION['user_id'], $rating, $review);
jsonResponse(['ok' => true]);
