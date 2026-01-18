<?php
// _nav.php
if (session_status() === PHP_SESSION_NONE) session_start();

$name   = $_SESSION["name"] ?? null;
$avatar = $_SESSION["avatar"] ?? null;

// ถ้ายังไม่มีรูป ให้ใช้ default
$avatar = $avatar ?: "img/default-avatar.png";
?>
<div class="nav top-nav">
  <div class="brand">
    <img class="logo" src="img/logo.png" alt="KC Points">
    <div>
      KC Points<br>
      <span style="font-weight:500; font-size:12px; color: rgba(238,242,255,.7);">
        ระบบสะสมคะแนนกิจกรรม
      </span>
    </div>
  </div>

  <div style="display:flex; gap:12px; align-items:center;">
    <?php if($name): ?>
      <a href="profile.php" style="display:flex; align-items:center; gap:10px; text-decoration:none;">
        <img src="<?= htmlspecialchars($avatar) ?>"
             alt="avatar"
             style="width:34px;height:34px;border-radius:12px;object-fit:cover;border:1px solid rgba(255,255,255,.18);background:rgba(255,255,255,.08);">
        <span class="badge"> <?= htmlspecialchars($name) ?></span>
      </a>

      <a class="btn btn-ghost" href="dashboard.php">Home</a>
      <a class="btn btn-ghost" href="leaderboard.php">Rank</a>
      <a class="btn btn-ghost" href="admin.php">Admin panel</a>
      <a class="btn btn-danger" href="logout.php">Logout</a>
    <?php else: ?>
      <a class="btn btn-ghost" href="login.php">Login</a>
      <a class="btn" href="register.php">Register</a>
    <?php endif; ?>
  </div>
</div>

<?php
$current = basename($_SERVER["PHP_SELF"]);
function active($page, $current){
  return $page === $current ? "active" : "";
}
?>

<?php if($name): ?>
<div class="bottom-nav">
  <a class="<?= active('dashboard.php',$current) ?>" href="dashboard.php">
    <span class="i"></span>Home
  </a>
  <a class="<?= active('leaderboard.php',$current) ?>" href="leaderboard.php">
    <span class="i"></span>Ranking
  </a>
  <a class="<?= active('rewards.php',$current) ?>" href="rewards.php">
    <span class="i"></span>Award
  </a>
  <a class="<?= active('profile.php',$current) ?>" href="profile.php">
    <span class="i"></span>Profile
  </a>
   <a class="<?= active('admin.php',$current) ?>" href="admin.php">
    <span class="i"></span>Admin panel
  </a>
</div>
<?php endif; ?>
