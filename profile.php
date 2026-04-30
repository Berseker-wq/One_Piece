<?php
require_once __DIR__ . '/db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login_user.php');
    exit;
}

$db = get_db();
$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Récupérer les infos de l'utilisateur
$stmt = $db->prepare("SELECT username, email, avatar, bio, created_at, updated_at FROM users WHERE id = ?");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    session_destroy();
    header('Location: login_user.php');
    exit;
}

// Traiter la mise à jour du profil
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bio = trim($_POST['bio'] ?? '');
    
    // Traiter l'upload d'avatar
    $avatar = $user['avatar'];
    if (!empty($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $tmp = $_FILES['avatar']['tmp_name'];
        $basename = basename($_FILES['avatar']['name']);
        $ext = strtolower(pathinfo($basename, PATHINFO_EXTENSION));
        
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
            $uploadDir = __DIR__ . '/uploads/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            
            $safe = 'avatar_' . $user_id . '_' . time() . '.' . $ext;
            if (move_uploaded_file($tmp, $uploadDir . $safe)) {
                // Supprimer l'ancien avatar
                if ($user['avatar'] && file_exists($uploadDir . $user['avatar'])) {
                    @unlink($uploadDir . $user['avatar']);
                }
                $avatar = $safe;
            }
        } else {
            $error = 'Format d\'image non autorisé (jpg, png, gif uniquement).';
        }
    }
    
    if (!$error) {
        $update = $db->prepare("UPDATE users SET bio = ?, avatar = ? WHERE id = ?");
        $update->bind_param('ssi', $bio, $avatar, $user_id);
        
        if ($update->execute()) {
            $user['bio'] = $bio;
            $user['avatar'] = $avatar;
            $message = '✓ Profil mis à jour avec succès!';
        } else {
            $error = 'Erreur lors de la mise à jour du profil.';
        }
    }
}

// Formater les dates
$created_date = date('d/m/Y à H:i', strtotime($user['created_at']));
$updated_date = date('d/m/Y à H:i', strtotime($user['updated_at']));
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <link rel="stylesheet" href="CSS/style.css">
  <title>Mon Profil</title>
  <style>
    .profile-container {
      max-width: 600px;
      margin: 30px auto;
      padding: 30px;
      border: 1px solid #ddd;
      border-radius: 8px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    .avatar-section {
      text-align: center;
      margin-bottom: 30px;
    }
    .avatar-img {
      width: 150px;
      height: 150px;
      border-radius: 50%;
      object-fit: cover;
      border: 3px solid #ddd;
    }
    .info-section {
      background: #f8f9fa;
      padding: 15px;
      border-radius: 5px;
      margin-bottom: 20px;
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
                <a class="nav-link d-flex align-items-center active" href="profile.php">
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
              <li class="nav-item"><a class="nav-link" href="register.php">Inscription</a></li>
            <?php endif; ?>
          </ul>
        </div>
      </div>
    </nav>
  </header>

  <main class="profile-container">
    <h2 class="mb-4">Mon Profil</h2>
    
    <?php if ($message): ?>
      <div class="alert alert-success" role="alert">
        <?= htmlspecialchars($message) ?>
      </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
      <div class="alert alert-danger" role="alert">
        <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>
    
    <!-- Informations du compte -->
    <div class="info-section">
      <h5>Informations du compte</h5>
      <p><strong>Nom d'utilisateur:</strong> <?= htmlspecialchars($user['username']) ?></p>
      <p><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></p>
      <p><strong>Compte créé:</strong> <?= $created_date ?></p>
      <p><strong>Dernière mise à jour:</strong> <?= $updated_date ?></p>
    </div>
    
    <!-- Formulaire de mise à jour -->
    <form method="POST" enctype="multipart/form-data">
      <div class="form-group">
        <label for="avatar">Avatar:</label>
        <div class="avatar-section">
          <?php if ($user['avatar']): ?>
            <img src="uploads/<?= htmlspecialchars($user['avatar']) ?>" alt="Avatar" class="avatar-img">
          <?php else: ?>
            <div style="width:150px; height:150px; border-radius:50%; background:#ddd; margin:0 auto; display:flex; align-items:center; justify-content:center;">
              <span class="text-muted">Pas d'avatar</span>
            </div>
          <?php endif; ?>
        </div>
        <input type="file" class="form-control" id="avatar" name="avatar" accept="image/*">
        <small class="form-text text-muted">JPG, PNG ou GIF uniquement. Max 5MB.</small>
      </div>
      
      <div class="form-group">
        <label for="bio">Bio:</label>
        <textarea class="form-control" id="bio" name="bio" rows="4" maxlength="500" placeholder="Parlez de vous..."><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
        <small class="form-text text-muted">500 caractères maximum</small>
      </div>
      
      <button type="submit" class="btn btn-primary btn-block">Mettre à jour le profil</button>
    </form>
    
    <hr>
    <p class="text-center">
      <a href="logout_user.php" class="btn btn-outline-danger btn-sm">Déconnexion</a>
    </p>
  </main>

  <footer class="text-center mt-5 mb-3 text-muted">
    <p>One Piece © 2024</p>
  </footer>
</body>
</html>
