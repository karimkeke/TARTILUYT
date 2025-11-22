<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

require_login();
$user = get_logged_in_user($pdo);

if (!$user || $user['user_type'] !== 'admin') {
    redirect('../login.php');
}

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $user_id = (int)($_POST['user_id'] ?? 0);
    
    if ($user_id > 0) {
        if ($action === 'toggle_active') {
            $stmt = $pdo->prepare("UPDATE users SET is_active = NOT is_active WHERE id = ?");
            $stmt->execute([$user_id]);
            $_SESSION['message'] = 'تم تحديث حالة المستخدم';
        } elseif ($action === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND user_type != 'admin'");
            $stmt->execute([$user_id]);
            $_SESSION['message'] = 'تم حذف المستخدم';
        }
    }
    redirect('users.php');
}

// Get filter
$filter = $_GET['filter'] ?? 'all';
$where = "1=1";
if ($filter === 'students') {
    $where = "user_type = 'student'";
} elseif ($filter === 'teachers') {
    $where = "user_type = 'teacher'";
}

// Get all users
$stmt = $pdo->prepare("SELECT * FROM users WHERE $where ORDER BY created_at DESC");
$stmt->execute();
$users = $stmt->fetchAll();

$message = '';
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المستخدمين - رتل معي</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <style>
        .filter-buttons {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .filter-btn {
            padding: 0.75rem 1.5rem;
            border: 2px solid var(--muted-blue);
            background-color: var(--white);
            color: var(--muted-blue);
            border-radius: 10px;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .filter-btn:hover,
        .filter-btn.active {
            background-color: var(--muted-blue);
            color: var(--white);
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <div class="header-content">
                <a href="index.php" class="logo">إدارة المستخدمين</a>
                <div class="nav-buttons">
                    <a href="index.php" class="btn btn-outline">العودة</a>
                </div>
            </div>
        </div>
    </header>
    
    <div class="dashboard-container">
        <h1 style="margin-bottom: 2rem; color: var(--dark-blue);">إدارة المستخدمين</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <div class="filter-buttons">
            <a href="?filter=all" class="filter-btn <?php echo $filter === 'all' ? 'active' : ''; ?>">الكل</a>
            <a href="?filter=students" class="filter-btn <?php echo $filter === 'students' ? 'active' : ''; ?>">الطلاب</a>
            <a href="?filter=teachers" class="filter-btn <?php echo $filter === 'teachers' ? 'active' : ''; ?>">المعلمون</a>
        </div>
        
        <div class="card">
            <table class="report-table">
                <thead>
                    <tr>
                        <th>الاسم</th>
                        <th>البريد الإلكتروني</th>
                        <th>النوع</th>
                        <th>الحالة</th>
                        <th>تاريخ التسجيل</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($u['email']); ?></td>
                        <td>
                            <?php 
                            $types = ['student' => 'طالب', 'teacher' => 'معلم', 'admin' => 'مدير'];
                            echo $types[$u['user_type']] ?? $u['user_type'];
                            ?>
                        </td>
                        <td>
                            <span class="status-badge <?php echo $u['is_active'] ? 'status-approved' : 'status-pending'; ?>">
                                <?php echo $u['is_active'] ? 'نشط' : 'معطل'; ?>
                            </span>
                        </td>
                        <td><?php echo format_date($u['created_at']); ?></td>
                        <td>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                <input type="hidden" name="action" value="toggle_active">
                                <button type="submit" class="btn btn-outline" style="padding: 0.5rem 1rem; font-size: 0.85rem;">
                                    <?php echo $u['is_active'] ? 'تعطيل' : 'تفعيل'; ?>
                                </button>
                            </form>
                            <?php if ($u['user_type'] !== 'admin'): ?>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('هل أنت متأكد من حذف هذا المستخدم؟');">
                                <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                <input type="hidden" name="action" value="delete">
                                <button type="submit" class="btn btn-primary" style="padding: 0.5rem 1rem; font-size: 0.85rem; background-color: #dc3545;">
                                    حذف
                                </button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>

