<?php
session_start();
define('BASE_PATH', __DIR__);
define('BASE_URL',  '/job_portal_v2');
define('UPLOAD_DIR', BASE_PATH . '/public/uploads/');
define('UPLOAD_URL', BASE_URL . '/public/uploads/');
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/config/helpers.php';

spl_autoload_register(function($class) {
    foreach ([BASE_PATH.'/controllers/'.$class.'.php', BASE_PATH.'/models/'.$class.'.php'] as $p) {
        if (file_exists($p)) { require_once $p; return; }
    }
});

$uri = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$prefix = trim(BASE_URL, '/');
if ($prefix && str_starts_with($uri, $prefix)) $uri = trim(substr($uri, strlen($prefix)), '/');
$method = $_SERVER['REQUEST_METHOD'];
$parts  = explode('/', $uri);
$page   = $parts[0] ?? 'home';
$action = $parts[1] ?? 'index';
$id     = $parts[2] ?? null;

// Language switch
if ($page === 'lang') {
    if (in_array($action, ['en','bn'], true)) $_SESSION['lang'] = $action;
    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? BASE_URL . '/login')); exit;
}

// API routes
if ($page === 'api') {
    $ep = $parts[1] ?? '';
    if ($ep==='jobs')         { require BASE_PATH.'/api/jobs.php'; }
    elseif ($ep==='applications') { require BASE_PATH.'/api/applications.php'; }
    elseif ($ep==='saved-jobs')   { require BASE_PATH.'/api/saved_jobs.php'; }
    elseif ($ep==='rating')       { require BASE_PATH.'/api/rating.php'; }
    else jsonResponse(['error'=>'Not found'], 404);
    exit;
}

// Page routes
switch ($page) {
    case '': case 'home': case 'login': (new AuthController())->login(); break;
    case 'register':    (new AuthController())->register(); break;
    case 'logout':      (new AuthController())->logout(); break;
    case 'profile':     (new AuthController())->profile(); break;
    case 'employer':
        $ctrl = new JobController();
        match($action) {
            'dashboard'=>$ctrl->employerDashboard(),'create'=>$ctrl->createJob(),
            'edit'=>$ctrl->editJob((int)$id),'delete'=>$ctrl->deleteJob((int)$id),
            default=>$ctrl->employerDashboard()};
        break;
    case 'jobs':
        $ctrl = new JobController();
        is_numeric($action) ? $ctrl->jobDetail((int)$action) : $ctrl->jobBoard();
        break;
    case 'apply':           (new ApplicationController())->apply((int)$action); break;
    case 'my-applications': (new ApplicationController())->myApplications(); break;
    case 'saved-jobs':      (new ApplicationController())->savedJobs(); break;
    case 'dashboard':
        $ctrl = new DashboardController();
        match($action) {'employer'=>$ctrl->employerDashboard(),'seeker'=>$ctrl->seekerDashboard(),default=>$ctrl->index()};
        break;
    case 'admin':
        $ctrl = new AdminController();
        match($action) {
            'categories'=>$ctrl->categories(),'jobs'=>$ctrl->jobs(),
            'employers'=>$ctrl->employers(),'dashboard'=>$ctrl->dashboard(),
            default=>$ctrl->dashboard()};
        break;
    default: http_response_code(404); require BASE_PATH.'/views/404.php';
}
