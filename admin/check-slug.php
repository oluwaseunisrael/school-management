<?php
session_start();
include '../config/conn.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$slug = $_POST['slug'] ?? '';
$post_id = $_POST['post_id'] ?? 0;

if (empty($slug)) {
    echo json_encode(['available' => false]);
    exit();
}

// Check if slug exists
$sql = "SELECT id FROM blog_posts WHERE slug = ?";
$params = [$slug];

if ($post_id > 0) {
    $sql .= " AND id != ?";
    $params[] = $post_id;
}

$stmt = mysqli_prepare($conn, $sql);
if (count($params) == 1) {
    mysqli_stmt_bind_param($stmt, "s", $params[0]);
} else {
    mysqli_stmt_bind_param($stmt, "si", $params[0], $params[1]);
}

mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);

if (mysqli_stmt_num_rows($stmt) == 0) {
    // Slug is available
    echo json_encode(['available' => true]);
} else {
    // Slug is taken, suggest alternatives
    $counter = 1;
    $base_slug = $slug;
    
    while (true) {
        $suggested_slug = $base_slug . '-' . $counter;
        
        $check_sql = "SELECT id FROM blog_posts WHERE slug = ?";
        if ($post_id > 0) {
            $check_sql .= " AND id != ?";
        }
        
        $stmt2 = mysqli_prepare($conn, $check_sql);
        if ($post_id > 0) {
            mysqli_stmt_bind_param($stmt2, "si", $suggested_slug, $post_id);
        } else {
            mysqli_stmt_bind_param($stmt2, "s", $suggested_slug);
        }
        
        mysqli_stmt_execute($stmt2);
        mysqli_stmt_store_result($stmt2);
        
        if (mysqli_stmt_num_rows($stmt2) == 0) {
            echo json_encode([
                'available' => false,
                'suggested_slug' => $suggested_slug
            ]);
            mysqli_stmt_close($stmt2);
            break;
        }
        
        $counter++;
        mysqli_stmt_close($stmt2);
    }
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>