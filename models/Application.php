<?php
// models/Application.php — v2 with interview scheduling, ratings, CSV export
class Application {
    private PDO $db;
    public function __construct() { $this->db = getDB(); }

    public function hasApplied(int $jobId, int $seekerId): bool {
        $stmt = $this->db->prepare('SELECT id FROM applications WHERE job_id=? AND seeker_id=?');
        $stmt->execute([$jobId, $seekerId]); return (bool)$stmt->fetch();
    }

    public function apply(array $data): int {
        $stmt = $this->db->prepare(
            'INSERT INTO applications (job_id,seeker_id,cover_letter,resume_path) VALUES (:job_id,:seeker_id,:cover_letter,:resume_path)');
        $stmt->execute($data); return (int)$this->db->lastInsertId();
    }

    public function getBySeekerDetailed(int $seekerId): array {
        $stmt = $this->db->prepare(
            "SELECT a.*, j.title AS job_title, j.location, ep.company_name, a.status, a.created_at,
                    i.scheduled_at AS interview_at
             FROM applications a JOIN jobs j ON a.job_id=j.id
             JOIN employer_profiles ep ON j.employer_id=ep.user_id
             LEFT JOIN interviews i ON i.application_id=a.id
             WHERE a.seeker_id=? ORDER BY a.created_at DESC");
        $stmt->execute([$seekerId]); return $stmt->fetchAll();
    }

    public function getByJobId(int $jobId, bool $blind = false): array {
        $nameSql = $blind ? "'Applicant #' || ROW_NUMBER() OVER (ORDER BY a.created_at)" : 'u.name';
        $stmt = $this->db->prepare(
            "SELECT a.*, u.name AS seeker_name, u.email AS seeker_email,
                    sp.headline, sp.skills, sp.years_experience,
                    i.scheduled_at AS interview_at,
                    j.blind_review
             FROM applications a JOIN users u ON a.seeker_id=u.id
             LEFT JOIN seeker_profiles sp ON sp.user_id=a.seeker_id
             LEFT JOIN interviews i ON i.application_id=a.id
             JOIN jobs j ON a.job_id=j.id
             WHERE a.job_id=? ORDER BY a.created_at DESC");
        $stmt->execute([$jobId]); return $stmt->fetchAll();
    }

    public function updateStatus(int $id, string $status): bool {
        $allowed = ['Submitted','Reviewed','Shortlisted','Interviewed','Rejected'];
        if (!in_array($status, $allowed, true)) return false;
        return $this->db->prepare('UPDATE applications SET status=? WHERE id=?')->execute([$status, $id]);
    }

    public function getFunnelByJob(int $jobId): array {
        $stmt = $this->db->prepare('SELECT status, COUNT(*) AS cnt FROM applications WHERE job_id=? GROUP BY status');
        $stmt->execute([$jobId]); return $stmt->fetchAll();
    }

    // Interview scheduling
    public function scheduleInterview(int $appId, string $scheduledAt, string $notes = ''): void {
        $stmt = $this->db->prepare(
            'INSERT INTO interviews (application_id,scheduled_at,notes) VALUES (?,?,?)
             ON DUPLICATE KEY UPDATE scheduled_at=VALUES(scheduled_at), notes=VALUES(notes)');
        $stmt->execute([$appId, $scheduledAt, $notes]);
    }

    // Seeker success rate
    public function getSuccessRate(int $seekerId): array {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS total,
                    SUM(status != 'Submitted') AS responded
             FROM applications WHERE seeker_id=?");
        $stmt->execute([$seekerId]); return $stmt->fetch();
    }

    // Employer rating
    public function saveRating(int $employerId, int $seekerId, int $rating, string $review = ''): void {
        $this->db->prepare(
            'INSERT INTO employer_ratings (employer_id,seeker_id,rating,review) VALUES (?,?,?,?)
             ON DUPLICATE KEY UPDATE rating=VALUES(rating), review=VALUES(review)')
            ->execute([$employerId, $seekerId, $rating, $review]);
    }

    public function getEmployerRating(int $employerId): float {
        $stmt = $this->db->prepare('SELECT AVG(rating) FROM employer_ratings WHERE employer_id=?');
        $stmt->execute([$employerId]);
        return round((float)$stmt->fetchColumn(), 1);
    }

    // CSV export data for a job
    public function getCSVData(int $jobId): array {
        $stmt = $this->db->prepare(
            "SELECT u.name, u.email, sp.headline, sp.skills, sp.years_experience,
                    a.status, a.created_at, a.cover_letter, a.resume_path
             FROM applications a JOIN users u ON a.seeker_id=u.id
             LEFT JOIN seeker_profiles sp ON sp.user_id=a.seeker_id
             WHERE a.job_id=? ORDER BY a.created_at DESC");
        $stmt->execute([$jobId]); return $stmt->fetchAll();
    }
}
