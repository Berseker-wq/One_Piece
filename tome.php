<?php
// Page Tome : placeholder pour informations de volumes
require_once __DIR__ . '/db.php';
$db = get_db();

function table_exists($db, $table) {
  $res = $db->query("SHOW TABLES LIKE '" . $db->real_escape_string($table) . "'");
  return $res && $res->num_rows > 0;
}

function column_exists($db, $table, $column) {
  $res = $db->query("SHOW COLUMNS FROM `" . $db->real_escape_string($table) . "` LIKE '" . $db->real_escape_string($column) . "'");
  return $res && $res->num_rows > 0;
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <link rel="stylesheet" href="CSS/style.css">
  <title>Tome</title>
</head>
<body>
  <?php $current = basename($_SERVER['PHP_SELF']); ?>
  <header>
    <nav class="navbar navbar-expand-lg bg-light full-bg">
      <div class="container-fluid">
        <a class="navbar-brand" href="index.php">
          <img src="Images/Mugiwara.png" alt="Mugiwara">
          <span class="brand-text">Equipage</span>
        </a>
        <div class="collapse navbar-collapse" id="navbarNav">
          <ul class="navbar-nav">
            <li class="nav-item"><a class="nav-link <?= $current === 'index.php' ? 'active' : '' ?>" href="index.php">Accueil</a></li>
            <li class="nav-item"><a class="nav-link <?= $current === 'arc.php' ? 'active' : '' ?>" href="arc.php">Arcs</a></li>
            <li class="nav-item"><a class="nav-link <?= $current === 'Equipage.php' ? 'active' : '' ?>" href="Equipage.php">Équipage</a></li>
            <li class="nav-item"><a class="nav-link <?= $current === 'MarineGouv.php' ? 'active' : '' ?>" href="MarineGouv.php">Gouvernement</a></li>
            <li class="nav-item"><a class="nav-link <?= $current === 'tome.php' ? 'active' : '' ?>" href="tome.php">Tome</a></li>
            <li class="nav-item"><a class="nav-link <?= $current === 'scan.php' ? 'active' : '' ?>" href="scan.php">Scan</a></li>
            <?php if (isset($_SESSION['user_id'])): ?>
              <?php
                // Récupérer l'avatar de l'utilisateur
                $user_avatar = null;
                $stmt = $db->prepare("SELECT avatar FROM users WHERE id = ?");
                $stmt->bind_param('i', $_SESSION['user_id']);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($result && $row = $result->fetch_assoc()) {
                  $user_avatar = $row['avatar'];
                }
              ?>
              <li class="nav-item">
                <a class="nav-link d-flex align-items-center" href="profile.php">
                  <?php if ($user_avatar): ?>
                    <img src="uploads/<?= htmlspecialchars($user_avatar) ?>" alt="Avatar" class="rounded-circle mr-2" style="width: 24px; height: 24px; object-fit: cover;">
                  <?php else: ?>
                    <span class="mr-2">👤</span>
                  <?php endif; ?>
                  <?= htmlspecialchars($_SESSION['username']) ?>
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link" href="logout_user.php">Déconnexion</a>
              </li>
            <?php else: ?>
              <li class="nav-item">
                <a class="nav-link" href="login_user.php">Connexion</a>
              </li>
              <li class="nav-item">
                <a class="nav-link" href="register.php">Inscription</a>
              </li>
            <?php endif; ?>
          </ul>
        </div>
      </div>
    </nav>
  </header>

  <main class="container my-4">
    <h1>Tome</h1>
    <?php
    // fetch tomes from database
    $tomes = [];
    $res = $db->query("SHOW TABLES LIKE 'tomes'");
    if ($res && $res->num_rows > 0) {
        if (!column_exists($db, 'tomes', 'chapters')) {
            $db->query("ALTER TABLE tomes ADD COLUMN chapters VARCHAR(255) NULL");
        }
        $r2 = $db->query("SELECT id, name, image, chapters FROM tomes ORDER BY id DESC");
        while ($t = $r2->fetch_assoc()) $tomes[] = $t;
    }
    ?>
    <?php if (empty($tomes)): ?>
      <p class="text-muted">Aucun tome enregistré.</p>
    <?php else: ?>
      <div class="row">
        <?php foreach($tomes as $t): ?>
          <div class="col-md-4 mb-3">
            <div class="card">
              <?php if (!empty($t['image'])): ?>
                <img class="card-img-top" src="uploads/<?=htmlspecialchars($t['image'])?>" alt="<?=htmlspecialchars($t['name'])?>">
              <?php endif; ?>
              <div class="card-body">
                <h5 class="card-title"><?=htmlspecialchars($t['name'])?></h5>
                <?php if (!empty($t['chapters'])): ?>
                  <p class="card-text">Chapitres : <?=htmlspecialchars($t['chapters'])?></p>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>

</body>
</html>