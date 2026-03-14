<?php

namespace App\Controllers;

class CameraController {
    private $pdo;

    public function __construct() {
        require_once __DIR__ . '/../../../config/database.php';
        $this->pdo = $pdo;
    }

    public function showCameraFeed() {
        require_once __DIR__ . '/../Views/camera.php';
    }

    public function getLiveFeeds() {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM camera_streams WHERE status = 'active' ORDER BY created_at DESC");
            $stmt->execute();
            return $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\PDOException $e) {
            error_log('Database error: ' . $e->getMessage());
            return [];
        }
    }

    public function startStream() {
        $streamKey = uniqid('guest_', true);
        
        try {
            $stmt = $this->pdo->prepare("INSERT INTO camera_streams (stream_key, stream_url, status) VALUES (?, ?, 'active')");
            $stmt->execute([$streamKey, 'webrtc://' . $streamKey]);
            return ['success' => true, 'stream_key' => $streamKey];
        } catch (\PDOException $e) {
            error_log('Database error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Could not start stream'];
        }
    }

    public function stopStream($streamKey) {
        try {
            $stmt = $this->pdo->prepare("UPDATE camera_streams SET status = 'inactive' WHERE stream_key = ?");
            $stmt->execute([$streamKey]);
            return ['success' => true];
        } catch (\PDOException $e) {
            error_log('Database error: ' . $e->getMessage());
            return ['success' => false];
        }
    }
}