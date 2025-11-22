<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

require_login();
$user = get_logged_in_user($pdo);

if (!$user || $user['user_type'] !== 'admin') {
    redirect('../login.php');
}

// Get all subscriptions
$stmt = $pdo->query("
    SELECT us.*, u.full_name, u.email, s.name_ar, s.price
    FROM user_subscriptions us
    JOIN users u ON us.user_id = u.id
    JOIN subscriptions s ON us.subscription_id = s.id
    ORDER BY us.created_at DESC
");
$subscriptions = $stmt->fetchAll();

// Get statistics
$stmt = $pdo->query("SELECT COUNT(*) as total FROM user_subscriptions WHERE status = 'active'");
$active_count = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM user_subscriptions WHERE status = 'expired'");
$expired_count = $stmt->fetch()['total'];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الاشتراكات - رتل معي</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <header>
        <div class="container">
            <div class="header-content">
                <a href="index.php" class="logo">إدارة الاشتراكات</a>
                <div class="nav-buttons">
                    <a href="index.php" class="btn btn-outline">العودة</a>
                </div>
            </div>
        </div>
    </header>
    
    <div class="dashboard-container">
        <h1 style="margin-bottom: 2rem; color: var(--dark-blue);">إدارة الاشتراكات</h1>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?php echo $active_count; ?></div>
                <div class="stat-label">اشتراكات نشطة</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $expired_count; ?></div>
                <div class="stat-label">اشتراكات منتهية</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo count($subscriptions); ?></div>
                <div class="stat-label">إجمالي الاشتراكات</div>
            </div>
        </div>
        
        <div class="card">
            <h2 style="margin-bottom: 1rem; color: var(--dark-blue);">قائمة الاشتراكات</h2>
            <table class="report-table">
                <thead>
                    <tr>
                        <th>المستخدم</th>
                        <th>البريد الإلكتروني</th>
                        <th>الباقة</th>
                        <th>تاريخ البدء</th>
                        <th>تاريخ الانتهاء</th>
                        <th>الحالة</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($subscriptions as $sub): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($sub['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($sub['email']); ?></td>
                        <td><?php echo htmlspecialchars($sub['name_ar']); ?></td>
                        <td><?php echo date('Y-m-d', strtotime($sub['start_date'])); ?></td>
                        <td><?php echo date('Y-m-d', strtotime($sub['end_date'])); ?></td>
                        <td>
                            <span class="status-badge status-<?php echo $sub['status']; ?>">
                                <?php
                                $statuses = [
                                    'active' => 'نشط',
                                    'expired' => 'منتهي',
                                    'cancelled' => 'ملغي'
                                ];
                                echo $statuses[$sub['status']] ?? $sub['status'];
                                ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>

