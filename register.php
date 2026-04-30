<?php
require_once __DIR__ . '/db.php';
session_start();

// Si l'utilisateur est déjà connecté, redirection
if (isset($_SESSION['user_id'])) {
    header('Location: profile.php');
    exit;
}

$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    
    // Validations
    if (empty($username) || strlen($username) < 3) {
        $error = 'Le nom d\'utilisateur doit contenir au moins 3 caractères.';
    } elseif (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email invalide.';
    } elseif (empty($password) || strlen($password) < 6) {
        $error = 'Le mot de passe doit contenir au moins 6 caractères.';
    } elseif ($password !== $password_confirm) {
        $error = 'Les mots de passe ne correspondent pas.';
    } else {
        // Vérifier que la table users existe
        $db = get_db();
        $res = $db->query("SHOW TABLES LIKE 'users'");
        
        if (!$res || $res->num_rows === 0) {
            // Créer la table si elle n'existe pas
            $db->query("CREATE TABLE IF NOT EXISTS users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(100) UNIQUE,
                email VARCHAR(255) UNIQUE,
                password VARCHAR(255),
                avatar VARCHAR(255) NULL,
                bio TEXT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )");
        }
        
        // Vérifier si l'utilisateur existe déjà
        $stmt = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param('ss', $username, $email);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows > 0) {
            $error = 'Cet utilisateur ou email existe déjà.';
        } else {
            // Créer le nouvel utilisateur
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $insert = $db->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
            $insert->bind_param('sss', $username, $email, $password_hash);
            
            if ($insert->execute()) {
                $success = true;
                $_SESSION['user_id'] = $db->insert_id;
                $_SESSION['username'] = $username;
                header('Location: profile.php');
                exit;
            } else {
                $error = 'Erreur lors de l\'inscription: ' . $db->error;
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
  <title>Inscription</title>
  <style>
    .register-container {
      max-width: 500px;
      margin: 50px auto;
      padding: 30px;
      border: 1px solid #ddd;
      border-radius: 8px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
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
              <li class="nav-item"><a class="nav-link" href="login_user.php">Connexion</a></li>
              <li class="nav-item"><a class="nav-link active" href="register.php">Inscription</a></li>
            <?php endif; ?>
          </ul>
        </div>
      </div>
    </nav>
  </header>

  <main class="register-container">
    <h2 class="mb-4">Créer un compte</h2>
    
    <?php if ($error): ?>
      <div class="alert alert-danger" role="alert">
        <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>
    
    <form method="POST">
      <div class="form-group">
        <label for="username">Nom d'utilisateur:</label>
        <input type="text" class="form-control" id="username" name="username" required minlength="3">
        <small class="form-text text-muted">Au moins 3 caractères</small>
      </div>
      
      <div class="form-group">
        <label for="email">Email:</label>
        <input type="email" class="form-control" id="email" name="email" required>
      </div>
      
      <div class="form-group">
        <label for="password">Mot de passe:</label>
        <input type="password" class="form-control" id="password" name="password" required minlength="6">
        <small class="form-text text-muted">Au moins 6 caractères</small>
      </div>
      
      <div class="form-group">
        <label for="password_confirm">Confirmer le mot de passe:</label>
        <input type="password" class="form-control" id="password_confirm" name="password_confirm" required minlength="6">
      </div>
      
      <button type="submit" class="btn btn-primary btn-block">S'inscrire</button>
    </form>
    
    <hr>
    <p class="text-center">Vous avez déjà un compte? <a href="login_user.php">Se connecter</a></p>
  </main>

  <footer class="text-center mt-5 mb-3 text-muted">
    <p>One Piece © 2024</p>
  </footer>
</body>
</html>
