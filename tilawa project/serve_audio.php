<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

// Check if user is logged in
if (!is_logged_in()) {
    http_response_code(403);
    die('Access denied');
}

$user = get_logged_in_user($pdo);
if (!$user) {
    http_response_code(403);
    die('Access denied');
}

// Get file name from request
$filename = $_GET['file'] ?? '';

if (empty($filename)) {
    http_response_code(400);
    die('File name required');
}

// Sanitize filename to prevent directory traversal
$filename = basename($filename);
$filepath = UPLOAD_DIR . $filename;

// Check if file exists
if (!file_exists($filepath)) {
    http_response_code(404);
    die('File not found');
}

// Check if user has permission to access this file
// Teachers can access any recitation, students can only access their own
$stmt = $pdo->prepare("SELECT student_id, teacher_id FROM recitations WHERE audio_file_path LIKE ?");
$stmt->execute(['%' . $filename]);
$recitation = $stmt->fetch();

if ($recitation) {
    // Check permissions
    if ($user['user_type'] === 'teacher') {
        // Teachers can access if they are assigned or if no teacher is assigned
        if ($recitation['teacher_id'] && $recitation['teacher_id'] != $user['id']) {
            // Check if this teacher has access to this student
            $stmt = $pdo->prepare("SELECT id FROM recitations WHERE student_id = ? AND teacher_id = ? LIMIT 1");
            $stmt->execute([$recitation['student_id'], $user['id']]);
            if (!$stmt->fetch()) {
                http_response_code(403);
                die('Access denied');
            }
        }
    } elseif ($user['user_type'] === 'student') {
        // Students can only access their own recitations
        if ($recitation['student_id'] != $user['id']) {
            http_response_code(403);
            die('Access denied');
        }
    }
} else {
    // If not found in database, only allow if user is admin or owns the file
    if ($user['user_type'] !== 'admin' && strpos($filename, '_' . $user['id'] . '_') === false) {
        http_response_code(403);
        die('Access denied');
    }
}

// Get file extension
$extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

// Set content type based on extension
$content_types = [
    'mp3' => 'audio/mpeg',
    'wav' => 'audio/wav',
    'ogg' => 'audio/ogg',
    'webm' => 'audio/webm'
];

$content_type = $content_types[$extension] ?? 'audio/mpeg';

// Set headers
header('Content-Type: ' . $content_type);
header('Content-Length: ' . filesize($filepath));
header('Accept-Ranges: bytes');
header('Cache-Control: public, max-age=3600');

// Output file
readfile($filepath);
exit;
?>

