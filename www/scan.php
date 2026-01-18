<?php
require_once "_auth.php";
require_once "_bootstrap.php";
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Scan QR | KC Points</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    .scan-wrap{ margin-top:16px; }
    .cam{
      border:1px solid var(--border);
      background: rgba(255,255,255,.08);
      border-radius:18px;
      overflow:hidden;
      box-shadow: 0 12px 40px rgba(0,0,0,.25);
    }
    video{ width:100%; height:auto; display:block; }
    .scan-hint{ margin-top:10px; color: var(--muted); font-size:13px; }
    .scan-actions{ display:flex; gap:10px; flex-wrap:wrap; margin-top:12px; }
    .scan-actions .btn{ flex:1; }
    .result{
      margin-top:12px;
      padding:12px 14px;
      border-radius:14px;
      border:1px solid var(--border);
      background: rgba(255,255,255,.08);
      word-break: break-all;
      color: var(--muted);
      display:none;
    }
    .result.show{ display:block; }
  </style>
</head>
<body>
<div class="container">
  <?php include "_nav.php"; ?>

  <div class="panel">
    <h1>สแกน QR</h1>
    <p>เปิดกล้องแล้วสแกนคิวอาร์โค้ดเพื่อรับคะแนน</p>

    <div class="scan-wrap">
      <div class="cam">
        <video id="video" playsinline></video>
      </div>

      <div class="scan-hint" id="hint">
        ถ้า iPhone ถามขอสิทธิ์กล้อง ให้กด Allow นะ
      </div>

      <div class="scan-actions">
        <button class="btn" id="startBtn" type="button">📷 เริ่มสแกน</button>
        <button class="btn btn-ghost" id="stopBtn" type="button" disabled>⏸ หยุด</button>
        <a class="btn btn-ghost" href="dashboard.php">กลับ</a>
      </div>

      <div class="result" id="result"></div>
    </div>
  </div>
</div>

<!-- ไลบรารีสแกน QR (ฝั่งหน้าเว็บ) -->
<script src="https://unpkg.com/@zxing/library@latest"></script>

<script>
let codeReader = null;
let controls = null;

const video = document.getElementById("video");
const hintEl = document.getElementById("hint");
const startBtn = document.getElementById("startBtn");
const stopBtn = document.getElementById("stopBtn");

function showHint(text){
  hintEl.textContent = text;
}

async function startScan(){
  startBtn.disabled = true;
  stopBtn.disabled = false;

  try{
    codeReader = new ZXing.BrowserMultiFormatReader();

    // ✅ iPhone จะชอบให้ขอ permission กล้องก่อน
    await navigator.mediaDevices.getUserMedia({
      video: { facingMode: "environment" },
      audio: false
    });

    showHint("กำลังสแกน... เอา QR ให้อยู่กลางจอ");

    controls = await codeReader.decodeFromConstraints(
      {
        audio: false,
        video: { facingMode: "environment" }  // ✅ กล้องหลัง
      },
      video,
      (result, err) => {
        if(result){
          const text = result.getText();

          // ✅ หยุดสแกนทันที
          controls.stop();

          // ✅ ถ้าเป็นลิ้ง redeem.php?t=xxx
          try{
            const u = new URL(text);
            if(u.pathname.includes("redeem.php") && u.searchParams.get("t")){
              window.location.href = text;
              return;
            }
          }catch(e){}

          // ✅ ถ้าเป็น token เปล่าๆ
          window.location.href = "redeem.php?t=" + encodeURIComponent(text);
        }
      }
    );

  }catch(e){
    console.log(e);
    showHint("เปิดกล้องไม่ได้: " + e.message);
    startBtn.disabled = false;
    stopBtn.disabled = true;
  }
}

function stopScan(){
  try{
    if(controls) controls.stop();
  }catch(e){}
  showHint("หยุดสแกนแล้ว");
  startBtn.disabled = false;
  stopBtn.disabled = true;
}
</script>

</body>
</html>
