<?php
header('Content-Type: text/html; charset=UTF-8');

function h($value) {
  return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$data   = $_REQUEST;
// داخل ملف process.php - في جزء النجاح (عندما تكون مصفوفة $errors فارغة)
if (empty($errors)) {
    // استدعاء ملف الاتصال بقاعدة البيانات
    require_once 'config.php';

    try {
        // بدأ عملية (Transaction) لضمان حفظ البيانات بالكامل أو إلغائها في حال حدوث خطأ
        $pdo->beginTransaction();

        // أ. إنشاء حساب مستخدم افتراضي للطالب أولاً لتسجيل الدخول لاحقاً
        // سنستخدم بريده الإلكتروني كاسم مستخدم، وكلمة مرور افتراضية (مثلاً: Student123)
        $default_password = password_hash('Student123', PASSWORD_DEFAULT);
        $username = strstr($data['email'], '@', true) . rand(10, 99); // اسم مستخدم مشتق من البريد

        $user_stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'student')");
        $user_stmt->execute([$username, $default_password]);
        
        // جلب الـ ID الخاص بالمستخدم الذي تم إنشاؤه للتو
        $user_id = $pdo->lastInsertId();

        // ب. فحص التخصص المختار في الفورم وربطه بالـ ID الخاص بجدول التخصصات
        // سنبحث عن التخصص في جدول majors، وإن لم يكن موجوداً سنضيفه ديناميكياً
        $major_stmt = $pdo->prepare("SELECT id FROM majors WHERE major_name = ?");
        $major_stmt->execute([$data['major']]);
        $major = $major_stmt->fetch();

        if ($major) {
            $major_id = $major['id'];
        } else {
            $ins_major = $pdo->prepare("INSERT INTO majors (major_name) VALUES (?)");
            $ins_major->execute([$data['major']]);
            $major_id = $pdo->lastInsertId();
        }

        // ج. تجهيز المتغيرات الخاصة بالخيارات الإضافية (مثل checkbox)
        $is_uni = isset($data['is_university_student']) ? 'نعم' : 'لا';
        $notes  = $data['notes'] ?? '';
        $image_path = null; // (يمكنك إضافة كود رفع الصور هنا لاحقاً وضبط المسار)

        // د. إدخال كافة بيانات الطالب في جدول الطلاب (students)
        $sql = "INSERT INTO students 
                (user_id, full_name, major_id, year_id, email, dob, gender, governorate, street, notes, is_university_student, image_path) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $student_stmt = $pdo->prepare($sql);
        $student_stmt->execute([
            $user_id,
            $data['full_name'],
            $major_id,
            $data['year'],
            $data['email'],
            $data['dob'],
            $data['gender'],
            $data['governorate'],
            $data['street'],
            $notes,
            $is_uni,
            $image_path
        ]);

        // تأكيد إتمام العمليات بنجاح وحفظها نهائياً
        $pdo->commit();

        // عرض رسالة النجاح للمستخدم
        echo '<div class="alert success"><strong>تم حفظ بيانات الطالب بنجاح في قاعدة البيانات المترابطة!</strong></div>';
        echo '<p>بيانات حساب الطالب الافتراضية للدخول مستقبلاً:</p>';
        echo '<ul>';
        echo '<li>اسم المستخدم: ' . h($username) . '</li>';
        echo '<li>كلمة المرور الافتراضية: <code>Student123</code></li>';
        echo '</ul>';
        echo '<p><a href="form.html">إضافة طالب آخر</a></p>';

    } catch (Exception $e) {
        // في حال حدوث أي خطأ، يتم التراجع عن كل التغييرات لمنع تضارب البيانات
        $pdo->rollBack();
        $errors[] = "فشل حفظ البيانات في النظام: " . $e->getMessage();
    }
}
// جهّز مصفوفة الأخطاء قبل أي استخدام
$errors = [];

// (اختياري) إن أردت قبول POST فقط، أزل التعليق عن الأسطر التالية
// if ($method !== 'POST') {
//   $errors[] = 'طريقة الإرسال غير صحيحة. الرجاء استخدام POST فقط.';
// }

// تحقق CSRF (رمزي للتدريب)
if (($data['csrf'] ?? '') !== 'form123token') {
  $errors[] = 'انتهت صلاحية النموذج. يرجى الرجوع وإعادة الإرسال.';
}

