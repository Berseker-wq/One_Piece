<?php
// Simple installer: creates database, tables and a default admin user
// Run once: http://localhost/One_PieceV3/install.php

$mysqli = new mysqli('127.0.0.1', 'root', '');
if ($mysqli->connect_errno) {
    die('MySQL connect error: ' . $mysqli->connect_error);
}

$sql = "CREATE DATABASE IF NOT EXISTS one_piece_v3 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
if (!$mysqli->query($sql)) {
    die('DB create error: ' . $mysqli->error);
}

$mysqli->select_db('one_piece_v3');

$queries = [
    "CREATE TABLE IF NOT EXISTS admins (id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(100) UNIQUE, password VARCHAR(255), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS pirates (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255), image VARCHAR(255), anciennement VARCHAR(255) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS arcs (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255), image VARCHAR(255), anciennement VARCHAR(255) NULL, filler TINYINT(1) DEFAULT 0, saga VARCHAR(255) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS emperors (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255), image VARCHAR(255), anciennement VARCHAR(255) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS corsairs (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255), image VARCHAR(255), anciennement VARCHAR(255) NULL, ancien_grand_corsaire TINYINT(1) DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS crews (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255), image VARCHAR(255), anciennement VARCHAR(255) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS crew_members (id INT AUTO_INCREMENT PRIMARY KEY, crew_id INT NOT NULL, name VARCHAR(255), image VARCHAR(255), anciennement VARCHAR(255) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (crew_id) REFERENCES crews(id) ON DELETE CASCADE)",
    "CREATE TABLE IF NOT EXISTS tomes (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255), image VARCHAR(255), chapters VARCHAR(255) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS others (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255), category VARCHAR(255), image VARCHAR(255), anciennement VARCHAR(255) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
];

foreach ($queries as $q) {
    if (!$mysqli->query($q)) {
        die('Table create error: ' . $mysqli->error);
    }
}

// create default admin if not exists
$username = 'admin';
$password = password_hash('admin123', PASSWORD_DEFAULT);
$stmt = $mysqli->prepare("SELECT id FROM admins WHERE username = ?");
$stmt->bind_param('s', $username);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows === 0) {
    $ins = $mysqli->prepare("INSERT INTO admins (username, password) VALUES (?, ?)");
    $ins->bind_param('ss', $username, $password);
    $ins->execute();
}

echo "Install completed. Default admin: admin / admin123\n";
