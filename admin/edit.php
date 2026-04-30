<?php
require_once __DIR__ . '/../db.php';
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit; }

$type = $_GET['type'] ?? '';
$id = intval($_GET['id'] ?? 0);
$allowed = ['pirates','arcs','emperors','corsairs','crews','crew_members','tomes','others'];
if (!$type || $id <= 0 || !in_array($type, $allowed)) { header('Location: dashboard.php'); exit; }

$db = get_db();

function column_exists($db, $table, $col) {
  $t = $db->real_escape_string($table);
  $c = $db->real_escape_string($col);
  $res = $db->query("SHOW COLUMNS FROM `$t` LIKE '$c'");
  return $res && $res->num_rows > 0;
}

function add_anciennement_column($db, $table) {
  // try to add the column if missing; return true on success
  if (column_exists($db, $table, 'anciennement')) return true;
  $t = $db->real_escape_string($table);
  return (bool)$db->query("ALTER TABLE `$t` ADD COLUMN anciennement VARCHAR(255) NULL");
}

function add_ancien_grand_column($db, $table) {
  $res = $db->query("SHOW COLUMNS FROM `" . $db->real_escape_string($table) . "` LIKE 'ancien_grand_corsaire'");
  if ($res && $res->num_rows === 0) {
    return $db->query("ALTER TABLE `" . $db->real_escape_string($table) . "` ADD COLUMN ancien_grand_corsaire TINYINT(1) DEFAULT 0");
  }
  return true;
}

function add_filler_column($db, $table) {
  $res = $db->query("SHOW COLUMNS FROM `" . $db->real_escape_string($table) . "` LIKE 'filler'");
  if ($res && $res->num_rows === 0) {
    return $db->query("ALTER TABLE `" . $db->real_escape_string($table) . "` ADD COLUMN filler TINYINT(1) DEFAULT 0");
  }
  return true;
}

function add_saga_column($db, $table) {
  $res = $db->query("SHOW COLUMNS FROM `" . $db->real_escape_string($table) . "` LIKE 'saga'");
  if ($res && $res->num_rows === 0) {
    return $db->query("ALTER TABLE `" . $db->real_escape_string($table) . "` ADD COLUMN saga VARCHAR(255) NULL");
  }
  return true;
}

