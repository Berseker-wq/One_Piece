<?php
// Page Scan: résumé de chapitres (ex : chapitre 1122)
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
  <title>Scan - Résumés</title>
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
    <div class="d-flex justify-content-between align-items-center mb-3">
      <div>
        <h1>Scan</h1>
        <p class="text-muted mb-0">Résumé du chapitre 1122 (paraphrase libre)</p>
      </div>
      <div>
        <a href="index.php" class="btn btn-primary">← Retour à l'accueil</a>
      </div>
    </div>

    <div class="card">
      <div class="card-body">
  <h5 class="card-title"><strong>Chapitre 1122 — "Le moment est venu"</strong></h5>
        <p>
          Dr. Vegapunk lance une déclaration explosive sur la nature du "One Piece", provoquant des réactions partout dans le monde : certains États paniquent, craignant des conséquences, tandis que de nombreux pirates se réjouissent et voient là une opportunité. Sur Egghead, la diffusion de Vegapunk est définitivement interrompue quand la machine de transmission est détruite.
        </p>
        <p>
          Pendant ce chaos, un affrontement crucial se déroule : Emet, sous l'emprise d'un pouvoir lié à Joy Boy, libère un déchaînement massif de Haki qui balaie les forces ennemies et renverse la transformation des Cinq Anciens, les renvoyant à Mary Geoise. Cette décharge confirme qu'une partie du pouvoir de Joy Boy a été transmise anciennement et qu'il peut se manifester en cas d'urgence.
        </p>
        <p>
          De leur côté, Luffy et les Chapeaux de Paille voient la situation se résoudre suffisamment pour que le Thousand Sunny puisse se poser sur la mer. En parallèle, des intrigues se nouent : Blackbeard accepte d'entendre Caribou et d'autres factions réagissent aux révélations. Le chapitre souligne à la fois les retombées politiques mondiales et le poids historique du passé (Joy Boy / Void Century) qui rejaillit sur le présent.
        </p>
        <p class="small text-muted">Source: synthèse publique (One Piece fandom) — résumé rédigé pour usage personnel.</p>
      </div>
    </div>

    <div class="mt-4 card">
      <div class="card-body">
  <h5 class="card-title"><strong>Chapitre 1123 — "Le moment est venu — Partie 2"</strong></h5>
        <p>
          Après que le puissant éclat de Haki a neutralisé tous les Marines autour d’Egghead (même les vice-amiraux), <strong>les Chapeaux de paille et leurs alliés s’enfuient vers Elbaf</strong>. <strong>Sanji</strong>, près du corps de <strong>Vegapunk</strong>, doute des révélations que ce dernier lui a faites.
        </p>
        <p>
          Retour <strong>deux semaines plus tôt</strong> : <strong>Vegapunk, Shaka et Pythagoras</strong> découvrent qu’un traître parmi les « Satellites » a <strong>volé une partie de la Mother Flame</strong> et manipulé des données pour dissimuler la supercherie. Ils identifient finalement <strong>York</strong> comme responsable : elle a fourni des informations compromettantes au <strong>Gouvernement Mondial</strong>, notamment sur le <strong>Siècle Oublié</strong>.
        </p>
        <p>
          Pour préserver leur plan, <strong>Vegapunk et ses alliés enregistrent un message</strong> à diffuser après leur mort et se font ensuite effacer la mémoire des deux dernières semaines. Dans le présent, Vegapunk confie à Sanji son souhait que <strong>les Chapeaux de paille atteignent le One Piece</strong>.
        </p>
      </div>
    </div>

    <div class="mt-4 card">
      <div class="card-body">
  <h5 class="card-title"><strong>Chapitre 1124 — "Le moment est venu — Partie 3"</strong></h5>
        <p>
           <strong>Morgans</strong> veut titrer que <strong>Luffy a tué Vegapunk</strong>, mais <strong>Vivi</strong> s’y oppose et rappelle que Vegapunk a parlé d’<strong>espoir</strong>, pas de peur.</p>
        <p>
          À <strong>Egghead</strong>, <strong>Sakazuki (Akainu)</strong> contacte <strong>Kizaru</strong>, qui indique que <strong>tout le monde est inconscient</strong>. Kizaru évoque son passé avec Vegapunk et interroge Akainu sur le fait d’avoir déjà tué un ami proche.
        </p>
        <p>
          Sur le navire des Géants, <strong>Lilith reprend conscience</strong> et révèle que les Vegapunks « morts » sont en réalité encore « vivants » sous forme de <strong>Satellites</strong> — leur définition de la mort est différente. <strong>Luffy</strong> retrouve un peu d’<strong>espoir</strong>, une fête est organisée et il proclame une nouvelle fois qu’il sera <strong>le Roi des Pirates</strong>. Les Chapeaux de paille mettent le cap sur <strong>Elbaf</strong>, où une figure mystérieuse les attend.
        </p>
      </div>
    </div>

 <div class="mt-4 card">
  <div class="card-body">
    <h5 class="card-title"><strong>Chapitre 1126 — « Une offense à réparer »</strong></h5>

    <p>
      Sur l’île <strong>Elbaf</strong>, l’équipage du <strong>Chapeau de paille</strong> célèbre son départ d’<strong>Egghead</strong> avec les <strong>géants</strong>. 
      <strong>Oimo</strong> et <strong>Kashii</strong> expliquent qu’ils sont partis chercher <strong>Dorry</strong> et <strong>Brogy</strong> à <strong>Little Garden</strong> : 
      leurs armes ayant été détruites, ils n’avaient pas pu terminer leur duel. 
      Ils rentrent donc à <strong>Elbaf</strong> pour se rééquiper avant de reprendre leur affrontement.
    </p>

    <p>
      Sur l’île <strong>Galter</strong>, on apprend que <strong>Bartolomeo</strong> a gravement offensé l’équipage de <strong>Shanks</strong> 
      en brûlant son <strong>drapeau</strong>. Capturé, il se voit présenter un <strong>poison mortel</strong> 
      qu’il devrait remettre à <strong>Luffy</strong> dans un mois. 
      Refusant d’impliquer son capitaine, <strong>Bartolomeo</strong> boit lui-même le poison — 
      qui s’avère finalement être un <strong>leurre</strong> — en signe de <strong>loyauté</strong>. 
      <strong>Shanks</strong>, <strong>Beckman</strong> et <strong>Yasopp</strong> interviennent, et le navire de Bartolomeo 
      est détruit dans une explosion provoquée par <strong>Yasopp</strong>, 
      tandis que son équipage s’échappe de justesse.
    </p>

    <p>
      Pendant ce temps, <strong>Barbe Noire</strong> revient à <strong>Hachinosu</strong>, furieux contre <strong>Pizarro</strong> 
      pour avoir laissé <strong>Koby</strong> et <strong>Moria</strong> s’échapper. 
      Il se réjouit toutefois de la <strong>capture de Garp</strong> par <strong>Kuzan</strong>. 
      Il prépare ses prochaines <strong>manœuvres</strong> contre l’<strong>Armée Révolutionnaire</strong> et le <strong>Gouvernement mondial</strong>.
    </p>

    <p>
      Deux jours après leur départ d’<strong>Egghead</strong>, le <strong>Thousand Sunny</strong> — avec <strong>Luffy, Zoro, Nami, Usopp, Sanji</strong> 
      et <strong>Chopper</strong> — disparaît mystérieusement. 
      Les autres, restés sur le <strong>navire des géants</strong> avec <strong>Lilith</strong> et <strong>Bonney</strong>, 
      sont sous le choc. 
      <strong>Nami</strong> se réveille seule dans une <strong>pièce inconnue</strong>, 
      vêtue d’un <strong>style viking</strong>, sans savoir où sont les autres membres de l’équipage.
    </p>
  </div>
