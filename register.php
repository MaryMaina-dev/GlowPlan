<?php
require 'db/config.php';

if (isset($_POST['register'])) {
  $name     = $_POST['name'];
  $email    = $_POST['email'];
  $birthday = $_POST['birthday'];
  $gender   = $_POST['gender'];
  $password = password_hash($_POST['password'], PASSWORD_BCRYPT);

  $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
  $check->execute([$email]);

  if ($check->rowCount()) {
    $error = "This email is already registered!";
  } else {
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, gender, birthday, premium) VALUES (?,?,?,?,?)");
    $stmt->execute([$name, $email, $password, $gender, $birthday, 0]);

    $_SESSION['uid'] = $pdo->lastInsertId();
    header("Location: dashboard.php");
    exit;
  }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Register – GlowPlan</title>
  <link rel="stylesheet" href="assets/css/style.css" />
</head>
<body>
  <div class="container">
    <h2>✨ Join GlowPlan ✨</h2>
    <?php if (isset($error)) echo "<p class='error'>$error</p>"; ?>

    <form method="POST">
      <input class="input" type="text"     name="name"     placeholder="Your Name"       required />
      <input class="input" type="email"    name="email"    placeholder="Email Address"   required />
      <input class="input" type="date"     name="birthday" placeholder="Birthday"        required />
      <input class="input" type="password" name="password" placeholder="Password"        required />

      <select class="input" name="gender" required>
        <option disabled selected>Choose your gender</option>
        <option value="female">Queen 👑</option>
        <option value="male">King 🤴</option>
        <option value="other">Other 🌟</option>
      </select>

      <button class="btn-gold" name="register">Create Account</button>
    </form>

    <p class="mt-1">Already have an account? <a href="index.php">Login</a></p>
  </div>
</body>
</html>
