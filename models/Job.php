<?php
// models/Job.php — v2 with view counter, sorting, similar jobs, blind review, competition count
class Job {
    private PDO $db;
    public function __construct() { $this->db = getDB(); }

    public function getActiveJobs(array $filters = []): array {
        $sql = "SELECT j.*, c.name AS category_name,
                       ep.company_name, ep.industry, ep.verified, u.file_path AS company_logo,
                       (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id) AS applicant_count
                FROM jobs j
                JOIN categories        c  ON j.category_id  = c.id
                JOIN employer_profiles ep ON j.employer_id = ep.user_id
                JOIN users             u  ON j.employer_id  = u.id
                WHERE j.status = 'active' AND j.deadline >= CURDATE()";
        $params = [];
        if (!empty($filters['q'])) {
            $sql .= " AND (j.title LIKE :q OR j.description LIKE :q OR ep.company_name LIKE :q OR j.requirements LIKE :q)";
            $params[':q'] = '%' . $filters['q'] . '%';
        }
        if (!empty($filters['category_id'])) { $sql .= " AND j.category_id = :cat"; $params[':cat'] = $filters['category_id']; }
        if (!empty($filters['type']))         { $sql .= " AND j.job_type = :type"; $params[':type'] = $filters['type']; }
        if (!empty($filters['location']))     { $sql .= " AND j.location LIKE :loc"; $params[':loc'] = '%'.$filters['location'].'%'; }
        if (!empty($filters['salary']))       { $sql .= " AND j.salary_range LIKE :sal"; $params[':sal'] = '%'.$filters['salary'].'%'; }

        // Sorting
        $sort = $filters['sort'] ?? 'newest';
        $sql .= match($sort) {
            'deadline' => " ORDER BY j.deadline ASC",
            'salary'   => " ORDER BY j.salary_range ASC",
            default    => " ORDER BY j.created_at DESC",
        };
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Full job detail with employer info — used by seekers & public views.
     * Uses LEFT JOINs so a job is always found even if employer profile is incomplete.
     */
    public function getById(int $id): array|false {
        $stmt = $this->db->prepare(
            "SELECT j.*,
                    COALESCE(c.name, 'Uncategorised') AS category_name,
                    COALESCE(ep.company_name, '')      AS company_name,
                    COALESCE(ep.industry,     '')      AS industry,
                    ep.description AS company_desc,
                    ep.website,
                    COALESCE(ep.verified, 0)           AS verified,
                    u.file_path                        AS company_logo,
                    (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id) AS applicant_count
             FROM jobs j
             LEFT JOIN categories        c  ON j.category_id = c.id
             LEFT JOIN employer_profiles ep ON j.employer_id = ep.user_id
             LEFT JOIN users             u  ON j.employer_id = u.id
             WHERE j.id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Minimal fetch for EDIT operations — only hits the jobs table.
     * Ownership is verified by the controller, not here.
     * Can NEVER return false for a real job regardless of profile state.
     */
    public function getByIdForEdit(int $id): array|false {
        $stmt = $this->db->prepare("SELECT * FROM jobs WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function incrementView(int $id): void {
        $this->db->prepare("UPDATE jobs SET view_count = view_count + 1 WHERE id = ?")->execute([$id]);
    }

    public function getSimilarJobs(int $jobId, int $categoryId, int $limit = 3): array {
        $stmt = $this->db->prepare(
            "SELECT j.*, c.name AS category_name, ep.company_name,
                    (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id) AS applicant_count
             FROM jobs j
             JOIN categories        c  ON j.category_id = c.id
             JOIN employer_profiles ep ON j.employer_id = ep.user_id
             WHERE j.category_id = ? AND j.id != ? AND j.status = 'active' AND j.deadline >= CURDATE()
             ORDER BY j.created_at DESC LIMIT ?");
        $stmt->execute([$categoryId, $jobId, $limit]);
        return $stmt->fetchAll();
    }

    public function getByEmployer(int $employerId): array {
        $stmt = $this->db->prepare(
            "SELECT j.*, c.name AS category_name, COUNT(a.id) AS application_count
             FROM jobs j JOIN categories c ON j.category_id = c.id
             LEFT JOIN applications a ON a.job_id = j.id
             WHERE j.employer_id = ? GROUP BY j.id ORDER BY j.created_at DESC");
        $stmt->execute([$employerId]);
        return $stmt->fetchAll();
    }

    public function create(array $data): int {
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO jobs
                 (employer_id, category_id, title, description, requirements,
                  salary_range, location, job_type, deadline, blind_review, status)
                 VALUES
                 (:employer_id, :category_id, :title, :description, :requirements,
                  :salary_range, :location, :job_type, :deadline, :blind_review, 'active')");
            $stmt->execute([
                ':employer_id'  => $data['employer_id'],
                ':category_id'  => $data['category_id'],
                ':title'        => $data['title'],
                ':description'  => $data['description'],
                ':requirements' => $data['requirements'],
                ':salary_range' => $data['salary_range'],
                ':location'     => $data['location'],
                ':job_type'     => $data['job_type'],
                ':deadline'     => $data['deadline'],
                ':blind_review' => $data['blind_review'],
            ]);
            return (int)$this->db->lastInsertId();
        } catch (\PDOException $e) {
            throw new \RuntimeException('Failed to create job: ' . $e->getMessage(), 0, $e);
        }
    }

    public function update(int $id, array $data): void {
        try {
            $stmt = $this->db->prepare(
                "UPDATE jobs
                 SET category_id   = :category_id,
                     title         = :title,
                     description   = :description,
                     requirements  = :requirements,
                     salary_range  = :salary_range,
                     location      = :location,
                     job_type      = :job_type,
                     deadline      = :deadline,
                     blind_review  = :blind_review
                 WHERE id          = :id
                   AND employer_id = :employer_id");
            $stmt->execute([
                ':category_id'  => $data['category_id'],
                ':title'        => $data['title'],
                ':description'  => $data['description'],
                ':requirements' => $data['requirements'],
                ':salary_range' => $data['salary_range'],
                ':location'     => $data['location'],
                ':job_type'     => $data['job_type'],
                ':deadline'     => $data['deadline'],
                ':blind_review' => $data['blind_review'],
                ':id'           => $id,
                ':employer_id'  => $data['employer_id'],
            ]);
        } catch (\PDOException $e) {
            throw new \RuntimeException('Failed to update job: ' . $e->getMessage(), 0, $e);
        }
    }

    public function toggleStatus(int $id, int $employerId): string|false {
        $stmt = $this->db->prepare("SELECT status FROM jobs WHERE id=? AND employer_id=?");
        $stmt->execute([$id, $employerId]);
        $job = $stmt->fetch();
        if (!$job) return false;
        $new = $job['status'] === 'active' ? 'closed' : 'active';
        $this->db->prepare("UPDATE jobs SET status=? WHERE id=?")->execute([$new, $id]);
        return $new;
    }

    public function softDelete(int $id): void {
        $this->db->prepare("UPDATE jobs SET status='closed' WHERE id=?")->execute([$id]);
    }

    public function deleteByEmployer(int $id, int $employerId): void {
        $this->db->prepare("DELETE FROM jobs WHERE id=? AND employer_id=?")->execute([$id, $employerId]);
    }

    public function getAllAdmin(array $filters = []): array {
        $sql = "SELECT j.*, c.name AS category_name,
                       COALESCE(ep.company_name, '(no profile)') AS company_name,
                       COUNT(a.id) AS application_count
                FROM jobs j
                LEFT JOIN categories        c  ON j.category_id = c.id
                LEFT JOIN employer_profiles ep ON j.employer_id = ep.user_id
                LEFT JOIN applications      a  ON a.job_id      = j.id";
        $params = []; $where = [];
        if (!empty($filters['category_id'])) { $where[] = "j.category_id=:cat"; $params[':cat'] = $filters['category_id']; }
        if (!empty($filters['status']))      { $where[] = "j.status=:status";    $params[':status'] = $filters['status']; }
        if ($where) $sql .= " WHERE " . implode(' AND ', $where);
        $sql .= " GROUP BY j.id ORDER BY j.created_at DESC";
        $stmt = $this->db->prepare($sql); $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getStats(): array {
        return [
            'total_jobs'  => $this->db->query("SELECT COUNT(*) FROM jobs")->fetchColumn(),
            'total_apps'  => $this->db->query("SELECT COUNT(*) FROM applications")->fetchColumn(),
            'apps_by_cat' => $this->db->query(
                "SELECT c.name, COUNT(a.id) AS total FROM categories c
                 LEFT JOIN jobs j ON j.category_id=c.id
                 LEFT JOIN applications a ON a.job_id=j.id
                 GROUP BY c.id ORDER BY total DESC")->fetchAll(),
        ];
    }
}
