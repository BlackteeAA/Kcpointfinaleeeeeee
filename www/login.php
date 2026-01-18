<?php
require_once "_db.php";
require_once "_bootstrap.php";

$msg = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $student_id = strtolower(trim($_POST["student_id"] ?? ""));
  $password = $_POST["password"] ?? "";

  $stmt = $conn->prepare("SELECT id, name, password_hash, avatar FROM users WHERE student_id=?");
  $stmt->bind_param("s", $student_id);
  $stmt->execute();
  $res = $stmt->get_result();
  $u = $res->fetch_assoc();

if ($u && password_verify($password, $u["password_hash"])) {
  $_SESSION["user_id"] = $u["id"];
  $_SESSION["name"] = $u["name"];
  $_SESSION["avatar"] = $u["avatar"] ?: "img/default-avatar.png";
  header("Location: dashboard.php");
  exit();
} else {
  $msg = "รหัสนักเรียนหรือรหัสผ่านไม่ถูกต้อง";
}

}
?>
<!DOCTYPE html>
<html>
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta charset="UTF-8">
  <title>Login | KC Points</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <div class="container">
    <?php include "_nav.php"; ?>

    <div class="panel">
      <h1>เข้าสู่ระบบ</h1>
      <p>ล็อกอินเพื่อสแกน QR และสะสมคะแนน</p>

      <?php if($msg): ?>
        <div class="alert bad"><?= htmlspecialchars($msg) ?></div>
      <?php endif; ?>

      <form class="form" method="post">
        <div class="input"><span></span><input name="student_id" placeholder="รหัสนักเรียน" required></div>
        <div class="input"><span></span><input name="password" type="password" placeholder="รหัสผ่าน" required></div>
        <button class="btn" type="submit">เข้าสู่ระบบ</button>
        <a class="btn btn-ghost" href="register.php">สมัครสมาชิก</a>
      </form>
    </div>
  </div>
</body>
</html>
