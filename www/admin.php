<?php
require_once "_admin.php";
require_once "_db.php";

$msg = "";
$is_ok = false;

function gen_token($len=32){
  return bin2hex(random_bytes($len));
}

// รหัส 8 หลัก (00000000 - 99999999)
function gen_code8(){
  return str_pad((string)random_int(0, 99999999), 8, "0", STR_PAD_LEFT);
}

/* ==============================
   ✅ ลบกิจกรรม (กดปุ่มลบ)
============================== */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_id"])) {
  $did = (int)$_POST["delete_id"];

  if ($did > 0) {
    $conn->begin_transaction();
    try {
      // ลบ log ก่อน (กัน error foreign key/ข้อมูลค้าง)
      $stmt = $conn->prepare("DELETE FROM scan_logs WHERE activity_id=?");
      $stmt->bind_param("i", $did);
      $stmt->execute();

      // ลบกิจกรรม
      $stmt = $conn->prepare("DELETE FROM activities WHERE id=?");
      $stmt->bind_param("i", $did);
      $stmt->execute();

      $conn->commit();
      $is_ok = true;
      $msg = "ลบกิจกรรมเรียบร้อยแล้ว";
    } catch (Exception $e) {
      $conn->rollback();
      $is_ok = false;
      $msg = "ลบกิจกรรมไม่สำเร็จ ❌";
    }
  }
}

/* ==============================
   ✅ สร้างกิจกรรมใหม่
============================== */
if ($_SERVER["REQUEST_METHOD"] === "POST" && !isset($_POST["delete_id"])) {
  $title = trim($_POST["title"] ?? "");
  $points = (int)($_POST["points"] ?? 0);
  $expires = trim($_POST["expires_at"] ?? "");
  $expires_at = $expires !== "" ? $expires : null;

  if ($title === "" || $points <= 0) {
    $msg = "กรุณากรอกชื่อกิจกรรมและคะแนนให้ถูกต้อง";
  } else {
    $token = gen_token(16);
    $code  = strtoupper(preg_replace('/\\s+/', '', $title)) . rand(100,999);

    // กันซ้ำ: วนจนกว่าจะได้ code8 ที่ไม่ชน
    do {
      $code8 = gen_code8();
      $chk = $conn->prepare("SELECT id FROM activities WHERE code8=? LIMIT 1");
      $chk->bind_param("s", $code8);
      $chk->execute();
      $exists = $chk->get_result()->fetch_assoc();
    } while ($exists);

    // เพิ่ม code8 เข้า INSERT
    $stmt = $conn->prepare("INSERT INTO activities(code, title, points, expires_at, token, code8) VALUES(?,?,?,?,?,?)");
    $stmt->bind_param("ssisss", $code, $title, $points, $expires_at, $token, $code8);

    if ($stmt->execute()) {
      $is_ok = true;
      $msg = "สร้างกิจกรรมสำเร็จ (รหัส 8 หลัก: $code8)";
    } else {
      $msg = "สร้างกิจกรรมไม่สำเร็จ";
    }
  }
}

