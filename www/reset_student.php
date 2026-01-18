<?php
require_once "_db.php";

$new = password_hash("1234", PASSWORD_DEFAULT);

$stmt = $conn->prepare("UPDATE users SET password_hash=? WHERE student_id BETWEEN 'std13000' AND 'std13999'");
$stmt->bind_param("s", $new);
$stmt->execute();

echo "updated = " . $stmt->affected_rows;
