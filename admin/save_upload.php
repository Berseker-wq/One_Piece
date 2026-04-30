<?php
require_once __DIR__ . '/../db.php';
session_start();
if (!isset($_SESSION['admin_id'])) { http_response_code(403); echo 'Forbidden'; exit; }

$type = $_POST['type'] ?? '';
$name = trim($_POST['name'] ?? '');
if (!$type || !$name) { header('Location: dashboard.php'); exit; }

$allowed = ['pirates','arcs','emperors','corsairs','crews','crew_members','others','tomes'];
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
// optional filler flag for arcs
$filler_flag = (!empty($_POST['filler']) && $_POST['filler'] == '1') ? 1 : 0;
// optional saga field for arcs
$saga = trim($_POST['saga'] ?? '');
// optional chapters field for tomes
$chapters = trim($_POST['chapters'] ?? '');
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

// helper to add 'filler' boolean column for arcs
function add_filler_column($db, $table) {
    $res = $db->query("SHOW COLUMNS FROM `" . $db->real_escape_string($table) . "` LIKE 'filler'");
    if ($res && $res->num_rows === 0) {
        return $db->query("ALTER TABLE `" . $db->real_escape_string($table) . "` ADD COLUMN filler TINYINT(1) DEFAULT 0");
    }
    return true;
}

// helper to add 'saga' varchar column for arcs
function add_saga_column($db, $table) {
    $res = $db->query("SHOW COLUMNS FROM `" . $db->real_escape_string($table) . "` LIKE 'saga'");
    if ($res && $res->num_rows === 0) {
        return $db->query("ALTER TABLE `" . $db->real_escape_string($table) . "` ADD COLUMN saga VARCHAR(255) NULL");
    }
    return true;
}

// helper to add 'chapters' varchar column for tomes
function add_chapters_column($db, $table) {
    $res = $db->query("SHOW COLUMNS FROM `" . $db->real_escape_string($table) . "` LIKE 'chapters'");
    if ($res && $res->num_rows === 0) {
        return $db->query("ALTER TABLE `" . $db->real_escape_string($table) . "` ADD COLUMN chapters VARCHAR(255) NULL");
    }
    return true;
}

// helper to create 'others' table
function create_others_table($db) {
    $q = "CREATE TABLE IF NOT EXISTS others (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255), category VARCHAR(255), image VARCHAR(255), anciennement VARCHAR(255) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)";
    return $db->query($q);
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
    // if 'others', ensure table exists
    if ($type === 'others') {
        if (!table_exists($db, 'others')) {
            if (!create_others_table($db)) {
                header('Location: dashboard.php?added=0&err=missing_table&table=others'); exit;
            }
        }
    }
    if (!table_exists($db, $type)) {
        header('Location: dashboard.php?added=0&err=missing_table&table=' . urlencode($type)); exit;
    }
    // for generic tables, try to add anciennement column and include value if provided
    add_anciennement_column($db, $type);
    // if arcs table, ensure filler column exists
    if ($type === 'arcs') add_filler_column($db, 'arcs');
    // if corsairs table, also ensure ancien_grand_corsaire column exists and include value
    if ($type === 'corsairs') add_ancien_grand_column($db, 'corsairs');
    // if tomes table, ensure chapters column exists
    if ($type === 'tomes') add_chapters_column($db, 'tomes');
    if ($anciennement !== '') {
        if ($type === 'corsairs') {
            $stmt = $db->prepare("INSERT INTO corsairs (name, image, anciennement, ancien_grand_corsaire) VALUES (?, ?, ?, ?)");
            $stmt->bind_param('sssi', $name, $imageName, $anciennement, $ancien_grand);
        } elseif ($type === 'arcs') {
            // ensure saga column exists if needed
            add_saga_column($db, 'arcs');
            $stmt = $db->prepare("INSERT INTO arcs (name, image, anciennement, filler, saga) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param('sssiss', $name, $imageName, $anciennement, $filler_flag, $saga);
        } elseif ($type === 'tomes') {
            $stmt = $db->prepare("INSERT INTO tomes (name, image, anciennement, chapters) VALUES (?, ?, ?, ?)");
            $stmt->bind_param('ssss', $name, $imageName, $anciennement, $chapters);
        } elseif ($type === 'others') {
            // include category in others
            $category = trim($_POST['category'] ?? '');
            $stmt = $db->prepare("INSERT INTO others (name, category, image, anciennement) VALUES (?, ?, ?, ?)");
            $stmt->bind_param('ssss', $name, $category, $imageName, $anciennement);
        } else {
            $stmt = $db->prepare("INSERT INTO $type (name, image, anciennement) VALUES (?, ?, ?)");
            $stmt->bind_param('sss', $name, $imageName, $anciennement);
        }
    } else {
        if ($type === 'corsairs') {
            $stmt = $db->prepare("INSERT INTO corsairs (name, image, ancien_grand_corsaire) VALUES (?, ?, ?)");
            $stmt->bind_param('ssi', $name, $imageName, $ancien_grand);
        } elseif ($type === 'arcs') {
            add_saga_column($db, 'arcs');
            $stmt = $db->prepare("INSERT INTO arcs (name, image, filler, saga) VALUES (?, ?, ?, ?)");
            $stmt->bind_param('ssis', $name, $imageName, $filler_flag, $saga);
        } elseif ($type === 'tomes') {
            $stmt = $db->prepare("INSERT INTO tomes (name, image, chapters) VALUES (?, ?, ?)");
            $stmt->bind_param('sss', $name, $imageName, $chapters);
        } elseif ($type === 'others') {
            $category = trim($_POST['category'] ?? '');
            $stmt = $db->prepare("INSERT INTO others (name, category, image) VALUES (?, ?, ?)");
            $stmt->bind_param('sss', $name, $category, $imageName);
        } else {
            $stmt = $db->prepare("INSERT INTO $type (name, image) VALUES (?, ?)");
            $stmt->bind_param('ss', $name, $imageName);
        }
    }
    $stmt->execute();
}

header('Location: dashboard.php?added=1&type=' . urlencode($type));
exit;
