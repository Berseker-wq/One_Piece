<?php
require_once __DIR__ . '/db.php';
$db = get_db();

function get_items($db, $table) {
  $rows = [];
  $res = $db->query("SELECT id, name, image FROM $table ORDER BY id DESC");
  while ($r = $res->fetch_assoc()) $rows[] = $r;
  return $rows;
}

// show either crews list or members of a specific crew
$crewId = isset($_GET['crew']) ? intval($_GET['crew']) : 0;

function table_exists($db, $table) {
  $res = $db->query("SHOW TABLES LIKE '" . $db->real_escape_string($table) . "'");
  return $res && $res->num_rows > 0;
}

$crews = [];
if (table_exists($db,'crews')) {
  $res = $db->query("SELECT id, name, image FROM crews ORDER BY id DESC");
  while ($r = $res->fetch_assoc()) $crews[] = $r;
}

$crew_members = [];
if ($crewId > 0 && table_exists($db,'crew_members')) {
  $stmt = $db->prepare("SELECT id, crew_id, name, image FROM crew_members WHERE crew_id = ? ORDER BY id DESC");
  $stmt->bind_param('i', $crewId);
  $stmt->execute();
  $res = $stmt->get_result();
  while ($r = $res->fetch_assoc()) $crew_members[] = $r;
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
          <a class="nav-link active" aria-current="page" href="#">Empreurs</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="#">Arc</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="#">Grand Corsaires</a>
        </li>
        <li class="nav-item">
          <a class="nav-link disabled">Disabled</a>
        </li>
      </ul>
    </div>
  </div>
</nav>
</header>
<main class="container my-4">
  <?php if ($crewId > 0): ?>
    <?php
      // find crew info
      $crewInfo = null;
      foreach ($crews as $cr) if (intval($cr['id']) === $crewId) { $crewInfo = $cr; break; }
    ?>
    <?php if (!$crewInfo): ?>
      <div class="alert alert-warning">Équipage introuvable.</div>
      <p><a href="Equipage.php">Retour aux équipages</a></p>
    <?php else: ?>
      <div class="d-flex align-items-center mb-3">
        <?php if ($crewInfo['image']): ?><img src="uploads/<?=htmlspecialchars($crewInfo['image'])?>" style="height:60px; margin-right:12px"><?php endif; ?>
        <h1 class="h3 mb-0">Équipage : <?=htmlspecialchars($crewInfo['name'])?></h1>
      </div>
      <?php if (empty($crew_members)): ?>
        <p>Aucun membre pour cet équipage.</p>
      <?php else: ?>
        <div class="row">
          <?php foreach($crew_members as $cm): ?>
            <div class="col-md-3 mb-3">
              <div class="card h-100">
                <?php if ($cm['image']): ?><img src="uploads/<?=htmlspecialchars($cm['image'])?>" class="card-img-top"><?php endif; ?>
                <div class="card-body text-center">
                  <h5 class="card-title"><?=htmlspecialchars($cm['name'])?></h5>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <p><a href="Equipage.php">Retour aux équipages</a></p>
    <?php endif; ?>
  <?php else: ?>
    <h1>Équipages</h1>
    <div class="row">
      <?php if (empty($crews)): ?>
        <div class="col-12">Aucun équipage trouvé. Créez-en un depuis le dashboard admin.</div>
      <?php else: ?>
        <?php foreach($crews as $cr): ?>
          <div class="col-md-3 mb-3">
            <div class="card h-100">
              <?php if ($cr['image']): ?><img src="uploads/<?=htmlspecialchars($cr['image'])?>" class="card-img-top"><?php endif; ?>
              <div class="card-body text-center">
                <h5 class="card-title"><a href="Equipage.php?crew=<?=intval($cr['id'])?>"><?=htmlspecialchars($cr['name'])?></a></h5>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</main>
</body>
</html>