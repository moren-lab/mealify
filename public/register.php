<?php
// public/register.php
require_once __DIR__ . "/../app/config/Database.php";
require_once __DIR__ . "/../app/controllers/AuthController.php";
require_once __DIR__ . "/../app/helpers/Session.php";

Session::start();
$db = (new Database())->connect();
$auth = new AuthController($db);

$errors = [];
$success = null;

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if(!$name || !$email || !$password) {
        $errors[] = "Semua field harus diisi.";
    } else {
        $res = $auth->registerAndSendOTP($name, $email, $password);
        if($res['status'] === 'ok') {
            // simpan email sementara di session untuk otp verify
            Session::set('pending_email', $email);
            header("Location: otp-verify.php");
            exit;
        } else {
            $errors[] = $res['message'];
        }
    }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Register — Mealify</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">
  <div class="auth-wrap">
    <div class="auth-left">
      <img src="assets/img/logo.jpg" alt="logo">
    </div>
    <div class="auth-right">
      <div class="card">
        <h1>Create Account</h1>
        <p class="muted">Join us and start your journey</p>

        <?php if($errors): ?>
          <div class="alert">
            <?= implode("<br>", array_map('htmlspecialchars',$errors)) ?>
          </div>
        <?php endif; ?>

        <form method="post" action="">
          <label>Name</label>
          <input type="text" name="name" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
          <label>Email</label>
          <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
          <label>Password</label>
          <input type="password" name="password">
          <button class="btn" type="submit">Register</button>
        </form>

        <p class="small">Already have an account? <a href="login.php">Login</a></p>
      </div>
    </div>
  </div>
</body>
</html>
