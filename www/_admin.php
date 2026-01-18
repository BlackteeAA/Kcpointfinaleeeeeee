<?php
require_once "_auth.php";

if (!isset($_SESSION["user_id"])) {
  header("Location: login.php");
  exit();
}

require_once "_db.php";
$uid = $_SESSION["user_id"];

$stmt = $conn->prepare("SELECT is_admin FROM users WHERE id=?");
$stmt->bind_param("i", $uid);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if (!$row || (int)$row["is_admin"] !== 1) {
  die("Access denied (Admin only)");
}
