<?php
require_once "_db.php";

$student_id = "std13000";
$plain = "1234";

$stmt = $conn->prepare("SELECT password_hash FROM users WHERE student_id=?");
$stmt->bind_param("s",$student_id);
$stmt->execute();
$hash = $stmt->get_result()->fetch_assoc()["password_hash"] ?? "";

var_dump([
  "student_id"=>$student_id,
  "hash_found"=> (bool)$hash,
  "verify_1234"=> $hash ? password_verify($plain, $hash) : false,
  "hash"=>$hash
]);
