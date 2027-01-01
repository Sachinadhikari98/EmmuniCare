<?php require 'includes/config.php';
require 'includes/layout.php';
$m = isset($_GET['ok']) ? 'Account created. Sign in.' : '';
if ($_POST) {
  $u = q('SELECT * FROM parents WHERE email=?', [post('email')])->fetch_assoc();
  if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
    session_regenerate_id(true);
    $_SESSION['pid'] = $u['id'];
    go('index.php');
  }
  $m = 'Wrong email or password.';
}
head('Parent sign in', $m); ?>
<form method="post" class="card"><?= token() ?>Email<input type="email" name="email" required>Password<input type="password" name="password" required><button>Sign in</button> <a href="register.php">Create account</a></form>
<?php foot();
