<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

require_login();
$user = get_logged_in_user($pdo);

if (!$user) {
    redirect('login.php');
}

// Get user statistics
$subscription = get_subscription_status($pdo, $user['id']);

if ($user['user_type'] === 'teacher') {
    // Get teacher statistics
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM recitations WHERE teacher_id = ? AND status = 'pending'");
    $stmt->execute([$user['id']]);
    $pending_recitations = $stmt->fetch()['total'];
    
    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT student_id) as total FROM recitations WHERE teacher_id = ?");
    $stmt->execute([$user['id']]);
    $active_students = $stmt->fetch()['total'];
    
    // Get recent pending recitations
    $stmt = $pdo->prepare("
        SELECT r.*, u.full_name as student_name 
        FROM recitations r
        JOIN users u ON r.student_id = u.id
        WHERE r.teacher_id = ? AND r.status = 'pending'
        ORDER BY r.uploaded_at DESC
        LIMIT 5
    ");
    $stmt->execute([$user['id']]);
    $recent_recitations = $stmt->fetchAll();
    
    // Get groups
    $stmt = $pdo->prepare("SELECT * FROM groups WHERE teacher_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user['id']]);
    $groups = $stmt->fetchAll();
    
} else {
    // Get student statistics
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM recitations WHERE student_id = ?");
    $stmt->execute([$user['id']]);
    $total_recitations = $stmt->fetch()['total'];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM recitations WHERE student_id = ? AND status = 'reviewed'");
    $stmt->execute([$user['id']]);
    $reviewed_recitations = $stmt->fetch()['total'];
    
    // Get progress summary
    $stmt = $pdo->prepare("SELECT SUM(memorized_verses) as total_verses FROM progress WHERE student_id = ?");
    $stmt->execute([$user['id']]);
    $progress_data = $stmt->fetch();
    $total_memorized = $progress_data['total_verses'] ?? 0;
    
    // Get recent corrections
    $stmt = $pdo->prepare("
        SELECT c.*, r.surah_name, r.ayah_range, u.full_name as teacher_name
        FROM corrections c
        JOIN recitations r ON c.recitation_id = r.id
        JOIN users u ON c.teacher_id = u.id
        WHERE r.student_id = ?
        ORDER BY c.corrected_at DESC
        LIMIT 5
    ");
    $stmt->execute([$user['id']]);
    $recent_corrections = $stmt->fetchAll();
    
    // Get groups student is in
    $stmt = $pdo->prepare("
        SELECT g.* FROM groups g
        JOIN group_members gm ON g.id = gm.group_id
        WHERE gm.student_id = ?
        ORDER BY g.created_at DESC
    ");
    $stmt->execute([$user['id']]);
    $groups = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - رتل معي</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="assets/css/animations.css">
</head>
<body>
    <div class="dashboard-container">
        <div class="dashboard-header">
            <h1 class="header-title"><?php echo $user['user_type'] === 'teacher' ? 'الصفحة الرئيسية للمعلم' : 'الصفحة الرئيسية للطالب'; ?></h1>
            <div class="header-icons">
                <div class="user-menu-container">
                    <button class="icon-btn user-icon" id="userMenuBtn" title="الملف الشخصي">👤</button>
                    <div class="user-menu-dropdown" id="userMenuDropdown">
                        <a href="dashboard.php" class="dropdown-item">الملف الشخصي</a>
                        <a href="subscription.php" class="dropdown-item">الاشتراكات</a>
                        <a href="includes/auth.php?logout=1" class="dropdown-item logout-link">تسجيل الخروج</a>
                    </div>
                </div>
                <span class="header-logo-text">رتل معي</span>
                <div class="notifications-container" style="position: relative; z-index: 1002;">
                    <button class="icon-btn bell-icon" id="notificationsBtn" title="الإشعارات">🔔</button>
                    <div class="notifications-dropdown" id="notificationsDropdown">
                        <div class="notifications-header">الإشعارات</div>
                        <div class="notifications-list" id="notificationsList">
                            <div class="notification-item">لا توجد إشعارات جديدة</div>
                        </div>
                    </div>
                </div>
                <a href="includes/auth.php?logout=1" class="logout-btn" title="تسجيل الخروج" onclick="return confirm('هل أنت متأكد من تسجيل الخروج؟')">🚪</a>
            </div>
        </div>
        
        <div class="dashboard-main">
            <div class="dashboard-welcome">
                <h2 class="dashboard-title">رتل معي</h2>
                <div style="background-color: var(--muted-blue); color: var(--white); padding: 1rem 2rem; border-radius: 10px; display: inline-block; margin-bottom: 1rem;">
                    <?php echo htmlspecialchars($user['full_name']); ?>
                </div>
                <p class="welcome-message">
                    <?php if ($user['user_type'] === 'teacher'): ?>
                        مرحبا بمن أكرمه الله بأن يكون لسانًا للقرآن ومرشدًا للقلوب.
                    <?php else: ?>
                        مرحبا بالساعي إلى الجنة من باب التلاوة.
                    <?php endif; ?>
                </p>
            </div>
            
            <?php if ($user['user_type'] === 'teacher'): ?>
                <!-- Teacher Dashboard -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $pending_recitations; ?></div>
                        <div class="stat-label">تلاوات قيد المراجعة</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $active_students; ?></div>
                        <div class="stat-label">طلاب نشطون</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo count($groups); ?></div>
                        <div class="stat-label">المجموعات</div>
                    </div>
                </div>
                
                <div class="action-grid">
                    <a href="recitation.php?view=students" class="action-card">
                        <div class="action-icon">👥</div>
                        <div class="action-title">قائمة الطلبة</div>
                    </a>
                    <a href="recitation.php?view=review" class="action-card">
                        <div class="action-icon">📅</div>
                        <div class="action-title">الجدول الزمني</div>
                    </a>
                    <a href="progress.php?view=reports" class="action-card">
                        <div class="action-icon">📊</div>
                        <div class="action-title">تقارير الأداء</div>
                    </a>
                    <a href="recitation.php?view=review" class="action-card">
                        <div class="action-icon">🎤</div>
                        <div class="action-title">جلسات العرض</div>
                    </a>
                </div>
                
                <?php if (count($recent_recitations) > 0): ?>
                <div class="pending-recitations">
                    <h3 style="margin-bottom: 1rem; color: var(--dark-blue);">تلاوات قيد المراجعة</h3>
                    <?php foreach ($recent_recitations as $recitation): ?>
                    <div class="recitation-item">
                        <div class="recitation-info">
                            <div class="recitation-student"><?php echo htmlspecialchars($recitation['student_name']); ?></div>
                            <div class="recitation-details">
                                <?php echo htmlspecialchars($recitation['surah_name']); ?>
                                <?php if ($recitation['ayah_range']): ?>
                                    - <?php echo htmlspecialchars($recitation['ayah_range']); ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="recitation-actions">
                            <a href="recitation.php?id=<?php echo $recitation['id']; ?>" class="btn btn-primary">مراجعة</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <button class="create-group-btn" onclick="createGroup()">انشاء مجموعة</button>
                
            <?php else: ?>
                <!-- Student Dashboard -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $total_recitations; ?></div>
                        <div class="stat-label">إجمالي التلاوات</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $reviewed_recitations; ?></div>
                        <div class="stat-label">تلاوات تمت مراجعتها</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $total_memorized; ?></div>
                        <div class="stat-label">آيات محفوظة</div>
                    </div>
                </div>
                
                <div class="action-grid">
                    <a href="progress.php" class="action-card">
                        <div class="action-icon">📖</div>
                        <div class="action-title">جدول الحفظ</div>
                    </a>
                    <a href="recitation.php" class="action-card">
                        <div class="action-icon">▶️</div>
                        <div class="action-title">عرض الحفظ</div>
                    </a>
                    <a href="progress.php" class="action-card">
                        <div class="action-icon">🏆</div>
                        <div class="action-title">الإنجازات</div>
                    </a>
                    <a href="progress.php" class="action-card">
                        <div class="action-icon">📚</div>
                        <div class="action-title">مستوى الحفظ</div>
                    </a>
                </div>
                
                <?php if (count($groups) > 0): ?>
                <div class="groups-section">
                    <h3 style="color: var(--muted-blue); margin-bottom: 1rem;">المجموعات</h3>
                    <div class="groups-grid">
                        <?php foreach ($groups as $index => $group): ?>
                        <div class="group-box"><?php echo str_pad($index + 1, 2, '0', STR_PAD_LEFT); ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if (count($recent_corrections) > 0): ?>
                <div class="pending-recitations">
                    <h3 style="margin-bottom: 1rem; color: var(--dark-blue);">آخر التصحيحات</h3>
                    <?php foreach ($recent_corrections as $correction): ?>
                    <div class="recitation-item">
                        <div class="recitation-info">
                            <div class="recitation-student"><?php echo htmlspecialchars($correction['surah_name']); ?></div>
                            <div class="recitation-details">
                                من المعلم: <?php echo htmlspecialchars($correction['teacher_name']); ?>
                                <?php if ($correction['rating'] > 0): ?>
                                    - التقييم: <?php echo $correction['rating']; ?>/5
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="recitation-actions">
                            <a href="recitation.php?view=correction&id=<?php echo $correction['id']; ?>" class="btn btn-primary">عرض</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <div class="resources-list">
                    <h3 style="color: #5C80B2; margin-bottom: 1rem; font-size: 1.3rem; font-weight: 600;">موارد تعليمية</h3>
                    <a href="resources.php?resource=virtues" class="resource-item">فضل حفظ القرآن</a>
                    <a href="resources.php?resource=etiquette" class="resource-item">آداب حامل القرآن</a>
                    <a href="resources.php?resource=adhkar" class="resource-item">أذكار الصباح والمساء</a>
                </div>
            <?php endif; ?>
            
            <?php if ($subscription): ?>
            <div class="card" style="margin-top: 2rem;">
                <div class="card-header">
                    <h3>اشتراكك الحالي</h3>
                </div>
                <p><strong>الباقة:</strong> <?php echo htmlspecialchars($subscription['name_ar']); ?></p>
                <p><strong>ينتهي في:</strong> <?php echo date('Y-m-d', strtotime($subscription['end_date'])); ?></p>
            </div>
            <?php else: ?>
            <div class="card" style="margin-top: 2rem; background-color: #fff3cd; border: 2px solid #ffc107;">
                <p style="text-align: center; color: #856404;">
                    <strong>لا يوجد اشتراك نشط.</strong> 
                    <a href="subscription.php" style="color: var(--muted-blue);">اشترك الآن</a>
                </p>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <nav class="bottom-nav">
        <a href="dashboard.php" class="nav-item active">
            <div class="nav-icon">🏠</div>
            <span>الرئيسية</span>
        </a>
        <a href="<?php echo $user['user_type'] === 'teacher' ? 'recitation.php?view=students' : 'progress.php'; ?>" class="nav-item">
            <div class="nav-icon"><?php echo $user['user_type'] === 'teacher' ? '👥' : '📖'; ?></div>
            <span><?php echo $user['user_type'] === 'teacher' ? 'الطلبة' : 'الحفظ'; ?></span>
        </a>
        <a href="<?php echo $user['user_type'] === 'teacher' ? 'recitation.php?view=review' : 'recitation.php'; ?>" class="nav-item">
            <div class="nav-icon">🎤</div>
            <span><?php echo $user['user_type'] === 'teacher' ? 'جلسات العرض' : 'التلاوة'; ?></span>
        </a>
        <a href="progress.php" class="nav-item">
            <div class="nav-icon"><?php echo $user['user_type'] === 'teacher' ? '📊' : '🏆'; ?></div>
            <span><?php echo $user['user_type'] === 'teacher' ? 'التقارير' : 'الإنجازات'; ?></span>
        </a>
        <a href="dashboard.php?view=settings" class="nav-item">
            <div class="nav-icon">⚙️</div>
            <span>الإعدادات</span>
        </a>
    </nav>
    
    <script src="assets/js/dashboard.js"></script>
</body>
</html>

