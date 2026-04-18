<?php
require_once __DIR__ . '/../config/database.php';

class Image {
    private $conn;
    private $table = "images";

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Create a new image record
     */
    public function create($userId, $imagePath, $description = null, $isPublic = 1) {
        $query = "INSERT INTO " . $this->table . " (user_id, image_path, description, is_public) 
                  VALUES (:user_id, :image_path, :description, :is_public)";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':image_path', $imagePath);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':is_public', $isPublic, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    /**
     * Get all images for a specific user
     */
    public function getUserImages($userId, $limit = 10, $offset = 0) {
        $query = "SELECT i.*, u.username 
                  FROM " . $this->table . " i
                  JOIN users u ON i.user_id = u.id
                  WHERE i.user_id = :user_id
                  ORDER BY i.created_at DESC
                  LIMIT :limit OFFSET :offset";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get all images from all users (for gallery)
     */
    public function getAllImages($limit = 5, $offset = 0) {
        $query = "SELECT i.*, u.username, u.profile_photo,
                  (SELECT COUNT(*) FROM likes WHERE image_id = i.id) as like_count,
                  (SELECT COUNT(*) FROM comments WHERE image_id = i.id) as comment_count
                  FROM " . $this->table . " i
                  JOIN users u ON i.user_id = u.id
                  WHERE i.is_public = 1
                  ORDER BY i.created_at DESC
                  LIMIT :limit OFFSET :offset";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get total count of all public images
     */
    public function getTotalCount() {
        $query = "SELECT COUNT(*) as total FROM " . $this->table . " WHERE is_public = 1";
        $stmt = $this->conn->query($query);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }

    /**
     * Get total count of user's images
     */
    public function getUserImageCount($userId) {
        $query = "SELECT COUNT(*) as total FROM " . $this->table . " WHERE user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }

    /**
     * Get a single image by ID
     */
    public function getById($imageId) {
        $query = "SELECT i.*, u.username, u.profile_photo 
                  FROM " . $this->table . " i
                  JOIN users u ON i.user_id = u.id
                  WHERE i.id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $imageId, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Delete an image (with ownership verification)
     */
    public function delete($imageId, $userId) {
        // First verify ownership
        $query = "SELECT image_path FROM " . $this->table . " 
                  WHERE id = :id AND user_id = :user_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $imageId, PDO::PARAM_INT);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        
        $image = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$image) {
            return false; // Image not found or user doesn't own it
        }
        
        // Delete from database
        $query = "DELETE FROM " . $this->table . " WHERE id = :id AND user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $imageId, PDO::PARAM_INT);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            // Delete physical file
            $filepath = __DIR__ . '/../' . $image['image_path'];
            if (file_exists($filepath)) {
                unlink($filepath);
            }
            return true;
        }
        
        return false;
    }

    /**
     * Update image privacy setting
     */
    public function updatePrivacy($imageId, $isPublic) {
        $query = "UPDATE " . $this->table . " SET is_public = :is_public WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':is_public', $isPublic, PDO::PARAM_INT);
        $stmt->bindParam(':id', $imageId, PDO::PARAM_INT);
        
        return $stmt->execute();
    }

    /**
     * Check if user owns the image
     */
    public function isOwner($imageId, $userId) {
        $query = "SELECT id FROM " . $this->table . " WHERE id = :id AND user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $imageId, PDO::PARAM_INT);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->rowCount() > 0;
    }
}
?>
