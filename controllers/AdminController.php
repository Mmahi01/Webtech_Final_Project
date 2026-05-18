<?php
// controllers/AdminController.php — v2 with employer verification
require_once BASE_PATH . '/config/helpers.php';

class AdminController {
    private Category $catModel;
    private Job      $jobModel;
    private User     $userModel;

    public function __construct() {
        $this->catModel   = new Category();
        $this->jobModel   = new Job();
        $this->userModel  = new User();
    }

    public function dashboard(): void {
        requireRole('admin');
        $stats      = $this->jobModel->getStats();
        $categories = $this->catModel->getAll();
        require BASE_PATH . '/views/admin/dashboard.php';
    }

    public function categories(): void {
        requireRole('admin');
        $errors = []; $editCat = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrf();
            $catAction = $_POST['cat_action'] ?? '';
            if ($catAction === 'create') {
                $name = trim($_POST['name'] ?? '');
                if (!$name) { $errors['name'] = 'Category name is required.'; }
                else { try { $this->catModel->create($name); flash('success','Category created.'); } catch (PDOException $e) { $errors['name'] = 'Category already exists.'; } if (!$errors) { header('Location: ' . BASE_URL . '/admin/categories'); exit; } }
            } elseif ($catAction === 'update') {
                $id = (int)$_POST['id']; $name = trim($_POST['name'] ?? '');
                if (!$name) { $errors['name'] = 'Name is required.'; }
                else { $this->catModel->update($id, $name); flash('success','Category updated.'); header('Location: ' . BASE_URL . '/admin/categories'); exit; }
            } elseif ($catAction === 'delete') {
                $id = (int)$_POST['id'];
                if (!$this->catModel->delete($id)) flash('error','Cannot delete: jobs are using this category.');
                else flash('success','Category deleted.');
                header('Location: ' . BASE_URL . '/admin/categories'); exit;
            }
        }
        if (isset($_GET['edit'])) $editCat = $this->catModel->getById((int)$_GET['edit']);
        $categories = $this->catModel->getAll();
        require BASE_PATH . '/views/admin/categories.php';
    }

    public function jobs(): void {
        requireRole('admin');
        $filters = ['category_id'=>(int)($_GET['category_id']??0), 'status'=>$_GET['status']??''];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrf();
            if (isset($_POST['soft_delete_id'])) {
                $this->jobModel->softDelete((int)$_POST['soft_delete_id']);
                flash('success','Job closed.'); header('Location: ' . BASE_URL . '/admin/jobs'); exit;
            }
        }
        $jobs       = $this->jobModel->getAllAdmin(array_filter($filters));
        $categories = $this->catModel->getAll();
        require BASE_PATH . '/views/admin/jobs.php';
    }

    public function employers(): void {
        requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrf();
            $uid     = (int)$_POST['user_id'];
            $action  = $_POST['action'] ?? '';
            $this->userModel->setVerified($uid, $action === 'verify');
            flash('success', $action === 'verify' ? 'Employer verified.' : 'Verification removed.');
            header('Location: ' . BASE_URL . '/admin/employers'); exit;
        }
        $employers = $this->userModel->getAllEmployers();
        require BASE_PATH . '/views/admin/employers.php';
    }
}
