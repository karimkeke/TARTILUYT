<?php
require_once 'includes/config.php';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>رتل معي - منصة تعليم القرآن الكريم</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/animations.css">
    <style>
        .hero-section {
            background: linear-gradient(135deg, var(--cream-bg) 0%, var(--light-blue) 100%);
            padding: 4rem 2rem;
            min-height: 80vh;
            display: flex;
            align-items: center;
            position: relative;
            overflow: hidden;
        }
        
        .hero-content {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4rem;
            align-items: center;
        }
        
        .hero-text {
            z-index: 2;
        }
        
        .hero-title-main {
            font-size: 3.5rem;
            color: var(--dark-blue);
            margin-bottom: 1.5rem;
            line-height: 1.3;
            font-weight: 700;
        }
        
        .hero-subtitle-main {
            font-size: 1.4rem;
            color: var(--text-light);
            margin-bottom: 2.5rem;
            line-height: 1.8;
        }
        
        .hero-buttons-main {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        .hero-illustration {
            position: relative;
            z-index: 1;
        }
        
        .illustration-placeholder {
            width: 100%;
            height: 400px;
            background: linear-gradient(135deg, var(--muted-blue) 0%, var(--light-blue) 100%);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        
        .illustration-placeholder::before {
            content: '📖';
            font-size: 8rem;
            opacity: 0.3;
        }
        
        .features-section {
            padding: 4rem 2rem;
            background-color: var(--white);
        }
        
        .features-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2rem;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .feature-card {
            text-align: center;
            padding: 2rem;
        }
        
        .feature-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        
        .feature-title {
            font-size: 1.5rem;
            color: var(--dark-blue);
            margin-bottom: 1rem;
        }
        
        .feature-description {
            color: var(--text-light);
        }
        
        @media (max-width: 968px) {
            .hero-content {
                grid-template-columns: 1fr;
            }
            
            .hero-title-main {
                font-size: 2.5rem;
            }
            
            .features-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <div class="header-content">
                <div class="logo">رتل معي</div>
                <div class="nav-buttons">
                    <a href="register.php" class="btn btn-outline">تجربة مجانية</a>
                    <a href="login.php" class="btn btn-primary">تسجيل الدخول</a>
                </div>
            </div>
        </div>
    </header>

    <main>
        <section class="hero-section">
            <div class="hero-content">
                <div class="hero-text">
                    <h1 class="hero-title-main">رتل معي... لأن الجمال كله في تلاوة القرآن</h1>
                    <p class="hero-subtitle-main">
                        هنا يبدأ نور القرآن يلامس قلبك، وتهمس الآيات بسكينة تفيض على روحك.
                    </p>
                    <div class="hero-buttons-main">
                        <a href="register.php" class="btn btn-primary btn-large">انشاء حساب</a>
                        <a href="login.php" class="btn btn-secondary btn-large">تسجيل الدخول</a>
                    </div>
                </div>
                <div class="hero-illustration">
                    <div class="illustration-placeholder">
                        <!-- Illustration placeholder - can be replaced with actual image -->
                    </div>
                </div>
            </div>
        </section>

        <section class="features-section">
            <div class="container">
                <h2 class="text-center mb-4" style="font-size: 2.5rem; color: var(--dark-blue);">مميزات المنصة</h2>
                <div class="features-grid">
                    <div class="feature-card">
                        <div class="feature-icon">🎯</div>
                        <h3 class="feature-title">تسهيل حفظ القرآن</h3>
                        <p class="feature-description">منصة متكاملة لتسهيل حفظ القرآن الكريم وضبطه عن بعد</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">📊</div>
                        <h3 class="feature-title">لوحة متابعة التقدم</h3>
                        <p class="feature-description">تتبع تقدمك في الحفظ مع إحصائيات مفصلة وسهلة الفهم</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">✅</div>
                        <h3 class="feature-title">تصحيح التلاوة</h3>
                        <p class="feature-description">احصل على تصحيح احترافي لتلاوتك من معلمين مؤهلين</p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2024 رتل معي. جميع الحقوق محفوظة.</p>
        </div>
    </footer>
</body>
</html>

