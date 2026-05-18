<?php
// controllers/ApplicationController.php — v2 with quick apply, rating
require_once BASE_PATH . '/config/helpers.php';

class ApplicationController {
    private Application $appModel;
    private SavedJob    $savedModel;
    private User        $userModel;

    public function __construct() {
        $this->appModel   = new Application();
        $this->savedModel = new SavedJob();
        $this->userModel  = new User();
    }

    public function apply(int $jobId): void {
        requireRole('seeker');
        $seekerId = $_SESSION['user_id'];
        $jobModel = new Job();
        $job      = $jobModel->getById($jobId);

        if (!$job || $job['status'] !== 'active') {
            flash('error', 'This job is no longer available.');
            header('Location: ' . BASE_URL . '/jobs'); exit;
        }
        if ($this->appModel->hasApplied($jobId, $seekerId)) {
            flash('info', 'You have already applied to this job.');
            header('Location: ' . BASE_URL . '/jobs/' . $jobId); exit;
        }

        $errors = []; $coverLetter = '';
        $user         = $this->userModel->findById($seekerId);
        $seekerProfile= $this->userModel->getSeekerProfile($seekerId);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrf();

            // Quick Apply uses default cover letter
            $quickApply  = isset($_POST['quick_apply']);
            $coverLetter = $quickApply
                ? ($seekerProfile['default_cover_letter'] ?? '')
                : trim($_POST['cover_letter'] ?? '');

            if (!$coverLetter) $errors['cover_letter'] = 'Cover letter is required.';

            $resumePath = null;
            if (!empty($_FILES['resume']['name'])) {
                try { $resumePath = handleUpload($_FILES['resume'], 'resume'); }
                catch (RuntimeException $e) { $errors['resume'] = $e->getMessage(); }
            } else {
                $choice = $_POST['resume_choice'] ?? 'profile';
                if ($choice === 'profile' && $user['file_path']) {
                    $resumePath = $user['file_path'];
                } else {
                    $errors['resume'] = 'Please upload a resume or add one to your profile.';
                }
            }

            if (!$errors) {
                $this->appModel->apply([
                    'job_id'      => $jobId,
                    'seeker_id'   => $seekerId,
                    'cover_letter'=> $coverLetter,
                    'resume_path' => $resumePath,
                ]);
                flash('success', 'Application submitted successfully!');
                header('Location: ' . BASE_URL . '/my-applications'); exit;
            }
        }

        require BASE_PATH . '/views/seeker/apply.php';
    }

    public function myApplications(): void {
        requireRole('seeker');
        $applications = $this->appModel->getBySeekerDetailed($_SESSION['user_id']);
        $successRate  = $this->appModel->getSuccessRate($_SESSION['user_id']);
        require BASE_PATH . '/views/seeker/my_applications.php';
    }

    public function savedJobs(): void {
        requireRole('seeker');
        $saved = $this->savedModel->getSavedByUser($_SESSION['user_id']);
        require BASE_PATH . '/views/seeker/saved_jobs.php';
    }

    // Submit employer rating (AJAX)
    public function rateEmployer(): void {
        requireRole('seeker');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['error'=>'Method not allowed'], 405);
        $body       = json_decode(file_get_contents('php://input'), true);
        $employerId = (int)($body['employer_id'] ?? 0);
        $rating     = (int)($body['rating']      ?? 0);
        $review     = trim($body['review']        ?? '');
        if (!$employerId || $rating < 1 || $rating > 5) jsonResponse(['error'=>'Invalid data'], 400);
        $this->appModel->saveRating($employerId, $_SESSION['user_id'], $rating, $review);
        jsonResponse(['ok'=>true]);
    }
}
