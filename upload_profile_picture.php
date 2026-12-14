<?php
require_once __DIR__ . '/config.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please log in first']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

if (!isset($_FILES['profile_photo']) || $_FILES['profile_photo']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'Please choose a picture to upload']);
    exit;
}

$file = $_FILES['profile_photo'];

if ($file['size'] > 2 * 1024 * 1024) {
    echo json_encode(['success' => false, 'message' => 'The picture must be smaller than 2 MB']);
    exit;
}

$imageInfo = @getimagesize($file['tmp_name']);
$allowedTypes = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
];

if (!$imageInfo || !isset($allowedTypes[$imageInfo['mime']])) {
    echo json_encode(['success' => false, 'message' => 'Only JPG, PNG, and WebP images are allowed']);
    exit;
}

$uploadDir = __DIR__ . '/assets/images/profiles';
if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
    echo json_encode(['success' => false, 'message' => 'Could not prepare the upload folder']);
    exit;
}

try {
    $extension = $allowedTypes[$imageInfo['mime']];
    $filename = 'profile_' . (int)$_SESSION['user_id'] . '_' . bin2hex(random_bytes(12)) . '.' . $extension;
    $target = $uploadDir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $target)) {
        echo json_encode(['success' => false, 'message' => 'Failed to save the picture']);
        exit;
    }

    $relativePath = 'assets/images/profiles/' . $filename;
    $current = currentUser();

    $update = getDB()->prepare('UPDATE users SET profile_photo = ? WHERE id = ?');
    $update->execute([$relativePath, $_SESSION['user_id']]);

    if (!empty($current['profile_photo']) && strpos($current['profile_photo'], 'assets/images/profiles/') === 0) {
        $oldPath = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $current['profile_photo']);
        if (is_file($oldPath)) {
            @unlink($oldPath);
        }
    }

    echo json_encode(['success' => true, 'message' => 'Profile picture uploaded', 'path' => $relativePath]);
} catch (Throwable $e) {
    error_log('Profile picture upload error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Upload failed']);
}
