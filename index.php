<?php
require_once __DIR__ . '/db.php';
$db = get_db();

function get_items($db, $table) {
  $rows = [];
  // include ancien_grand_corsaire for corsairs if present
  $cols = 'id, name, image';
  if ($table === 'corsairs') {
    $check = $db->query("SHOW COLUMNS FROM `$table` LIKE 'ancien_grand_corsaire'");
    if ($check && $check->num_rows > 0) $cols .= ', ancien_grand_corsaire';
  }
  $res = $db->query("SELECT $cols FROM $table ORDER BY id DESC");
  while ($r = $res->fetch_assoc()) $rows[] = $r;
  return $rows;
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
          <a class="nav-link <?= $current === 'Equipage.php' ? 'active' : '' ?>" href="Equipage.php">Équipage</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $current === 'index.php' ? '' : '' ?>" href="#arcs">Arc</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $current === 'index.php' ? '' : '' ?>" href="#corsairs">Grand Corsaires</a>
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
  <section>
    <h2>Pirates</h2>
    <div class="row">
      <?php foreach($pirates as $p): ?>
        <div class="col-md-4 mb-3">
          <div class="card h-100">
            <?php if ($p['image']): ?>
              <img src="uploads/<?=htmlspecialchars($p['image'])?>" class="card-img-top" alt="<?=htmlspecialchars($p['name'])?>">
            <?php endif; ?>
            <div class="card-body">
              <h5 class="card-title"><?=htmlspecialchars($p['name'])?></h5>
            </div>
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
              <h5 class="card-title"><?=htmlspecialchars($a['name'])?></h5>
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



  