<?php
require_once __DIR__ . '/../db.php';
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit; }
$db = get_db();

function table_exists($db, $table) {
  $safe = $db->real_escape_string($table);
  $res = $db->query("SHOW TABLES LIKE '" . $safe . "'");
  return $res && $res->num_rows > 0;
}

function list_table($db, $table) {
  $rows = [];
  if (!table_exists($db, $table)) return $rows;
  // try to include optional 'anciennement' column if it exists
  $cols = 'id, name, image';
  $check = $db->query("SHOW COLUMNS FROM `$table` LIKE 'anciennement'");
  if ($check && $check->num_rows > 0) $cols .= ', anciennement';
  // include ancien_grand_corsaire for corsairs table
  $check2 = $db->query("SHOW COLUMNS FROM `$table` LIKE 'ancien_grand_corsaire'");
  if ($check2 && $check2->num_rows > 0) $cols .= ', ancien_grand_corsaire';
  // include crew_id for crew_members table
  if ($table === 'crew_members') {
    $cols .= ', crew_id';
  }
  $res = $db->query("SELECT $cols FROM $table ORDER BY id DESC");
  while ($r = $res->fetch_assoc()) $rows[] = $r;
  return $rows;
}

$pirates = list_table($db, 'pirates');
$arcs = list_table($db, 'arcs');
$emperors = list_table($db, 'emperors');
$corsairs = list_table($db, 'corsairs');

// fetch crews and crew members only if tables exist
$crews = [];
$crew_members = [];
if (table_exists($db, 'crews')) {
  $res = $db->query("SELECT id, name, image FROM crews ORDER BY id DESC");
  while ($r = $res->fetch_assoc()) $crews[] = $r;
}
if (table_exists($db, 'crew_members')) {
  $res2 = $db->query("SELECT id, crew_id, name, image FROM crew_members ORDER BY id DESC");
  while ($r2 = $res2->fetch_assoc()) $crew_members[] = $r2;
}

?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Admin Dashboard</title>
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <style>
    body { padding: 1.5rem; }
    .card-list img { height:40px; }
  </style>
