<?php
require_once __DIR__ . '/../db.php';
session_start();
if (!isset($_SESSION['admin_id'])) { http_response_code(403); echo 'Forbidden'; exit; }

$type = $_POST['type'] ?? '';
$name = trim($_POST['name'] ?? '');
if (!$type || !$name) { header('Location: dashboard.php'); exit; }

$allowed = ['pirates','arcs','emperors','corsairs','crews','crew_members'];
if (!in_array($type, $allowed)) { header('Location: dashboard.php'); exit; }

$uploadDir = __DIR__ . '/../uploads/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

$imageName = null;
if (!empty($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $tmp = $_FILES['image']['tmp_name'];
    $basename = basename($_FILES['image']['name']);
    $ext = pathinfo($basename, PATHINFO_EXTENSION);
    $ext = strtolower($ext);
    $allowedExt = ['jpg','jpeg','png','gif'];
    if (!in_array($ext, $allowedExt)) {
        header('Location: dashboard.php?added=0'); exit;
    }
    $safe = uniqid() . '.' . $ext;
    move_uploaded_file($tmp, $uploadDir . $safe);
    $imageName = $safe;
}

$db = get_db();
// optional 'anciennement' field (old name)
$anciennement = trim($_POST['anciennement'] ?? '');
// optional flag for corsairs
$ancien_grand = (!empty($_POST['ancien_grand_corsaire']) && $_POST['ancien_grand_corsaire'] == '1') ? 1 : 0;
// helper: check table exists
function table_exists($db, $table) {
    $res = $db->query("SHOW TABLES LIKE '" . $db->real_escape_string($table) . "'");
    return $res && $res->num_rows > 0;
}

// function to create crews and crew_members tables (if missing)
function create_crews_tables($db) {
    $queries = [
        "CREATE TABLE IF NOT EXISTS crews (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255), image VARCHAR(255), anciennement VARCHAR(255) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
        "CREATE TABLE IF NOT EXISTS crew_members (id INT AUTO_INCREMENT PRIMARY KEY, crew_id INT NOT NULL, name VARCHAR(255), image VARCHAR(255), anciennement VARCHAR(255) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (crew_id) REFERENCES crews(id) ON DELETE CASCADE)",
    ];
    foreach ($queries as $q) {
        if (!$db->query($q)) {
            return false;
        }
    }
    return true;
}

// verify required tables for crew operations
// helper to add 'anciennement' column if missing
function add_anciennement_column($db, $table) {
    // check column
    $res = $db->query("SHOW COLUMNS FROM `" . $db->real_escape_string($table) . "` LIKE 'anciennement'");
    if ($res && $res->num_rows === 0) {
        return $db->query("ALTER TABLE `" . $db->real_escape_string($table) . "` ADD COLUMN anciennement VARCHAR(255) NULL");
    }
    return true;
}

// helper to add ancien_grand_corsaire boolean column for corsairs
function add_ancien_grand_column($db, $table) {
    $res = $db->query("SHOW COLUMNS FROM `" . $db->real_escape_string($table) . "` LIKE 'ancien_grand_corsaire'");
    if ($res && $res->num_rows === 0) {
        return $db->query("ALTER TABLE `" . $db->real_escape_string($table) . "` ADD COLUMN ancien_grand_corsaire TINYINT(1) DEFAULT 0");
    }
    return true;
}

if ($type === 'crews') {
    if (!table_exists($db, 'crews')) {
        // try to create the needed tables automatically
        if (!create_crews_tables($db)) {
            header('Location: dashboard.php?added=0&err=missing_table&table=crews'); exit;
        }
    }
    // ensure 'anciennement' column exists
    add_anciennement_column($db, 'crews');
    if ($anciennement !== '') {
        $stmt = $db->prepare("INSERT INTO crews (name, image, anciennement) VALUES (?, ?, ?)");
        $stmt->bind_param('sss', $name, $imageName, $anciennement);
    } else {
        $stmt = $db->prepare("INSERT INTO crews (name, image) VALUES (?, ?)");
        $stmt->bind_param('ss', $name, $imageName);
    }
    $stmt->execute();
} elseif ($type === 'crew_members') {
    if (!table_exists($db, 'crew_members') || !table_exists($db, 'crews')) {
        // try to create crews tables
        if (!create_crews_tables($db)) {
            header('Location: dashboard.php?added=0&err=missing_table&table=crew_members'); exit;
        }
    }
    $crew_id = intval($_POST['crew_id'] ?? 0);
    if ($crew_id <= 0) { header('Location: dashboard.php?added=0&err=missing_crew'); exit; }
    add_anciennement_column($db, 'crew_members');
    if ($anciennement !== '') {
        $stmt = $db->prepare("INSERT INTO crew_members (crew_id, name, image, anciennement) VALUES (?, ?, ?, ?)");
        $stmt->bind_param('isss', $crew_id, $name, $imageName, $anciennement);
    } else {
        $stmt = $db->prepare("INSERT INTO crew_members (crew_id, name, image) VALUES (?, ?, ?)");
        $stmt->bind_param('iss', $crew_id, $name, $imageName);
    }
    $stmt->execute();
} else {
    // generic insert for existing tables
    if (!table_exists($db, $type)) {
        header('Location: dashboard.php?added=0&err=missing_table&table=' . urlencode($type)); exit;
    }
    // for generic tables, try to add anciennement column and include value if provided
    add_anciennement_column($db, $type);
    // if corsairs table, also ensure ancien_grand_corsaire column exists and include value
    if ($type === 'corsairs') add_ancien_grand_column($db, 'corsairs');
    if ($anciennement !== '') {
        if ($type === 'corsairs') {
            $stmt = $db->prepare("INSERT INTO corsairs (name, image, anciennement, ancien_grand_corsaire) VALUES (?, ?, ?, ?)");
            $stmt->bind_param('sssi', $name, $imageName, $anciennement, $ancien_grand);
        } else {
            $stmt = $db->prepare("INSERT INTO $type (name, image, anciennement) VALUES (?, ?, ?)");
            $stmt->bind_param('sss', $name, $imageName, $anciennement);
        }
    } else {
        if ($type === 'corsairs') {
            $stmt = $db->prepare("INSERT INTO corsairs (name, image, ancien_grand_corsaire) VALUES (?, ?, ?)");
            $stmt->bind_param('ssi', $name, $imageName, $ancien_grand);
        } else {
            $stmt = $db->prepare("INSERT INTO $type (name, image) VALUES (?, ?)");
            $stmt->bind_param('ss', $name, $imageName);
        }
    }
    $stmt->execute();
}

header('Location: dashboard.php?added=1&type=' . urlencode($type));
exit;
