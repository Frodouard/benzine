<?php
require_once __DIR__ . '/config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$fullname = trim($_POST['fullname'] ?? '');
$username = trim($_POST['username'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$confirm = $_POST['confirm'] ?? '';
$phone = trim($_POST['phone'] ?? '');
$gender = trim($_POST['gender'] ?? '');

if ($fullname === '' || strlen($username) < 3 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
    echo json_encode(['success' => false, 'message' => 'Please complete the form correctly']);
    exit;
}

if ($password !== $confirm) {
    echo json_encode(['success' => false, 'message' => 'Passwords do not match']);
    exit;
}

try {
    $pdo = getDB();
    $check = $pdo->prepare('SELECT id FROM users WHERE email = ? OR username = ? LIMIT 1');
    $check->execute([$email, $username]);

    if ($check->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Email or username already registered']);
        exit;
    }

    $insert = $pdo->prepare('INSERT INTO users (fullname, username, email, password, phone, gender) VALUES (?, ?, ?, ?, ?, ?)');
    $insert->execute([$fullname, $username, $email, password_hash($password, PASSWORD_DEFAULT), $phone, $gender]);

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$pdo->lastInsertId();

    echo json_encode(['success' => true, 'message' => 'Registration successful', 'redirect' => 'profile.php']);
} catch (PDOException $e) {
    error_log('Registration error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Registration failed']);
}
