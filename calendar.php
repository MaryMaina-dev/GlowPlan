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

if (!isset($_SESSION['uid'])) {
  header('Location: index.php');
  exit;
}

$uid = $_SESSION['uid'];

$today  = new DateTime();
$month  = $_GET['month'] ?? $today->format('m');
$year   = $_GET['year']  ?? $today->format('Y');
$displayDate = new DateTime("$year-$month-01");

$stmt = $pdo->prepare("SELECT start_date, duration
                       FROM periods
                       WHERE user_id=? 
                       ORDER BY start_date DESC
                       LIMIT 2");
$stmt->execute([$uid]);
$periods = $stmt->fetchAll(PDO::FETCH_ASSOC);

$highlight = [];  

if (count($periods) >= 2) {
  $lastStart  = new DateTime($periods[0]['start_date']);
  $duration   = $periods[0]['duration'];
  $prevStart  = new DateTime($periods[1]['start_date']);
  $cycleLen   = $lastStart->diff($prevStart)->days ?: 28; 

  for ($i = 0; $i < $duration; $i++) {
    $d = (clone $lastStart)->modify("+$i days");
    $highlight[$d->format('Y-m-d')] = 'period';
  }

  $nextStart = (clone $lastStart)->modify("+$cycleLen days");
  for ($i = 0; $i < $duration; $i++) {
    $d = (clone $nextStart)->modify("+$i days");
    $key = $d->format('Y-m-d');
    $highlight[$key] = $highlight[$key] ?? 'period';
  }

  $ovulation = (clone $lastStart)->modify('+14 days');
  $ovKey = $ovulation->format('Y-m-d');
  $highlight[$ovKey] = 'ovulation';  

  for ($i = -4; $i <= 1; $i++) {
    $d = (clone $ovulation)->modify("$i days");
    $key = $d->format('Y-m-d');
    if (!isset($highlight[$key])) $highlight[$key] = 'fertile';
  }
}

function renderCalendar($year,$month,$highlight){
  $date = new DateTime("$year-$month-01");
  $startDay = $date->format('w');
  $daysInMonth = $date->format('t');

  echo "<table class='calendar'>";
  echo "<tr><th>Sun</th><th>Mon</th><th>Tue</th><th>Wed</th><th>Thu</th><th>Fri</th><th>Sat</th></tr><tr>";

  for($i=0;$i<$startDay;$i++) echo "<td></td>";

  for($d=1;$d<=$daysInMonth;$d++){
    $cur = sprintf('%04d-%02d-%02d',$year,$month,$d);
    $class = $highlight[$cur]??'';
    echo "<td class='$class'>$d</td>";
    if(($startDay+$d)%7==0) echo "</tr><tr>";
  }
  echo "</tr></table>";
}

$prev = (clone $displayDate)->modify('-1 month');
$next = (clone $displayDate)->modify('+1 month');
?>
<!DOCTYPE html>
<html>
<head>
  <title>Safe Days – GlowPlan</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    .calendar{width:100%;border-collapse:collapse;margin-top:1rem}
    .calendar td,.calendar th{padding:.7rem;text-align:center;border:1px solid #ccc}
    .calendar .period   {background:#ff7aa2;color:#fff;}
    .calendar .fertile  {background:#ffd966;}
    .calendar .ovulation{background:#ff9900;font-weight:bold;}
    .calendar td:hover  {background:#eee;}
    .nav{display:flex;justify-content:space-between;align-items:center;margin-top:1rem}
  </style>
</head>
<body>
<div class="dashboard">
  <h2>📅 Safe & Unsafe Calendar</h2>
  <p>Based on your last two recorded periods.</p>

  <div class="nav">
    <a href="?year=<?= $prev->format('Y') ?>&month=<?= $prev->format('m') ?>">⬅ <?= $prev->format('F') ?></a>
    <b><?= $displayDate->format('F Y') ?></b>
    <a href="?year=<?= $next->format('Y') ?>&month=<?= $next->format('m') ?>"><?= $next->format('F') ?> ➡</a>
  </div>

  <?php renderCalendar($year,$month,$highlight); ?>

  <div class="mt-1">
    <span style="background:#ff7aa2;color:white;padding:3px 8px;border-radius:5px;">Period</span>
    <span style="background:#ffd966;padding:3px 8px;border-radius:5px;">Fertile</span>
    <span style="background:#ff9900;padding:3px 8px;border-radius:5px;">Ovulation</span>
  </div>

  <p class="mt-2">
    <a href="dashboard.php" class="btn-gold btn-pill">⬅ Back to Dashboard</a>
  </p>
</div>
</body>
</html>
