<?php
// 1. Include your existing database connection
require_once 'db.php';

// 2. Check if an ID was actually sent by the UI
if (isset($_GET['id'])) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ?");
        $stmt->execute([$_GET['id']]);
        $post = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($post) {
            // Send the data back as a clean JSON package
            header('Content-Type: application/json');
            echo json_encode($post);
        } else {
            // Post ID not found in database
            http_response_code(404);
            echo json_encode(["error" => "NODE_NOT_FOUND"]);
        }
    } catch (Exception $e) {
        // Database error
        http_response_code(500);
        echo json_encode(["error" => "QUERY_FAILED"]);
    }
} else {
    // No ID provided
    http_response_code(400);
    echo json_encode(["error" => "INVALID_REQUEST"]);
}
?>