<?php
// public/reset-password.php
require_once __DIR__ . "/../app/config/Database.php";
require_once __DIR__ . "/../app/controllers/PasswordController.php";

$db = (new Database())->connect();
$pc = new PasswordController($db);

$token = $_GET['token'] ?? null;
$valid = $token ? $pc->validateToken($token) : false;
$err = $msg = '';

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['token'] ?? '';
    $pass = $_POST['password'] ?? '';
    $pass2 = $_POST['password_confirm'] ?? '';
    if(!$pass || !$pass2) $err = "Isi semua field.";
    elseif($pass !== $pass2) $err = "Password tidak cocok.";
    else {
        $ok = $pc->resetPassword($token, $pass);
        if($ok) {
            $msg = "Password berhasil diubah. Silakan login.";
            header("Refresh: 1 ; login.php");
        } else {
            $err = "Token invalid, expired, atau akun tidak dapat direset.";
        }
    }
}
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Reset Password</title><link rel="stylesheet" href="assets/css/style.css"></head>
<body>
<div class="auth-wrap">
  <div class="auth-left"><img src="assets/img/logo.jpg" alt="logo"></div>
  <div class="auth-right">
    <div class="card">
      <h1>Reset Password</h1>
      <?php if($err): ?><div class="alert"><?= htmlspecialchars($err) ?></div><?php endif; ?>
      <?php if($msg): ?><div class="success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

      <?php if($valid): ?>
        <form method="post">
          <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
          <label>New Password</label>
          <input type="password" name="password">
          <label>Confirm Password</label>
          <input type="password" name="password_confirm">
          <button class="btn" type="submit">Reset Password</button>
        </form>
      <?php else: ?>
        <p>Token invalid atau sudah kadaluarsa.</p>
      <?php endif; ?>

      <p class="small"><a href="login.php">Back to Login</a></p>
    </div>
  </div>
</div>
</body>
</html>
