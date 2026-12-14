<?php
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
session_start();

$DB_FILE = __DIR__ . DIRECTORY_SEPARATOR . 'registration.sqlite';

function getDB() {
    global $DB_FILE;
    static $pdo = null;

    if ($pdo === null) {
        $pdo = new PDO('sqlite:' . $DB_FILE, null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        $pdo->exec("CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            fullname VARCHAR(100) NOT NULL,
            username VARCHAR(50) NOT NULL UNIQUE,
            email VARCHAR(150) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            phone VARCHAR(30),
            gender VARCHAR(20),
            profile_photo VARCHAR(255),
            registered_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
    }

    return $pdo;
}

function getUsers() {
    $pdo = getDB();
    $stmt = $pdo->query("SELECT id, fullname, username, email, phone, gender, profile_photo, registered_at FROM users ORDER BY registered_at DESC");
    return $stmt->fetchAll();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function currentUser() {
    if (!isLoggedIn()) {
        return null;
    }

    $stmt = getDB()->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

function redirect($page) {
    header("Location: $page");
    exit;
}
