<?php
require_once 'database.php';

$db = new Database();
$conn = $db->getConnection();

if ($conn) {
    try {
        $sql = file_get_contents(__DIR__ . '/schema.sql');
        $conn->exec($sql);
        echo "Database schema created successfully.\n";
    } catch (PDOException $e) {
        echo "Error creating schema: " . $e->getMessage() . "\n";
    }
} else {
    echo "Failed to connect to database.\n";
}
?>