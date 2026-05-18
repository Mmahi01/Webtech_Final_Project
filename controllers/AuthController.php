<?php
// controllers/AuthController.php  — TASK 1

require_once BASE_PATH . '/config/helpers.php';

class AuthController {
    private User $userModel;

    public function __construct() {
        $this->userModel = new User();
    }

    // ── Registration ──────────────────────────────────────────
    public function register(): void {
        $errors = [];
        $old    = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrf();

            $name     = trim($_POST['name']     ?? '');
            $email    = trim($_POST['email']    ?? '');
            $password = trim($_POST['password'] ?? '');
            $confirm  = trim($_POST['confirm']  ?? '');
            $role     = $_POST['role']          ?? '';
            $old      = compact('name', 'email', 'role');

            // Validation
            if (!$name)  $errors['name']  = 'Name is required.';
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Valid email required.';
            } elseif ($this->userModel->findByEmail($email)) {
                $errors['email'] = 'Email already registered.';
            }
            if (strlen($password) < 8) {
                $errors['password'] = 'Password must be at least 8 characters.';
            }
            if ($password !== $confirm) {
                $errors['confirm'] = 'Passwords do not match.';
            }
            if (!in_array($role, ['employer', 'seeker'], true)) {
                $errors['role'] = 'Please select a role.';
            }

            // Optional file upload
            $filePath = null;
            if (!empty($_FILES['file']['name'])) {
                $fileType = $role === 'employer' ? 'logo' : 'resume';
                try {
                    $filePath = handleUpload($_FILES['file'], $fileType);
                } catch (RuntimeException $e) {
                    $errors['file'] = $e->getMessage();
                }
            }

            if (!$errors) {
                $userId = $this->userModel->create([
                    'name'          => $name,
                    'email'         => $email,
                    'password_hash' => password_hash($password, PASSWORD_BCRYPT),
                    'role'          => $role,
                    'file_path'     => $filePath,
                ]);
                flash('success', 'Account created! Please log in.');
                header('Location: ' . BASE_URL . '/login');
                exit;
            }
        }

        require BASE_PATH . '/views/auth/register.php';
    }

    // ── Login ─────────────────────────────────────────────────
    public function login(): void {
        if (!empty($_SESSION['user_id'])) {
            $this->redirectByRole($_SESSION['role']);
        }

        $errors = [];
        $old    = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrf();

            $email    = trim($_POST['email']    ?? '');
            $password = trim($_POST['password'] ?? '');
            $old      = ['email' => $email];

            if (!$email)    $errors['email']    = 'Email is required.';
            if (!$password) $errors['password'] = 'Password is required.';

            if (!$errors) {
                $user = $this->userModel->findByEmail($email);
                if (!$user || !password_verify($password, $user['password_hash'])) {
                    $errors['general'] = 'Invalid email or password.';
                } else {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['name']    = $user['name'];
                    $_SESSION['role']    = $user['role'];
                    session_regenerate_id(true);
                    $this->redirectByRole($user['role']);
                }
            }
        }

        require BASE_PATH . '/views/auth/login.php';
    }

    // ── Logout ────────────────────────────────────────────────
    public function logout(): void {
        session_destroy();
        header('Location: ' . BASE_URL . '/login');
        exit;
    }

    // ── Profile completion / edit ─────────────────────────────
    public function profile(): void {
        requireAuth();
        $userId = $_SESSION['user_id'];
        $role   = $_SESSION['role'];
        $errors = [];

        $employerProfile = $role === 'employer' ? ($this->userModel->getEmployerProfile($userId) ?: []) : [];
        $seekerProfile   = $role === 'seeker'   ? ($this->userModel->getSeekerProfile($userId)   ?: []) : [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrf();

            if ($role === 'employer') {
                $companyName = trim($_POST['company_name'] ?? '');
                $industry    = trim($_POST['industry']     ?? '');
                $description = trim($_POST['description']  ?? '');
                $website     = trim($_POST['website']      ?? '');

                if (!$companyName) $errors['company_name'] = 'Company name is required.';
                if (!$industry)    $errors['industry']     = 'Industry is required.';

                if (!$errors) {
                    $this->userModel->upsertEmployerProfile([
                        'user_id'      => $userId,
                        'company_name' => $companyName,
                        'industry'     => $industry,
                        'description'  => $description,
                        'website'      => $website,
                    ]);

                    // Re-upload logo
                    if (!empty($_FILES['logo']['name'])) {
                        try {
                            $path = handleUpload($_FILES['logo'], 'logo');
                            $this->userModel->updateFilePath($userId, $path);
                        } catch (RuntimeException $e) {
                            $errors['logo'] = $e->getMessage();
                        }
                    }

                    if (!$errors) {
                        flash('success', 'Profile updated.');
                        header('Location: ' . BASE_URL . '/profile');
                        exit;
                    }
                }

            } elseif ($role === 'seeker') {
                $headline = trim($_POST['headline']         ?? '');
                $skills   = trim($_POST['skills']           ?? '');
                $years    = (int)($_POST['years_experience'] ?? 0);

                if (!$headline) $errors['headline'] = 'Headline is required.';
                if ($years < 0) $errors['years']    = 'Years must be 0 or more.';

                if (!$errors) {
                    $this->userModel->upsertSeekerProfile([
                        'user_id'              => $userId,
                        'headline'             => $headline,
                        'skills'               => $skills,
                        'years_experience'     => $years,
                        'default_cover_letter' => trim($_POST['default_cover_letter'] ?? ''),
                    ]);

                    // Re-upload resume
                    if (!empty($_FILES['resume']['name'])) {
                        try {
                            $path = handleUpload($_FILES['resume'], 'resume');
                            $this->userModel->updateFilePath($userId, $path);
                        } catch (RuntimeException $e) {
                            $errors['resume'] = $e->getMessage();
                        }
                    }

                    if (!$errors) {
                        flash('success', 'Profile updated.');
                        header('Location: ' . BASE_URL . '/profile');
                        exit;
                    }
                }
            }

            // Password change (both roles)
            if (!empty($_POST['current_password'])) {
                $user = $this->userModel->findById($userId);
                if (!password_verify($_POST['current_password'], $user['password_hash'])) {
                    $errors['current_password'] = 'Current password is incorrect.';
                } elseif (strlen($_POST['new_password'] ?? '') < 8) {
                    $errors['new_password'] = 'New password must be at least 8 characters.';
                } else {
                    $this->userModel->updatePassword($userId,
                        password_hash($_POST['new_password'], PASSWORD_BCRYPT));
                    flash('success', 'Password changed.');
                }
            }
        }

        $profileComplete = $this->userModel->isProfileComplete($userId, $role);
        $user            = $this->userModel->findById($userId);

        require BASE_PATH . '/views/auth/profile.php';
    }

    // ── Helpers ───────────────────────────────────────────────
    private function redirectByRole(string $role): void {
        match($role) {
            'employer' => header('Location: ' . BASE_URL . '/employer/dashboard'),
            'seeker'   => header('Location: ' . BASE_URL . '/jobs'),
            'admin'    => header('Location: ' . BASE_URL . '/admin/dashboard'),
            default    => header('Location: ' . BASE_URL . '/login'),
        };
        exit;
    }
}
