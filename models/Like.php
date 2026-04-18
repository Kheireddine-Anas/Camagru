<?php
require_once __DIR__ . '/../config/database.php';

class Like {
    private $conn;
    private $table = "likes";

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Add a like to an image
     */
    public function add($imageId, $userId) {
        // Check if already liked
        if ($this->hasLiked($imageId, $userId)) {
            return false;
        }
        
        $query = "INSERT INTO " . $this->table . " (image_id, user_id) VALUES (:image_id, :user_id)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':image_id', $imageId, PDO::PARAM_INT);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        
        return $stmt->execute();
    }

    /**
     * Remove a like from an image
     */
    public function remove($imageId, $userId) {
        $query = "DELETE FROM " . $this->table . " WHERE image_id = :image_id AND user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':image_id', $imageId, PDO::PARAM_INT);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        
        return $stmt->execute();
    }

    /**
     * Toggle like (add if not liked, remove if liked)
     */
    public function toggle($imageId, $userId) {
        if ($this->hasLiked($imageId, $userId)) {
            $this->remove($imageId, $userId);
            return ['liked' => false, 'count' => $this->getCount($imageId)];
        } else {
            $this->add($imageId, $userId);
            return ['liked' => true, 'count' => $this->getCount($imageId)];
        }
    }

    /**
     * Check if user has liked an image
     */
    public function hasLiked($imageId, $userId) {
        $query = "SELECT id FROM " . $this->table . " WHERE image_id = :image_id AND user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':image_id', $imageId, PDO::PARAM_INT);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->rowCount() > 0;
    }

    /**
     * Get like count for an image
     */
    public function getCount($imageId) {
        $query = "SELECT COUNT(*) as count FROM " . $this->table . " WHERE image_id = :image_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':image_id', $imageId, PDO::PARAM_INT);
        $stmt->execute();
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)$row['count'];
    }

    /**
     * Get all users who liked an image
     */
    public function getLikers($imageId) {
        $query = "SELECT u.id, u.username 
                  FROM " . $this->table . " l
                  JOIN users u ON l.user_id = u.id
                  WHERE l.image_id = :image_id
                  ORDER BY l.created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':image_id', $imageId, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
