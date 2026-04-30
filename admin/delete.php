<?php
require_once __DIR__ . '/../db.php';
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit; }

$type = $_GET['type'] ?? '';
$id = intval($_GET['id'] ?? 0);
$allowed = ['pirates','arcs','emperors','corsairs','crews','crew_members','tomes','others'];
if (!$type || $id <= 0 || !in_array($type, $allowed)) { header('Location: dashboard.php'); exit; }

$db = get_db();
// fetch image name to delete file
$res = $db->query("SELECT image FROM $type WHERE id = " . $id);
if ($res && $row = $res->fetch_assoc()) {
    if (!empty($row['image'])) {
        $path = __DIR__ . '/../uploads/' . $row['image'];
        if (file_exists($path)) @unlink($path);
    }
}

$db->query("DELETE FROM $type WHERE id = " . $id);
header('Location: dashboard.php');
exit;
