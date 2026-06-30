<?php
// login.php
session_start();
require_once 'config.php';

// إذا كان المستخدم مسجلاً دخوله بالفعل، قم بتوجيهه مباشرة
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin_dashboard.php");
    } else {
        header("Location: student_profile.php");
    }
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!empty($username) && !empty($password)) {
        // البحث عن المستخدم في قاعدة البيانات
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        // التحقق من كلمة المرور (سواء المشفرة للطلاب أو الـ admin الافتراضي)
        if ($user && password_verify($password, $user['password'])) {
            // تخزين بيانات الجلسة (Session)
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            // التوجيه حسب الصلاحية (Role-based redirection)
            if ($user['role'] === 'admin') {
                header("Location: admin_dashboard.php");
            } else {
                header("Location: student_profile.php");
            }
            exit;
        } else {
            $error = 'اسم المستخدم أو كلمة المرور غير صحيحة.';
        }
    } else {
        $error = 'الرجاء تعبئة جميع الحقول.';
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>تسجيل الدخول - نظام إدارة المدرسة</title>
  <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; font-family: 'Cairo', sans-serif; background: #f7f7fb; display: flex; align-items: center; justify-content: center; min-height: 100vh; }
    .login-container { max-width: 400px; width: 100%; padding: 30px; background: white; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,.06); }
    h2 { text-align: center; margin-bottom: 24px; color: #111; }
    .field { margin-bottom: 16px; }
    label { display: block; margin-bottom: 6px; font-weight: 600; }
    input[type="text"], input[type="password"] { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 10px; font-family: inherit; font-size: 14px; }
    button { width: 100%; padding: 12px; background: #4a6cf7; color: white; border: none; border-radius: 10px; font-weight: bold; cursor: pointer; font-family: inherit; font-size: 16px; transition: background 0.3s; }
    button:hover { background: #3554d1; }
    .error-msg { background: #fee2e2; color: #ef4444; padding: 10px; border-radius: 10px; margin-bottom: 16px; font-size: 14px; text-align: center; }
    .hint { text-align: center; margin-top: 16px; font-size: 13px; color: #666; }
  </style>
</head>
<body>

  <div class="login-container">
    <h2>تسجيل الدخول</h2>
    
    <?php if (!empty($error)): ?>
        <div class="error-msg"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form action="login.php" method="POST">
      <div class="field">
        <label for="username">اسم المستخدم</label>
        <input type="text" id="username" name="username" required placeholder="أدخل اسم المستخدم">
      </div>
      
      <div class="field">
        <label for="password">كلمة المرور</label>
        <input type="password" id="password" name="password" required placeholder="أدخل كلمة المرور">
      </div>
      
      <button type="submit">دخول</button>
    </form>

    <div class="hint">
      <p>حساب المسؤول التجريبي:<br>اسم المستخدم: <code>admin</code> | كلمة المرور: <code>admin123</code></p>
      <a href="form.html">تسجيل طالب جديد</a>
    </div>
  </div>

</body>
</html>