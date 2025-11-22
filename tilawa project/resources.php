<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

require_login();
$user = get_logged_in_user($pdo);

if (!$user) {
    redirect('login.php');
}

$resource = $_GET['resource'] ?? '';

$resources = [
    'virtues' => [
        'title' => 'فضل حفظ القرآن',
        'content' => '
        <h2>فضل حفظ القرآن الكريم</h2>
        <p>حفظ القرآن الكريم له فضائل عظيمة وثواب كبير عند الله تعالى:</p>
        <ul style="line-height: 2; margin: 1rem 0;">
            <li>حافظ القرآن يرفعه الله درجات في الجنة</li>
            <li>حافظ القرآن يكون مع السفرة الكرام البررة</li>
            <li>حافظ القرآن يلبس تاج الكرامة يوم القيامة</li>
            <li>حافظ القرآن يشفع له القرآن يوم القيامة</li>
            <li>حافظ القرآن يقرأ القرآن في كل وقت وحين</li>
        </ul>
        <p>قال رسول الله صلى الله عليه وسلم: "مثل الذي يقرأ القرآن وهو حافظ له مع السفرة الكرام البررة، ومثل الذي يقرأ القرآن وهو يتعاهده وهو عليه شديد فله أجران".</p>
        '
    ],
    'etiquette' => [
        'title' => 'آداب حامل القرآن',
        'content' => '
        <h2>آداب حامل القرآن الكريم</h2>
        <p>يجب على حامل القرآن أن يتحلى بآداب عظيمة:</p>
        <ul style="line-height: 2; margin: 1rem 0;">
            <li>الإخلاص لله تعالى في حفظه وتلاوته</li>
            <li>الطهارة عند قراءة القرآن</li>
            <li>استقبال القبلة عند القراءة</li>
            <li>التدبر والتفكر في معاني الآيات</li>
            <li>التعاهد والمتابعة في المراجعة</li>
            <li>التواضع وعدم الكبر</li>
            <li>العمل بما تعلم من القرآن</li>
            <li>تعليم القرآن للآخرين</li>
        </ul>
        <p>قال رسول الله صلى الله عليه وسلم: "خيركم من تعلم القرآن وعلمه".</p>
        '
    ],
    'adhkar' => [
        'title' => 'أذكار الصباح والمساء',
        'content' => '
        <h2>أذكار الصباح والمساء</h2>
        <h3>أذكار الصباح:</h3>
        <p style="line-height: 2;">
            <strong>أعوذ بالله من الشيطان الرجيم:</strong><br>
            "اللهم بك أصبحنا وبك أمسينا وبك نحيا وبك نموت وإليك النشور"<br><br>
            "أصبحنا وأصبح الملك لله، والحمد لله، لا إله إلا الله وحده لا شريك له"<br><br>
            "اللهم إني أسألك العافية في الدنيا والآخرة"<br><br>
            "اللهم عافني في بدني، اللهم عافني في سمعي، اللهم عافني في بصري"
        </p>
        <h3>أذكار المساء:</h3>
        <p style="line-height: 2;">
            <strong>أعوذ بالله من الشيطان الرجيم:</strong><br>
            "اللهم بك أمسينا وبك أصبحنا وبك نحيا وبك نموت وإليك المصير"<br><br>
            "أمسينا وأمسى الملك لله، والحمد لله، لا إله إلا الله وحده لا شريك له"<br><br>
            "اللهم إني أعوذ بك من الهم والحزن، وأعوذ بك من العجز والكسل"<br><br>
            "اللهم إني أعوذ بك من شر ما عملت ومن شر ما لم أعمل"
        </p>
        '
    ]
];

$current_resource = $resources[$resource] ?? null;
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الموارد التعليمية - رتل معي</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="assets/css/animations.css">
    <style>
        .resources-container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        .resources-header {
            text-align: right;
            margin-bottom: 2rem;
        }
        
        .resources-title {
            color: #5C80B2;
            font-size: 2rem;
            font-weight: 600;
            margin-bottom: 2rem;
        }
        
        .resources-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .resource-item {
            background-color: #8DAFE2;
            color: #F8F7F2;
            padding: 1.5rem 2rem;
            border-radius: 15px;
            text-decoration: none;
            font-size: 1.1rem;
            font-weight: 500;
            transition: all 0.3s ease;
            text-align: right;
        }
        
        .resource-item:hover {
            background-color: #5C80B2;
            transform: translateX(-5px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }
        
        .resource-content {
            background-color: var(--white);
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 2px 8px var(--shadow);
            margin-top: 2rem;
        }
        
        .resource-content h2 {
            color: var(--dark-blue);
            margin-bottom: 1.5rem;
        }
        
        .resource-content h3 {
            color: var(--muted-blue);
            margin-top: 2rem;
            margin-bottom: 1rem;
        }
        
        .resource-content ul {
            list-style: none;
            padding-right: 0;
        }
        
        .resource-content li {
            padding-right: 1.5rem;
            position: relative;
        }
        
        .resource-content li:before {
            content: "•";
            position: absolute;
            right: 0;
            color: var(--muted-blue);
            font-weight: bold;
        }
        
        .back-btn {
            margin-bottom: 2rem;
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
                    <a href="includes/auth.php?logout=1" class="btn btn-primary" onclick="return confirm('هل أنت متأكد من تسجيل الخروج؟')">تسجيل الخروج</a>
                </div>
            </div>
        </div>
    </header>
    
    <div class="resources-container">
        <div class="resources-header">
            <h1 class="resources-title">موارد تعليمية</h1>
            
            <?php if ($current_resource): ?>
                <a href="resources.php" class="btn btn-outline back-btn">← العودة إلى الموارد</a>
            <?php endif; ?>
        </div>
        
        <?php if ($current_resource): ?>
            <!-- Show Resource Content -->
            <div class="resource-content">
                <?php echo $current_resource['content']; ?>
            </div>
        <?php else: ?>
            <!-- Show Resources List -->
            <div class="resources-list">
                <a href="resources.php?resource=virtues" class="resource-item">فضل حفظ القرآن</a>
                <a href="resources.php?resource=etiquette" class="resource-item">آداب حامل القرآن</a>
                <a href="resources.php?resource=adhkar" class="resource-item">أذكار الصباح والمساء</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>

