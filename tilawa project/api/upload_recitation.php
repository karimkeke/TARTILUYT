<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'يجب تسجيل الدخول']);
    exit;
}

$user = get_logged_in_user($pdo);
if ($user['user_type'] !== 'student') {
    echo json_encode(['success' => false, 'message' => 'هذه الصفحة للطلاب فقط']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'طريقة الطلب غير صحيحة']);
    exit;
}

try {
    $surah_name = sanitize_input($_POST['surah_name'] ?? '');
    $ayah_range = sanitize_input($_POST['ayah_range'] ?? '');
    $teacher_id = !empty($_POST['teacher_id']) ? (int)$_POST['teacher_id'] : null;
    
    if (empty($surah_name)) {
        echo json_encode(['success' => false, 'message' => 'اسم السورة مطلوب']);
        exit;
    }
    
    $audio_file_path = null;
    
    // Handle file upload
    if (isset($_FILES['audio_file']) && $_FILES['audio_file']['error'] === UPLOAD_ERR_OK) {
        $result = upload_audio_file($_FILES['audio_file'], $user['id']);
        if ($result['success']) {
            $audio_file_path = $result['filename'];
        } else {
            echo json_encode(['success' => false, 'message' => $result['message']]);
            exit;
        }
    } elseif (isset($_POST['recorded_audio']) && !empty($_POST['recorded_audio'])) {
        // Handle recorded audio (base64)
        $audio_data = $_POST['recorded_audio'];
        $audio_data = str_replace('data:audio/webm;base64,', '', $audio_data);
        $audio_data = base64_decode($audio_data);
        
        $filename = 'recitation_' . $user['id'] . '_' . time() . '_' . uniqid() . '.webm';
        $filepath = UPLOAD_DIR . $filename;
        
        if (file_put_contents($filepath, $audio_data)) {
            $audio_file_path = $filename;
        } else {
            echo json_encode(['success' => false, 'message' => 'فشل حفظ التسجيل']);
            exit;
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'يجب رفع ملف صوتي أو تسجيل تلاوة']);
        exit;
    }
    
    // Validate teacher if provided
    if ($teacher_id) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ? AND user_type = 'teacher' AND is_active = 1");
        $stmt->execute([$teacher_id]);
        if (!$stmt->fetch()) {
            $teacher_id = null;
        }
    }
    
    // Insert recitation
    $stmt = $pdo->prepare("
        INSERT INTO recitations (student_id, teacher_id, surah_name, ayah_range, audio_file_path, status)
        VALUES (?, ?, ?, ?, ?, 'pending')
    ");
    
    $stmt->execute([
        $user['id'],
        $teacher_id,
        $surah_name,
        $ayah_range ?: null,
        $audio_file_path
    ]);
    
    $recitation_id = $pdo->lastInsertId();
    
    echo json_encode([
        'success' => true,
        'message' => 'تم رفع التلاوة بنجاح',
        'recitation_id' => $recitation_id
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'حدث خطأ: ' . $e->getMessage()]);
}
?>

