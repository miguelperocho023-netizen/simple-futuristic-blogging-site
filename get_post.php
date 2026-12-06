<?php
require_once 'db.php';
require_once 'post_store.php';
header('Content-Type: application/json; charset=utf-8');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    http_response_code(400);
    echo json_encode(['error' => 'INVALID_REQUEST']);
    exit;
}
try {
    if ($pdo) {
        $post = public_post($pdo, $id);
    } else {
        $posts = require 'sample_posts.php';
        $post = null;
        foreach ($posts as $sample) {
            if ($sample['id'] === $id) { $post = $sample; break; }
        }
    }
    if (!$post) {
        http_response_code(404);
        echo json_encode(['error' => 'NODE_NOT_FOUND']);
        exit;
    }
    echo json_encode($post);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'QUERY_FAILED']);
}
