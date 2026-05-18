<?php
// models/SavedJob.php
class SavedJob {
    private PDO $db;

    public function __construct() {
        $this->db = getDB();
    }

    public function toggle(int $userId, int $jobId): string {
        $stmt = $this->db->prepare(
            'SELECT id FROM saved_jobs WHERE user_id = ? AND job_id = ?'
        );
        $stmt->execute([$userId, $jobId]);
        if ($stmt->fetch()) {
            $del = $this->db->prepare('DELETE FROM saved_jobs WHERE user_id = ? AND job_id = ?');
            $del->execute([$userId, $jobId]);
            return 'removed';
        }
        $ins = $this->db->prepare('INSERT INTO saved_jobs (user_id, job_id) VALUES (?,?)');
        $ins->execute([$userId, $jobId]);
        return 'saved';
    }

    public function isSaved(int $userId, int $jobId): bool {
        $stmt = $this->db->prepare(
            'SELECT id FROM saved_jobs WHERE user_id = ? AND job_id = ?'
        );
        $stmt->execute([$userId, $jobId]);
        return (bool)$stmt->fetch();
    }

    public function getSavedByUser(int $userId): array {
        $stmt = $this->db->prepare(
            "SELECT sj.*, j.title, j.location, j.job_type, j.salary_range,
                    j.deadline, j.status,
                    ep.company_name, c.name AS category_name
             FROM saved_jobs sj
             JOIN jobs              j  ON sj.job_id    = j.id
             JOIN employer_profiles ep ON j.employer_id = ep.user_id
             JOIN categories        c  ON j.category_id = c.id
             WHERE sj.user_id = ? AND j.status = 'active' AND j.deadline >= CURDATE()
             ORDER BY sj.created_at DESC"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function getSavedIds(int $userId): array {
        $stmt = $this->db->prepare('SELECT job_id FROM saved_jobs WHERE user_id = ?');
        $stmt->execute([$userId]);
        return array_column($stmt->fetchAll(), 'job_id');
    }
}
