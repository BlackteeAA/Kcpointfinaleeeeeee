<?php
require_once "_auth.php";
require_once "_db.php";

$uid = $_SESSION["user_id"];

// คะแนนของผู้ใช้
$stmt = $conn->prepare("SELECT name, points FROM users WHERE id=?");
$stmt->bind_param("i", $uid);
$stmt->execute();
$me = $stmt->get_result()->fetch_assoc();

$rewards = $conn->query("SELECT id, title, cost_points, image, stock
                         FROM rewards
                         WHERE is_active=1
                         ORDER BY cost_points ASC, id DESC");
?>
<!DOCTYPE html>
<html>
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta charset="UTF-8">
  <title>Rewards | KC Points</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="container">
  <?php include "_nav.php"; ?>

  <div class="panel">
    <div class="row" style="align-items:flex-start;">
      <div>
        <h1> ของรางวัลต่างๆนะจ๊ะ</h1>
        <p>กดแลกแล้วระบบจะหักคะแนนอัตโนมัติ</p>
      </div>
      <div style="text-align:right;">
        <div class="badge">⭐ คะแนนของคุณ</div>
        <div style="font-size:34px; font-weight:800; margin-top:6px;"><?= (int)$me["points"] ?></div>
      </div>
    </div>

    <?php if(isset($_GET["msg"])): ?>
      <div class="alert ok" style="margin-top:12px;"><?= htmlspecialchars($_GET["msg"]) ?></div>
    <?php endif; ?>
    <?php if(isset($_GET["err"])): ?>
      <div class="alert bad" style="margin-top:12px;"><?= htmlspecialchars($_GET["err"]) ?></div>
    <?php endif; ?>

    <div class="grid" style="margin-top:14px;">
      <?php while($r = $rewards->fetch_assoc()): ?>
        <?php
          $can = ((int)$me["points"] >= (int)$r["cost_points"]);
          $stockTxt = ($r["stock"] === null) ? "ไม่จำกัด" : (int)$r["stock"];
          $img = $r["image"] ? $r["image"] : "img/logo.png";
        ?>
        <div class="card span6">
          <div class="row" style="align-items:center;">
            <div style="display:flex; gap:12px; align-items:center;">
              <img src="<?= htmlspecialchars($img) ?>" alt="reward"
                   style="width:56px;height:56px;border-radius:16px;object-fit:cover;border:1px solid rgba(255,255,255,.18);background:rgba(255,255,255,.06);">
              <div>
                <div style="font-weight:800; font-size:16px;"><?= htmlspecialchars($r["title"]) ?></div>
                <div style="color:rgba(255,247,237,.8); font-size:12px; margin-top:3px;">
                  ต้องใช้ <b><?= (int)$r["cost_points"] ?></b> คะแนน • สต๊อก: <?= htmlspecialchars((string)$stockTxt) ?>
                </div>
              </div>
            </div>

            <form method="post" action="redeem_reward.php" style="min-width:150px;">
              <input type="hidden" name="reward_id" value="<?= (int)$r["id"] ?>">
              <button class="btn <?= $can ? "" : "btn-ghost" ?>" type="submit"
                      <?= $can ? "" : "disabled" ?>
                      style="<?= $can ? "" : "opacity:.6;cursor:not-allowed;" ?>">
                แลกเลย
              </button>
            </form>
          </div>

          <?php if(!$can): ?>
            <div class="alert bad" style="margin-top:10px;">
              คะแนนไม่พอต้องการอีก <?= (int)$r["cost_points"] - (int)$me["points"] ?> คะแนน
            </div>
          <?php endif; ?>
        </div>
      <?php endwhile; ?>
    </div>

  </div>
</div>
</body>
</html>
