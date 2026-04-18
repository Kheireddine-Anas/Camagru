<?php
require_once __DIR__ . '/../config/database.php';

class Comment {
    private $conn;
    private $table = "comments";

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Add a comment to an image
     */
    public function add($imageId, $userId, $content) {
        // Sanitize content
        $content = trim($content);
        if (empty($content)) {
            return false;
        }
        
        $query = "INSERT INTO " . $this->table . " (image_id, user_id, content) 
                  VALUES (:image_id, :user_id, :content)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':image_id', $imageId, PDO::PARAM_INT);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindParam(':content', $content);
        
        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    /**
     * Delete a comment (only by owner)
     */
    public function delete($commentId, $userId) {
        // 1. Get comment and image ownership info
        $query = "SELECT c.user_id as comment_owner, i.user_id as image_owner 
                  FROM " . $this->table . " c
                  JOIN images i ON c.image_id = i.id
                  WHERE c.id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $commentId, PDO::PARAM_INT);
        $stmt->execute();
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$row) {
            return false; // Comment not found
        }
        
        // 2. Check permissions: Either comment author OR image owner can delete
        if ($row['comment_owner'] != $userId && $row['image_owner'] != $userId) {
            return false;
        }
        
        // 3. Perform delete
        $query = "DELETE FROM " . $this->table . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $commentId, PDO::PARAM_INT);
        
        return $stmt->execute();
    }

    /**
     * Get all comments for an image
     */
    public function getByImageId($imageId, $limit = 50, $offset = 0) {
        $query = "SELECT c.*, u.username 
                  FROM " . $this->table . " c
                  JOIN users u ON c.user_id = u.id
                  WHERE c.image_id = :image_id
                  ORDER BY c.created_at ASC
                  LIMIT :limit OFFSET :offset";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':image_id', $imageId, PDO::PARAM_INT);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get comment count for an image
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
     * Get a single comment by ID
     */
    public function getById($commentId) {
        $query = "SELECT c.*, u.username 
                  FROM " . $this->table . " c
                  JOIN users u ON c.user_id = u.id
                  WHERE c.id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $commentId, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