</div>
<div class="mt-4 card">
  <div class="card-body">
    <h5 class="card-title"><strong>Chapitre 1127 — « Aventure dans un pays mystérieux »</strong></h5>

    <p>
      À <strong>Erbaf</strong>, des incendies menacent l’arbre sacré <strong>Yggdrasil</strong>, et des abeilles géantes blessées tombent de ses branches.  
      Dans le <strong>château Bigstein</strong>, <strong>Nami</strong> est attaquée par des animaux géants et, avec l’aide de <strong>Zeus</strong>, sauve <strong>Usopp</strong>.  
      Ils speculent sur des hallucinations induites par un <strong>alcool étrange</strong> donné par les géants.  
    </p>

    <p>
      Soudain, un hérisson géant les poursuit. Le combat s’intensifie quand un **chat géant** attaque.  
      Le chat se transforme en **lion gigantesque**, mais <strong>Luffy, Zoro et Sanji</strong> arrivent à temps pour l’éliminer avec une attaque combinée —  
      le lion redevient chat et s’effondre.
    </p>

    <p>
      <strong>Luffy</strong> refuse de manger le chat, rappelant qu’ils ont déjà mangé un lapin suffisant.  
      <strong>Zoro</strong> souligne qu’il faut retrouver le navire et l’équipage, tandis que <strong>Sanji</strong) propose d’exploiter les abeilles géantes.  
      <strong>Nami</strong>, en larmes, s’interroge : où sont-ils vraiment ?
    </p>

    <p>
      Le chapitre se termine avec <strong>Luffy, Zoro, Nami, Usopp et Sanji</strong> réunis, tous vêtus de **tenues vikings**, prêts à quitter le château mystérieux.
    </p>
  </div>
  <div class="mt-4 card">
  <div class="card-body">
    <h5 class="card-title"><strong>Chapitre 1128 — « RPG »</strong></h5>

    <p>
      L’équipage du <strong>Chapeau de paille</strong> découvre qu’ils sont dans un gigantesque **diorama**, régi par un géant appelé le **Dieu du Soleil**. :contentReference[oaicite:0]{index=0}  
      Après avoir brisé un miroir invisible, ils réalisent que le royaume qu’ils voyaient était une illusion dans une salle immense.
    </p>

    <p>
      En brisant une paroi, ils retrouvent <strong>Chopper</strong>, prisonnier à l’extérieur. :contentReference[oaicite:2]{index=2}  
      Puis, des gardiens du temple surgissent : un serpent géant, trois souris géantes et un corbeau géant. <strong>Luffy</strong> les affronte. :contentReference[oaicite:3]{index=3}
    </p>

    <p>
      Après avoir vaincu les gardiens, l’équipage tente de s’enfuir. <strong>Nami</strong> trouve un plan du diorama, et <strong>Luffy</strong> force un chat géant, <strong>Iscat</strong>, à les transporter. :contentReference[oaicite:4]{index=4}  
      Le **Dieu du Soleil** les poursuit furieusement, jurant qu’il ne les laissera pas s’échapper. 
    </p>
  </div>
  <div class="mt-4 card">
  <div class="card-body">
    <h5 class="card-title"><strong>Chapitre 1129 — « Pantin de chair» </strong></h5>

    <p>
      Le chapitre reprend là où le précédent s’est interrompu : l’équipage du <strong>Chapeau de paille</strong>
       est prisonnier dans un étrange “royaume en blocs” (diorama), face à un adversaire se faisant appeler le <strong>« Dieu Soleil »</strong>.
       <strong> Nami, Zoro, Sanji, Luffy </strong> et les autres cherchent un moyen de s’échapper.

