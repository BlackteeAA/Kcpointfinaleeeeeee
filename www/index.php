<?php require_once "_bootstrap.php"; ?>
<!DOCTYPE html>
<html>
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta charset="UTF-8">
  <title>KC Points</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <div class="container">
    <?php include "_nav.php"; ?>
    <div class="panel">
      <h1>Kuchinarai stams</h1>
      <p>ระบบสะสมคะแนนด้วย QR Code (เวอร์ชัน Docker + PHP + MySQL)</p>
      <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:12px;">
        <a class="btn" href="login.php">เข้าสู่ระบบ</a>
        <a class="btn btn-ghost" href="register.php">สมัครสมาชิก</a>
      </div>
    </div>
  </div>
</body>
</html>
