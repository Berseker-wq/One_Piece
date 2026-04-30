<?php
require_once __DIR__ . '/db.php';
session_start();
$db = get_db();

// ----- Commentaires en français -----
// index.php : page d'accueil publique
// Récupère et affiche les catégories principales via la fonction get_items()
// Certaines colonnes optionnelles (anciennement, filler, etc.) sont détectées dynamiquement.
// Affiche aussi les timestamps de mise à jour
// -------------------------------------

function get_items($db, $table) {
  $rows = [];
  $cols = 'id, name, image';

  // Vérifier que la table existe d'abord
  $tableCheck = $db->query("SHOW TABLES LIKE '$table'");
  if (!$tableCheck || $tableCheck->num_rows === 0) {
    error_log("Table '$table' introuvable dans la BDD.");
    return $rows;
  }

  // Ajouter updated_at si la colonne existe
  $checkUpdated = $db->query("SHOW COLUMNS FROM `$table` LIKE 'updated_at'");
  if ($checkUpdated && $checkUpdated->num_rows > 0) {
    $cols .= ', updated_at';
  }

  if ($table === 'corsairs') {
    $check = $db->query("SHOW COLUMNS FROM `$table` LIKE 'ancien_grand_corsaire'");
    if ($check && $check->num_rows > 0) $cols .= ', ancien_grand_corsaire';
  }
  if ($table === 'arcs') {
    $checkf = $db->query("SHOW COLUMNS FROM `$table` LIKE 'filler'");
    if ($checkf && $checkf->num_rows > 0) $cols .= ', filler';
  }

  $res = $db->query("SELECT $cols FROM `$table` ORDER BY id DESC");
  if (!$res) {
    error_log("Erreur requête sur '$table': " . $db->error);
    return $rows;
  }

  while ($r = $res->fetch_assoc()) $rows[] = $r;
  return $rows;
}

function time_ago($timestamp) {
  if (empty($timestamp)) return '';
  $time = strtotime($timestamp);
  $diff = time() - $time;
  
  if ($diff < 60) return 'À l\'instant';
  if ($diff < 3600) return round($diff / 60) . ' min';
  if ($diff < 86400) return round($diff / 3600) . ' h';
  if ($diff < 604800) return round($diff / 86400) . ' j';
  return date('d/m/Y', $time);
}

$pirates = get_items($db, 'pirates');
$emperors = get_items($db, 'emperors');
$arcs = get_items($db, 'arcs');
$corsairs = get_items($db, 'corsairs');
// fetch crews (only if table exists)
$crews = [];
$resCheck = $db->query("SHOW TABLES LIKE 'crews'");
if ($resCheck && $resCheck->num_rows > 0) {
  $res = $db->query("SELECT id, name, image FROM crews ORDER BY id DESC");
  while ($r = $res->fetch_assoc()) $crews[] = $r;
}
?>
<head>
  <title>Accueil</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="CSS/style.css">
    </head>
    <body>
        <header>
            <?php $current = basename($_SERVER['PHP_SELF']); ?>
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
        <!-- removed duplicate anchor link to '#arcs' (empty content) -->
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
            <a class="nav-link <?= $current === 'login_user.php' ? 'active' : '' ?>" href="login_user.php">Connexion</a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $current === 'register.php' ? 'active' : '' ?>" href="register.php">Inscription</a>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
