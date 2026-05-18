<?php
// controllers/DashboardController.php — v2 with CSV export, interview scheduling
require_once BASE_PATH . '/config/helpers.php';

class DashboardController {
    private Application $appModel;
    private Job         $jobModel;
    private SavedJob    $savedModel;

    public function __construct() {
        $this->appModel   = new Application();
        $this->jobModel   = new Job();
        $this->savedModel = new SavedJob();
    }

    public function index(): void {
        requireAuth();
        match($_SESSION['role']) {
            'employer' => $this->employerDashboard(),
            'seeker'   => $this->seekerDashboard(),
            'admin'    => (new AdminController())->dashboard(),
            default    => header('Location: ' . BASE_URL . '/login')
        };
    }

    public function employerDashboard(): void {
        requireRole('employer');
        $employerId = $_SESSION['user_id'];
        $jobs       = $this->jobModel->getByEmployer($employerId);

        $selectedJobId = (int)($_GET['job_id'] ?? ($jobs[0]['id'] ?? 0));
        $selectedJob   = $selectedJobId ? $this->jobModel->getById($selectedJobId) : null;
        $blind         = $selectedJob ? (bool)$selectedJob['blind_review'] : false;
        $applications  = $selectedJobId ? $this->appModel->getByJobId($selectedJobId, $blind) : [];

        // CSV export
        if (isset($_GET['export']) && $selectedJobId) {
            requireRole('employer');
            $rows = $this->appModel->getCSVData($selectedJobId);
            $headers = ['Name','Email','Headline','Skills','Experience (yrs)','Status','Applied On','Cover Letter','Resume'];
            $csv = [];
            foreach ($rows as $r) {
                $csv[] = [
                    $blind ? 'Hidden' : $r['name'],
                    $blind ? 'Hidden' : $r['email'],
                    $r['headline'] ?? '',
                    $r['skills']   ?? '',
                    $r['years_experience'] ?? '',
                    $r['status'],
                    $r['created_at'],
                    mb_substr($r['cover_letter'] ?? '', 0, 200),
                    $r['resume_path'] ? UPLOAD_URL . $r['resume_path'] : '',
                ];
            }
            exportCSV($csv, $headers, 'applications_job' . $selectedJobId . '.csv');
        }

        // Interview scheduling via POST
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['schedule_app_id'])) {
            verifyCsrf();
            $appId  = (int)$_POST['schedule_app_id'];
            $dt     = trim($_POST['interview_datetime'] ?? '');
            $notes  = trim($_POST['interview_notes']    ?? '');
            if ($dt) {
                $this->appModel->scheduleInterview($appId, $dt, $notes);
                $this->appModel->updateStatus($appId, 'Interviewed');
                flash('success', 'Interview scheduled.');
            }
            header('Location: ' . BASE_URL . '/dashboard/employer?job_id=' . $selectedJobId); exit;
        }

        $funnelRaw   = $selectedJobId ? $this->appModel->getFunnelByJob($selectedJobId) : [];
        $allStatuses = ['Submitted','Reviewed','Shortlisted','Interviewed','Rejected'];
        $funnelMap   = array_column($funnelRaw, 'cnt', 'status');
        $funnelData  = [];
        foreach ($allStatuses as $s) $funnelData[] = ['status'=>$s, 'count'=>(int)($funnelMap[$s] ?? 0)];

        require BASE_PATH . '/views/dashboard/employer.php';
    }

    public function seekerDashboard(): void {
        requireRole('seeker');
        $seekerId     = $_SESSION['user_id'];
        $applications = $this->appModel->getBySeekerDetailed($seekerId);
        $saved        = $this->savedModel->getSavedByUser($seekerId);
        $successRate  = $this->appModel->getSuccessRate($seekerId);
        require BASE_PATH . '/views/dashboard/seeker.php';
    }
}
