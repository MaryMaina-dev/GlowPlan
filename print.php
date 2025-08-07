<?php
require 'db/config.php';
if (!isset($_SESSION['uid'])) header('Location: index.php');
$uid = $_SESSION['uid'];

$user  = $pdo->query("SELECT name FROM users WHERE id=$uid")->fetch();
$date  = date("l, F j, Y");

$tasks = $pdo->query("SELECT * FROM tasks WHERE user_id=$uid AND created_at=CURDATE()")->fetchAll();
$mood  = $pdo->prepare("SELECT emoji FROM moods WHERE user_id=? AND day=CURDATE()");
$mood->execute([$uid]);
$mood = $mood->fetchColumn();
?>

<!DOCTYPE html>
<html>
<head>
  <title>Print – GlowPlan</title>
  <link rel="stylesheet" href="assets/css/style.css">

</head>
<body>
<div class="dashboard">
  <h2>🖨️ <?=htmlspecialchars($user['name'])?>'s Day</h2>
  <p><?=$date?></p>

  <h3 class="mt-1">Mood: <?= $mood ? $mood : 'No mood logged 😶' ?></h3>

  <h3 class="mt-2">Tasks</h3>
  <?php if ($tasks): ?>
    <ul>
      <?php foreach ($tasks as $t): ?>
        <li class="task-card <?=$t['done']?'done':''?>">
          <?=htmlspecialchars($t['task'])?>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php else: ?>
    <p>No tasks added today.</p>
  <?php endif; ?>

  <div class="no-print mt-2">
    <button onclick="window.print()" class="btn-gold">🖨️ Print Page</button>
    <a href="dashboard.php" class="btn-gold btn-pill mt-1">⬅ Back</a>
  </div>
</div>
</body>
</html>
