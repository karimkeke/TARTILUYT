<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

require_login();
$user = get_logged_in_user($pdo);

if (!$user) {
    redirect('login.php');
}

$view = $_GET['view'] ?? 'upload';
$recitation_id = $_GET['id'] ?? null;

// Get teachers list for students
$teachers = [];
if ($user['user_type'] === 'student') {
    $stmt = $pdo->prepare("SELECT id, full_name FROM users WHERE user_type = 'teacher' AND is_active = 1");
    $stmt->execute();
    $teachers = $stmt->fetchAll();
}

// Get recitation details if viewing
$recitation = null;
$correction = null;
if ($recitation_id) {
    $stmt = $pdo->prepare("
        SELECT r.*, u.full_name as student_name, u2.full_name as teacher_name
        FROM recitations r
        LEFT JOIN users u ON r.student_id = u.id
        LEFT JOIN users u2 ON r.teacher_id = u2.id
        WHERE r.id = ?
    ");
    $stmt->execute([$recitation_id]);
    $recitation = $stmt->fetch();
    
    if ($recitation) {
        $stmt = $pdo->prepare("SELECT * FROM corrections WHERE recitation_id = ?");
        $stmt->execute([$recitation_id]);
        $correction = $stmt->fetch();
    }
}

// Get students list for teacher
$students_list = [];
if ($user['user_type'] === 'teacher' && $view === 'students') {
    $stmt = $pdo->prepare("
        SELECT DISTINCT u.id, u.full_name, u.email,
               COUNT(r.id) as total_recitations,
               SUM(CASE WHEN r.status = 'pending' THEN 1 ELSE 0 END) as pending_count
        FROM users u
        LEFT JOIN recitations r ON u.id = r.student_id AND r.teacher_id = ?
        WHERE u.user_type = 'student' AND u.is_active = 1
        GROUP BY u.id, u.full_name, u.email
        ORDER BY u.full_name
    ");
    $stmt->execute([$user['id']]);
    $students_list = $stmt->fetchAll();
}

// Get pending recitations for teacher
$pending_recitations = [];
if ($user['user_type'] === 'teacher' && $view === 'review') {
    $stmt = $pdo->prepare("
        SELECT r.*, u.full_name as student_name 
        FROM recitations r
        JOIN users u ON r.student_id = u.id
        WHERE r.teacher_id = ? AND r.status = 'pending'
        ORDER BY r.uploaded_at DESC
    ");
    $stmt->execute([$user['id']]);
    $pending_recitations = $stmt->fetchAll();
}

// Get student's recitations
$my_recitations = [];
if ($user['user_type'] === 'student') {
    $stmt = $pdo->prepare("
        SELECT r.*, c.feedback_text, c.rating, u.full_name as teacher_name
        FROM recitations r
        LEFT JOIN corrections c ON r.id = c.recitation_id
        LEFT JOIN users u ON r.teacher_id = u.id
        WHERE r.student_id = ?
        ORDER BY r.uploaded_at DESC
    ");
    $stmt->execute([$user['id']]);
    $my_recitations = $stmt->fetchAll();
}

$surah_list = get_surah_list();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التلاوة - رتل معي</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="assets/css/animations.css">
    <style>
        .recitation-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        .upload-section {
            background-color: var(--white);
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
        }
        
        .audio-recorder {
            background-color: var(--cream-bg);
            border-radius: 10px;
            padding: 2rem;
            margin-bottom: 2rem;
            text-align: center;
        }
        
        .recorder-controls {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .recorder-btn {
            padding: 1rem 2rem;
            border: none;
            border-radius: 50px;
            font-size: 1.1rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .recorder-btn.record {
            background-color: #dc3545;
            color: white;
        }
        
        .recorder-btn.stop {
            background-color: #6c757d;
            color: white;
        }
        
        .recorder-btn:hover {
            transform: scale(1.05);
        }
        
        .audio-preview {
            margin-top: 1rem;
            display: none;
        }
        
        .audio-preview.active {
            display: block;
        }
        
        .recitation-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .recitation-card {
            background-color: var(--white);
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 2px 8px var(--shadow);
        }
        
        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .status-pending {
            background-color: #ffc107;
            color: #856404;
        }
        
        .status-reviewed {
            background-color: #28a745;
            color: white;
        }
        
        .status-approved {
            background-color: #17a2b8;
            color: white;
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <div class="header-content">
                <a href="dashboard.php" class="logo">رتل معي</a>
                <div class="nav-buttons">
                    <a href="dashboard.php" class="btn btn-outline">العودة</a>
                    <?php if (is_logged_in()): ?>
                        <a href="includes/auth.php?logout=1" class="btn btn-primary">تسجيل الخروج</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>
    
    <div class="recitation-container">
        <?php if ($user['user_type'] === 'student' && $view === 'upload'): ?>
            <!-- Student Upload View -->
            <div class="upload-section">
                <h2 style="margin-bottom: 1.5rem; color: var(--dark-blue);">رفع تلاوة جديدة</h2>
                
                <div class="audio-recorder">
                    <h3>تسجيل التلاوة</h3>
                    <p style="color: var(--text-light); margin-bottom: 1rem;">يمكنك تسجيل تلاوتك مباشرة أو رفع ملف صوتي</p>
                    
                    <div class="recorder-controls">
                        <button id="recordBtn" class="recorder-btn record">🎤 بدء التسجيل</button>
                        <button id="stopBtn" class="recorder-btn stop" style="display: none;">⏹️ إيقاف</button>
                    </div>
                    
                    <div id="audioPreview" class="audio-preview">
                        <audio id="audioPlayback" controls style="width: 100%; margin-top: 1rem;"></audio>
                    </div>
                </div>
                
                <form id="uploadForm" method="POST" action="api/upload_recitation.php" enctype="multipart/form-data">
                    <div class="form-group">
                        <label class="form-label" for="audio_file">أو اختر ملف صوتي</label>
                        <input type="file" id="audio_file" name="audio_file" class="form-input" accept="audio/*">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="surah_name">اسم السورة</label>
                        <select id="surah_name" name="surah_name" class="form-select" required>
                            <option value="">اختر السورة</option>
                            <?php foreach ($surah_list as $surah): ?>
                                <option value="<?php echo htmlspecialchars($surah); ?>"><?php echo htmlspecialchars($surah); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="ayah_range">نطاق الآيات (اختياري)</label>
                        <input type="text" id="ayah_range" name="ayah_range" class="form-input" 
                               placeholder="مثال: 1-10 أو 15-20">
                    </div>
                    
                    <?php if (count($teachers) > 0): ?>
                    <div class="form-group">
                        <label class="form-label" for="teacher_id">اختر المعلم (اختياري)</label>
                        <select id="teacher_id" name="teacher_id" class="form-select">
                            <option value="">اختر معلم</option>
                            <?php foreach ($teachers as $teacher): ?>
                                <option value="<?php echo $teacher['id']; ?>"><?php echo htmlspecialchars($teacher['full_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    
                    <input type="hidden" id="recorded_audio" name="recorded_audio">
                    
                    <button type="submit" class="btn btn-primary btn-large" style="width: 100%;">رفع التلاوة</button>
                </form>
            </div>
            
            <!-- My Recitations List -->
            <?php if (count($my_recitations) > 0): ?>
            <div class="upload-section">
                <h2 style="margin-bottom: 1.5rem; color: var(--dark-blue);">تلاواتي</h2>
                <div class="recitation-list">
                    <?php foreach ($my_recitations as $rec): ?>
                    <div class="recitation-card">
                        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem;">
                            <div>
                                <h3 style="margin-bottom: 0.5rem;"><?php echo htmlspecialchars($rec['surah_name']); ?></h3>
                                <?php if ($rec['ayah_range']): ?>
                                    <p style="color: var(--text-light);">الآيات: <?php echo htmlspecialchars($rec['ayah_range']); ?></p>
                                <?php endif; ?>
                                <p style="color: var(--text-light); font-size: 0.9rem;">
                                    <?php echo format_date($rec['uploaded_at']); ?>
                                </p>
                            </div>
                            <span class="status-badge status-<?php echo $rec['status']; ?>">
                                <?php
                                $status_text = [
                                    'pending' => 'قيد المراجعة',
                                    'reviewed' => 'تمت المراجعة',
                                    'approved' => 'مقبولة'
                                ];
                                echo $status_text[$rec['status']] ?? $rec['status'];
                                ?>
                            </span>
                        </div>
                        
                        <?php if ($rec['audio_file_path']): ?>
                        <audio controls style="width: 100%; margin-bottom: 1rem;">
                            <source src="serve_audio.php?file=<?php echo urlencode(basename($rec['audio_file_path'])); ?>" type="audio/mpeg">
                            <source src="serve_audio.php?file=<?php echo urlencode(basename($rec['audio_file_path'])); ?>" type="audio/webm">
                            <source src="serve_audio.php?file=<?php echo urlencode(basename($rec['audio_file_path'])); ?>" type="audio/ogg">
                            <source src="serve_audio.php?file=<?php echo urlencode(basename($rec['audio_file_path'])); ?>" type="audio/wav">
                            المتصفح الخاص بك لا يدعم تشغيل الصوت.
                        </audio>
                        <?php endif; ?>
                        
                        <?php if ($rec['feedback_text']): ?>
                        <div style="background-color: var(--cream-bg); padding: 1rem; border-radius: 10px; margin-top: 1rem;">
                            <strong>التعليقات من <?php echo htmlspecialchars($rec['teacher_name'] ?? 'المعلم'); ?>:</strong>
                            <p style="margin-top: 0.5rem;"><?php echo nl2br(htmlspecialchars($rec['feedback_text'])); ?></p>
                            <?php if ($rec['rating'] > 0): ?>
                                <p style="margin-top: 0.5rem;"><strong>التقييم:</strong> <?php echo $rec['rating']; ?>/5</p>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
        <?php elseif ($user['user_type'] === 'teacher' && $view === 'students'): ?>
            <!-- Teacher Students List View -->
            <div class="upload-section">
                <h2 style="margin-bottom: 1.5rem; color: var(--dark-blue);">قائمة الطلبة</h2>
                
                <?php if (count($students_list) > 0): ?>
                <div class="students-list">
                    <?php foreach ($students_list as $student): ?>
                    <div class="student-card">
                        <div class="student-name"><?php echo htmlspecialchars($student['full_name']); ?></div>
                        <div class="student-progress">
                            <p><strong>البريد:</strong> <?php echo htmlspecialchars($student['email']); ?></p>
                            <p><strong>إجمالي التلاوات:</strong> <?php echo $student['total_recitations']; ?></p>
                            <?php if ($student['pending_count'] > 0): ?>
                                <p style="color: #ffc107;"><strong>قيد المراجعة:</strong> <?php echo $student['pending_count']; ?></p>
                            <?php endif; ?>
                        </div>
                        <div style="margin-top: 1rem;">
                            <a href="recitation.php?view=review&student_id=<?php echo $student['id']; ?>" class="btn btn-primary">عرض التلاوات</a>
                            <a href="progress.php?student_id=<?php echo $student['id']; ?>" class="btn btn-outline" style="margin-right: 0.5rem;">متابعة التقدم</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <p style="text-align: center; color: var(--text-light); padding: 2rem;">لا يوجد طلاب مسجلين بعد</p>
                <?php endif; ?>
            </div>
            
        <?php elseif ($user['user_type'] === 'teacher' && $view === 'review'): ?>
            <!-- Teacher Review View -->
            <div class="upload-section">
                <h2 style="margin-bottom: 1.5rem; color: var(--dark-blue);">تلاوات قيد المراجعة</h2>
                
                <?php if (count($pending_recitations) > 0): ?>
                <div class="recitation-list">
                    <?php foreach ($pending_recitations as $rec): ?>
                    <div class="recitation-card">
                        <div style="margin-bottom: 1rem;">
                            <h3 style="margin-bottom: 0.5rem;"><?php echo htmlspecialchars($rec['surah_name']); ?></h3>
                            <p><strong>الطالب:</strong> <?php echo htmlspecialchars($rec['student_name']); ?></p>
                            <?php if ($rec['ayah_range']): ?>
                                <p><strong>الآيات:</strong> <?php echo htmlspecialchars($rec['ayah_range']); ?></p>
                            <?php endif; ?>
                            <p style="color: var(--text-light); font-size: 0.9rem;">
                                <?php echo format_date($rec['uploaded_at']); ?>
                            </p>
                        </div>
                        
                        <?php if ($rec['audio_file_path']): ?>
                        <audio controls style="width: 100%; margin-bottom: 1rem;">
                            <source src="serve_audio.php?file=<?php echo urlencode(basename($rec['audio_file_path'])); ?>" type="audio/mpeg">
                            <source src="serve_audio.php?file=<?php echo urlencode(basename($rec['audio_file_path'])); ?>" type="audio/webm">
                            <source src="serve_audio.php?file=<?php echo urlencode(basename($rec['audio_file_path'])); ?>" type="audio/ogg">
                            <source src="serve_audio.php?file=<?php echo urlencode(basename($rec['audio_file_path'])); ?>" type="audio/wav">
                            المتصفح الخاص بك لا يدعم تشغيل الصوت.
                        </audio>
                        <?php endif; ?>
                        
                        <a href="recitation.php?id=<?php echo $rec['id']; ?>&view=correction" class="btn btn-primary">مراجعة وتصحيح</a>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <p style="text-align: center; color: var(--text-light); padding: 2rem;">لا توجد تلاوات قيد المراجعة</p>
                <?php endif; ?>
            </div>
            
        <?php elseif ($recitation && $view === 'correction'): ?>
            <!-- Correction View -->
            <div class="upload-section">
                <h2 style="margin-bottom: 1.5rem; color: var(--dark-blue);">مراجعة التلاوة</h2>
                
                <div class="recitation-card" style="margin-bottom: 2rem;">
                    <h3><?php echo htmlspecialchars($recitation['surah_name']); ?></h3>
                    <p><strong>الطالب:</strong> <?php echo htmlspecialchars($recitation['student_name']); ?></p>
                    <?php if ($recitation['ayah_range']): ?>
                        <p><strong>الآيات:</strong> <?php echo htmlspecialchars($recitation['ayah_range']); ?></p>
                    <?php endif; ?>
                    
                    <?php if ($recitation['audio_file_path']): ?>
                    <audio controls style="width: 100%; margin: 1rem 0;">
                        <source src="serve_audio.php?file=<?php echo urlencode(basename($recitation['audio_file_path'])); ?>" type="audio/mpeg">
                        <source src="serve_audio.php?file=<?php echo urlencode(basename($recitation['audio_file_path'])); ?>" type="audio/webm">
                        <source src="serve_audio.php?file=<?php echo urlencode(basename($recitation['audio_file_path'])); ?>" type="audio/ogg">
                        <source src="serve_audio.php?file=<?php echo urlencode(basename($recitation['audio_file_path'])); ?>" type="audio/wav">
                        المتصفح الخاص بك لا يدعم تشغيل الصوت.
                    </audio>
                    <?php endif; ?>
                </div>
                
                <?php if (!$correction): ?>
                <form method="POST" action="api/submit_correction.php">
                    <input type="hidden" name="recitation_id" value="<?php echo $recitation['id']; ?>">
                    
                    <div class="form-group">
                        <label class="form-label" for="feedback_text">التعليقات والملاحظات</label>
                        <textarea id="feedback_text" name="feedback_text" class="form-input" rows="6" required></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="rating">التقييم (من 1 إلى 5)</label>
                        <select id="rating" name="rating" class="form-select" required>
                            <option value="">اختر التقييم</option>
                            <option value="1">1 - يحتاج تحسين</option>
                            <option value="2">2 - مقبول</option>
                            <option value="3">3 - جيد</option>
                            <option value="4">4 - جيد جداً</option>
                            <option value="5">5 - ممتاز</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-large" style="width: 100%;">إرسال التصحيح</button>
                </form>
                <?php else: ?>
                <div class="recitation-card">
                    <h3>التصحيح المقدم</h3>
                    <p><strong>التعليقات:</strong></p>
                    <p><?php echo nl2br(htmlspecialchars($correction['feedback_text'])); ?></p>
                    <p><strong>التقييم:</strong> <?php echo $correction['rating']; ?>/5</p>
                    <p style="color: var(--text-light); font-size: 0.9rem;">
                        <?php echo format_date($correction['corrected_at']); ?>
                    </p>
                </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <script src="assets/js/recorder.js"></script>
</body>
</html>

