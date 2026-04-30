<?php
// Database configuration
define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3306);
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'one_piece_v3');

function get_db()
{
    $mysqli = mysqli_init();
    $mysqli->options(MYSQLI_OPT_CONNECT_TIMEOUT, 5);
    if (!$mysqli->real_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT)) {
        $code = $mysqli->connect_errno;
        $error = $mysqli->connect_error;
        if ($code === 1049) {
            die('DB connection failed: la base de données "' . DB_NAME . '" est introuvable. Lance install.php une fois pour créer la base de données.');
        }
        die('DB connection failed: ' . $error . '. Vérifie que MySQL est démarré dans XAMPP et que le port ' . DB_PORT . ' est accessible.');
    }
    $mysqli->set_charset('utf8mb4');
    return $mysqli;
}

?>
