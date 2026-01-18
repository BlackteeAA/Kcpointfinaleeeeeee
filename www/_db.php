<?php
// _db.php : เชื่อมต่อฐานข้อมูล (Docker)
// หมายเหตุ: host ต้องเป็นชื่อ service ใน docker-compose คือ "db"

$DB_HOST = "db";
$DB_USER = "root";
$DB_PASS = "root";
$DB_NAME = "kcpoints";

$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
  die("DB connection failed: " . $conn->connect_error);
}
?>
