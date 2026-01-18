<?php
require_once "_auth.php";
require_once "_db.php";

$uid = $_SESSION["user_id"];
$msg = "";
$err = "";

// ดึงข้อมูล user
$stmt = $conn->prepare("SELECT student_id, name, avatar FROM users WHERE id=?");
$stmt->bind_param("i", $uid);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

$avatar = $user["avatar"] ?: "img/default-avatar.png";

function safe_filename($name){
  $name = strtolower($name);
  $name = preg_replace("/[^a-z0-9\._-]/", "_", $name);
  return $name;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

  // 1) แก้ชื่อ
  if (isset($_POST["update_name"])) {
    $new_name = trim($_POST["name"] ?? "");
    if ($new_name === "" || mb_strlen($new_name) < 2) {
      $err = "ชื่อต้องมีอย่างน้อย 2 ตัวอักษร";
    } else {
      $stmt = $conn->prepare("UPDATE users SET name=? WHERE id=?");
      $stmt->bind_param("si", $new_name, $uid);
      $stmt->execute();

      $_SESSION["name"] = $new_name; // อัปเดตทันทีบน navbar
      $msg = "อัปเดตชื่อเรียบร้อย ✅";
      $user["name"] = $new_name;
    }
  }

  // 2) อัปโหลดรูป
  if (isset($_POST["update_avatar"])) {
    if (!isset($_FILES["avatar"]) || $_FILES["avatar"]["error"] !== UPLOAD_ERR_OK) {
      $err = "อัปโหลดไม่สำเร็จ ลองใหม่อีกครั้ง";
    } else {
      $tmp = $_FILES["avatar"]["tmp_name"];
      $size = $_FILES["avatar"]["size"];
      $orig = $_FILES["avatar"]["name"];

      // จำกัดขนาด 3MB
      if ($size > 3 * 1024 * 1024) {
        $err = "ไฟล์ใหญ่เกินไป (เกิน 3MB)";
      } else {
        $info = getimagesize($tmp);
        if (!$info) {
          $err = "ไฟล์นี้ไม่ใช่รูปภาพ";
        } else {
          $mime = $info["mime"];
          $ext = match($mime){
            "image/jpeg" => "jpg",
            "image/png"  => "png",
            "image/webp" => "webp",
            default => ""
          };

          if ($ext === "") {
            $err = "รองรับเฉพาะ JPG / PNG / WEBP";
          } else {
            // โฟลเดอร์เก็บรูป
            $dir = __DIR__ . "/img/avatars";
            if (!is_dir($dir)) mkdir($dir, 0777, true);

            $fname = "u{$uid}_" . time() . "_" . safe_filename($orig);
            $fname = preg_replace("/\.(jpg|jpeg|png|webp)$/i", "", $fname) . "." . $ext;

            $relPath = "img/avatars/" . $fname;
            $absPath = __DIR__ . "/" . $relPath;

            if (!move_uploaded_file($tmp, $absPath)) {
              $err = "บันทึกรูปไม่สำเร็จ";
            } else {
              // บันทึก path ลง DB
              $stmt = $conn->prepare("UPDATE users SET avatar=? WHERE id=?");
              $stmt->bind_param("si", $relPath, $uid);
              $stmt->execute();

              // อัปเดต session
              $_SESSION["avatar"] = $relPath;

              $msg = "อัปเดตรูปโปรไฟล์เรียบร้อย ✅";
              $avatar = $relPath;
              $user["avatar"] = $relPath;
            }
          }
        }
      }
    }
  }
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title>Profile | KC Points</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <div class="container">
    <?php include "_nav.php"; ?>

    <div class="panel">
      <h1>โปรไฟล์</h1>
      <p>แก้ชื่อและเปลี่ยนรูปโปรไฟล์ของคุณ</p>

      <?php if($msg): ?>
        <div class="alert ok"><?= htmlspecialchars($msg) ?></div>
      <?php endif; ?>
      <?php if($err): ?>
        <div class="alert bad"><?= htmlspecialchars($err) ?></div>
      <?php endif; ?>

      <div class="profile-wrap">

        <div class="profile-card">
          <div class="profile-head">
            <img class="avatar-xl" src="<?= htmlspecialchars($avatar) ?>" alt="avatar">
            <div class="profile-meta">
              <h1><?= htmlspecialchars($user["name"]) ?></h1>
              <p>รหัสนักเรียน: <?= htmlspecialchars($user["student_id"]) ?></p>
              <div class="hint">แตะที่ “เปลี่ยนรูป” เพื่ออัปโหลดรูปใหม่</div>
            </div>
          </div>
        </div>

        <div class="profile-card">
          <h2>แก้ไขชื่อ</h2>
          <form class="form-grid" method="post">
            <div class="input">
              <span></span>
              <input name="name" value="<?= htmlspecialchars($user["name"]) ?>" placeholder="ชื่อที่จะแสดง" required>
            </div>
            <button class="btn" type="submit" name="update_name">บันทึกชื่อ</button>
          </form>
        </div>

        <div class="profile-card">
          <h2>เปลี่ยนรูปโปรไฟล์</h2>
          <form class="form-grid" method="post" enctype="multipart/form-data">
            <div class="file">
              <span></span>
              <input type="file" name="avatar" accept="image/png,image/jpeg,image/webp" required>
            </div>
            <div class="hint">รองรับ JPG / PNG / WEBP และขนาดไม่เกิน 3MB</div>
            <button class="btn" type="submit" name="update_avatar">อัปเดตรูป</button>
          </form>

          <div class="btn-row">
            <a class="btn btn-ghost" href="dashboard.php">กลับหน้า Home</a>
            <a class="btn btn-danger" href="logout.php">ออกจากระบบ</a>
          </div>
        </div>

      </div>
    </div>
  </div>
</body>
</html>
