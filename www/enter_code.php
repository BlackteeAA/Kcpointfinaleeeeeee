<?php
require_once "_auth.php";
require_once "_db.php";

$msg = "";
$ok = false;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $code8 = preg_replace("/\D/", "", $_POST["code8"] ?? "");
  $code8 = substr($code8, 0, 8);

  if (strlen($code8) !== 8) {
    $msg = "กรุณากรอกรหัส 8 หลักให้ถูกต้อง";
  } else {
    $stmt = $conn->prepare("SELECT id, title, points, expires_at FROM activities WHERE code8=? LIMIT 1");
    $stmt->bind_param("s", $code8);
    $stmt->execute();
    $act = $stmt->get_result()->fetch_assoc();

    if (!$act) {
      $msg = "ไม่พบรหัสกิจกรรมนี้";
    } else if (!empty($act["expires_at"]) && strtotime($act["expires_at"]) < time()) {
      $msg = "รหัสนี้หมดอายุแล้ว";
    } else {
      $uid = $_SESSION["user_id"];

      $conn->begin_transaction();
      try {
        // กันซ้ำเหมือนสแกน QR
        $stmt = $conn->prepare("INSERT INTO scan_logs(user_id, activity_id) VALUES(?,?)");
        $stmt->bind_param("ii", $uid, $act["id"]);
        $stmt->execute();

        $stmt = $conn->prepare("UPDATE users SET points = points + ? WHERE id=?");
        $stmt->bind_param("ii", $act["points"], $uid);
        $stmt->execute();

        $conn->commit();
        $ok = true;
        $msg = "สำเร็จ +{$act['points']} คะแนน ({$act['title']})";
      } catch (Exception $e) {
        $conn->rollback();
        $msg = "คุณใช้รหัสกิจกรรมนี้ไปแล้ว";
      }
    }
  }
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta charset="UTF-8">
  <title>กรอกรหัสกิจกรรม | KC Points</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="container">
  <?php include "_nav.php"; ?>

  <div class="panel">
    <h1>กรอกรหัสกิจกรรม</h1>
    <p>สำหรับคนที่ไม่มีเน็ต/ไม่มีกล้อง/สแกนไม่ได้</p>

    <?php if($msg): ?>
      <div class="alert <?= $ok ? "ok" : "bad" ?>"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <form method="post" class="form" autocomplete="off">
      <div class="input">
        <span></span>
        <input name="code8" inputmode="numeric" pattern="[0-9]*" maxlength="8"
               placeholder="รหัส 8 หลัก เช่น 01234567" required>
      </div>
      <button class="btn" type="submit">ยืนยัน</button>
      <a class="btn btn-ghost" href="dashboard.php">กลับ</a>
    </form>
  </div>
</div>
</body>
</html>
