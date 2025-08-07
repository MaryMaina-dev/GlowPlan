<?php require 'db/config.php';

if (isset($_POST['login'])) {
  $email    = $_POST['email'];
  $password = $_POST['password'];

  $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
  $stmt->execute([$email]);
  $user = $stmt->fetch();
if ($user && password_verify($password, $user['password'])) {
    $_SESSION['uid'] = $user['id'];
    $_SESSION['premium'] = $user['premium']; // store premium status
    header("Location: dashboard.php");
    exit;

  } else {
    $error = "Incorrect email or password 😢";
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login – GlowPlan</title>
  <link rel="stylesheet" href="assets/css/style.css" />
</head>
<body>
  <div class="container">
    <h2>💜 Welcome Back to GlowPlan</h2>
    <?php if (isset($error)) echo "<p class='error'>$error</p>"; ?>

    <form method="POST">
      <input class="input" type="email" name="email" placeholder="Email Address" required />
      <input class="input" type="password" name="password" placeholder="Password" required />
      <button class="btn-gold" name="login">Log In</button>
    </form>

    <p class="mt-1">Don’t have an account? <a href="register.php">Create one now</a></p>
  </div>
</body>
</html>
