<?php
require 'db/config.php';

if (!isset($_SESSION['uid'])) { 
  header('Location: index.php'); 
  exit;
}

$uid = $_SESSION['uid'];
$user = $pdo->query("SELECT name, premium FROM users WHERE id=$uid")->fetch();

if (isset($_POST['subscribe'])) {
  $plan = $_POST['plan']; // "monthly" or "yearly"

  // Calculate expiry date
  $expiry = $plan === 'yearly' 
            ? date('Y-m-d', strtotime('+1 year')) 
            : date('Y-m-d', strtotime('+1 month'));

  $stmt = $pdo->prepare("UPDATE users SET premium=1, premium_expiry=? WHERE id=?");
  $stmt->execute([$expiry, $uid]);

  $_SESSION['toast'] = "🎉 You are now a premium member!";
  header("Location: dashboard.php");
  exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Premium – GlowPlan</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <div class="container">
    <h2>💎 Go Premium</h2>
    <p>Unlock advanced GlowPlan features for a better experience!</p>

    <?php if ($user['premium']): ?>
      <p class="success">✅ You are already a premium member!</p>
    <?php else: ?>
      <form method="POST">
        <h3>Choose Your Plan</h3>

        <label style="display:block;margin:.6rem 0">
          <input type="radio" name="plan" value="monthly" required> Monthly – Ksh 300
        </label>

        <label style="display:block;margin:.6rem 0">
          <input type="radio" name="plan" value="yearly"> Yearly – Ksh 3000
        </label>

        <h4 style="margin-top:1rem;">Payment Details</h4>
        <input class="input" type="text" placeholder="Card Number" required>
        <input class="input" type="text" placeholder="MM/YY" required>
        <input class="input" type="text" placeholder="CVV" required>

        <button class="btn-gold" name="subscribe">Subscribe Now</button>
      </form>
    <?php endif; ?>

    <p class="mt-1"><a href="dashboard.php">⬅ Back to Dashboard</a></p>
  </div>
</body>
</html>
