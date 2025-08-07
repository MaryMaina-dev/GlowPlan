<?php
require 'db/config.php';
if (!isset($_SESSION['uid'])) {
  header('Location: index.php'); exit;
}

$uid  = $_SESSION['uid'];
$user = $pdo->query("SELECT gender FROM users WHERE id=$uid")->fetch();

if ($user['gender'] !== 'female') {              
  header('Location: dashboard.php'); exit;
}

if (!isset($_SESSION['uid'])) header('Location: index.php');
$uid = $_SESSION['uid'];

if (isset($_POST['start']) && isset($_POST['end'])) {
  $start = $_POST['start'];
  $end = $_POST['end'];
  $pdo->prepare("INSERT INTO periods (user_id, start_date, end_date) VALUES (?,?,?)")
      ->execute([$uid, $start, $end]);
}

$periods = $pdo->prepare("SELECT * FROM periods WHERE user_id=? ORDER BY start_date DESC");
$periods->execute([$uid]);
$periods = $periods->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
  <title>Period Tracker – GlowPlan</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="dashboard">
  <h2>🌸 Period Tracker</h2>

  <form method="POST" class="period-form mt-1">
    <label>Start Date:</label>
    <input class="input" type="date" name="start" required>
    <label>End Date:</label>
    <input class="input" type="date" name="end" required>
    <button class="btn-gold mt-1">Save Period</button>
  </form>

  <h3 class="mt-2">Your Past Periods</h3>
  <?php if ($periods): ?>
    <ul>
      <?php foreach ($periods as $p): ?>
        <li class="mt-1">From <b><?=$p['start_date']?></b> to <b><?=$p['end_date']?></b></li>
      <?php endforeach; ?>
    </ul>
  <?php else: ?>
    <p class="mt-1">No periods logged yet.</p>
  <?php endif; ?>

  <p class="mt-2"><a href="dashboard.php">⬅ Back to Dashboard</a></p>
</div>
</body>
</html>
