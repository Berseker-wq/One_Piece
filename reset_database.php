<?php
/**
 * Database Reset Script
 * Run this ONCE to clean up corrupted InnoDB tablespaces and reinitialize the database
 * After running, delete this file or restrict access to it
 */

// Remove this file immediately after running!
$reset_token = $_GET['token'] ?? '';
if ($reset_token !== 'RESET_DATABASE_2026') {
    http_response_code(403);
    die('Unauthorized. Invalid or missing token.');
}

@set_time_limit(60);

echo "<h1>Database Reset Tool</h1>";
echo "<p>Resetting the One Piece V3 database...</p>";

// Step 1: Connect to MySQL without database
$mysqli = new mysqli('127.0.0.1', 'root', '', NULL, 3306);
if ($mysqli->connect_errno) {
    die('Fatal: Cannot connect to MySQL: ' . $mysqli->connect_error);
}

$mysqli->set_charset('utf8mb4');

echo "<p>✓ Connected to MySQL</p>";

// Step 1.5: Get the data directory and manually clean up corrupted files
$result = $mysqli->query("SHOW VARIABLES LIKE 'datadir'");
if ($result && $row = $result->fetch_row()) {
    $datadir = $row[1];
    $db_path = rtrim($datadir, '/\\') . DIRECTORY_SEPARATOR . 'one_piece_v3';
    
    if (is_dir($db_path)) {
        echo "<p>Cleaning up corrupted database files in: " . htmlspecialchars($db_path) . "</p>";
        
        // List and delete InnoDB files
        $files_to_remove = ['admins.ibd', 'admins.frm', 'db.opt', 'admins.MYI', 'admins.MYD'];
        foreach ($files_to_remove as $file) {
            $filepath = $db_path . DIRECTORY_SEPARATOR . $file;
            if (file_exists($filepath)) {
                if (@unlink($filepath)) {
                    echo "<p>✓ Deleted: " . htmlspecialchars($file) . "</p>";
                } else {
                    echo "<p>⚠ Could not delete: " . htmlspecialchars($file) . " (may need manual removal)</p>";
                }
            }
        }
        
        // Try to remove other corrupted files
        $scan = @scandir($db_path);
        if ($scan) {
            foreach ($scan as $item) {
                if ($item === '.' || $item === '..') continue;
                $filepath = $db_path . DIRECTORY_SEPARATOR . $item;
                // Only auto-delete .ibd, .frm, .MYI, .MYD files
                if (preg_match('/\.(ibd|frm|MYI|MYD|opt)$/', $item)) {
                    if (@unlink($filepath)) {
                        echo "<p>✓ Deleted: " . htmlspecialchars($item) . "</p>";
                    }
                }
            }
        }
    }
}

echo "<p>Attempting to drop database...</p>";

// Step 2: Drop the entire database (forcefully)
$drop_result = @$mysqli->query("DROP DATABASE IF EXISTS one_piece_v3");
if ($drop_result === false) {
    echo "<p>⚠ Database drop query failed: " . htmlspecialchars($mysqli->error) . "</p>";
    // Try to continue anyway - the database might still be usable
    echo "<p>Attempting to continue with database recreation...</p>";
} else {
    echo "<p>✓ Dropped corrupted database</p>";
}

// Small delay to ensure files are released
sleep(1);

// Step 3: Recreate database
if (!@$mysqli->query("CREATE DATABASE IF NOT EXISTS one_piece_v3 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")) {
    // If creation fails, try to remove the directory manually and retry
    $result = $mysqli->query("SHOW VARIABLES LIKE 'datadir'");
    if ($result && $row = $result->fetch_row()) {
        $db_path = rtrim($row[1], '/\\') . DIRECTORY_SEPARATOR . 'one_piece_v3';
        
        if (is_dir($db_path)) {
            echo "<p>Attempting to manually remove database directory...</p>";
            $files = @scandir($db_path);
            if ($files) {
                foreach ($files as $file) {
                    if ($file !== '.' && $file !== '..') {
                        @unlink($db_path . DIRECTORY_SEPARATOR . $file);
                    }
                }
            }
            @rmdir($db_path);
        }
    }
    
    // Try creating again
    if (!@$mysqli->query("CREATE DATABASE IF NOT EXISTS one_piece_v3 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")) {
        die('Fatal: Cannot create database: ' . $mysqli->error);
    }
}
echo "<p>✓ Created new database</p>";

// Step 4: Select the database
$mysqli->select_db('one_piece_v3');

// Step 5: Create all tables
$tables = [
    "CREATE TABLE IF NOT EXISTS admins (id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(100) UNIQUE, password VARCHAR(255), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(100) UNIQUE, email VARCHAR(255) UNIQUE, password VARCHAR(255), avatar VARCHAR(255) NULL, bio TEXT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS pirates (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255), image VARCHAR(255), anciennement VARCHAR(255) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS arcs (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255), image VARCHAR(255), anciennement VARCHAR(255) NULL, filler TINYINT(1) DEFAULT 0, saga VARCHAR(255) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS emperors (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255), image VARCHAR(255), anciennement VARCHAR(255) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS corsairs (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255), image VARCHAR(255), anciennement VARCHAR(255) NULL, ancien_grand_corsaire TINYINT(1) DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS crews (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255), image VARCHAR(255), anciennement VARCHAR(255) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS crew_members (id INT AUTO_INCREMENT PRIMARY KEY, crew_id INT NOT NULL, name VARCHAR(255), image VARCHAR(255), anciennement VARCHAR(255) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, FOREIGN KEY (crew_id) REFERENCES crews(id) ON DELETE CASCADE)",
    "CREATE TABLE IF NOT EXISTS tomes (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255), image VARCHAR(255), chapters VARCHAR(255) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS others (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255), category VARCHAR(255), image VARCHAR(255), anciennement VARCHAR(255) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)",
];

foreach ($tables as $sql) {
    if (!@$mysqli->query($sql)) {
        echo '<p style="color:orange;">⚠ Warning creating table: ' . htmlspecialchars($mysqli->error) . '</p>';
    }
}
echo "<p>✓ Created all tables</p>";

// Step 6: Clear and create default admin user
// First delete any existing admin users
@$mysqli->query("DELETE FROM admins");

$username = 'admin';
$password = password_hash('admin123', PASSWORD_DEFAULT);
$stmt = $mysqli->prepare("INSERT INTO admins (username, password) VALUES (?, ?)");
if ($stmt) {
    $stmt->bind_param('ss', $username, $password);
    $stmt->execute();
    echo "<p>✓ Created default admin account (admin / admin123)</p>";
} else {
    echo '<p style="color:orange;">⚠ Warning: Could not create admin account: ' . htmlspecialchars($mysqli->error) . '</p>';
}

$mysqli->close();

echo "<hr>";
echo "<h2>Reset Complete!</h2>";
echo "<p><strong>Default login credentials:</strong></p>";
echo "<ul>";
echo "<li>Username: <code>admin</code></li>";
echo "<li>Password: <code>admin123</code></li>";
echo "</ul>";
echo "<p><a href='index.php'>Go to home page</a> | <a href='admin/login.php'>Go to admin login</a></p>";
echo "<p style='color: red;'><strong>IMPORTANT: Delete this file (reset_database.php) immediately after resetting, or restrict access to it for security!</strong></p>";
echo "<p><a href='delete_reset.php?token=DELETE_RESET_TOOL_2026'>Delete reset_database.php automatically</a></p>";
?>
