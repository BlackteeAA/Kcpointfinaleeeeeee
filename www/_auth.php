<?php
// _auth.php : กันหน้าเว็บ ถ้ายังไม่ login

if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

if (!isset($_SESSION["user_id"])) {
  header("Location: login.php");
  exit();
}
