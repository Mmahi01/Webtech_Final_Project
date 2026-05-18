<?php
// controllers/JobController.php — v2 with match score, sorting, view counter, similar jobs
require_once BASE_PATH . '/config/helpers.php';

class JobController {
    private Job      $jobModel;
    private Category $catModel;
    private SavedJob $savedModel;

    public function __construct() {
        $this->jobModel   = new Job();
        $this->catModel   = new Category();
        $this->savedModel = new SavedJob();
    }

    // ── Employer ──────────────────────────────────────────────
    public function employerDashboard(): void {
        requireRole('employer');
        $jobs = $this->jobModel->getByEmployer($_SESSION['user_id']);
        require BASE_PATH . '/views/employer/dashboard.php';
    }

    public function createJob(): void {
        requireRole('employer');
        $categories = $this->catModel->getAll();
        $errors = []; $old = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrf();
            [$errors, $old] = $this->validateJobForm($_POST);
            if (!$errors) {
                try {
                    $this->jobModel->create([
                        'employer_id'  => (int)$_SESSION['user_id'],
                        'category_id'  => (int)$_POST['category_id'],
                        'title'        => trim($_POST['title']),
                        'description'  => trim($_POST['description']),
                        'requirements' => trim($_POST['requirements'] ?? ''),
                        'salary_range' => trim($_POST['salary_range'] ?? ''),
                        'location'     => trim($_POST['location']     ?? ''),
                        'job_type'     => $_POST['job_type'],
                        'deadline'     => $_POST['deadline'],
                        'blind_review' => isset($_POST['blind_review']) ? 1 : 0,
                    ]);
                    flash('success', 'Job posted successfully.');
                    header('Location: ' . BASE_URL . '/employer/dashboard');
                    exit;
                } catch (\RuntimeException $e) {
                    $errors['db'] = 'Could not save job. Please try again. (' . $e->getMessage() . ')';
                }
            }
        }
        require BASE_PATH . '/views/employer/job_form.php';
    }

    public function editJob(int $id): void {
        requireRole('employer');

        // Validate $id is a real positive integer — guards against 0 or negative
        if ($id <= 0) {
            flash('error', 'Invalid job ID.');
            header('Location: ' . BASE_URL . '/employer/dashboard');
            exit;
        }

        // BUG #1 FIX: use getByIdForEdit() which only hits the jobs table.
        // No JOIN on employer_profiles means the query ALWAYS finds the row
        // regardless of whether the employer has completed their profile.
        $job = $this->jobModel->getByIdForEdit($id);

        // BUG #3 FIX: strict (int) cast on both sides of the ownership check.
        if (!$job || (int)$job['employer_id'] !== (int)$_SESSION['user_id']) {
            flash('error', 'Job not found or access denied.');
            header('Location: ' . BASE_URL . '/employer/dashboard');
            exit;
        }

        $categories = $this->catModel->getAll();
        $errors     = [];
        $old        = $job; // pre-fill form with existing values

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrf();

            // BUG #5 FIX: pass current job deadline as context so validation
            // doesn't reject an unchanged deadline that is today or past.
            [$errors, $old] = $this->validateJobForm($_POST, $job['deadline']);

            if (!$errors) {
                try {
                    $this->jobModel->update($id, [
                        'employer_id'  => (int)$_SESSION['user_id'],
                        'category_id'  => (int)$_POST['category_id'],
                        'title'        => trim($_POST['title']),
                        'description'  => trim($_POST['description']),
                        'requirements' => trim($_POST['requirements'] ?? ''),
                        'salary_range' => trim($_POST['salary_range'] ?? ''),
                        'location'     => trim($_POST['location']     ?? ''),
                        'job_type'     => $_POST['job_type'],
                        'deadline'     => $_POST['deadline'],
                        'blind_review' => isset($_POST['blind_review']) ? 1 : 0,
                    ]);
                    flash('success', 'Job updated successfully.');
                    header('Location: ' . BASE_URL . '/employer/dashboard');
                    exit;
                } catch (\RuntimeException $e) {
                    // BUG #6 FIX: surface DB errors to the user instead of silent failure
                    $errors['db'] = 'Could not save changes. Please try again. (' . $e->getMessage() . ')';
                }
            }
        }

        require BASE_PATH . '/views/employer/job_form.php';
    }

    public function deleteJob(int $id): void {
        requireRole('employer'); verifyCsrf();
        $this->jobModel->deleteByEmployer($id, $_SESSION['user_id']);
        flash('success', 'Job deleted.');
        header('Location: ' . BASE_URL . '/employer/dashboard'); exit;
    }

    // ── Seeker Job Board ──────────────────────────────────────
    public function jobBoard(): void {
        requireRole('seeker');
        $filters = [
            'q'           => trim($_GET['q']           ?? ''),
            'category_id' => (int)($_GET['category_id'] ?? 0),
            'type'        => trim($_GET['type']         ?? ''),
            'location'    => trim($_GET['location']     ?? ''),
            'salary'      => trim($_GET['salary']       ?? ''),
            'sort'        => trim($_GET['sort']         ?? 'newest'),
        ];
        $jobs       = $this->jobModel->getActiveJobs(array_filter($filters, fn($v) => $v !== '' && $v !== 0));
        $categories = $this->catModel->getAll();
        $savedIds   = $this->savedModel->getSavedIds($_SESSION['user_id']);

        // Attach match score if seeker has skills
        $userModel     = new User();
        $seekerProfile = $userModel->getSeekerProfile($_SESSION['user_id']);
        $seekerSkills  = $seekerProfile['skills'] ?? '';
        foreach ($jobs as &$job) {
            $job['match_score']   = skillMatchScore($seekerSkills, $job['title'].' '.$job['description'].' '.($job['requirements'] ?? ''));
            $job['closing_soon']  = daysUntil($job['deadline']) <= 3;
            $job['days_left']     = daysUntil($job['deadline']);
        }
        unset($job);

        require BASE_PATH . '/views/seeker/job_board.php';
    }

    public function jobDetail(int $id): void {
        requireRole('seeker');
        $job = $this->jobModel->getById($id);
        if (!$job) { http_response_code(404); require BASE_PATH . '/views/404.php'; exit; }

        // Increment view counter
        $this->jobModel->incrementView($id);

        $appModel     = new Application();
        $applied      = $appModel->hasApplied($id, $_SESSION['user_id']);
        $isSaved      = $this->savedModel->isSaved($_SESSION['user_id'], $id);
        $userModel    = new User();
        $user         = $userModel->findById($_SESSION['user_id']);
        $seekerProfile= $userModel->getSeekerProfile($_SESSION['user_id']);
        $similarJobs  = $this->jobModel->getSimilarJobs($id, $job['category_id']);

        // Match score + skill gaps for this job
        $seekerSkills = $seekerProfile['skills'] ?? '';
        $matchScore   = skillMatchScore($seekerSkills, $job['title'].' '.$job['description'].' '.($job['requirements'] ?? ''));
        $gaps         = skillGaps($seekerSkills, $job['title'].' '.$job['description'].' '.($job['requirements'] ?? ''));

        // Employer rating
        $employerRating = $appModel->getEmployerRating($job['employer_id']);

        require BASE_PATH . '/views/seeker/job_detail.php';
    }

    /**
     * @param array       $p                Form POST data
     * @param string|null $existingDeadline Pass the current DB deadline when editing so
     *                                      an unchanged past deadline doesn't block saving.
     */
    private function validateJobForm(array $p, ?string $existingDeadline = null): array {
        $errors = [];
        $old    = $p;

        if (empty(trim($p['title']       ?? ''))) $errors['title']       = 'Title is required.';
        if (empty($p['category_id']))              $errors['category_id'] = 'Category is required.';
        if (empty(trim($p['description'] ?? ''))) $errors['description'] = 'Description is required.';
        if (!in_array($p['job_type'] ?? '', ['Full-time','Part-time','Remote'], true)) {
            $errors['job_type'] = 'Select a valid job type.';
        }

        // BUG #5 FIX: when editing, allow the existing deadline unchanged even if past.
        // Only reject if: deadline is missing, or it changed to a past date.
        $newDeadline = $p['deadline'] ?? '';
        if (empty($newDeadline)) {
            $errors['deadline'] = 'Deadline is required.';
        } elseif ($newDeadline !== $existingDeadline && strtotime($newDeadline) < strtotime('today')) {
            $errors['deadline'] = 'Deadline must be today or in the future.';
        }

        return [$errors, $old];
    }
}
