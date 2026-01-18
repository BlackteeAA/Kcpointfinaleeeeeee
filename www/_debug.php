<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ห้าม echo อะไรก่อน require ไฟล์ที่ใช้ session/header
require_once "admin.php";

// ถ้าจะโชว์ว่าโหลดได้ ให้ echo หลังจาก require
echo "debug ok";
