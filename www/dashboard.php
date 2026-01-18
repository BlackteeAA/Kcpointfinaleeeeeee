<?php
require_once "_auth.php";
require_once "_db.php";

$uid = $_SESSION["user_id"];

$stmt = $conn->prepare("SELECT student_id, name, points FROM users WHERE id=?");
$stmt->bind_param("i", $uid);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html>
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta charset="UTF-8">
  <title>Home | KC Points</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <div class="modal-backdrop" id="modal">
  <div class="modal warn" id="modalBox">
    <div class="title">⚠️ Warning!!! <span class="modal-badge">QR ซ้ำ</span></div>
    <div class="desc">คุณใช้คิวอาร์โค้ดซ้ำไปแล้ว ไม่สามารถรับคะแนนเพิ่มได้</div>
    <div class="actions">
      <button class="btn btn-ghost" onclick="closeModal()">ปิด</button>
    </div>
  </div>
</div>

<script>
  function openModal(){ document.getElementById('modal').style.display='flex'; }
  function closeModal(){ document.getElementById('modal').style.display='none'; }

  const params = new URLSearchParams(location.search);
  if(params.get('status') === 'dup'){
    openModal();
    history.replaceState({}, '', location.pathname); // ลบ ?status ออกให้เนียน
  }
</script>

  <div class="container">
    <?php include "_nav.php"; ?>

    <div class="panel">
       <h1>  
          <span>kuchinarai school</span>      
          <img class="h1-logo" src="img/logo.png" alt="logo">
       </h1>

      <p>ดูคะแนน สแกนกิจกรรม และตรวจอันดับ</p>

      <div class="grid">
        <div class="card span6">
          <div class="row">
            <div>
              <div class="badge">ผู้ใช้</div>
              <h2 style="margin-top:8px;"><?= htmlspecialchars($user["name"]) ?></h2>
              <p>รหัสนักเรียน: <?= htmlspecialchars($user["student_id"]) ?></p>
              <p style="margin-top:10px;font-size:12px;">
  ต้องการสแกนในเว็บ? <a href="scan.php" style="color:var(--text)">เปิดกล้องสแกน</a>
</p>
            </div>
            <div style="text-align:right;">
              <div class="badge">⭐ คะแนนสะสม</div>
              <div style="font-size:34px; font-weight:800; margin-top:6px;">
                <?= (int)$user["points"] ?>
              </div>
            </div>
          </div>
        </div>

        <div class="card span6">
          <h2>เมนูด่วน</h2>
          <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:10px;">
            <a class="btn" href="rewards.php">ของรางวัล</a>
            <a class="btn btn-ghost" href="leaderboard.php">อันดับภายในโรงเรียน</a>
            <a class="btn btn-ghost" href="my_reward.php">รางวัลที่แลกแล้ว</a>
            <a class="btn btn-ghost" href="enter_code.php">กรอกรหัสกิจกรรม</a>
          </div>
          </div>
         <p style="margin-top:10px;">1 คนสแกนกิจกรรมเดิมได้ครั้งเดียวนะจ๊ะ</p>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
