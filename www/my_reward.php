<?php
require_once "_auth.php";
require_once "_db.php";

$uid = $_SESSION["user_id"];
$ref = trim($_GET["ref"] ?? "");

// ถ้ามี ref ให้โชว์ใบล่าสุดนั้น
$slip = null;
$list = null;

if ($ref !== "") {
  $stmt = $conn->prepare("
    SELECT rr.ref_code, rr.cost_points, rr.redeemed_at,
           r.title AS reward_title,
           u.student_id, u.name
    FROM reward_redemptions rr
    JOIN rewards r ON rr.reward_id = r.id
    JOIN users u ON rr.user_id = u.id
    WHERE rr.user_id=? AND rr.ref_code=?
    LIMIT 1
  ");
  $stmt->bind_param("is", $uid, $ref);
  $stmt->execute();
  $slip = $stmt->get_result()->fetch_assoc();
} else {
  // ถ้าไม่ส่ง ref ให้โชว์ประวัติของตัวเองทั้งหมด
  $stmt = $conn->prepare("
    SELECT rr.ref_code, rr.cost_points, rr.redeemed_at,
           r.title AS reward_title
    FROM reward_redemptions rr
    JOIN rewards r ON rr.reward_id = r.id
    WHERE rr.user_id=?
    ORDER BY rr.redeemed_at DESC
  ");
  $stmt->bind_param("i", $uid);
  $stmt->execute();
  $list = $stmt->get_result();
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta charset="UTF-8">
  <title>My Rewards | KC Points</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    .slip{
      margin-top:14px;
      border:1px solid var(--border);
      background: rgba(255,255,255,.10);
      border-radius:22px;
      padding:18px;
      box-shadow: 0 18px 60px rgba(0,0,0,.35);
    }
    .slip .big{
      font-size:22px;
      font-weight:900;
      letter-spacing:.3px;
    }
    .slip .ref{
      margin-top:8px;
      display:inline-flex;
      padding:10px 14px;
      border-radius:999px;
      border:1px solid rgba(255,255,255,.20);
      background: rgba(255,255,255,.08);
      font-weight:900;
      font-size:16px;
    }
    .slip .muted{ color:var(--muted); margin-top:8px; line-height:1.5; }
    .slip .warn{
      margin-top:12px;
      border:1px dashed rgba(255,255,255,.25);
      border-radius:18px;
      padding:12px;
      font-size:12px;
      color:rgba(255,255,255,.8);
      background: rgba(255,255,255,.06);
    }
    .slip .actions{ display:flex; gap:10px; margin-top:12px; flex-wrap:wrap; }
    .slip .actions .btn{ flex:1; }
  </style>
</head>
<body>
<div class="container">
  <?php include "_nav.php"; ?>

  <div class="panel">
    <h1>🎫 ใบยืนยันการแลก</h1>
    <p>เปิดหน้านี้ให้พี่สตาฟดูเป็นหลักฐาน</p>

    <?php if($ref !== ""): ?>

      <?php if($slip): ?>
        <div class="slip">
          <div class="big">แลกสำเร็จ ✅</div>
          <div class="muted">
            ผู้แลก: <b><?= htmlspecialchars($slip["name"]) ?></b> (<?= htmlspecialchars($slip["student_id"]) ?>)<br>
            ของรางวัล: <b><?= htmlspecialchars($slip["reward_title"]) ?></b><br>
            ใช้คะแนน: <b><?= (int)$slip["cost_points"] ?></b> คะแนน<br>
            เวลา: <b><?= htmlspecialchars($slip["redeemed_at"]) ?></b>
          </div>

          <div class="ref">รหัสอ้างอิง: <?= htmlspecialchars($slip["ref_code"]) ?></div>

          <div class="warn">
            ⚠️ พี่สตาฟสามารถตรวจสอบรหัสนี้ในระบบหลังบ้านได้<br>
            (แนะนำให้แคปหน้าจอเก็บไว้ด้วย)
          </div>

          <div class="actions">
            <button class="btn" onclick="window.print()">🖨️ พิมพ์</button>
            <a class="btn btn-ghost" href="./my_reward.php">ดูประวัติทั้งหมด</a>
          </div>
        </div>
      <?php else: ?>
        <div style="margin-top:12px;" class="alert bad">
          ไม่พบใบยืนยันนี้ (ref ไม่ถูกต้อง หรือไม่ใช่ของคุณ)
        </div>
       <a class="btn btn-ghost" href="./my_reward.php">ดูประวัติทั้งหมด</a>
      <?php endif; ?>

    <?php else: ?>

      <?php if($list && $list->num_rows > 0): ?>
        <table class="table" style="margin-top:12px;">
          <?php while($row = $list->fetch_assoc()): ?>
            <tr>
              <td>
                <div style="font-weight:800;"><?= htmlspecialchars($row["reward_title"]) ?></div>
                <div style="font-size:12px; color:rgba(255,255,255,.75);">
                  รหัส: <?= htmlspecialchars($row["ref_code"]) ?> • ใช้ <?= (int)$row["cost_points"] ?> คะแนน
                </div>
                <div style="font-size:12px; color:rgba(255,255,255,.75);">
                  เวลา: <?= htmlspecialchars($row["redeemed_at"]) ?>
                </div>
              </td>
              <td style="width:170px;">
                <a class="btn btn-ghost" style="display:inline-flex; position:relative; z-index:10;"
               href="./my_reward.php?ref=<?= urlencode($row["ref_code"]) ?>">
                เปิดใบยืนยัน
                   


              </td>
            </tr>
          <?php endwhile; ?>
        </table>
      <?php else: ?>
        <div style="margin-top:12px;" class="alert bad">
          ไม่พบรายการแลก (หรือคุณยังไม่เคยแลก)
        </div>
      <?php endif; ?>

    <?php endif; ?>

  </div>
</div>
</body>
</html>