</head>
<body>
  <div class="container">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h1 class="h3">Dashboard Admin</h1>
      <div>
        <a class="btn btn-sm btn-secondary" href="logout.php">Se déconnecter</a>
        <a class="btn btn-sm btn-info" href="../install.php">(Ré)Run install</a>
      </div>
    </div>

    <?php if (!empty($_GET['added'])): ?>
      <div class="alert alert-success">Entrée ajoutée avec succès (<?=htmlspecialchars($_GET['type'] ?? '')?>)</div>
    <?php endif; ?>
    <?php if (!empty($_GET['err'])): ?>
      <?php if ($_GET['err'] === 'missing_table'): ?>
        <div class="alert alert-danger">Erreur : la table <strong><?=htmlspecialchars($_GET['table'] ?? '')?></strong> est manquante. Lance <a href="../install.php">install.php</a> pour créer les tables.</div>
      <?php elseif ($_GET['err'] === 'missing_crew'): ?>
        <div class="alert alert-danger">Erreur : aucun équipage choisi pour l'équipier. Choisis un équipage.</div>
      <?php else: ?>
        <div class="alert alert-danger">Erreur inconnue lors de l'ajout.</div>
      <?php endif; ?>
    <?php endif; ?>

    <div class="row">
      <div class="col-md-5">
        <!-- Forms column -->
        <div class="card mb-3">
          <div class="card-body">
            <h5 class="card-title">Ajouter un pirate</h5>
            <form action="save_upload.php" method="post" enctype="multipart/form-data">
              <input type="hidden" name="type" value="pirates">
              <div class="form-group"><label>Nom</label><input class="form-control" name="name"></div>
              <div class="form-group"><label>Anciennement (optionnel)</label><input class="form-control" name="anciennement"></div>
              <div class="form-group"><label>Image</label><input class="form-control-file" type="file" name="image"></div>
              <button class="btn btn-primary">Ajouter</button>
            </form>
          </div>
        </div>

        <div class="card mb-3">
          <div class="card-body">
            <h5 class="card-title">Ajouter un arc</h5>
            <form action="save_upload.php" method="post" enctype="multipart/form-data">
              <input type="hidden" name="type" value="arcs">
              <div class="form-group"><label>Nom</label><input class="form-control" name="name"></div>
              <div class="form-group"><label>Anciennement (optionnel)</label><input class="form-control" name="anciennement"></div>
              <div class="form-group"><label>Image</label><input class="form-control-file" type="file" name="image"></div>
              <button class="btn btn-primary">Ajouter</button>
            </form>
          </div>
        </div>

        <div class="card mb-3">
          <div class="card-body">
            <h5 class="card-title">Ajouter un Empereur</h5>
            <form action="save_upload.php" method="post" enctype="multipart/form-data">
              <input type="hidden" name="type" value="emperors">
              <div class="form-group"><label>Nom</label><input class="form-control" name="name"></div>
              <div class="form-group"><label>Anciennement (optionnel)</label><input class="form-control" name="anciennement"></div>
              <div class="form-group"><label>Image</label><input class="form-control-file" type="file" name="image"></div>
              <button class="btn btn-primary">Ajouter</button>
            </form>
          </div>
        </div>

        <div class="card mb-3">
          <div class="card-body">
            <h5 class="card-title">Ajouter un Grand Corsaire</h5>
            <form action="save_upload.php" method="post" enctype="multipart/form-data">
              <input type="hidden" name="type" value="corsairs">
              <div class="form-group"><label>Nom</label><input class="form-control" name="name"></div>
              <div class="form-group"><label>Anciennement (optionnel)</label><input class="form-control" name="anciennement"></div>
                <div class="form-group form-check">
                  <input type="checkbox" class="form-check-input" id="ancien_grand_corsaire" name="ancien_grand_corsaire" value="1">
                  <label class="form-check-label" for="ancien_grand_corsaire">Ancien Grand Corsaire</label>
                </div>
              <div class="form-group"><label>Image</label><input class="form-control-file" type="file" name="image"></div>
              <button class="btn btn-primary">Ajouter</button>
            </form>
          </div>
        </div>

        <!-- Crews forms -->
        <div class="card mb-3">
          <div class="card-body">
            <h5 class="card-title">Ajouter un équipage</h5>
            <form action="save_upload.php" method="post" enctype="multipart/form-data">
              <input type="hidden" name="type" value="crews">
              <div class="form-group"><label>Nom de l'équipage</label><input class="form-control" name="name"></div>
              <div class="form-group"><label>Anciennement (optionnel)</label><input class="form-control" name="anciennement"></div>
              <div class="form-group"><label>Image/Logo</label><input class="form-control-file" type="file" name="image"></div>
              <button class="btn btn-primary">Ajouter l'équipage</button>
            </form>
          </div>
        </div>

        <div class="card mb-3">
          <div class="card-body">
            <h5 class="card-title">Ajouter un équipier</h5>
            <form action="save_upload.php" method="post" enctype="multipart/form-data">
              <input type="hidden" name="type" value="crew_members">
              <div class="form-group"><label>Nom</label><input class="form-control" name="name"></div>
              <div class="form-group"><label>Anciennement (optionnel)</label><input class="form-control" name="anciennement"></div>
              <div class="form-group"><label>Équipage</label>
                <select class="form-control" name="crew_id">
                  <option value="">-- choisir --</option>
                  <?php foreach($crews as $cr): ?>
                    <option value="<?=intval($cr['id'])?>"><?=htmlspecialchars($cr['name'])?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group"><label>Image</label><input class="form-control-file" type="file" name="image"></div>
              <button class="btn btn-primary">Ajouter l'équipier</button>
            </form>
          </div>
        </div>

      </div>
      <div class="col-md-7">
        <!-- Lists column -->
        <div class="card mb-3">
          <div class="card-body">
            <h5 class="card-title">Pirates</h5>
            <div class="card-list">
              <?php if (empty($pirates)): ?>
                <div>No pirates yet.</div>
              <?php else: ?>
                <ul class="list-unstyled">
                <?php foreach($pirates as $p): ?>
                  <li>
                    <strong><?=htmlspecialchars($p['name'])?></strong>
                    <?php if (!empty($p['anciennement'])): ?>
                      <small class="text-muted">(anciennement: <?=htmlspecialchars($p['anciennement'])?>)</small>
                    <?php endif; ?>
                    <?php if ($p['image']): ?> - <img src="../uploads/<?=htmlspecialchars($p['image'])?>"><?php endif; ?>
                    <div class="btn-group btn-group-sm ml-2" role="group">
                      <a class="btn btn-outline-secondary" href="edit.php?type=pirates&id=<?=intval($p['id'])?>">Éditer</a>
                      <a class="btn btn-outline-danger" href="delete.php?type=pirates&id=<?=intval($p['id'])?>" onclick="return confirm('Supprimer cet élément ?');">Supprimer</a>
                    </div>
                  </li>
                <?php endforeach; ?>
                </ul>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <div class="card mb-3">
          <div class="card-body">
            <h5 class="card-title">Équipages</h5>
            <?php if (!table_exists($db,'crews')): ?>
              <div class="alert alert-warning">La table <strong>crews</strong> n'existe pas. Lance <a href="../install.php">install.php</a> pour la créer.</div>
              <?php else: ?>
              <ul class="list-unstyled">
                <?php foreach($crews as $cr): ?>
                  <li>
                    <strong><?=htmlspecialchars($cr['name'])?></strong>
                    <?php if (!empty($cr['anciennement'])): ?>
                      <small class="text-muted">(anciennement: <?=htmlspecialchars($cr['anciennement'])?>)</small>
                    <?php endif; ?>
                    <?php if($cr['image']): ?> - <img src="../uploads/<?=htmlspecialchars($cr['image'])?>"><?php endif; ?>
                    <div class="btn-group btn-group-sm ml-2" role="group">
                      <a class="btn btn-outline-secondary" href="edit.php?type=crews&id=<?=intval($cr['id'])?>">Éditer</a>
                      <a class="btn btn-outline-danger" href="delete.php?type=crews&id=<?=intval($cr['id'])?>" onclick="return confirm('Supprimer cet équipage ?');">Supprimer</a>
                    </div>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </div>
        </div>

        <div class="card mb-3">
          <div class="card-body">
            <h5 class="card-title">Équipiers</h5>
            <?php if (!table_exists($db,'crew_members')): ?>
              <div class="alert alert-warning">La table <strong>crew_members</strong> n'existe pas. Lance <a href="../install.php">install.php</a> pour la créer.</div>
              <?php else: ?>
              <ul class="list-unstyled">
                <?php foreach($crew_members as $cm): ?>
                  <li>
                    <strong><?=htmlspecialchars($cm['name'])?></strong>
                    <?php if (!empty($cm['anciennement'])): ?>
                      <small class="text-muted">(anciennement: <?=htmlspecialchars($cm['anciennement'])?>)</small>
                    <?php endif; ?>
                    <small class="text-muted">(équipage #<?=intval($cm['crew_id'])?>)</small>
                    <?php if($cm['image']): ?> - <img src="../uploads/<?=htmlspecialchars($cm['image'])?>"><?php endif; ?>
                    <div class="btn-group btn-group-sm ml-2" role="group">
                      <a class="btn btn-outline-secondary" href="edit.php?type=crew_members&id=<?=intval($cm['id'])?>">Éditer</a>
                      <a class="btn btn-outline-danger" href="delete.php?type=crew_members&id=<?=intval($cm['id'])?>" onclick="return confirm('Supprimer cet équipier ?');">Supprimer</a>
                    </div>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </div>
        </div>

      </div>
    </div>
  </div>

  <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
