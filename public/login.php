<?php
// public/login.php
require_once __DIR__ . "/../app/config/Database.php";
require_once __DIR__ . "/../app/controllers/AuthController.php";
require_once __DIR__ . "/../app/controllers/GoogleController.php";
require_once __DIR__ . "/../app/helpers/Session.php";

Session::start();
$db = (new Database())->connect();
$auth = new AuthController($db);
$google = new GoogleController($db);

$errors = [];

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if(!$email || !$password) {
        $errors[] = "Email & password harus diisi.";
    } else {
        $res = $auth->login($email, $password);

        if($res['status'] === 'ok') {
            $user = $res['user'];
            Session::set('user', $user);

            // REDIRECT BERDASARKAN ROLE
            if ($user['role'] === 'admin') {
                header("Location: /mealify/public/admin/dashboard.php");
            } else {
                header("Location: /mealify/public/mahasiswa/index.php");
            }
            exit;
        } else {
            if($res['message'] === 'NOT_VERIFIED') {
                $errors[] = "Akun belum diverifikasi. Silakan cek email untuk OTP.";
            } else {
                $errors[] = "Email atau password salah.";
            }
        }
    }
}

$googleUrl = $google->getAuthUrl();
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Login — Mealify</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">
  <div class="auth-wrap">
    <div class="auth-left"><img src="assets/img/logo.jpg" alt="logo"></div>
    <div class="auth-right">
      <div class="card">
        <h1>Welcome Back</h1>
        <p class="muted">Login to continue your journey</p>

        <?php if($errors): ?>
            <div class="alert"><?= implode("<br>", array_map('htmlspecialchars',$errors)) ?></div>
        <?php endif; ?>

        <form method="post">
          <label>Email</label>
          <input type="email" name="email" placeholder="Enter your email">
          <label>Password</label>
          <input type="password" name="password" placeholder="Enter your password">
          <p><a href="forgot-password.php" class="link">Forgot Password?</a></p>
          <button class="btn" type="submit">Login</button>
        </form>

        <p style="text-align:center;margin:10px 0">or</p>
        <a class="btn-google" href="<?= htmlspecialchars($googleUrl) ?>">Login with Google</a>

        <p class="small">Don't have an account? <a href="register.php">Register</a></p>
      </div>
    </div>
  </div>
</body>
</html>
