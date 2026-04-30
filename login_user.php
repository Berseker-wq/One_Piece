<?php
require_once __DIR__ . '/db.php';
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: profile.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Veuillez remplir tous les champs.';
    } else {
        $db = get_db();
        
        // Vérifier que la table existe
        $res = $db->query("SHOW TABLES LIKE 'users'");
        if (!$res || $res->num_rows === 0) {
            $error = 'Base de données non initialisée. Veuillez créer un compte.';
        } else {
            $stmt = $db->prepare("SELECT id, password FROM users WHERE username = ?");
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $stmt->store_result();
            
            if ($stmt->num_rows === 1) {
                $stmt->bind_result($user_id, $password_hash);
                $stmt->fetch();
                
                if (password_verify($password, $password_hash)) {
                    $_SESSION['user_id'] = $user_id;
                    $_SESSION['username'] = $username;
                    header('Location: profile.php');
                    exit;
                } else {
                    $error = 'Identifiants invalides.';
                }
            } else {
                $error = 'Identifiants invalides.';
            }
        }
    }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <link rel="stylesheet" href="CSS/style.css">
  <title>Connexion</title>
  <style>
    .login-container {
      max-width: 400px;
      margin: 50px auto;
      padding: 30px;
      border: 1px solid #ddd;
      border-radius: 8px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
  </style>
</head>
<body>
  <header>
    <nav class="navbar navbar-expand-lg bg-light full-bg">
      <div class="container-fluid">
        <a class="navbar-brand" href="index.php">
          <img src="Images/Mugiwara.png" alt="Mugiwara">
          <span class="brand-text">Équipage</span>
        </a>
        <div class="collapse navbar-collapse" id="navbarNav">
          <ul class="navbar-nav ml-auto">
            <li class="nav-item"><a class="nav-link" href="index.php">Accueil</a></li>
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
              <li class="nav-item"><a class="nav-link active" href="login_user.php">Connexion</a></li>
              <li class="nav-item"><a class="nav-link" href="register.php">Inscription</a></li>
            <?php endif; ?>
          </ul>
        </div>
      </div>
    </nav>
  </header>

  <main class="login-container">
    <h2 class="mb-4">Connexion</h2>
    
    <?php if ($error): ?>
      <div class="alert alert-danger" role="alert">
        <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>
    
    <form method="POST">
      <div class="form-group">
        <label for="username">Nom d'utilisateur:</label>
        <input type="text" class="form-control" id="username" name="username" required>
      </div>
      
      <div class="form-group">
        <label for="password">Mot de passe:</label>
        <input type="password" class="form-control" id="password" name="password" required>
      </div>
      
      <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
    </form>
    
    <hr>
    <p class="text-center">Pas de compte? <a href="register.php">S'inscrire</a></p>
  </main>

  <footer class="text-center mt-5 mb-3 text-muted">
    <p>One Piece © 2024</p>
  </footer>
</body>
</html>