$required_fields = [
  'full_name'   => 'الاسم الكامل',
  'major'       => 'التخصص الجامعي',
  'year'        => 'السنة الدراسية',
  'email'       => 'البريد الإلكتروني',
  'dob'         => 'تاريخ الميلاد',
  'gender'      => 'الجنس',
  'governorate' => 'المحافظة',
  'street'      => 'عنوان الشارع',
];

// فحص القيم الفارغة
foreach ($required_fields as $key => $label) {
  if (!isset($data[$key]) || trim((string)$data[$key]) === '') {
    $errors[] = "الحقل «{$label}» مطلوب.";
  }
}

// تحقق السنة 1..8
if (isset($data['year']) && $data['year'] !== '') {
  if (!is_numeric($data['year']) || (int)$data['year'] < 1 || (int)$data['year'] > 8) {
    $errors[] = 'السنة الدراسية يجب أن تكون رقمًا بين 1 و 8.';
  }
}

// تحقق البريد
if (isset($data['email'])) {
  if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'صيغة البريد الإلكتروني غير صحيحة.';
  }
}

$hasErrors = !empty($errors);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>نتيجة معالجة النموذج</title>
  <!-- تنسيقات مدمجة (بدون styles.css) -->
  <style>
    body{font-family:'Cairo',system-ui,-apple-system,Segoe UI,Roboto,sans-serif;background:#f7f7fb;margin:0;color:#111}
    .container{max-width:840px;margin:40px auto;padding:24px;background:#fff;border-radius:16px;box-shadow:0 10px 30px rgba(0,0,0,.06)}
    .muted{color:#666}
    .alert{padding:12px 14px;border-radius:12px;margin:12px 0;border:1px solid #eee}
    .errors{background:#fef2f2;border-color:#fecaca}
    .success{background:#ecfdf5;border-color:#a7f3d0}
    table{width:100%;border-collapse:collapse;margin-top:12px}
    th,td{border:1px solid #eee;padding:10px;text-align:right}
    th{background:#fafafa}
    a{color:#2563eb;text-decoration:none}
  </style>
</head>
<body>
  <main class="container">
    <h1>نتيجة معالجة النموذج</h1>
    <p class="muted">طريقة الإرسال: <?= h($method) ?></p>

    <?php if ($hasErrors): ?>
      <div class="alert errors">
        <strong>حدثت أخطاء:</strong>
        <ul>
          <?php foreach ($errors as $e): ?>
            <li><?= h($e) ?></li>
          <?php endforeach; ?>
        </ul>
        <p><a href="form.html">العودة للنموذج</a></p>
      </div>
    <?php else: ?>
      <div class="alert success"><strong>تم استلام البيانات بنجاح.</strong></div>

      <table>
        <thead>
          <tr>
            <th>الحقل</th>
            <th>القيمة</th>
          </tr>
        </thead>
        <tbody>
          <tr><td>الاسم الكامل</td><td><?= h($data['full_name'] ?? '') ?></td></tr>
          <tr><td>التخصص الجامعي</td><td><?= h($data['major'] ?? '') ?></td></tr>
          <tr><td>السنة الدراسية</td><td><?= h($data['year'] ?? '') ?></td></tr>
          <tr><td>البريد الإلكتروني</td><td><?= h($data['email'] ?? '') ?></td></tr>
          <tr><td>تاريخ الميلاد</td><td><?= h($data['dob'] ?? '') ?></td></tr>
          <tr><td>الجنس</td><td><?= h($data['gender'] ?? '') ?></td></tr>
          <tr><td>المحافظة</td><td><?= h($data['governorate'] ?? '') ?></td></tr>
          <tr><td>عنوان الشارع</td><td><?= h($data['street'] ?? '') ?></td></tr>
          <tr><td>ملاحظات</td><td><?= h($data['notes'] ?? '') ?></td></tr>
          <tr><td>طالب جامعي؟</td><td><?= isset($data['is_university_student']) ? 'نعم' : 'لا' ?></td></tr>
        </tbody>
      </table>
      <p class="muted">تمت حماية القيم باستخدام <code>htmlspecialchars</code> لمنع هجمات XSS.</p>
      <p><a href="form.html">عودة للنموذج</a></p>
    <?php endif; ?>
  </main>
</body>
</html>
