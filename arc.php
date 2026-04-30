<?php
require_once __DIR__ . '/db.php';
$db = get_db();

// Arc page: liste des arcs. Commentaires en français ajoutés.

// helper to detect column
function column_exists($db, $table, $col) {
  $res = $db->query("SHOW COLUMNS FROM `" . $db->real_escape_string($table) . "` LIKE '" . $db->real_escape_string($col) . "'");
  return $res && $res->num_rows > 0;
}

// determine if we should filter by filler
$show = $_GET['show'] ?? 'all'; // all or filler or nonfiller
$where = '';
$params = [];
if ($show === 'filler') {
  $where = "WHERE filler = 1";
} elseif ($show === 'nonfiller') {
  $where = "WHERE filler = 0";
}

// build select columns depending on schema
$cols = 'id, name, image';
if (column_exists($db, 'arcs', 'filler')) $cols .= ', filler';
$res = $db->query("SELECT $cols FROM arcs $where ORDER BY id DESC");
$arcs = [];
if ($res) {
  while ($r = $res->fetch_assoc()) $arcs[] = $r;
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <link rel="stylesheet" href="CSS/style.css">
  <title>Arcs</title>
</head>
<body>
  <?php $current = basename($_SERVER['PHP_SELF']); ?>
  <header>
    <nav class="navbar navbar-expand-lg bg-light full-bg">
      <div class="container-fluid">
        <a class="navbar-brand" href="Equipage.php">
          <img src="Images/Mugiwara.png" alt="Mugiwara">
          <span class="brand-text">Equipage</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
          <ul class="navbar-nav">
            <li class="nav-item">
              <a class="nav-link <?= $current === 'index.php' ? 'active' : '' ?>" href="index.php">Accueil</a>
            </li>
            <li class="nav-item">
              <a class="nav-link <?= $current === 'arc.php' ? 'active' : '' ?>" href="arc.php">Arcs</a>
            </li>
            <li class="nav-item">
              <a class="nav-link <?= $current === 'Equipage.php' ? 'active' : '' ?>" href="Equipage.php">Équipage</a>
            </li>
            <!-- removed duplicate '#arcs' anchor link (no content) -->
            <li class="nav-item">
              <a class="nav-link <?= $current === 'index.php' ? '' : '' ?>" href="#corsairs">Grand Corsaires</a>
            </li>
            <li class="nav-item">
              <a class="nav-link <?= $current === 'MarineGouv.php' ? 'active' : '' ?>" href="MarineGouv.php">Gouvernement</a>
            </li>
            <li class="nav-item">
              <a class="nav-link <?= $current === 'tome.php' ? 'active' : '' ?>" href="tome.php">Tome</a>
            </li>
            <li class="nav-item">
              <a class="nav-link <?= $current === 'scan.php' ? 'active' : '' ?>" href="scan.php">Scan</a>
            </li>
            <li class="nav-item">
              <a class="nav-link disabled">Indisponible</a>
            </li>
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

            <script>
            // General profile binder
            (function(){
              var map = { 'luffy':'Luffy.php','nami':'Nami.php','zoro':'Zoro.php','sanji':'Sanji.php','ussop':'Ussop.php','usopp':'Ussop.php' };
              function bindProfiles(){
                document.querySelectorAll('img').forEach(function(img){
                  var a = (img.getAttribute('alt')||'').trim().toLowerCase();
                  if (map[a]){ img.style.cursor='pointer'; img.addEventListener('click', function(){ location.href = map[a]; }); }
                });
                document.querySelectorAll('a, h5, h1, p, span').forEach(function(el){
                  var text = (el.textContent||'').trim().toLowerCase();
                  if (map[text]){ el.style.cursor='pointer'; el.addEventListener('click', function(){ location.href = map[text]; }); }
                });
              }
              if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', bindProfiles); else bindProfiles();
            })();
            </script>
          </ul>
        </div>
      </div>
    </nav>
  </header>
  <div class="container my-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h1>Arcs</h1>
      <div>
        <a class="btn btn-sm btn-primary" href="admin/dashboard.php">Dashboard</a>
      </div>
    </div>

        <div class="mb-3">
      <form method="get" class="form-inline">
        <label class="mr-2">Filtrer :</label>
        <select name="show" class="form-control mr-2">
          <option value="all" <?= $show === 'all' ? 'selected' : '' ?>>Tous</option>
          <option value="filler" <?= $show === 'filler' ? 'selected' : '' ?>>Filler</option>
          <option value="nonfiller" <?= $show === 'nonfiller' ? 'selected' : '' ?>>Non-Filler</option>
        </select>
        <button class="btn btn-sm btn-outline-primary">Appliquer</button>
      </form>
    </div>

    <div class="row">
      <?php if (empty($arcs)): ?>
        <div class="col-12">Aucun arc trouvé.</div>
      <?php else: ?>
        <?php foreach($arcs as $a): ?>
          <div class="col-md-4 mb-3">
            <div class="card h-100">
              <?php if (!empty($a['image'])): ?>
                <img src="uploads/<?=htmlspecialchars($a['image'])?>" class="card-img-top">
              <?php endif; ?>
              <div class="card-body">
                <h5 class="card-title"><?=htmlspecialchars($a['name'])?> <?php if (!empty($a['filler'])): ?><span class="badge badge-info">Filler</span><?php endif; ?></h5>
                <?php if (!empty($a['saga'])): ?><p class="mb-0"><small class="text-muted">Saga: <?=htmlspecialchars($a['saga'])?></small></p><?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>

<script>
// Make any image with alt="Luffy" redirect to Luffy.php when clicked
(function(){
  function bindLuffy(){
    document.querySelectorAll('img').forEach(function(img){
      var alt = (img.getAttribute('alt') || '').trim().toLowerCase();
      if (alt === 'luffy'){
        img.style.cursor = 'pointer';
        img.addEventListener('click', function(){ window.location.href = 'Luffy.php'; });
      }
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', bindLuffy); else bindLuffy();
})();
</script>