// ดึงกิจกรรมล่าสุด
$acts = $conn->query("SELECT id, title, points, token, code8, expires_at FROM activities ORDER BY id DESC LIMIT 20");
$host = $_SERVER['HTTP_HOST'];
?>
<!DOCTYPE html>
<html>
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta charset="UTF-8">
  <title>Admin | KC Points</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="container">
  <?php include "_nav.php"; ?>

  <div class="panel">
    <h1> Admin Panel</h1>
    <p>สร้างกิจกรรมและสร้าง QR ให้เด็กสแกนรับคะแนน (มีรหัส 8 หลักสำหรับคนไม่มีมือถือ/ไม่มีเน็ตด้วย)</p>

    <?php if($msg): ?>
      <div class="alert <?= $is_ok ? "ok" : "bad" ?>"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <div class="grid">
      <div class="card span6">
        <h2>สร้างกิจกรรมใหม่</h2>
        <form method="post" class="form">
          <div class="input"><span></span><input name="title" placeholder="ชื่อกิจกรรม เช่น Christmas Event" required></div>
          <div class="input"><span></span><input name="points" type="number" min="1" placeholder="คะแนน" required></div>
          <div class="input"><span></span><input name="expires_at" placeholder="วันหมดอายุ (YYYY-MM-DD HH:MM:SS) ไม่ใส่ก็ได้"></div>
          <button class="btn" type="submit">สร้างกิจกรรม</button>
        </form>
        <p style="margin-top:10px; font-size:12px; color:rgba(255,255,255,.75);">
          ระบบจะสร้าง “รหัส 8 หลัก” ให้อัตโนมัติ
        </p>
      </div>

      <div class="card span6">
        <h2>กิจกรรมล่าสุด</h2>

        <table class="table">
          <?php while($a = $acts->fetch_assoc()): ?>
            <?php
              $url = "http://".$host."/redeem.php?t=".$a["token"];
              $qr = "https://api.qrserver.com/v1/create-qr-code/?size=900x900&data=" . urlencode($url);
            ?>
            <tr>
              <td>
                <div style="font-weight:700;"><?= htmlspecialchars($a["title"]) ?></div>
                <div style="color:rgba(238,242,255,.7); font-size:12px;">+<?= (int)$a["points"] ?> คะแนน</div>

                <div style="margin-top:6px; display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                  <span class="badge"> รหัส 8 หลัก: <b><?= htmlspecialchars($a["code8"] ?? "-") ?></b></span>
                  <span style="color:rgba(238,242,255,.7); font-size:12px;">
                    หมดอายุ: <?= htmlspecialchars($a["expires_at"] ?? "-") ?>
                  </span>
                </div>
              </td>
              <td style="width:220px;">
                <button type="button" class="btn btn-ghost"
                  onclick="showQR(
                    '<?= htmlspecialchars($a['title'], ENT_QUOTES) ?>',
                    '<?= (int)$a['points'] ?>',
                    '<?= htmlspecialchars($qr, ENT_QUOTES) ?>',
                    '<?= htmlspecialchars($url, ENT_QUOTES) ?>'
                  )">
                  📷 ดู QR
                </button>

                <div style="margin-top:6px; font-size:11px; color:rgba(238,242,255,.75); word-break:break-all;">
                  <?= htmlspecialchars($url) ?>
                </div>

                <!-- ✅ ปุ่มลบกิจกรรม -->
                <form method="post" style="margin-top:8px;"
                  onsubmit="return confirm('คุณแน่ใจหรือไม่ว่าต้องการลบกิจกรรมนี้? (ประวัติการสแกนของกิจกรรมนี้จะถูกลบด้วย)');">
                  <input type="hidden" name="delete_id" value="<?= (int)$a['id'] ?>">
                  <button type="submit" class="btn btn-danger">ลบกิจกรรม</button>
                </form>
              </td>
            </tr>
          <?php endwhile; ?>
        </table>

        <!--<p style="margin-top:10px; color:rgba(238,242,255,.7);">
          QR ใช้ token แบบสุ่ม ยากต่อการเดา และกันสแกนซ้ำด้วย log ✅-->
        </p>
      </div>
    </div>
  </div>
</div>

<!-- ===== QR Modal UI ===== -->
<div id="qrBackdrop" class="qr-backdrop" onclick="closeQR()">
  <div class="qr-modal" onclick="event.stopPropagation()">
    <div class="qr-head">
      <div>
        <div id="qrTitle" class="qr-title">QR Code</div>
        <div id="qrMeta" class="qr-meta"></div>
      </div>
      <button class="qr-close" type="button" onclick="closeQR()">✖</button>
    </div>

    <div class="qr-box">
      <img id="qrImg" class="qr-img" src="" alt="QR Code">
    </div>

    <div class="qr-actions">
      <a id="qrOpen" class="btn" href="#" target="_blank">🔗 เปิดลิงก์</a>
      <a id="qrDownload" class="btn btn-ghost" href="#" download="KCPoints-QR.png">⬇ ดาวน์โหลด</a>
    </div>

    <div id="qrLink" class="qr-link"></div>
  </div>
</div>

<script>
function showQR(title, points, imgSrc, link){
  document.getElementById("qrTitle").textContent = title || "QR Code";
  document.getElementById("qrMeta").textContent  = points ? ("+"+points+" คะแนน") : "";
  document.getElementById("qrImg").src = imgSrc;

  const open = document.getElementById("qrOpen");
  const dl   = document.getElementById("qrDownload");
  const txt  = document.getElementById("qrLink");

  open.href = link || "#";
  dl.href   = imgSrc || "#";
  txt.textContent = link ? ("ลิงก์: " + link) : "";

  document.getElementById("qrBackdrop").style.display = "flex";
}
function closeQR(){
  document.getElementById("qrBackdrop").style.display = "none";
}
</script>

</body>
</html>
