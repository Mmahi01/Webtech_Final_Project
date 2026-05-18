<?php
// models/User.php — v2 with default_cover_letter, verify employer
class User {
    private PDO $db;
    public function __construct() { $this->db = getDB(); }

    public function findByEmail(string $email): array|false {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email=?');
        $stmt->execute([$email]); return $stmt->fetch();
    }
    public function findById(int $id): array|false {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id=?');
        $stmt->execute([$id]); return $stmt->fetch();
    }
    public function create(array $data): int {
        $stmt = $this->db->prepare(
            'INSERT INTO users (name,email,password_hash,role,file_path) VALUES (:name,:email,:password_hash,:role,:file_path)');
        $stmt->execute($data); return (int)$this->db->lastInsertId();
    }
    public function updateFilePath(int $userId, string $path): void {
        $this->db->prepare('UPDATE users SET file_path=? WHERE id=?')->execute([$path, $userId]);
    }
    public function updatePassword(int $userId, string $hash): void {
        $this->db->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([$hash, $userId]);
    }
    public function getEmployerProfile(int $userId): array|false {
        $stmt = $this->db->prepare('SELECT * FROM employer_profiles WHERE user_id=?');
        $stmt->execute([$userId]); return $stmt->fetch();
    }
    public function upsertEmployerProfile(array $data): void {
        $this->db->prepare(
            'INSERT INTO employer_profiles (user_id,company_name,industry,description,website)
             VALUES (:user_id,:company_name,:industry,:description,:website)
             ON DUPLICATE KEY UPDATE company_name=VALUES(company_name),industry=VALUES(industry),
             description=VALUES(description),website=VALUES(website)')
            ->execute($data);
    }
    public function getSeekerProfile(int $userId): array|false {
        $stmt = $this->db->prepare('SELECT * FROM seeker_profiles WHERE user_id=?');
        $stmt->execute([$userId]); return $stmt->fetch();
    }
    public function upsertSeekerProfile(array $data): void {
        $this->db->prepare(
            'INSERT INTO seeker_profiles (user_id,headline,skills,years_experience,default_cover_letter)
             VALUES (:user_id,:headline,:skills,:years_experience,:default_cover_letter)
             ON DUPLICATE KEY UPDATE headline=VALUES(headline),skills=VALUES(skills),
             years_experience=VALUES(years_experience),default_cover_letter=VALUES(default_cover_letter)')
            ->execute($data);
    }
    public function isProfileComplete(int $userId, string $role): bool {
        if ($role === 'employer') return (bool)$this->getEmployerProfile($userId);
        if ($role === 'seeker')   return (bool)$this->getSeekerProfile($userId);
        return true;
    }
    public function setVerified(int $userId, bool $verified): void {
        $this->db->prepare('UPDATE employer_profiles SET verified=? WHERE user_id=?')
                 ->execute([(int)$verified, $userId]);
    }
    public function getAllEmployers(): array {
        $stmt = $this->db->query(
            "SELECT u.id, u.name, u.email,
                    COALESCE(ep.company_name, '(no profile)') AS company_name,
                    COALESCE(ep.industry,     '—')            AS industry,
                    COALESCE(ep.verified,      0)             AS verified
             FROM users u
             LEFT JOIN employer_profiles ep ON ep.user_id = u.id
             WHERE u.role = 'employer'
             ORDER BY u.created_at DESC");
        return $stmt->fetchAll();
    }
}
