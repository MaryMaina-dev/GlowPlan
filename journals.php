<?php
require 'db/config.php';
if (!isset($_SESSION['uid'])) header('Location: index.php');
$uid = $_SESSION['uid'];

$q = $_GET['q'] ?? '';
$stmt = $pdo->prepare("
  SELECT day, note
  FROM journals
  WHERE user_id = ?
    AND (note LIKE CONCAT('%', ?, '%') OR day LIKE CONCAT('%', ?, '%'))
  ORDER BY day DESC
");
$stmt->execute([$uid, $q, $q]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
  <title>Journal History – GlowPlan</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <div class="dashboard">
    <h2>📚 Your Journal Archive</h2>

    <form method="get" class="mt-1">
      <input class="input" name="q" placeholder="Search by word or date (YYYY‑MM‑DD)" value="<?= htmlspecialchars($q) ?>">
    </form>

    <?php if ($rows): foreach ($rows as $r): ?>
      <div class="task-card" style="border-left-color:var(--gold);">
        <b><?= $r['day'] ?></b><br>
        <?= nl2br(htmlspecialchars($r['note'])) ?>
      </div>
    <?php endforeach; else: ?>
      <p class="mt-1">No journal entries found.</p>
    <?php endif; ?>

    <p class="mt-2"><a href="dashboard.php">⬅ Back to Dashboard</a></p>
  </div>
</body>
</html>
