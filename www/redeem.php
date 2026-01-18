<?php
require_once "_auth.php";
require_once "_db.php";

function show_notice($type, $title, $desc, $points = null, $actTitle = null){
  ?>
  <!doctype html>
  <html>
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title) ?> | KC Points</title>
    <link rel="stylesheet" href="css/style.css">
  </head>
  <body>
    <div class="container">
      <?php include "_nav.php"; ?>

      <div class="notice-wrap">
        <div class="notice <?= htmlspecialchars($type) ?>">
          <div class="title">
            <div class="icon"><?= $type === "warning" ? "⚠️" : ($type === "ok" ? "✅" : "ℹ️") ?></div>
            <div><?= htmlspecialchars($title) ?></div>
          </div>

          <div class="desc">
            <?= htmlspecialchars($desc) ?>
            <?php if($points !== null && $actTitle !== null): ?>
              <div style="margin-top:10px;">
                <span class="badge">กิจกรรม</span>
                <span style="font-weight:700; margin-left:6px;"><?= htmlspecialchars($actTitle) ?></span>
              </div>
              <div style="margin-top:8px; font-size:32px; font-weight:800;">
                +<?= (int)$points ?> คะแนน
              </div>
            <?php endif; ?>
          </div>

          <div class="actions">
            <a class="btn" href="dashboard.php">กลับหน้า Home</a>
            <a class="btn btn-ghost" href="leaderboard.php">ดูอันดับ</a>
          </div>
        </div>
      </div>
    </div>
  </body>
  </html>
  <?php
  exit();
}

$uid = $_SESSION["user_id"];
$token = trim($_GET["t"] ?? "");

if ($token === "") {
  show_notice("warning", "QR ไม่ถูกต้อง", "ไม่พบ token ในลิงก์นี้");
}

$stmt = $conn->prepare("SELECT id, title, points, expires_at FROM activities WHERE token=?");
$stmt->bind_param("s", $token);
$stmt->execute();
$act = $stmt->get_result()->fetch_assoc();

if (!$act) {
  show_notice("warning", "QR ไม่ถูกต้อง", "QR ไม่ถูกต้อง หรือกิจกรรมนี้ถูกลบแล้ว");
}

if (!empty($act["expires_at"]) && strtotime($act["expires_at"]) < time()) {
  show_notice("warning", "QR หมดอายุแล้ว", "กิจกรรมนี้หมดอายุแล้ว กรุณาสแกนกิจกรรมใหม่");
}

$conn->begin_transaction();

try {
  // บันทึกการสแกน (ต้องมี UNIQUE(user_id, activity_id) ใน scan_logs เพื่อกันสแกนซ้ำ)
  $stmt = $conn->prepare("INSERT INTO scan_logs(user_id, activity_id) VALUES(?,?)");
  $stmt->bind_param("ii", $uid, $act["id"]);
  $stmt->execute();

  // เพิ่มคะแนน
  $stmt = $conn->prepare("UPDATE users SET points = points + ? WHERE id=?");
  $stmt->bind_param("ii", $act["points"], $uid);
  $stmt->execute();

  $conn->commit();

  // จะให้ redirect แบบเดิมก็ได้ แต่ทำแบบเด้งหน้าสวยๆให้เลย
  show_notice("ok", "สำเร็จ!", "เพิ่มคะแนนให้คุณเรียบร้อยแล้ว 🎉", $act["points"], $act["title"]);

} catch (mysqli_sql_exception $e) {
  $conn->rollback();

  // 1062 = Duplicate entry (สแกนซ้ำ)
  if ((int)$e->getCode() === 1062) {
    show_notice("warning", "WARNING!!!", "คุณได้สแกนกิจกรรมนี้ไปแล้ว");
  }

  // ถ้าเป็น error อย่างอื่น แจ้งแบบสุภาพ
  show_notice("warning", "เกิดข้อผิดพลาด", "ระบบมีปัญหาชั่วคราว ลองใหม่อีกครั้ง");
}

