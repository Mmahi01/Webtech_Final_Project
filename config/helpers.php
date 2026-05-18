<?php
// config/helpers.php — v2

function requireAuth(): void {
    if (empty($_SESSION['user_id'])) { header('Location: ' . BASE_URL . '/login'); exit; }
}
function requireRole(string ...$roles): void {
    requireAuth();
    if (!in_array($_SESSION['role'] ?? '', $roles, true)) { header('Location: ' . BASE_URL . '/login'); exit; }
}
function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function handleUpload(array $file, string $type = 'resume'): string {
    $maxSize     = 2 * 1024 * 1024;
    $allowedMime = $type === 'logo' ? ['image/jpeg','image/png','image/webp','image/gif'] : ['application/pdf'];
    if ($file['error'] !== UPLOAD_ERR_OK)   throw new RuntimeException('Upload failed (error ' . $file['error'] . ').');
    if ($file['size'] > $maxSize)           throw new RuntimeException('File exceeds 2 MB limit.');
    $finfo = finfo_open(FILEINFO_MIME_TYPE); $mimeType = finfo_file($finfo, $file['tmp_name']); finfo_close($finfo);
    if (!in_array($mimeType, $allowedMime, true)) throw new RuntimeException('Invalid file type. Allowed: ' . implode(', ', $allowedMime));
    $ext = $type === 'logo' ? pathinfo($file['name'], PATHINFO_EXTENSION) : 'pdf';
    $filename = uniqid($type . '_', true) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $filename)) throw new RuntimeException('Could not save uploaded file.');
    return $filename;
}
function jsonResponse(array $data, int $code = 200): void {
    http_response_code($code); header('Content-Type: application/json'); echo json_encode($data); exit;
}
function flash(string $key, string $message): void { $_SESSION['flash'][$key] = $message; }
function getFlash(string $key): string { $msg = $_SESSION['flash'][$key] ?? ''; unset($_SESSION['flash'][$key]); return $msg; }
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function verifyCsrf(): void {
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) { http_response_code(403); die('CSRF token mismatch.'); }
}

// Localisation
function t(string $key): string {
    static $strings = null;
    if ($strings === null) {
        $lang = $_SESSION['lang'] ?? 'en';
        $file = BASE_PATH . '/lang/' . $lang . '.php';
        $strings = file_exists($file) ? require $file : require BASE_PATH . '/lang/en.php';
    }
    return $strings[$key] ?? $key;
}

// Skill-Match Score (0-100)
function skillMatchScore(string $seekerSkills, string $jobText): int {
    if (!trim($seekerSkills)) return 0;
    $skills   = array_filter(array_map('trim', explode(',', strtolower($seekerSkills))));
    $haystack = strtolower($jobText);
    $matched  = 0;
    foreach ($skills as $skill) { if ($skill && str_contains($haystack, $skill)) $matched++; }
    return count($skills) ? (int)round(($matched / count($skills)) * 100) : 0;
}

// Missing skills (gap analyzer)
function skillGaps(string $seekerSkills, string $jobText): array {
    if (!trim($seekerSkills)) return [];
    $skills   = array_filter(array_map('trim', explode(',', $seekerSkills)));
    $haystack = strtolower($jobText);
    return array_values(array_filter($skills, fn($s) => !str_contains($haystack, strtolower($s))));
}

// Competition helpers
function competitionLabel(int $count): string {
    if ($count < 5)  return t('competition_low');
    if ($count < 20) return t('competition_med');
    return t('competition_high');
}
function competitionColor(int $count): string {
    if ($count < 5)  return '#22c55e';
    if ($count < 20) return '#f59e0b';
    return '#ef4444';
}

// Days remaining
function daysUntil(string $deadline): int {
    return max(0, (int)ceil((strtotime($deadline) - time()) / 86400));
}

// Profile completeness 0-100
function profileCompleteness(array $user, array $profile, string $role): int {
    $checks = [!empty($user['name']), !empty($user['email']), !empty($user['file_path'])];
    if ($role === 'employer') {
        $checks[] = !empty($profile['company_name']); $checks[] = !empty($profile['industry']);
        $checks[] = !empty($profile['description']);  $checks[] = !empty($profile['website']);
    } else {
        $checks[] = !empty($profile['headline']); $checks[] = !empty($profile['skills']);
        $checks[] = isset($profile['years_experience']);
        $checks[] = !empty($profile['default_cover_letter']);
    }
    $done = count(array_filter($checks));
    return count($checks) ? (int)round(($done / count($checks)) * 100) : 0;
}

// Email notification
function sendStatusEmail(string $toEmail, string $toName, string $jobTitle, string $status): void {
    $subject = "Your application for \"$jobTitle\" has been updated";
    $colors  = ['Reviewed'=>'#f59e0b','Shortlisted'=>'#22c55e','Interviewed'=>'#4f8ef7','Rejected'=>'#ef4444'];
    $color   = $colors[$status] ?? '#6b7a99';
    $body    = "<html><body style='font-family:sans-serif;background:#0d0f14;color:#e2e8f0;padding:30px'><div style='max-width:500px;margin:0 auto;background:#161a22;border:1px solid #2a3040;border-radius:12px;padding:30px'><h2 style='color:#4f8ef7'>TalentBridge</h2><p>Hi <strong>$toName</strong>,</p><p>Your application for <strong>\"$jobTitle\"</strong> has been updated:</p><div style='text-align:center;margin:24px 0'><span style='background:$color;color:#fff;padding:10px 28px;border-radius:20px;font-weight:700;font-size:16px'>$status</span></div><p style='color:#6b7a99;font-size:13px'>Log in to TalentBridge to view details.</p></div></body></html>";
    $headers = "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nFrom: TalentBridge <noreply@talentbridge.com>\r\n";
    @mail($toEmail, $subject, $body, $headers);
}

// CSV export
function exportCSV(array $rows, array $headers, string $filename): void {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, $headers);
    foreach ($rows as $row) fputcsv($out, $row);
    fclose($out); exit;
}
