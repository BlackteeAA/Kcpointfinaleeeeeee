<?php
require_once "_auth.php";
require_once "_db.php";

$uid = $_SESSION["user_id"];
$rid = (int)($_POST["reward_id"] ?? 0);

if ($rid <= 0) {
  header("Location: rewards.php?err=" . urlencode("รางวัลไม่ถูกต้อง"));
  exit();
}

function gen_ref($len=6){
  $chars = "ABCDEFGHJKLMNPQRSTUVWXYZ23456789"; // ตัด O/0/I/1 กันสับสน
  $out = "";
  for($i=0;$i<$len;$i++){
    $out .= $chars[random_int(0, strlen($chars)-1)];
  }
  return "RR-" . $out;
}

$conn->begin_transaction();
try {
  // ล็อคแถว user กันกดรัว ๆ
  $stmt = $conn->prepare("SELECT points FROM users WHERE id=? FOR UPDATE");
  $stmt->bind_param("i", $uid);
  $stmt->execute();
  $me = $stmt->get_result()->fetch_assoc();
  if (!$me) throw new Exception("ไม่พบผู้ใช้");

  // ล็อครางวัล
  $stmt = $conn->prepare("SELECT title, cost_points, stock, is_active FROM rewards WHERE id=? FOR UPDATE");
  $stmt->bind_param("i", $rid);
  $stmt->execute();
  $r = $stmt->get_result()->fetch_assoc();
  if (!$r || (int)$r["is_active"] !== 1) throw new Exception("รางวัลนี้ถูกปิดแล้ว");

  $cost = (int)$r["cost_points"];
  $points = (int)$me["points"];
  if ($points < $cost) throw new Exception("คะแนนไม่พอสำหรับแลกรางวัลนี้");

  // เช็คสต๊อก (ถ้าไม่เป็น NULL)
  if ($r["stock"] !== null && (int)$r["stock"] <= 0) {
    throw new Exception("รางวัลนี้หมดแล้ว");
  }

  // สร้าง ref แล้วบันทึกการแลก (INSERT ครั้งเดียว)
  $ref = gen_ref();

  $stmt = $conn->prepare("INSERT INTO reward_redemptions(ref_code, user_id, reward_id, cost_points) VALUES(?,?,?,?)");
  $stmt->bind_param("siii", $ref, $uid, $rid, $cost);
  $stmt->execute();

  // หักคะแนน
  $stmt = $conn->prepare("UPDATE users SET points = points - ? WHERE id=?");
  $stmt->bind_param("ii", $cost, $uid);
  $stmt->execute();

  // ลดสต๊อกถ้ามี
  if ($r["stock"] !== null) {
    $stmt = $conn->prepare("UPDATE rewards SET stock = stock - 1 WHERE id=? AND stock > 0");
    $stmt->bind_param("i", $rid);
    $stmt->execute();
    if ($stmt->affected_rows === 0) throw new Exception("รางวัลนี้หมดแล้ว");
  }

  $conn->commit();
  header("Location: my_reward.php?ref=" . urlencode($ref));
  exit();

} catch (Exception $e) {
  $conn->rollback();

  $msg = $e->getMessage();
  if (str_contains(strtolower($msg), "duplicate")) {
    $msg = "คุณแลกรางวัลนี้ไปแล้ว";
  }

  header("Location: rewards.php?err=" . urlencode($msg));
  exit();
}
