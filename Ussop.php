<?php
// Page de profil basique pour Ussop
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
  <title>Ussop</title>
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
        <?php $current = basename($_SERVER['PHP_SELF']); ?>
        <div class="collapse navbar-collapse" id="navbarNav">
          <ul class="navbar-nav">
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
    <h1>Ussop</h1>
    <p>Page profil pour Ussop. Ajoutez ici les informations souhaitées.</p>
  <a class="btn btn-primary" href="Equipage.php">← Retour à l'équipage</a>
  </main>
</body>
</html>