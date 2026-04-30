<?php
require_once __DIR__ . '/../db.php';
session_start();

function ensure_admins_table($db) {
  // Enable exception throwing for mysqli
  $db->report_mode = MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT;
  
  try {
    @$db->query("SET FOREIGN_KEY_CHECKS = 0");
    
    $res = $db->query("SHOW TABLES LIKE 'admins'");
    $table_exists = $res && $res->num_rows > 0;
    
    // If table exists, try to use it; if corrupted, we need to handle it
    if ($table_exists) {
      $check = @$db->query("SELECT 1 FROM admins LIMIT 1");
      if ($check === false) {
        // Table is corrupted - drop it
        @$db->query("DROP TABLE IF EXISTS admins");
        $table_exists = false;
      }
    }
    
    // Create table if it doesn't exist or was corrupted
    if (!$table_exists) {
      // Make sure no remnants exist
      @$db->query("DROP TABLE IF EXISTS admins");
      
      // Try to create - let exceptions propagate if tablespace error occurs
      $db->query("CREATE TABLE admins (id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(100) UNIQUE, password VARCHAR(255), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
      
      // create default admin
      $username = 'admin';
      $password = password_hash('admin123', PASSWORD_DEFAULT);
      $stmt = $db->prepare("INSERT INTO admins (username, password) VALUES (?, ?)");
      $stmt->bind_param('ss', $username, $password);
      $stmt->execute();
    }
  } catch (mysqli_sql_exception $e) {
    // Re-throw to be caught in the POST handler
    throw $e;
  }
}

if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php'); exit;
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = $_POST['username'] ?? '';
    $p = $_POST['password'] ?? '';
    $db = get_db();
    
    // Try to ensure admins table exists, catching tablespace errors
    try {
        ensure_admins_table($db);
    } catch (mysqli_sql_exception $e) {
        if (strpos($e->getMessage(), 'tablespace') !== false || strpos($e->getMessage(), 'DISCARD') !== false) {
            $error = 'Database corruption detected. Please run the <a href="../reset_database.php?token=RESET_DATABASE_2026" style="color:blue;text-decoration:underline;">database reset tool</a> to fix this issue.';
        } else {
            $error = 'Database error: ' . htmlspecialchars($e->getMessage());
        }
    } catch (Exception $e) {
        $error = 'Error: ' . htmlspecialchars($e->getMessage());
    }
    
    // Only proceed with login if we didn't encounter an error
    if (!$error) {
        $stmt = $db->prepare('SELECT id, password FROM admins WHERE username = ?');
        $stmt->bind_param('s', $u);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows === 1) {
            $stmt->bind_result($id, $hash);
            $stmt->fetch();
            if (password_verify($p, $hash)) {
                $_SESSION['admin_id'] = $id;
                header('Location: dashboard.php'); exit;
            }
        }
        $error = 'Identifiants invalides.';
    }
}
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Admin login</title></head>
<body>
  <h2>Connexion Admin</h2>
  <?php if ($error): ?>
    <p style="color:red;">
      <?php 
        // Check if error contains HTML (database corruption message with link)
        if (strpos($error, '<a') !== false) {
          echo $error;
        } else {
          echo htmlspecialchars($error);
        }
      ?>
    </p>
  <?php endif; ?>
  <form method="post">
    <label>Utilisateur: <input name="username"></label><br>
    <label>Mot de passe: <input name="password" type="password"></label><br>
    <button type="submit">Se connecter</button>
  </form>
</body>
</html>
