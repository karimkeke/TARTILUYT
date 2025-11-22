<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

/**
 * Login user
 */
function login_user($pdo, $email, $password) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_type'] = $user['user_type'];
        $_SESSION['user_name'] = $user['full_name'];
        
        // Create session token
        $token = generate_token();
        $expires = date('Y-m-d H:i:s', strtotime('+7 days'));
        $stmt = $pdo->prepare("INSERT INTO sessions (user_id, session_token, expires_at) VALUES (?, ?, ?)");
        $stmt->execute([$user['id'], $token, $expires]);
        
        return ['success' => true, 'user' => $user];
    }
    
    return ['success' => false, 'message' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة'];
}

/**
 * Register new user
 */
function register_user($pdo, $data) {
    // Validate input
    if (empty($data['email']) || empty($data['password']) || empty($data['full_name'])) {
        return ['success' => false, 'message' => 'جميع الحقول مطلوبة'];
    }
    
    if (!is_valid_email($data['email'])) {
        return ['success' => false, 'message' => 'البريد الإلكتروني غير صحيح'];
    }
    
    if (strlen($data['password']) < 6) {
        return ['success' => false, 'message' => 'كلمة المرور يجب أن تكون 6 أحرف على الأقل'];
    }
    
    if ($data['password'] !== $data['confirm_password']) {
        return ['success' => false, 'message' => 'كلمات المرور غير متطابقة'];
    }
    
    // Check if email exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$data['email']]);
    if ($stmt->fetch()) {
        return ['success' => false, 'message' => 'البريد الإلكتروني مستخدم بالفعل'];
    }
    
    // Create user
    $password_hash = password_hash($data['password'], PASSWORD_BCRYPT);
    $user_type = in_array($data['user_type'], ['teacher', 'student']) ? $data['user_type'] : 'student';
    
    $stmt = $pdo->prepare("
        INSERT INTO users (email, password_hash, full_name, user_type, phone) 
        VALUES (?, ?, ?, ?, ?)
    ");
    
    try {
        $stmt->execute([
            $data['email'],
            $password_hash,
            $data['full_name'],
            $user_type,
            $data['phone'] ?? null
        ]);
        
        $user_id = $pdo->lastInsertId();
        
        // Auto login
        $_SESSION['user_id'] = $user_id;
        $_SESSION['user_type'] = $user_type;
        $_SESSION['user_name'] = $data['full_name'];
        
        return ['success' => true, 'user_id' => $user_id];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'حدث خطأ أثناء التسجيل'];
    }
}

/**
 * Logout user
 */
function logout_user($pdo) {
    if (isset($_SESSION['user_id'])) {
        // Delete session token
        if (isset($_SESSION['session_token'])) {
            $stmt = $pdo->prepare("DELETE FROM sessions WHERE session_token = ?");
            $stmt->execute([$_SESSION['session_token']]);
        }
    }
    
    session_unset();
    session_destroy();
    
    // Start new session for logout message
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

/**
 * Require login
 */
function require_login() {
    if (!is_logged_in()) {
        redirect('login.php');
    }
}

/**
 * Require specific role
 */
function require_role($role) {
    require_login();
    $user = get_logged_in_user($GLOBALS['pdo']);
    if (!has_role($user, $role)) {
        redirect('dashboard.php');
    }
}

/**
 * Check if user has active subscription
 */
function has_active_subscription($pdo, $user_id) {
    $subscription = get_subscription_status($pdo, $user_id);
    return $subscription !== false;
}

// Handle logout request
if (isset($_GET['logout'])) {
    logout_user($pdo);
    $_SESSION['logout_message'] = 'تم تسجيل الخروج بنجاح';
    
    // Determine correct path to login.php based on current location
    $script_path = $_SERVER['SCRIPT_NAME'];
    if (strpos($script_path, '/includes/') !== false || strpos($script_path, '\\includes\\') !== false) {
        // If we're in includes directory, go up one level
        redirect('../login.php');
    } else {
        // If we're in root, use direct path
        redirect('login.php');
    }
}
?>