Peu à peu, on découvre que ce “Dieu Soleil” n’est autre que Road, ancien navigateur de l’équipage de pirates géants
 dirigé par <strong>Hajrudin</strong>. Il est en conflit intérieur parce que
 <strong> Hajrudin </strong> a décidé de rejoindre la “Grande Flotte” des 
 <strong>Chapeaux de paille</strong> — Road refuse de devenir subordonné à un humain. 
</p>

<p>
Pendant ce temps, <strong>Nami</strong> utilise ses talents de navigatrice pour décrire le paysage factice du royaume (arbres, nuages suspendus, etc.), et guide l’équipage vers la sortie. 


<strong>Zoro</strong> et <strong>Sanji</strong> détruisent un filet métallique que le Dieu Soleil lance pour les capturer. 


<strong>Nami</strong> et <strong>Zeus</strong> (le nuage vivant lié à elle) créent un énorme orage, et frappent Road avec un éclair (“Raitei”) alors qu’il parlait. 
</p>
<p>
Finalement, <strong>Luffy</strong> utilise une version modifiée de son Gear
 4 pour briser le mur du diorama. Le mur tombe, et l’équipage s’élance vers l’extérieur, en direction de ce qui se trouve “de l’autre côté”. Le chapitre se termine sur le sourire déterminé de Luffy face à ce qui les attend
    </p>
</div>

</div>



</body>
</html>