// helper to bind parameters to a mysqli_stmt using references (call_user_func_array requires refs)
function stmt_bind_params($stmt, $types, $values) {
  // $values should be an array of values (scalars)
  $refs = [];
  foreach ($values as $k => $v) {
    $refs[$k] = &$values[$k];
  }
  array_unshift($refs, $types);
  return call_user_func_array([$stmt, 'bind_param'], $refs);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $ancien = trim($_POST['anciennement'] ?? '');
    // image upload handling
    $imageName = null;
    if (!empty($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $tmp = $_FILES['image']['tmp_name'];
        $basename = basename($_FILES['image']['name']);
        $ext = strtolower(pathinfo($basename, PATHINFO_EXTENSION));
        $allowedExt = ['jpg','jpeg','png','gif'];
        if (!in_array($ext, $allowedExt)) { header('Location: dashboard.php?added=0'); exit; }
        $safe = uniqid() . '.' . $ext;
        move_uploaded_file($tmp, __DIR__ . '/../uploads/' . $safe);
        $imageName = $safe;
    }

    if ($type === 'crew_members') {
    $crew_id = intval($_POST['crew_id'] ?? 0);
    // ensure anciennement column exists if possible
    $hasAnc = column_exists($db, 'crew_members', 'anciennement');
    if (!$hasAnc) $hasAnc = add_anciennement_column($db, 'crew_members');

    // build query depending on available fields
    $cols = 'crew_id = ?, name = ?';
    if ($hasAnc) $cols .= ', anciennement = ?';
    if ($imageName) $cols .= ', image = ?';
    $sql = "UPDATE crew_members SET $cols WHERE id = ?";
    $stmt = $db->prepare($sql);
    if ($imageName && $hasAnc) {
      $stmt->bind_param('isssi', $crew_id, $name, $ancien, $imageName, $id);
    } elseif ($imageName && !$hasAnc) {
      $stmt->bind_param('issi', $crew_id, $name, $imageName, $id);
    } elseif (!$imageName && $hasAnc) {
      $stmt->bind_param('issi', $crew_id, $name, $ancien, $id);
    } else {
      $stmt->bind_param('isi', $crew_id, $name, $id);
    }
    } else {
    // for other tables, attempt to ensure anciennement exists then include it only if present
    $hasAnc = column_exists($db, $type, 'anciennement');
    if (!$hasAnc) $hasAnc = add_anciennement_column($db, $type);

    $cols = 'name = ?';
    if ($hasAnc) $cols .= ', anciennement = ?';
    if ($imageName) $cols .= ', image = ?';
    // special: corsairs may include ancien_grand_corsaire flag
    $includeAncienGrand = false;
    if ($type === 'corsairs') {
      $includeAncienGrand = add_ancien_grand_column($db, 'corsairs');
      if ($includeAncienGrand) $cols .= ', ancien_grand_corsaire = ?';
    }
    // special: arcs may include filler flag
    $includeFiller = false;
    if ($type === 'arcs') {
      $includeFiller = add_filler_column($db, 'arcs');
      if ($includeFiller) $cols .= ', filler = ?';
      // saga
      $includeSaga = add_saga_column($db, 'arcs');
      if ($includeSaga) $cols .= ', saga = ?';
    }
    // special: tomes may include chapters field
    $includeChapters = false;
    if ($type === 'tomes') {
      $includeChapters = true;
      $cols .= ', chapters = ?';
    }
    $sql = "UPDATE $type SET $cols WHERE id = ?";
    $stmt = $db->prepare($sql);
    // dynamically build types and values in the exact same order as the SQL placeholders
    $values = [];
    $types = '';
    // name is always first
    $values[] = $name; $types .= 's';
    if ($hasAnc) { $values[] = $ancien; $types .= 's'; }
    if ($imageName) { $values[] = $imageName; $types .= 's'; }
    if ($includeAncienGrand) { $anc_val = intval($_POST['ancien_grand_corsaire'] ?? 0); $values[] = $anc_val; $types .= 'i'; }
    if ($includeFiller) { $fill_val = intval($_POST['filler'] ?? 0); $values[] = $fill_val; $types .= 'i'; }
    if (!empty($includeSaga)) { $saga_val = trim($_POST['saga'] ?? ''); $values[] = $saga_val; $types .= 's'; }
    if ($includeChapters) { $chapters_val = trim($_POST['chapters'] ?? ''); $values[] = $chapters_val; $types .= 's'; }
    // finally id
    $values[] = $id; $types .= 'i';
    // bind using helper that creates references
    stmt_bind_params($stmt, $types, $values);
    }
  $stmt->execute();
  header('Location: dashboard.php?updated=1&type=' . urlencode($type)); exit;
}

// GET: load current record
$res = $db->query("SELECT * FROM $type WHERE id = " . $id);
if (!$res || $res->num_rows === 0) { header('Location: dashboard.php'); exit; }
$row = $res->fetch_assoc();

// fetch crews for dropdown if needed
$crews = [];
$cres = $db->query("SHOW TABLES LIKE 'crews'");
if ($cres && $cres->num_rows > 0) {
  $r2 = $db->query("SELECT id, name FROM crews ORDER BY name");
  while ($c = $r2->fetch_assoc()) $crews[] = $c;
}

?>
<!doctype html>
<html><head><meta charset="utf-8"><title>Edit</title>
<link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head><body class="p-3">
<div class="container">
  <h3>Edit <?=htmlspecialchars($type)?> #<?=$id?></h3>
  <form method="post" enctype="multipart/form-data">
    <div class="form-group"><label>Nom</label><input class="form-control" name="name" value="<?=htmlspecialchars($row['name'])?>"></div>
    <div class="form-group"><label>Anciennement (optionnel)</label><input class="form-control" name="anciennement" value="<?=htmlspecialchars($row['anciennement'] ?? '')?>"></div>
    <?php if ($type === 'crew_members'): ?>
      <div class="form-group"><label>Équipage</label>
        <select name="crew_id" class="form-control">
          <?php foreach($crews as $c): ?>
            <option value="<?=intval($c['id'])?>" <?= (intval($row['crew_id']) === intval($c['id'])) ? 'selected' : '' ?>><?=htmlspecialchars($c['name'])?></option>
          <?php endforeach; ?>
        </select>
      </div>
    <?php endif; ?>
    <?php if ($type === 'tomes'): ?>
      <div class="form-group"><label>Chapitres (ex: 1-20)</label><input class="form-control" name="chapters" value="<?=htmlspecialchars($row['chapters'] ?? '')?>" placeholder="ex: 1-20, 21-30"></div>
    <?php endif; ?>
    <?php if ($type === 'corsairs'): ?>
      <?php $isAncGrand = intval($row['ancien_grand_corsaire'] ?? 0); ?>
      <div class="form-group form-check">
        <input type="checkbox" class="form-check-input" id="ancien_grand_corsaire" name="ancien_grand_corsaire" value="1" <?= $isAncGrand ? 'checked' : '' ?> >
        <label class="form-check-label" for="ancien_grand_corsaire">Ancien Grand Corsaire</label>
      </div>
    <?php endif; ?>
    <?php if ($type === 'arcs'): ?>
      <?php $isFiller = intval($row['filler'] ?? 0); ?>
      <div class="form-group form-check">
        <input type="checkbox" class="form-check-input" id="filler" name="filler" value="1" <?= $isFiller ? 'checked' : '' ?> >
        <label class="form-check-label" for="filler">Filler (optionnel)</label>
      </div>
      <?php $sagaVal = htmlspecialchars($row['saga'] ?? ''); ?>
      <div class="form-group"><label>Saga (optionnel)</label><input class="form-control" name="saga" value="<?= $sagaVal ?>" placeholder="ex: East Blue, Alabasta"></div>
    <?php endif; ?>
    <div class="form-group"><label>Image (laisser vide pour garder)</label><input class="form-control-file" type="file" name="image"></div>
    <button class="btn btn-primary">Sauvegarder</button>
    <a class="btn btn-secondary" href="dashboard.php">Annuler</a>
  </form>
</div>
</body></html>
