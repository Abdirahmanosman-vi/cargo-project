<?php
require_once __DIR__ . '/../config/db.php';

class RefreshToken {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function create($userId, $token, $expiresAt) {
        $stmt = $this->db->prepare("
            INSERT INTO refresh_tokens (user_id, token, expires_at)
            VALUES (?, ?, ?)
        ");
        return $stmt->execute([$userId, $token, $expiresAt]);
    }

    public function findByToken($token) {
        $stmt = $this->db->prepare("
            SELECT rt.*, u.id as user_id, u.username, u.email, u.role, u.status
            FROM refresh_tokens rt
            JOIN users u ON rt.user_id = u.id
            WHERE rt.token = ? AND rt.expires_at > NOW() AND u.deleted_at IS NULL AND u.status = 'active'
        ");
        $stmt->execute([$token]);
        return $stmt->fetch();
    }

    public function deleteByToken($token) {
        $stmt = $this->db->prepare("DELETE FROM refresh_tokens WHERE token = ?");
        return $stmt->execute([$token]);
    }

    public function deleteByUserId($userId) {
        $stmt = $this->db->prepare("DELETE FROM refresh_tokens WHERE user_id = ?");
        return $stmt->execute([$userId]);
    }

    public function cleanupExpired() {
        $stmt = $this->db->prepare("DELETE FROM refresh_tokens WHERE expires_at < NOW()");
        return $stmt->execute();
    }
}
