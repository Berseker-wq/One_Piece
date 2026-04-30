<?php
require_once __DIR__ . '/../db.php';
$session_start = session_start(); // démarre la session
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
  // include filler flag for arcs
  $check3 = $db->query("SHOW COLUMNS FROM `$table` LIKE 'filler'");
  if ($check3 && $check3->num_rows > 0) $cols .= ', filler';
  // include saga for arcs
  $check4 = $db->query("SHOW COLUMNS FROM `$table` LIKE 'saga'");
  if ($check4 && $check4->num_rows > 0) $cols .= ', saga';
  // include chapters for tomes
  $check5 = $db->query("SHOW COLUMNS FROM `$table` LIKE 'chapters'");
  if ($check5 && $check5->num_rows > 0) $cols .= ', chapters';
  // include category for generic 'others' table
  if ($table === 'others') $cols .= ', category';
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

// fetch tomes if table exists
$tomes = [];
if (table_exists($db, 'tomes')) {
  $res = $db->query("SELECT id, name, image, chapters FROM tomes ORDER BY id DESC");
  while ($r = $res->fetch_assoc()) $tomes[] = $r;
}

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
        <a class="btn btn-sm btn-primary" href="../index.php">🏠 Voir le site</a>
        <a class="btn btn-sm btn-secondary" href="logout.php">Se déconnecter</a>
        <a class="btn btn-sm btn-info" href="../install.php">(Ré)Run install</a>
      </div>
    </div>

    <?php if (!empty($_GET['added'])): ?>
      <div class="alert alert-success">Entrée ajoutée avec succès (<?=htmlspecialchars($_GET['type'] ?? '')?>)</div>
    <?php endif; ?>
    <?php if (!empty($_GET['updated'])): ?>
      <div class="alert alert-success">Entrée modifiée avec succès (<?=htmlspecialchars($_GET['type'] ?? '')?>)</div>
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
              <div class="form-group form-check">
                <input type="checkbox" class="form-check-input" id="filler" name="filler" value="1">
                <label class="form-check-label" for="filler">Filler (optionnel)</label>
              </div>
              <div class="form-group"><label>Saga (optionnel)</label><input class="form-control" name="saga" placeholder="ex: East Blue, Alabasta"></div>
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

        <div class="card mb-3">
          <div class="card-body">
            <h5 class="card-title">Ajouter un autre (Amiral / Vice-Amiral / Sword / CP0 / Gorosei / Chevalier Divin)</h5>
            <form action="save_upload.php" method="post" enctype="multipart/form-data">
              <input type="hidden" name="type" value="others">
              <div class="form-group"><label>Nom</label><input class="form-control" name="name"></div>
              <div class="form-group"><label>Catégorie</label>
                <select class="form-control" name="category">
                  <option value="Amiral">Amiral</option>
                  <option value="Vice-Amiral">Vice-Amiral</option>
                  <option value="Sword">Sword</option>
                  <option value="CP0">CP0</option>
                  <option value="Gorosei">Gorosei</option>
                  <option value="Chevalier Divin">Chevalier Divin</option>
                </select>
              </div>
              <div class="form-group"><label>Anciennement (optionnel)</label><input class="form-control" name="anciennement"></div>
              <div class="form-group"><label>Image</label><input class="form-control-file" type="file" name="image"></div>
              <button class="btn btn-primary">Ajouter</button>
            </form>
          </div>
        </div>

        <div class="card mb-3">
          <div class="card-body">
            <h5 class="card-title">Ajouter un tome</h5>
            <form action="save_upload.php" method="post" enctype="multipart/form-data">
              <input type="hidden" name="type" value="tomes">
              <div class="form-group"><label>Nom</label><input class="form-control" name="name" placeholder="ex: Tome 1"></div>
              <div class="form-group"><label>Chapitres (ex: 1-20)</label><input class="form-control" name="chapters" placeholder="ex: 1-20, 21-30"></div>
              <div class="form-group"><label>Image</label><input class="form-control-file" type="file" name="image"></div>
              <button class="btn btn-primary">Ajouter</button>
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
          <div>Aucun pirate pour le moment.</div>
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

          <div class="card mb-3">
            <div class="card-body">
              <h5 class="card-title">Empereurs</h5>
              <div class="card-list">
                <?php if (empty($emperors)): ?>
                  <div>Aucun empereur pour le moment.</div>
                <?php else: ?>
                  <ul class="list-unstyled">
                  <?php foreach($emperors as $e): ?>
                    <li>
                      <strong><?=htmlspecialchars($e['name'])?></strong>
                      <?php if (!empty($e['anciennement'])): ?>
                        <small class="text-muted">(anciennement: <?=htmlspecialchars($e['anciennement'])?>)</small>
                      <?php endif; ?>
                      <?php if ($e['image']): ?> - <img src="../uploads/<?=htmlspecialchars($e['image'])?>"><?php endif; ?>
                      <div class="btn-group btn-group-sm ml-2" role="group">
                        <a class="btn btn-outline-secondary" href="edit.php?type=emperors&id=<?=intval($e['id'])?>">Éditer</a>
                        <a class="btn btn-outline-danger" href="delete.php?type=emperors&id=<?=intval($e['id'])?>" onclick="return confirm('Supprimer cet empereur ?');">Supprimer</a>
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
              <h5 class="card-title">Arcs</h5>
              <div class="card-list">
                <?php if (empty($arcs)): ?>
                  <div>Aucun arc pour le moment.</div>
                <?php else: ?>
                  <ul class="list-unstyled">
                  <?php foreach($arcs as $a): ?>
                    <li>
                      <strong><?=htmlspecialchars($a['name'])?></strong>
                      <?php if (!empty($a['anciennement'])): ?>
                        <small class="text-muted">(anciennement: <?=htmlspecialchars($a['anciennement'])?>)</small>
                      <?php endif; ?>
                      <?php if (!empty($a['filler'])): ?> <small class="text-muted">(Filler)</small><?php endif; ?>
                      <?php if (!empty($a['saga'])): ?> <small class="text-muted">[Saga : <?=htmlspecialchars($a['saga'])?>]</small><?php endif; ?>
                      <?php if ($a['image']): ?> - <img src="../uploads/<?=htmlspecialchars($a['image'])?>"><?php endif; ?>
                      <div class="btn-group btn-group-sm ml-2" role="group">
                        <a class="btn btn-outline-secondary" href="edit.php?type=arcs&id=<?=intval($a['id'])?>">Éditer</a>
                        <a class="btn btn-outline-danger" href="delete.php?type=arcs&id=<?=intval($a['id'])?>" onclick="return confirm('Supprimer cet arc ?');">Supprimer</a>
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
              <h5 class="card-title">Grands Corsaires</h5>
                <?php if (empty($corsairs)): ?>
                <div>Aucun grand corsaire pour le moment.</div>
              <?php else: ?>
                <ul class="list-unstyled">
                  <?php foreach($corsairs as $c): ?>
                    <li>
                      <strong><?=htmlspecialchars($c['name'])?></strong>
                      <?php if (!empty($c['anciennement'])): ?>
                        <small class="text-muted">(anciennement: <?=htmlspecialchars($c['anciennement'])?>)</small>
                      <?php endif; ?>
                      <?php if (!empty($c['ancien_grand_corsaire'])): ?> <small class="text-warning">(Ancien Grand Corsaire)</small><?php endif; ?>
                      <?php if ($c['image']): ?> - <img src="../uploads/<?=htmlspecialchars($c['image'])?>"><?php endif; ?>
                      <div class="btn-group btn-group-sm ml-2" role="group">
                        <a class="btn btn-outline-secondary" href="edit.php?type=corsairs&id=<?=intval($c['id'])?>">Éditer</a>
                        <a class="btn btn-outline-danger" href="delete.php?type=corsairs&id=<?=intval($c['id'])?>" onclick="return confirm('Supprimer ce grand corsaire ?');">Supprimer</a>
                      </div>
                    </li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>
            </div>
          </div>

          <div class="card mb-3">
            <div class="card-body">
              <h5 class="card-title">Autres (Amiral, Vice-Amiral, Sword, CP0, Gorosei, Chevalier Divin)</h5>
              <?php $others = list_table($db, 'others'); ?>
              <?php if (empty($others)): ?>
                <div>Aucun enregistrement pour le moment.</div>
              <?php else: ?>
                <ul class="list-unstyled">
                <?php foreach($others as $o): ?>
                  <li>
                    <strong><?=htmlspecialchars($o['name'])?></strong>
                    <?php if (!empty($o['category'])): ?><small class="text-muted">(<?=htmlspecialchars($o['category'])?>)</small><?php endif; ?>
                    <?php if (!empty($o['anciennement'])): ?><small class="text-muted">(anciennement: <?=htmlspecialchars($o['anciennement'])?>)</small><?php endif; ?>
                    <?php if (!empty($o['image'])): ?> - <img src="../uploads/<?=htmlspecialchars($o['image'])?>"><?php endif; ?>
                    <div class="btn-group btn-group-sm ml-2" role="group">
                      <a class="btn btn-outline-secondary" href="edit.php?type=others&id=<?=intval($o['id'])?>">Éditer</a>
                      <a class="btn btn-outline-danger" href="delete.php?type=others&id=<?=intval($o['id'])?>" onclick="return confirm('Supprimer cet élément ?');">Supprimer</a>
                    </div>
                  </li>
                <?php endforeach; ?>
                </ul>
              <?php endif; ?>
            </div>
          </div>

          <div class="card mb-3">
            <div class="card-body">
              <h5 class="card-title">Tomes</h5>
              <?php if (!table_exists($db,'tomes')): ?>
                <div class="alert alert-warning">La table <strong>tomes</strong> n'existe pas. Lance <a href="../install.php">install.php</a> pour la créer.</div>
              <?php else: ?>
                <?php if (empty($tomes)): ?>
                  <div>Aucun tome pour le moment.</div>
                <?php else: ?>
                  <ul class="list-unstyled">
                  <?php foreach($tomes as $t): ?>
                    <li>
                      <strong><?=htmlspecialchars($t['name'])?></strong>
                      <?php if (!empty($t['chapters'])): ?>
                        <small class="text-muted">(Chapitres: <?=htmlspecialchars($t['chapters'])?>)</small>
                      <?php endif; ?>
                      <?php if ($t['image']): ?> - <img src="../uploads/<?=htmlspecialchars($t['image'])?>"><?php endif; ?>
                      <div class="btn-group btn-group-sm ml-2" role="group">
                        <a class="btn btn-outline-secondary" href="edit.php?type=tomes&id=<?=intval($t['id'])?>">Éditer</a>
                        <a class="btn btn-outline-danger" href="delete.php?type=tomes&id=<?=intval($t['id'])?>" onclick="return confirm('Supprimer ce tome ?');">Supprimer</a>
                      </div>
                    </li>
                  <?php endforeach; ?>
                  </ul>
                <?php endif; ?>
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
