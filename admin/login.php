<?php
require_once __DIR__ . '/../db.php';
session_start();
if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php'); exit;
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = $_POST['username'] ?? '';
    $p = $_POST['password'] ?? '';
    $db = get_db();
    $stmt = $db->prepare('SELECT id, password FROM admins WHERE username = ?');
    $stmt->bind_param('s', $u);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows === 1) {
        $stmt->bind_result($id, $hash);
        $stmt->fetch();
        if (password_verify($p, $hash)) {
            $_SESSION['admin_id'] = $id;
            header('Location: dashboard.php'); exit;
        }
    }
    $error = 'Identifiants invalides.';
}
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Admin login</title></head>
<body>
  <h2>Connexion Admin</h2>
  <?php if ($error): ?><p style="color:red"><?=htmlspecialchars($error)?></p><?php endif; ?>
  <form method="post">
    <label>Utilisateur: <input name="username"></label><br>
    <label>Mot de passe: <input name="password" type="password"></label><br>
    <button type="submit">Se connecter</button>
  </form>
</body>
</html>
