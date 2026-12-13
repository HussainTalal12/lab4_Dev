<?php
require_once "db.php";

$message = "";
$messageType = "error";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add"])) {
    $name = trim($_POST["name"] ?? "");
    $status = $_POST["status"] ?? "";
    $imagePath = "";

    if ($name === "" || mb_strlen($name) > 100) {
        $message = "يرجى إدخال اسم صحيح لا يتجاوز 100 حرف.";
    } elseif (!in_array($status, ["ناجح", "راسب"], true)) {
        $message = "يرجى اختيار حالة طالب صحيحة.";
    } elseif (!isset($_FILES["image"]) || $_FILES["image"]["error"] !== UPLOAD_ERR_OK) {
        $message = "يرجى اختيار صورة للطالب.";
    } elseif ($_FILES["image"]["size"] > 2 * 1024 * 1024) {
        $message = "حجم الصورة يجب ألا يتجاوز 2 ميجابايت.";
    } else {
        $tmp = $_FILES["image"]["tmp_name"];
        $imageInfo = @getimagesize($tmp);
        $mime = $imageInfo["mime"] ?? "";
        $allowed = [
            "image/jpeg" => "jpg",
            "image/png" => "png",
            "image/webp" => "webp"
        ];

        if (!$imageInfo || !isset($allowed[$mime])) {
            $message = "نوع الصورة غير مدعوم. استخدم JPG أو PNG أو WEBP.";
        } else {
            $uploadDir = __DIR__ . "/uploads/";
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $fileName = bin2hex(random_bytes(16)) . "." . $allowed[$mime];
            $destination = $uploadDir . $fileName;

            if (move_uploaded_file($tmp, $destination)) {
                $imagePath = "uploads/" . $fileName;

                try {
                    $sql = "INSERT INTO students (image, name, status)
                            VALUES (:image, :name, :status)";
                    $stmt = $conn->prepare($sql);
                    $stmt->execute([
                        ":image" => $imagePath,
                        ":name" => $name,
                        ":status" => $status
                    ]);

                    header("Location: index.php?added=1");
                    exit;
                } catch (PDOException $e) {
                    if (is_file($destination)) {
                        unlink($destination);
                    }
                    $message = "تعذر حفظ بيانات الطالب في قاعدة البيانات.";
                }
            } else {
                $message = "تعذر حفظ الصورة. تحقق من صلاحيات مجلد uploads.";
            }
        }
    }
}

if (isset($_GET["added"])) {
    $message = "تمت إضافة الطالب بنجاح.";
    $messageType = "success";
}

$stmt = $conn->query("SELECT id, image, name, status FROM students ORDER BY id DESC");
$students = $stmt->fetchAll();

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HussainTalal | إدارة الطلاب</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="container">
        <header class="page-header">
            <div class="brand-mark">HT</div>
            <div>
                <p class="eyebrow">Student Management</p>
                <h1>نظام إدارة الطلاب</h1>
                <p class="subtitle">إضافة بيانات الطلاب وعرضها من قاعدة البيانات</p>
            </div>
        </header>

        <section class="form-panel">
            <div class="section-heading">
                <div>
                    <span class="step">01</span>
                    <h2>إضافة طالب جديد</h2>
                </div>
                <span class="required-note">جميع الحقول مطلوبة</span>
            </div>

            <?php if ($message !== ""): ?>
                <div class="notice <?= h($messageType) ?>" role="status"><?= h($message) ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="student-form">
                <div class="field">
                    <label for="image">صورة الطالب</label>
                    <input id="image" type="file" name="image"
                           accept="image/jpeg,image/png,image/webp" required>
                    <small>الصيغ المدعومة: JPG وPNG وWEBP — بحد أقصى 2MB</small>
                </div>

                <div class="field">
                    <label for="name">اسم الطالب</label>
                    <input id="name" type="text" name="name" maxlength="100"
                           placeholder="اكتب اسم الطالب هنا" required>
                </div>

                <div class="field">
                    <label for="status">حالة الطالب</label>
                    <select id="status" name="status" required>
                        <option value="ناجح">ناجح</option>
                        <option value="راسب">راسب</option>
                    </select>
                </div>

                <button type="submit" name="add" class="submit-button">
                    <span>＋</span> إضافة الطالب
                </button>
            </form>
        </section>

        <section class="students-section">
            <div class="section-heading students-heading">
                <div>
                    <span class="step">02</span>
                    <h2>قائمة الطلاب</h2>
                </div>
                <span class="count"><?= count($students) ?> طالب</span>
            </div>

            <?php if (count($students) > 0): ?>
                <div class="students-grid">
                    <?php foreach ($students as $student): ?>
                        <article class="student-card">
                            <div class="student-image-wrap">
                                <img src="<?= h($student["image"]) ?>"
                                     alt="صورة <?= h($student["name"]) ?>">
                            </div>
                            <h3><?= h($student["name"]) ?></h3>
                            <span class="status <?= $student["status"] === "ناجح" ? "passed" : "failed" ?>">
                                <?= h($student["status"]) ?>
                            </span>
                            <span class="student-number">رقم الطالب: <?= (int)$student["id"] ?></span>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">▤</div>
                    <h3>لا توجد بيانات حتى الآن</h3>
                    <p>أضف أول طالب باستخدام النموذج أعلاه، وستظهر بياناته هنا.</p>
                </div>
            <?php endif; ?>
        </section>

        <footer>HussainTalal_lab4 · PHP & MySQL</footer>
    </main>
</body>
</html>
