<?php
require_once "../_auth.php";
require_once "../_db.php";

header("Content-Type: application/json; charset=utf-8");

$uid = $_SESSION["user_id"];
$code = trim($_POST["code"] ?? "");

if ($code === "") {
  echo json_encode(["ok"=>false, "message"=>"กรุณาใส่โค้ดกิจกรรม"]);
  exit();
}

$stmt = $conn->prepare("SELECT id, title, points, expires_at FROM activities WHERE code=?");
$stmt->bind_param("s", $code);
$stmt->execute();
$act = $stmt->get_result()->fetch_assoc();

if (!$act) {
  echo json_encode(["ok"=>false, "message"=>"ไม่พบกิจกรรม"]);
  exit();
}

if ($act["expires_at"] && strtotime($act["expires_at"]) < time()) {
  echo json_encode(["ok"=>false, "message"=>"QR หมดอายุแล้ว"]);
  exit();
}

// กันสแกนซ้ำด้วย UNIQUE KEY (user_id, activity_id)
$conn->begin_transaction();
try {
  $stmt = $conn->prepare("INSERT INTO scan_logs(user_id, activity_id) VALUES(?,?)");
  $stmt->bind_param("ii", $uid, $act["id"]);
  $stmt->execute();

  $stmt = $conn->prepare("UPDATE users SET points = points + ? WHERE id=?");
  $stmt->bind_param("ii", $act["points"], $uid);
  $stmt->execute();

  $conn->commit();
  echo json_encode(["ok"=>true, "message"=>"สำเร็จ +{$act["points"]} คะแนน ({$act["title"]})"]);
} catch (Exception $e) {
  $conn->rollback();
  echo json_encode(["ok"=>false, "message"=>"คุณสแกนกิจกรรมนี้ไปแล้ว"]);
}
