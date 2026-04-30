<?php
require_once __DIR__ . '/db.php';
session_start();
$db = get_db();

// Récupérer les dernières mises à jour de toutes les tables
$updates = [];
$tables = ['pirates', 'arcs', 'emperors', 'corsairs', 'crews', 'crew_members', 'tomes', 'others'];

foreach ($tables as $table) {
    $res = $db->query("SHOW TABLES LIKE '$table'");
    if (!$res || $res->num_rows === 0) continue;
    
    // Vérifier si la colonne updated_at existe
    $check = $db->query("SHOW COLUMNS FROM `$table` LIKE 'updated_at'");
    if (!$check || $check->num_rows === 0) continue;
    
    // Récupérer les colonnes pertinentes
    $cols = 'id, name, updated_at, created_at';
    if ($table === 'others') $cols .= ', category';
    
    $query = "SELECT $cols FROM `$table` ORDER BY updated_at DESC LIMIT 10";
    $res = $db->query($query);
    
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $row['table'] = $table;
            $updates[] = $row;
        }
    }
}

// Trier par updated_at décroissant et limiter à 50
usort($updates, function($a, $b) {
    return strtotime($b['updated_at']) - strtotime($a['updated_at']);
});
$updates = array_slice($updates, 0, 50);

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

function get_table_label($table) {
    $labels = [
        'pirates' => 'Pirate',
        'arcs' => 'Arc',
        'emperors' => 'Empereur',
        'corsairs' => 'Corsaire',
        'crews' => 'Équipage',
        'crew_members' => 'Membre d\'équipage',
        'tomes' => 'Tome',
        'others' => 'Autre'
    ];
    return $labels[$table] ?? $table;
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <link rel="stylesheet" href="CSS/style.css">
  <title>Dernières Mises à Jour</title>
  <style>
    .update-item {
      border-left: 4px solid #007bff;
      padding: 15px;
      margin-bottom: 15px;
      background: #f8f9fa;
      border-radius: 4px;
      transition: all 0.3s;
    }
    .update-item:hover {
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    .table-badge {
      display: inline-block;
      padding: 4px 8px;
      border-radius: 12px;
      font-size: 11px;
      font-weight: bold;
      margin-right: 8px;
    }
    .badge-pirate { background: #FFD700; color: black; }
    .badge-arc { background: #FF6347; color: white; }
    .badge-empereur { background: #DC143C; color: white; }
    .badge-corsaire { background: #4169E1; color: white; }
    .badge-équipage { background: #228B22; color: white; }
    .badge-tome { background: #9370DB; color: white; }
    .badge-autre { background: #808080; color: white; }
  </style>
</head>
<body>
  <?php $current = basename($_SERVER['PHP_SELF']); ?>
  <header>
    <nav class="navbar navbar-expand-lg bg-light full-bg">
      <div class="container-fluid">
        <a class="navbar-brand" href="index.php">
          <img src="Images/Mugiwara.png" alt="Mugiwara">
          <span class="brand-text">Équipage</span>
        </a>
        <div class="collapse navbar-collapse" id="navbarNav">
          <ul class="navbar-nav">
            <li class="nav-item"><a class="nav-link" href="index.php">Accueil</a></li>
            <li class="nav-item"><a class="nav-link" href="arc.php">Arcs</a></li>
            <li class="nav-item"><a class="nav-link" href="Equipage.php">Équipage</a></li>
            <li class="nav-item"><a class="nav-link" href="MarineGouv.php">Gouvernement</a></li>
            <li class="nav-item"><a class="nav-link" href="tome.php">Tome</a></li>
            <li class="nav-item"><a class="nav-link" href="scan.php">Scan</a></li>
            <li class="nav-item"><a class="nav-link active" href="updates.php">Mises à jour</a></li>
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
              <li class="nav-item ml-auto">
                <a class="nav-link d-flex align-items-center" href="profile.php">
                  <?php if ($user_avatar): ?>
                    <img src="uploads/<?= htmlspecialchars($user_avatar) ?>" alt="Avatar" class="rounded-circle mr-2" style="width: 24px; height: 24px; object-fit: cover;">
                  <?php else: ?>
                    <span class="mr-2">👤</span>
                  <?php endif; ?>
                  <?= htmlspecialchars($_SESSION['username']) ?>
                </a>
              </li>
              <li class="nav-item"><a class="nav-link" href="logout_user.php">Déconnexion</a></li>
            <?php else: ?>
              <li class="nav-item ml-auto"><a class="nav-link" href="login_user.php">Connexion</a></li>
              <li class="nav-item"><a class="nav-link" href="register.php">Inscription</a></li>
            <?php endif; ?>
          </ul>
        </div>
      </div>
    </nav>
  </header>

  <main class="container my-4">
    <h1 class="mb-4">📊 Dernières Mises à Jour</h1>
    
    <?php if (empty($updates)): ?>
      <div class="alert alert-info" role="alert">
        <p>Aucune mise à jour disponible pour le moment.</p>
      </div>
    <?php else: ?>
      <div class="row">
        <div class="col-lg-8">
          <?php foreach ($updates as $item): ?>
            <div class="update-item">
              <div class="d-flex justify-content-between align-items-start">
                <div>
                  <span class="table-badge badge-<?= strtolower(str_replace(' ', '_', get_table_label($item['table']))) ?>">
                    <?= htmlspecialchars(get_table_label($item['table'])) ?>
                  </span>
                  <?php if ($item['table'] === 'others' && isset($item['category'])): ?>
                    <span class="badge badge-secondary"><?= htmlspecialchars($item['category']) ?></span>
                  <?php endif; ?>
                  <h5 class="mt-2 mb-1">
                    <?= htmlspecialchars($item['name']) ?>
                  </h5>
                </div>
                <span class="text-muted small" title="<?= htmlspecialchars($item['updated_at']) ?>">
                  <?= time_ago($item['updated_at']) ?>
                </span>
              </div>
              <small class="text-muted d-block mt-2">
                Créé: <?= date('d/m/Y H:i', strtotime($item['created_at'])) ?>
                | Mis à jour: <?= date('d/m/Y H:i', strtotime($item['updated_at'])) ?>
              </small>
            </div>
          <?php endforeach; ?>
        </div>
        
        <div class="col-lg-4">
          <div class="card">
            <div class="card-header bg-primary text-white">
              <h5 class="mb-0">📈 Statistiques</h5>
            </div>
            <div class="card-body">
              <p><strong>Total éléments affichés:</strong> <?= count($updates) ?> / 50</p>
              <p><strong>Dernière mise à jour:</strong> <?= count($updates) > 0 ? time_ago($updates[0]['updated_at']) : 'N/A' ?></p>
              
              <hr>
              <h6>Répartition par type:</h6>
              <ul class="small">
                <?php 
                  $counts = [];
                  foreach ($updates as $item) {
                    $counts[$item['table']] = ($counts[$item['table']] ?? 0) + 1;
                  }
                  arsort($counts);
                  foreach ($counts as $table => $count):
                ?>
                  <li><?= htmlspecialchars(get_table_label($table)) ?>: <strong><?= $count ?></strong></li>
                <?php endforeach; ?>
              </ul>
            </div>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </main>

  <footer class="text-center mt-5 mb-3 text-muted">
    <p>One Piece © 2024</p>
  </footer>
</body>
</html>