</header>
<main class="container my-4">
  <section>
    <h2>Pirates</h2>
    <div class="row">
      <?php foreach($pirates as $p): ?>
        <div class="col-md-4 mb-3">
          <div class="card h-100">
            <?php if ($p['image']): ?>
              <?php
                // Si le nom correspond à une fiche existante, on lie vers la page de profil
                $lower = mb_strtolower(trim($p['name']));
                $profiles = ['luffy'=>'Luffy.php','nami'=>'Nami.php','zoro'=>'Zoro.php','sanji'=>'Sanji.php','ussop'=>'Ussop.php','usopp'=>'Ussop.php'];
                $profileLink = $profiles[$lower] ?? null;
              ?>
              <?php if ($profileLink): ?>
                <a href="<?=htmlspecialchars($profileLink)?>"><img src="uploads/<?=htmlspecialchars($p['image'])?>" class="card-img-top" alt="<?=htmlspecialchars($p['name'])?>"></a>
              <?php else: ?>
                <img src="uploads/<?=htmlspecialchars($p['image'])?>" class="card-img-top" alt="<?=htmlspecialchars($p['name'])?>">
              <?php endif; ?>
            <?php endif; ?>
            <div class="card-body">
              <h5 class="card-title">
                <?php if ($profileLink): ?>
                  <a href="<?=htmlspecialchars($profileLink)?>"><?=htmlspecialchars($p['name'])?></a>
                <?php else: ?>
                  <?=htmlspecialchars($p['name'])?>
                <?php endif; ?>
              </h5>
            </div>
            <?php if (isset($p['updated_at'])): ?>
              <div class="card-footer bg-light text-muted small">
                <small>Mis à jour <?= time_ago($p['updated_at']) ?></small>
              </div>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <section>
    <h2>Équipages</h2>
    <div class="row">
      <?php if (empty($resCheck) || $resCheck->num_rows === 0): ?>
        <div class="col-12">
          <div class="alert alert-warning">Les équipages ne sont pas encore configurés. Lancez <a href="install.php">install.php</a> pour créer les tables.</div>
        </div>
      <?php elseif (empty($crews)): ?>
        <div class="col-12">Aucun équipage enregistré. Créez-en un depuis le dashboard admin.</div>
      <?php else: ?>
        <?php foreach($crews as $cr): ?>
          <div class="col-md-3 mb-3">
            <div class="card h-100">
              <?php if ($cr['image']): ?><img src="uploads/<?=htmlspecialchars($cr['image'])?>" class="card-img-top"><?php endif; ?>
              <div class="card-body">
                <h5 class="card-title"><a href="Equipage.php?crew=<?=intval($cr['id'])?>"><?=htmlspecialchars($cr['name'])?></a></h5>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </section>

  <section>
    <h2>Empereurs</h2>
    <div class="row">
      <?php foreach($emperors as $e): ?>
        <div class="col-md-4 mb-3">
          <div class="card h-100">
            <?php if ($e['image']): ?>
              <img src="uploads/<?=htmlspecialchars($e['image'])?>" class="card-img-top" alt="<?=htmlspecialchars($e['name'])?>">
            <?php endif; ?>
            <div class="card-body">
              <h5 class="card-title"><?=htmlspecialchars($e['name'])?></h5>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <section>
    <h2>Arcs</h2>
    <div class="row">
      <?php foreach($arcs as $a): ?>
        <div class="col-md-4 mb-3">
          <div class="card h-100">
            <?php if ($a['image']): ?>
              <img src="uploads/<?=htmlspecialchars($a['image'])?>" class="card-img-top" alt="<?=htmlspecialchars($a['name'])?>">
            <?php endif; ?>
              <div class="card-body">
                <h5 class="card-title"><?=htmlspecialchars($a['name'])?> <?php if (!empty($a['filler'])): ?><span class="badge badge-info">Filler</span><?php endif; ?></h5>
                <?php if (!empty($a['saga'])): ?><p class="mb-0"><small class="text-muted">Saga: <?=htmlspecialchars($a['saga'])?></small></p><?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <section>
    <h2>Grands Corsaires</h2>
    <div class="row">
      <?php foreach($corsairs as $c): ?>
        <div class="col-md-4 mb-3">
          <div class="card h-100">
            <?php if ($c['image']): ?>
              <img src="uploads/<?=htmlspecialchars($c['image'])?>" class="card-img-top" alt="<?=htmlspecialchars($c['name'])?>">
            <?php endif; ?>
            <div class="card-body">
              <h5 class="card-title"><?=htmlspecialchars($c['name'])?> <?php if (!empty($c['ancien_grand_corsaire'])): ?><span class="badge badge-warning">Ancien Grand Corsaire</span><?php endif; ?></h5>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

</main>

<script>
// Make any image with alt="Luffy" redirect to Luffy.php when clicked (case-insensitive)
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

<script>
// General profile binder: make images and links with certain names point to their profile pages
(function(){
  var map = { 'luffy':'Luffy.php','nami':'Nami.php','zoro':'Zoro.php','sanji':'Sanji.php','ussop':'Ussop.php','usopp':'Ussop.php' };
  function bindProfiles(){
    // images by alt
    document.querySelectorAll('img').forEach(function(img){
      var a = (img.getAttribute('alt')||'').trim().toLowerCase();
      if (map[a]){ img.style.cursor='pointer'; img.addEventListener('click', function(){ location.href = map[a]; }); }
    });
    // links or text nodes with the names
    document.querySelectorAll('a, h5, h1, p, span').forEach(function(el){
      var text = (el.textContent||'').trim().toLowerCase();
      if (map[text]){ el.style.cursor='pointer'; el.addEventListener('click', function(){ location.href = map[text]; }); }
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', bindProfiles); else bindProfiles();
})();
</script>

</body>
</html>



