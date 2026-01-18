<?php
// _bootstrap.php ต้องถูก include ก่อนมี HTML ใดๆ
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
