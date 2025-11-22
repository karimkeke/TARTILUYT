<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

require_login();
$user = get_logged_in_user($pdo);

if (!$user || $user['user_type'] !== 'admin') {
    redirect('../login.php');
}

// Get statistics
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE user_type = 'student'");
$total_students = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE user_type = 'teacher'");
$total_teachers = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM recitations");
$total_recitations = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM user_subscriptions WHERE status = 'active'");
$active_subscriptions = $stmt->fetch()['total'];

// Get recent users
$stmt = $pdo->query("
    SELECT * FROM users 
    ORDER BY created_at DESC 
    LIMIT 10
");
$recent_users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - الإدارة</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <header>
        <div class="container">
            <div class="header-content">
                <a href="index.php" class="logo">لوحة التحكم - رتل معي</a>
                <div class="nav-buttons">
                    <a href="../dashboard.php" class="btn btn-outline">العودة</a>
                    <a href="../includes/auth.php?logout=1" class="btn btn-primary">تسجيل الخروج</a>
                </div>
            </div>
        </div>
    </header>
    
    <div class="dashboard-container">
        <h1 style="margin-bottom: 2rem; color: var(--dark-blue);">لوحة التحكم الإدارية</h1>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?php echo $total_students; ?></div>
                <div class="stat-label">إجمالي الطلاب</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $total_teachers; ?></div>
                <div class="stat-label">إجمالي المعلمين</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $total_recitations; ?></div>
                <div class="stat-label">إجمالي التلاوات</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $active_subscriptions; ?></div>
                <div class="stat-label">اشتراكات نشطة</div>
            </div>
        </div>
        
        <div class="action-grid">
            <a href="users.php" class="action-card">
                <div class="action-icon">👥</div>
                <div class="action-title">إدارة المستخدمين</div>
            </a>
            <a href="subscriptions.php" class="action-card">
                <div class="action-icon">💳</div>
                <div class="action-title">إدارة الاشتراكات</div>
            </a>
        </div>
        
        <div class="card" style="margin-top: 2rem;">
            <h2 style="margin-bottom: 1rem; color: var(--dark-blue);">المستخدمون الجدد</h2>
            <table class="report-table">
                <thead>
                    <tr>
                        <th>الاسم</th>
                        <th>البريد الإلكتروني</th>
                        <th>النوع</th>
                        <th>تاريخ التسجيل</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_users as $u): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($u['email']); ?></td>
                        <td>
                            <?php 
                            $types = ['student' => 'طالب', 'teacher' => 'معلم', 'admin' => 'مدير'];
                            echo $types[$u['user_type']] ?? $u['user_type'];
                            ?>
                        </td>
                        <td><?php echo format_date($u['created_at']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>

