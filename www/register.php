<?php
require_once "_bootstrap.php";
require_once "_db.php";

$msg = "";
$is_ok = false;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $student_id = trim($_POST["student_id"] ?? "");
  $name = trim($_POST["name"] ?? "");
  $password = $_POST["password"] ?? "";

  if ($student_id === "" || $name === "" || $password === "") {
    $msg = "กรุณากรอกข้อมูลให้ครบ";
  } else {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users(student_id, name, password_hash) VALUES(?,?,?)");
    $stmt->bind_param("sss", $student_id, $name, $hash);

    if ($stmt->execute()) {
      $is_ok = true;
      $msg = "สมัครสำเร็จ ไปหน้า Login ได้เลย";
    } else {
      $msg = "สมัครไม่สำเร็จ (รหัสนักเรียนซ้ำ หรือเกิดข้อผิดพลาด)";
    }
  }
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta charset="UTF-8">
  <title>Register | KC Points</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <div class="container">
    <?php include "_nav.php"; ?>
    <div class="panel">
      <h1>สมัครสมาชิก</h1>
      <p>สมัครด้วยรหัสนักเรียน (1 คน 1 บัญชี)</p>

      <?php if($msg): ?>
        <div class="alert <?= $is_ok ? "ok" : "bad" ?>"><?= htmlspecialchars($msg) ?></div>
      <?php endif; ?>

      <form class="form" method="post">
        <div class="input"><span>🆔</span><input name="student_id" placeholder="รหัสนักเรียน" required></div>
        <div class="input"><span>👤</span><input name="name" placeholder="ชื่อ-สกุล" required></div>
        <div class="input"><span>🔒</span><input name="password" type="password" placeholder="รหัสผ่าน" required></div>
        <button class="btn" type="submit">สมัคร</button>
        <a class="btn btn-ghost" href="login.php">ไปหน้า Login</a>
      </form>
    </div>
  </div>
</body>
</html>
