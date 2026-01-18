<?php
require_once "_auth.php";
require_once "_db.php";

$top = $conn->query("SELECT name, student_id, points FROM users ORDER BY points DESC, id ASC LIMIT 10");
?>
<!DOCTYPE html>
<html>
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta charset="UTF-8">
  <title>Ranking | KC Points</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <div class="container">
    <?php include "_nav.php"; ?>

    <div class="panel">
      <h1>Ranking in school</h1>
      <p>เรียงตามคะแนนสะสม (มาก → น้อย)</p>

      <table class="table">
        <?php $rank=1; while($u = $top->fetch_assoc()): ?>
          <tr>
            <td style="width:80px; font-weight:800;">#<?= $rank++ ?></td>
            <td>
              <div style="font-weight:700;"><?= htmlspecialchars($u["name"]) ?></div>
              <div style="color: rgba(238,242,255,.7); font-size:12px;">
                <?= htmlspecialchars($u["student_id"]) ?>
              </div>
            </td>
            <td style="width:140px; text-align:right; font-weight:800;">
              ⭐ <?= (int)$u["points"] ?>
            </td>
          </tr>
        <?php endwhile; ?>
      </table>
    </div>
  </div>
</body>
</html>
