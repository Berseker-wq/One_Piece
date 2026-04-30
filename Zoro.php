<?php
// Page de profil basique pour Zoro
require_once __DIR__ . '/db.php';
$db = get_db();
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <link rel="stylesheet" href="CSS/style.css">
  <title>Zoro</title>
</head>
<body>
  <?php $current = basename($_SERVER['PHP_SELF']); ?>
  <body>
  <?php $current = basename($_SERVER['PHP_SELF']); ?>

  <header>
    <nav class="navbar navbar-expand-lg navbar-light bg-light full-bg">
      <div class="container-fluid">
        <a class="navbar-brand d-flex align-items-center" href="index.php">
          <img src="Images/Mugiwara.png" alt="Mugiwara" style="height:40px;">
          <span class="ml-2 brand-text">Équipage</span>
        </a>

        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav"
          aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
          <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
          <ul class="navbar-nav ml-auto">
            <li class="nav-item"><a class="nav-link <?= $current === 'index.php' ? 'active' : '' ?>" href="index.php">Accueil</a></li>
            <li class="nav-item"><a class="nav-link <?= $current === 'arc.php' ? 'active' : '' ?>" href="arc.php">Arcs</a></li>
            <li class="nav-item"><a class="nav-link <?= $current === 'Equipage.php' ? 'active' : '' ?>" href="Equipage.php">Équipage</a></li>
            <li class="nav-item"><a class="nav-link <?= $current === 'MarineGouv.php' ? 'active' : '' ?>" href="MarineGouv.php">Gouvernement</a></li>
            <li class="nav-item"><a class="nav-link <?= $current === 'tome.php' ? 'active' : '' ?>" href="tome.php">Tome</a></li>
            <li class="nav-item"><a class="nav-link <?= $current === 'scan.php' ? 'active' : '' ?>" href="scan.php">Scan</a></li>
          </ul>
        </div>
      </div>
    </nav>
  </header>

  <main class="container my-4">
    <?php
    // try to load Zoro record from pirates table
    $pirate = null;
    $stmt = $db->prepare("SELECT * FROM pirates WHERE LOWER(name) LIKE ? LIMIT 1");
    if ($stmt) {
      $search = '%Zoro%';
      $stmt->bind_param('s', $search);
      $stmt->execute();
      $res = $stmt->get_result();
      if ($res && $res->num_rows > 0) {
        $pirate = $res->fetch_assoc();
      }
    }

    // recherche de toutes les images contenant "Zoro" dans uploads
    $uploadsDir = __DIR__ . '/uploads';
    $gallery = [];
    if (is_dir($uploadsDir)) {
      foreach (scandir($uploadsDir) as $f) {
        if (in_array($f, ['.','..'])) continue;
        if (preg_match('/Zoro/i',$f) && preg_match('/\.(jpe?g|png|gif|webp)$/i',$f)) {
          $gallery[] = 'uploads/' . $f;
        }
      }
    }
    ?>

    <h1 class="mb-3"><?php echo $pirate ? htmlspecialchars($pirate['name']) : 'Monkey D. Zoro'; ?></h1>

    <?php // boîte interactive ellipse + sélection avant/après ?>
    <section id="profile-box" class="mb-4 text-center">
      <?php
        $beforeSrc = $gallery[0] ?? ($pirate['image'] ? 'uploads/' . $pirate['image'] : 'Images/Mugiwara.png');
        $afterSrc  = $gallery[1] ?? $beforeSrc;
        $gearSrc   = $gallery[2] ?? null; // troisième image pour Gear 5
      ?>
      <div class="ellipse-box mx-auto mb-3" style="width:200px;height:200px;border:2px solid #ccc;border-radius:50%;overflow:hidden;position:relative;cursor:pointer;">
        <img id="profile-img" src="<?=htmlspecialchars($beforeSrc)?>" style="width:100%;height:100%;object-fit:cover;">
      </div>
      <div>
        <button id="btn-before" class="btn btn-sm btn-outline-primary">Avant</button>
        <button id="btn-after" class="btn btn-sm btn-outline-secondary">Après</button>
        <?php if ($gearSrc): ?>
          <span id="btn-gear" class="btn btn-sm btn-outline-danger" style="margin-left:5px;">Gears 5</span>
        <?php endif; ?>
      </div>
    </section>

    <?php if ($pirate): ?>
      <?php if (!empty($pirate['anciennement'])): ?>
        <p><strong>Anciennement :</strong> <?=htmlspecialchars($pirate['anciennement'])?></p>
      <?php endif; ?>
      <p>Capitaine de l'équipage du Chapeau de Paille.</p>
    <?php else: ?>
      <p>Voici la page de profil de <strong>Monkey D. Zoro</strong>, capitaine de l’équipage du Chapeau de Paille.</p>
    <?php endif; ?>

    <?php if (!empty($gallery)): ?>
      <hr>
      <h4>Galerie d'images</h4>
      <div class="row">
        <?php foreach($gallery as $img): ?>
          <div class="col-6 col-md-3 mb-2">
            <img src="<?=htmlspecialchars($img)?>" class="img-fluid rounded" alt="Zoro">
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php // informations personnelles statiques ?>
    <div id="personal-info" class="mx-auto text-left" style="max-width:400px;margin-top:20px;">
      <h5>Informations personnelles</h5>
      <p><strong>Âge :</strong> 20 ans</p>
      <p><strong>Origine :</strong> Cocoyashi, East Blue</p>
      <p><strong>Prime :</strong>  366 000 000 Berries</p>
    </div>

  

    <a class="btn btn-primary mt-3" href="Equipage.php">← Retour à l'équipage</a>
  </main>

  <script>
    // bouton avant/après/gear pour changer l'image dans l'ellipse
    (function(){
      var before = <?= json_encode($beforeSrc) ?>;
      var after  = <?= json_encode($afterSrc) ?>;
      var gear   = <?= json_encode($gearSrc) ?>;
      var imgEl = document.getElementById('profile-img');
      document.getElementById('btn-before').addEventListener('click', function(){ imgEl.src = before; });
      document.getElementById('btn-after').addEventListener('click', function(){ imgEl.src = after; });
      if (gear && document.getElementById('btn-gear')) {
        document.getElementById('btn-gear').addEventListener('click', function(){ imgEl.src = gear; });
      }
    })();
  </script>

  <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
