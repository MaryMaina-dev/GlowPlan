<?php
require 'db/config.php';

if (!isset($_SESSION['uid'])) { header('Location: index.php'); exit; }
$uid = $_SESSION['uid'];

if (isset($_POST['addTask'])) {
  $t = trim($_POST['task']);
  if ($t) {
    $pdo->prepare("INSERT INTO tasks (user_id,task,created_at)
                   VALUES (?,?,CURDATE())")->execute([$uid,$t]);
    $_SESSION['toast'] = "Task added! ✅";
  }
}
if (isset($_GET['done'])) {
  $tid = intval($_GET['done']);
  $pdo->query("UPDATE tasks SET done = 1-done
               WHERE id=$tid AND user_id=$uid");
  header('Location: dashboard.php#tasks'); exit;
}
if (isset($_GET['del'])) {
  $tid = intval($_GET['del']);
  $pdo->prepare("DELETE FROM tasks WHERE id=? AND user_id=?")
      ->execute([$tid,$uid]);
  $_SESSION['toast'] = "Task removed 🗑️";
  header('Location: dashboard.php#tasks'); exit;
}

if (isset($_POST['mood'])) {
  $e = $_POST['mood'];
  $pdo->prepare("DELETE FROM moods WHERE user_id=? AND day=CURDATE()")->execute([$uid]);
  $pdo->prepare("INSERT INTO moods (user_id,day,emoji) VALUES (?,?,?)")
      ->execute([$uid,date('Y-m-d'),$e]);
  $_SESSION['toast'] = "Mood saved 💖";
  header('Location: dashboard.php#mood'); exit;
}
if (isset($_POST['saveJournal'])) {
  $note = trim($_POST['journal']);
  if ($note) {
    $pdo->prepare("INSERT INTO journals (user_id, day, note, created_at)
                   VALUES (?, ?, ?, NOW())")
        ->execute([$uid, date('Y-m-d'), $note]);
    $_SESSION['toast'] = "Journal added 📖";
  }
  header('Location: dashboard.php#journal'); 
  exit;
}
if (isset($_POST['add_song']) && !empty($_POST['song_title']) && !empty($_POST['mp3_link'])) {
    $title = trim($_POST['song_title']);
    $link  = trim($_POST['mp3_link']);

    // Count user's songs
    $songCount = $pdo->prepare("SELECT COUNT(*) FROM playlist WHERE user_id = ?");
    $songCount->execute([$uid]);
    $songCount = $songCount->fetchColumn();

    // Check if user is premium
    if (!$isPremium && $songCount >= $maxFreeSongs) {
        $_SESSION['toast'] = "🎵 Free users can only add up to $maxFreeSongs songs. Upgrade to premium for unlimited songs 💎";
    } else {
        $stmt = $pdo->prepare("INSERT INTO playlist (user_id, title, mp3_link) VALUES (?, ?, ?)");
        $stmt->execute([$uid, $title, $link]);
        $_SESSION['toast'] = "Song added 🎶";
    }

    header("Location: dashboard.php#playlist");
    exit;
}

  if (isset($_GET['delete_song'])) {
  $song_id = intval($_GET['delete_song']);
  $stmt = $pdo->prepare("DELETE FROM playlist WHERE id = ? AND user_id = ?");
  $stmt->execute([$song_id, $uid]);
  $_SESSION['toast'] = "Song deleted 🗑️";
  header("Location: dashboard.php#playlist");
  exit;
}

$user = $pdo->query("SELECT name, gender, birthday, premium, premium_expiry FROM users WHERE id=$uid")->fetch();
// After fetching $user
$maxFreeSongs = 3; 
$isPremium = !empty($user['premium']) && strtotime($user['premium_expiry']) > time();

if (!empty($user['premium']) && $user['premium'] == 1) {
    if (!empty($user['premium_expiry']) && strtotime($user['premium_expiry']) < time()) {
        // Expired → downgrade to free
        $pdo->prepare("UPDATE users SET premium = 0, premium_expiry = NULL WHERE id = ?")
            ->execute([$uid]);
        $user['premium'] = 0;
        $user['premium_expiry'] = null;
        $_SESSION['toast'] = "⚠️ Your premium has expired. Renew to continue enjoying premium features!";
    }
}
$todayMD = date('m-d');
if ($user['birthday'] && $todayMD===date('m-d',strtotime($user['birthday']))
    && !isset($_SESSION['birthday_done'])) {
  $_SESSION['toast'] = $_SESSION['toast']
      ?? "🎉 Happy Birthday {$user['name']}! GlowPlan loves you 💜";
  $_SESSION['birthday_done'] = true;
}


$tasks = $pdo->query("SELECT * FROM tasks
                      WHERE user_id=$uid AND created_at=CURDATE()
                      ORDER BY id DESC")->fetchAll();
$done = array_sum(array_column($tasks,'done'));
$total = count($tasks);
$progress = $total ? round($done/$total*100) : 0;

$todayMood = $pdo->prepare("SELECT emoji
                            FROM moods
                            WHERE user_id=? AND day=CURDATE()
                            ORDER BY id DESC");   

$todayMood->execute([$uid]); 
$todayMood = $todayMood->fetchColumn();

$todaysNotes = $pdo->prepare("SELECT note, created_at
                              FROM journals
                              WHERE user_id=? AND day=CURDATE()
                              ORDER BY id DESC");
$todaysNotes->execute([$uid]);
$todaysNotes = $todaysNotes->fetchAll();

if (!isset($_GET['jclear'])) {
  $stm = $pdo->prepare("SELECT note FROM journals WHERE user_id=? AND day=CURDATE()");
  $stm->execute([$uid]); $todayNote = $stm->fetchColumn();
} else { $todayNote = ''; }

$emojiScore = [
    '😔'=>1, '😩'=>2, '😄'=>4, '🥰'=>4, '🤩'=>5,
    '😎'=>4, '😡'=>1, '😢'=>1, '😴'=>2, '🥳'=>5
];

$mRows = $pdo->prepare("SELECT day,emoji FROM moods
                        WHERE user_id=? AND day>=DATE_SUB(CURDATE(),INTERVAL 30 DAY)
                        ORDER BY day ASC");
$mRows->execute([$uid]); $mRows=$mRows->fetchAll(PDO::FETCH_ASSOC);
$labels30=$series30=[];
foreach($mRows as $r){
  $labels30[]=$r['day'];
  $series30[]=$emojiScore[$r['emoji']]??0;
}
$labels7 = array_slice($labels30,-7);
$series7 = array_slice($series30,-7);
// --- AI-like Mood Insights ---
$avgMood = count($series30) ? round(array_sum($series30) / count($series30), 1) : 0;
$moodTrend = '';
if (count($series7) >= 2) {
if (count($series7) >= 7) {
    $moodTrend = $series7[6] > $series7[0] ? 'Improving' : ($series7[6] < $series7[0] ? 'Declining' : 'Stable');
} else {
    $moodTrend = 'Not enough data';
}

}

// Best Day
$bestDay = '-';
if (!empty($mRows)) {
    $best = max($mRows);
    $bestDay = date('l', strtotime($best['day']));
}

// Journal Sentiment (keyword-based)
$journalAnalysis = 'Neutral';
$keywords = ['happy' => 'Positive', 'great' => 'Positive', 'love' => 'Positive', 'tired' => 'Negative', 'stressed' => 'Negative', 'sad' => 'Negative'];

$stm = $pdo->prepare("SELECT note FROM journals WHERE user_id=? AND day>=DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
$stm->execute([$uid]);
$journalEntries = $stm->fetchAll(PDO::FETCH_COLUMN);

foreach ($journalEntries as $entry) {
    foreach ($keywords as $word => $sentiment) {
        if (stripos($entry, $word) !== false) {
            $journalAnalysis = $sentiment;
            break 2;
        }
    }
}

// Motivational Tip
$tips = [
    'Positive' => 'Keep glowing! 🌞 Your mindset is inspiring.',
    'Negative' => 'Take a deep breath. Better days are coming 💜',
    'Neutral'  => 'Stay balanced, and focus on what makes you smile ✨'
];
$aiTip = $tips[$journalAnalysis] ?? $tips['Neutral'];

// Premium Mood Insights Calculation
$avgMood = 0;
$bestDay = 'N/A';
$moodVariance = 0;

if (!empty($user['premium']) && $user['premium'] == 1 && !empty($mRows)) {
    $scores = [];
    foreach ($mRows as $r) {
        $scores[$r['day']] = $emojiScore[$r['emoji']] ?? 0;
    }

    if (!empty($scores)) {
        // Average mood
        $avgMood = round(array_sum($scores) / count($scores), 1);

        // Best mood day
        $bestDayKey = array_search(max($scores), $scores);
        $bestDay = $bestDayKey ? date('M d', strtotime($bestDayKey)) : 'N/A';

        // Mood variance (stability)
        $mean = $avgMood;
        $variance = 0;
        foreach ($scores as $s) {
            $variance += pow($s - $mean, 2);
        }
        $variance = count($scores) > 0 ? $variance / count($scores) : 0;
        $moodVariance = $variance;
    }
}
// Add this near the top of dashboard.php (after fetching $uid and $user)

// Simple sentiment keywords
$positiveWords = ['happy','love','excited','great','amazing','good','joy','fun','relaxed'];
$negativeWords = ['sad','angry','tired','stress','bad','upset','worried','anxious'];

$journalsWeek = $pdo->prepare("SELECT day, note FROM journals WHERE user_id=? AND day>=DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
$journalsWeek->execute([$uid]);
$journalData = $journalsWeek->fetchAll(PDO::FETCH_ASSOC);

$positiveCount = $negativeCount = 0;

foreach ($journalData as $j) {
    $words = explode(' ', strtolower($j['note']));
    foreach ($words as $w) {
        if (in_array($w, $positiveWords)) $positiveCount++;
        if (in_array($w, $negativeWords)) $negativeCount++;
    }
}

if ($positiveCount > $negativeCount) {
    $journalInsight = "You’ve been mostly positive this week 🌞";
} elseif ($negativeCount > $positiveCount) {
    $journalInsight = "This week seems a bit rough 😔 – take care of yourself!";
} else {
    $journalInsight = "Your week was balanced ⚖";
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>GlowPlan</title>
<link rel="stylesheet" href="assets/css/style.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
:root {
  --bg: #000;
  --text: #fff;
  --side: #121212;
  --sideAccent: #32064b;
  --card: rgba(255,255,255,0.06);
  --border: rgba(255,255,255,0.1);
  --gold: #d6aa3c;
  --hero-bg: linear-gradient(135deg,#1a1a1a,#32064b);
}

body.light {
  --bg: #fff;
  --text: #000;
  --side: #f2f2f2;
  --sideAccent: #e0e0ff;
  --card: #fff;
  --border: #ccc;
  --hero-bg: linear-gradient(135deg,#f9f9f9,#e4e4ff);
}

body {
  display: flex;
  margin: 0;
  font-family: Inter, Arial, sans-serif;
  background: var(--bg);
  color: var(--text);
}

.sidebar {
  width: 230px;
  background: var(--side);
  min-height: 100vh;
  position: fixed;
  left: 0;
  top: 0;
  display: flex;
  flex-direction: column;
  align-items: center;
  padding-top: 2rem;
}

.logo {
  font-size: 1.4rem;
  font-weight: 700;
  color: var(--gold);
  margin-bottom: 2rem;
}

.side-link {
  color: var(--text);
  text-decoration: none;
  width: 100%;
  padding: .9rem 1.5rem;
  display: flex;
  align-items: center;
  gap: .7rem;
  border-left: 4px solid transparent;
  transition: .25s;
}

.side-link:hover {
  background: var(--sideAccent);
  border-left-color: var(--gold);
}

.main {
  margin-left: 230px;
  padding: 2rem;
  flex: 1;
}

.hero {
  background: var(--hero-bg);
  color: var(--text);
  padding: 1.8rem 1.5rem;
  border-radius: 1.2rem;
  margin-bottom: 1.5rem;
}

.chips span {
  background: rgba(255,255,255,.15);
  padding: .35rem .8rem;
  border-radius: 999px;
  margin-right: .4rem;
  font-size: .85rem;
  color: var(--text);
}

.grid {
  display: grid;
  grid-template-columns: repeat(auto-fit,minmax(300px,1fr));
  gap: 1.2rem;
}

.card {
  background: var(--card);
  border: 1px solid var(--border);
  backdrop-filter: blur(6px);
  border-radius: 1rem;
  padding: 1rem;
  color: var(--text);
}

.progress-wrap {
  background: #333;
  height: 8px;
  border-radius: 4px;
  overflow: hidden;
}

.progress {
  background: var(--gold);
  height: 8px;
}

.task-card {
  background: #222;
  padding: .6rem .8rem;
  border-radius: .8rem;
  margin-top: .5rem;
  display: flex;
  justify-content: space-between;
  align-items: center;
  color: var(--text);
}

.task-card.done {
  text-decoration: line-through;
  opacity: .6;
}

.btn-sm {
  padding: .25rem .6rem;
  border-radius: 999px;
  font-size: .8rem;
  text-decoration: none;
}

.toast {
  position: fixed;
  bottom: 20px;
  right: 20px;
  background: #333;
  color: #fff;
  padding: .6rem 1rem;
  border-radius: .6rem;
}

@media(max-width:700px){
  .sidebar { width: 70px; }
  .logo { display: none; }
  .side-link span { display: none; }
  .main { margin-left: 70px; }
}
/* Theme Colors */
body.theme-default {
  --bg: #000;
  --text: #fff;
  --side: #121212;
  --sideAccent: #32064b;
  --card: rgba(255,255,255,0.06);
  --border: rgba(255,255,255,0.1);
  --gold: #d6aa3c;
  --hero-bg: linear-gradient(135deg,#1a1a1a,#32064b);
}

body.theme-purple {
  --bg: #1b0f2f;
  --text: #fff;
  --side: #2d1b4a;
  --sideAccent: #4a2677;
  --card: rgba(255,255,255,0.07);
  --border: rgba(255,255,255,0.1);
  --gold: #b37cff;
  --hero-bg: linear-gradient(135deg,#2d1b4a,#4a2677);
}

body.theme-pink {
  --bg: #2a0f1f;
  --text: #fff;
  --side: #3a162e;
  --sideAccent: #5e1f47;
  --card: rgba(255,255,255,0.07);
  --border: rgba(255,255,255,0.1);
  --gold: #ff7ac1;
  --hero-bg: linear-gradient(135deg,#3a162e,#5e1f47);
}

body.theme-blue {
  --bg: #0f1e2f;
  --text: #fff;
  --side: #162d4a;
  --sideAccent: #1f4a77;
  --card: rgba(255,255,255,0.07);
  --border: rgba(255,255,255,0.1);
  --gold: #7acaff;
  --hero-bg: linear-gradient(135deg,#162d4a,#1f4a77);
}

body.theme-green {
  --bg: #0f2f1e;
  --text: #fff;
  --side: #1a4a2d;
  --sideAccent: #26774a;
  --card: rgba(255,255,255,0.07);
  --border: rgba(255,255,255,0.1);
  --gold: #7affb3;
  --hero-bg: linear-gradient(135deg,#1a4a2d,#26774a);
}

</style>

</head>
<body>
  <aside class="sidebar">
    <div class="logo">Glow✨</div>
    <div style="margin-bottom: 1rem">
  <div style="margin-bottom: 1rem; text-align:center;">
  <label style="font-size: .85rem; display:block; margin-bottom:.3rem;">
    <input type="checkbox" id="modeToggle" style="accent-color: var(--gold)"> ☀️ / 🌙
  </label>

  <?php if (!empty($user['premium']) && strtotime($user['premium_expiry']) > time()): ?>
    <select id="themePicker" style="padding:.4rem; border-radius:6px; font-size:.8rem; margin-top:.4rem; background:#222; color:#fff; border:1px solid var(--border); width:90%;">
      <option value="default">Default</option>
      <option value="purple">Purple Glow</option>
      <option value="pink">Rosé</option>
      <option value="blue">Ocean</option>
      <option value="green">Mint</option>
    </select>
  <?php else: ?>
    <div style="font-size:.75rem; opacity:.7; margin-top:.4rem;">
      ✨ Unlock <b>themes</b> with <a href="premium.php" style="color:var(--gold)">Premium</a>
    </div>
  <?php endif; ?>
</div>

    <a class="side-link" href="#tasks">📝 <span>Tasks</span></a>
    <a class="side-link" href="#mood">🎭 <span>Mood</span></a>
    <a class="side-link" href="#journal">📖 <span>Journal</span></a>

    <?php if ($user['gender'] === 'female'): ?>
        <a class="side-link" href="period.php">🌸 <span>Period</span></a>
        <a class="side-link" href="calendar.php">📅 <span>Calendar</span></a>
    <?php endif; ?>

    <a class="side-link" href="journals.php">📚 <span>History</span></a>
    <a class="side-link" href="premium.php">💎 <span>Go Premium</span></a>
    <a class="side-link" href="logout.php" style="margin-top:auto;">🚪 <span>Logout</span></a>
</aside>

  <main class="main" style="display:flex;gap:2rem;align-items:flex-start;flex-wrap:wrap;">
  <div class="content-wrap" style="flex:1;max-width:750px;">
    <section class="hero">
      <h2 style="margin:0 0 .4rem">
  Hey <?= htmlspecialchars($user['name']) ?> 
  <?php if (!empty($user['premium']) && strtotime($user['premium_expiry']) > time()): ?>
    <a href="premium.php" class="premium-badge-link">
      <span class="premium-badge">💎 Premium</span>
    </a>
  <?php endif; ?>
  👋
</h2>

      <p style="opacity:.8;margin:.2rem 0 1rem">Let’s glow through the day.</p>
      <div class="chips">
        <span><?= $total ?> tasks</span>
        <span><?= $todayMood ?: '😶' ?></span>
      </div>
    </section>

    <div class="grid">
      <div class="card" id="tasks">
        <h3>Today's Tasks</h3>
        <form method="POST" style="margin-bottom:.6rem">
          <div style="display:flex;gap:.5rem">
            <input class="input" name="task" placeholder="Add a task…" required
                   style="flex:1;padding:.6rem .8rem;">
            <button name="addTask" class="btn-gold btn-sm" style="width:46px;">➕</button>
          </div>
        </form>
        <div class="progress-wrap" style="margin-top:.6rem"><div class="progress" style="width:<?= $progress ?>%"></div></div>
        <small><?= $done ?>/<?= $total ?> done (<?= $progress ?>%)</small>
        <?php foreach($tasks as $t): ?>
          <div class="task-card <?= $t['done']?'done':'' ?>">
            <?= htmlspecialchars($t['task']) ?>
            <div style="display:flex;gap:.35rem">
              <a href="?done=<?= $t['id'] ?>" class="btn-gold btn-sm"><?= $t['done']?'↩':'✔' ?></a>
              <a href="?del=<?= $t['id'] ?>" class="btn-gold btn-sm" style="background:#ff5b5b"
                 onclick="return confirm('Delete task?');">🗑️</a>
            </div>
          </div>
        <?php endforeach; if(!$total): ?>
          <p class="mt-1">No tasks yet – add one! ✨</p>
        <?php endif; ?>
      </div>

      <div class="card" id="mood">
        <h3>Mood & Trend</h3>
        <form method="POST" class="mood-wrap" style="margin-bottom:.6rem">
         <?php
$premiumMoods = ['😎','😡','😢','😴','🥳'];
$freeMoods    = ['😄','🤩','😩','😔','🥰'];

$isPremium = !empty($user['premium']) && strtotime($user['premium_expiry']) > time();
?>
<?php 
// Free moods (always active)
foreach ($freeMoods as $e): ?>
    <button name="mood" value="<?= $e ?>" type="submit"
            class="mood-btn <?= $todayMood==$e?'active':'' ?>"><?= $e ?></button>
<?php endforeach; ?>

<?php if ($isPremium): ?>
    <!-- Premium moods (for premium users) -->
    <?php foreach ($premiumMoods as $e): ?>
        <button name="mood" value="<?= $e ?>" type="submit"
                class="mood-btn <?= $todayMood==$e?'active':'' ?>"><?= $e ?></button>
    <?php endforeach; ?>
<?php else: ?>
    <!-- Locked moods (for free users) -->
<?php foreach ($premiumMoods as $e): ?>
    <a href="premium.php" class="mood-btn locked" title="Go Premium to unlock!">
        <?= $e ?> 💎
    </a>
<?php endforeach; ?>

<?php endif; ?>


        </form>
        <canvas id="moodWeek" height="90"></canvas>
        <canvas id="moodMonth" height="90" style="margin-top:.8rem"></canvas>
      </div>
     

<?php if (!empty($user['premium']) && strtotime($user['premium_expiry']) > time()): ?>
    <div class="premium-insights">
        <h4>💎 AI Mood Insights</h4>
        <div class="insight-grid">
            <div class="insight-box">
                <span class="label">📊 Avg. Mood</span>
                <span class="value"><?= $avgMood ?>/5</span>
            </div>
            <div class="insight-box">
                <span class="label">🌞 Best Day</span>
                <span class="value"><?= $bestDay ?></span>
            </div>
            <div class="insight-box">
                <span class="label">📈 Trend</span>
                <span class="value"><?= $moodTrend ?></span>
            </div>
            <div class="insight-box">
                <span class="label">🧠 Journal Mood</span>
                <span class="value"><?= $journalAnalysis ?></span>
            </div>
        </div>
        <p class="ai-tip"><?= $aiTip ?></p>
    </div>
<?php else: ?>
    <div class="premium-upsell">
        <p>✨ Unlock AI-powered mood analysis with <a href="premium.php" style="color:var(--gold)">Premium</a> 💎</p>
    </div>
<?php endif; ?>


    </div>

    <div class="card" id="journal" style="margin-top:1.2rem">
      <h3>Today’s Journal</h3>
      <form method="post">
        <textarea class="input" rows="4" name="journal"
          placeholder="Write something…"></textarea>
        <button class="btn-gold btn-sm" name="saveJournal" style="margin-top:.5rem">Save</button>
      </form>

      <?php if ($todaysNotes): ?>
        <h4 style="margin-top:1rem">Today's entries</h4>
        <ul style="list-style:none;padding-left:0;font-size:.9rem">
          <?php foreach ($todaysNotes as $n): ?>
            <li style="margin:.4rem 0;">
              <b><?= date('H:i', strtotime($n['created_at'])) ?></b> –
              <?= htmlspecialchars($n['note']) ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>
    <div class="card" id="playlist" style="flex:1;min-width:300px;max-width:400px;">
  <h3>🎵 My Playlist</h3>
  <form method="post" style="margin-bottom:.8rem">
    <input type="text" name="song_title" placeholder="Song title" required class="input" style="width:100%;margin-bottom:.5rem;padding:.6rem;">
    <input type="url" name="mp3_link" placeholder="MP3 link (https://...)" required class="input" style="width:100%;margin-bottom:.5rem;padding:.6rem;">
    <button type="submit" class="btn-gold btn-sm" name="add_song">Add Song</button>
  </form>

  <?php
  $songs = $pdo->prepare("SELECT * FROM playlist WHERE user_id=? ORDER BY id DESC");
  $songs->execute([$uid]);
  $songs = $songs->fetchAll();

  if ($songs): ?>
    <ul style="list-style:none;padding:0;margin-top:.8rem">
      <?php foreach($songs as $s): ?>
        <li style="margin-bottom:.8rem;">
          <div style="font-weight:bold">
            <?= htmlspecialchars($s['title']) ?>
            <a href="?delete_song=<?= $s['id'] ?>" 
               style="color:#ff5b5b;margin-left:10px;text-decoration:none;" 
               onclick="return confirm('Delete this song?');">🗑️</a>
          </div>
          <audio controls style="width:100%;margin-top:.2rem;">
            <source src="<?= htmlspecialchars($s['mp3_link']) ?>" type="audio/mpeg">
            Your browser doesn’t support audio playback.
          </audio>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php else: ?>
    <p style="opacity:.6">No songs yet 🎧</p>
  <?php endif; ?>
</div>


</main>


  <?php if(isset($_SESSION['toast'])): ?>
    <div class="toast"><?= $_SESSION['toast']; unset($_SESSION['toast']); ?></div>
  <?php endif; ?>

  <script>
    setTimeout(()=>{const t=document.querySelector('.toast');if(t)t.style.display='none'},3000);
    new Chart(moodWeek,{type:'bar',data:{labels:<?=json_encode($labels7)?>,
      datasets:[{data:<?=json_encode($series7)?>}]},
      options:{scales:{y:{suggestedMin:1,suggestedMax:5}},plugins:{legend:{display:false}}}});
    new Chart(moodMonth,{type:'line',data:{labels:<?=json_encode($labels30)?>,
      datasets:[{data:<?=json_encode($series30)?>,tension:.4,fill:false}]},
      options:{scales:{y:{suggestedMin:1,suggestedMax:5}},plugins:{legend:{display:false}}}});
  </script>
<script>
  const toggle = document.getElementById('modeToggle');
  const isLight = localStorage.getItem('glowMode') === 'light';
  if (isLight) document.body.classList.add('light');
  toggle.checked = isLight;

  toggle.addEventListener('change', () => {
    if (toggle.checked) {
      document.body.classList.add('light');
      localStorage.setItem('glowMode', 'light');
    } else {
      document.body.classList.remove('light');
      localStorage.setItem('glowMode', 'dark');
    }
  });
</script>
<script>
  const themePicker = document.getElementById('themePicker');
  const savedTheme = localStorage.getItem('glowTheme') || 'default';
  document.body.classList.add(`theme-${savedTheme}`);
  themePicker.value = savedTheme;

  themePicker.addEventListener('change', () => {
    document.body.className = document.body.className.replace(/theme-\w+/g, '');
    document.body.classList.add(`theme-${themePicker.value}`);
    localStorage.setItem('glowTheme', themePicker.value);
  });
</script>



</body>
</html>  