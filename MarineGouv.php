<?php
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

$categories = [
  'Gorosei',
  'Chevalier Divin',
  'CP0',
  'Amiral en chef',
  'Amiral',
  'Vice-Amiral',
  'Sword'
];

$entries = [];
if (table_exists($db, 'others')) {
  if (!column_exists($db, 'others', 'category')) {
    $db->query("ALTER TABLE others ADD COLUMN category VARCHAR(255) NULL");
  }
  if (!column_exists($db, 'others', 'anciennement')) {
    $db->query("ALTER TABLE others ADD COLUMN anciennement VARCHAR(255) NULL");
  }
  $stmt = $db->prepare("SELECT id, name, category, image, anciennement FROM others ORDER BY id DESC");
  $stmt->execute();
  $res = $stmt->get_result();
  while ($r = $res->fetch_assoc()) {
    $entries[] = $r;
  }
}

function find_by_category($entries, $cat) {
  $out = [];
  foreach ($entries as $e) {
    if (!isset($e['category'])) {
      continue;
    }
    if (strcasecmp(trim($e['category']), trim($cat)) === 0) $out[] = $e;
  }
  return $out;
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <link rel="stylesheet" href="CSS/style.css">
  <title>Gouvernement Mondial</title>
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
    <h1>Gouvernement mondial</h1>
    <p class="text-muted">Tableau des postes et des membres enregistrés</p>
    <!--
      MarineGouv.php : affiche les postes du Gouvernement mondial
      Les catégories sont listées dans l'ordre demandé et les entrées
      sont récupérées depuis la table `others`.
    -->

    <div class="table-responsive">
      <table class="table table-bordered gov-table">
        <thead class="thead-light"><tr><th>Poste</th><th>Personnes</th></tr></thead>

        <script>
        // General profile binder for government page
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
        <tbody>
          <?php foreach ($categories as $cat): ?>
            <tr>
              <td style="width:220px;"><strong><?=htmlspecialchars($cat)?></strong></td>
              <td>
                <?php $list = find_by_category($entries, $cat); ?>
                <?php if (empty($list)): ?>
                  <em>Aucun enregistrement</em>
                <?php else: ?>
                  <ul class="list-unstyled mb-0">
                    <?php foreach($list as $item): ?>
                      <li class="gov-person">
                        <?php $editUrl = 'admin/edit.php?type=others&id=' . intval($item['id']); ?>
                        <?php if (!empty($item['image'])): ?>
                          <a href="<?=htmlspecialchars($editUrl)?>"><img src="uploads/<?=htmlspecialchars($item['image'])?>" alt="" class="gov-img"></a>
                        <?php endif; ?>
                        <div>
                          <a href="<?=htmlspecialchars($editUrl)?>"><strong><?=htmlspecialchars($item['name'])?></strong></a>
                          <?php if (!empty($item['anciennement'])): ?> <div class="text-muted">(anciennement: <?=htmlspecialchars($item['anciennement'])?>)</div><?php endif; ?>
                        </div>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </main>

  <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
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
