<?php
// edit_student.php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$student_id = (int)($_GET['id'] ?? 0);

// جلب بيانات الطالب الحالية لتعبئتها في الحقول
$stmt = $pdo->prepare("SELECT s.*, m.major_name FROM students s LEFT JOIN majors m ON s.major_id = m.id WHERE s.id = ?");
$stmt->execute([$student_id]);
$student = $stmt->fetch();

if (!$student) {
    die("الطالب غير موجود في النظام.");
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $governorate = $_POST['governorate'];
    $street = trim($_POST['street']);
    $notes = trim($_POST['notes']);
    
    if (!empty($full_name) && !empty($street)) {
        // تحديث البيانات (Update)
        $up_stmt = $pdo->prepare("UPDATE students SET full_name = ?, governorate = ?, street = ?, notes = ? WHERE id = ?");
        $up_stmt->execute([$full_name, $governorate, $street, $notes, $student_id]);
        
        $message = "تم تحديث بيانات الطالب بنجاح!";
        // إعادة جلب البيانات المحدثة
        $stmt->execute([$student_id]);
        $student = $stmt->fetch();
    } else {
        $message = "الرجاء تعبئة الحقول الأساسية.";
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <title>تعديل بيانات الطالب</title>
  <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Cairo', sans-serif; background: #f7f7fb; padding: 40px; }
    .form-container { max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,.06); }
    .field { margin-bottom: 16px; }
    label { display: block; margin-bottom: 6px; font-weight: 600; }
    input[type="text"], textarea, select { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 10px; font-family: inherit; }
    button { padding: 12px 24px; background: #10b981; color: white; border: none; border-radius: 10px; font-weight: bold; cursor: pointer; font-family: inherit; }
    .back-link { display: inline-block; margin-top: 20px; color: #4a6cf7; text-decoration: none; }
    .alert { background: #dcfce7; color: #16a34a; padding: 12px; border-radius: 10px; margin-bottom: 20px; }
  </style>
</head>
<body>

<div class="form-container">
  <h2>تعديل بيانات الطالب: <?= htmlspecialchars($student['full_name']) ?></h2>
  
  <?php if (!empty($message)): ?>
      <div class="alert"><?= $message ?></div>
  <?php endif; ?>

  <form action="" method="POST">
    <div class="field">
      <label>الاسم الكامل</label>
      <input type="text" name="full_name" value="<?= htmlspecialchars($student['full_name']) ?>" required>
    </div>

    <div class="field">
      <label>المحافظة</label>
      <select name="governorate">
        <option <?= $student['governorate'] == 'غزة' ? 'selected' : '' ?>>غزة</option>
        <option <?= $student['governorate'] == 'شمال غزة' ? 'selected' : '' ?>>شمال غزة</option>
        <option <?= $student['governorate'] == 'الوسطى' ? 'selected' : '' ?>>الوسطى</option>
        <option <?= $student['governorate'] == 'خانيونس' ? 'selected' : '' ?>>خانيونس</option>
        <option <?= $student['governorate'] == 'رفح' ? 'selected' : '' ?>>رفح</option>
      </select>
    </div>

    <div class="field">
      <label>عنوان الشارع</label>
      <input type="text" name="street" value="<?= htmlspecialchars($student['street']) ?>" required>
    </div>

    <div class="field">
      <label>ملاحظات</label>
      <textarea name="notes" rows="4"><?= htmlspecialchars($student['notes']) ?></textarea>
    </div>

    <button type="submit">💾 حفظ التعديلات</button>
  </form>

  <a href="admin_dashboard.php" class="back-link">⬅️ العودة للوحة التحكم</a>
</div>

</body>
</html>