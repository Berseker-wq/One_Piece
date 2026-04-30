<?php
// Helper script to delete reset_database.php for security
$reset_token = $_GET['token'] ?? '';
if ($reset_token !== 'DELETE_RESET_TOOL_2026') {
    http_response_code(403);
    die('Unauthorized.');
}

$file = __DIR__ . '/reset_database.php';
if (file_exists($file)) {
    if (unlink($file)) {
        echo '<p style="color:green;"><strong>✓ reset_database.php has been deleted.</strong></p>';
        echo '<p><a href="admin/login.php">Go to admin login</a> | <a href="index.php">Go to home</a></p>';
    } else {
        echo '<p style="color:red;"><strong>Error: Could not delete reset_database.php</strong></p>';
        echo '<p>Please delete it manually from your server.</p>';
    }
} else {
    echo '<p>reset_database.php not found (already deleted).</p>';
}
?>
