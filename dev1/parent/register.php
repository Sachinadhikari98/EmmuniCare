<?php require 'includes/config.php';
require 'includes/layout.php';
$m = '';
if ($_POST) {
  $n = post('name');
  $em = post('email');
  $ph = post('phone');
  $pw = $_POST['password'] ?? '';
  if (!$n || !filter_var($em, FILTER_VALIDATE_EMAIL) || !preg_match('/^9\d{9}$/', $ph) || strlen($pw) < 8) $m = 'Enter a name, valid email, 10-digit mobile number and a password of 8+ characters.';
  elseif (q('SELECT id FROM parents WHERE email=?', [$em])->fetch_assoc()) $m = 'That email is already registered.';
  else {
    q('INSERT INTO parents(name,email,phone,password) VALUES(?,?,?,?)', [$n, $em, $ph, password_hash($pw, PASSWORD_DEFAULT)]);
    go('login.php?ok=1');
  }
}
head('Create account', $m); ?>
<form method="post" class="card"><?= token() ?>Full name<input name="name" required>Email<input type="email" name="email" required>Mobile<input name="phone" required>Password<input type="password" name="password" minlength="8" required><button>Register</button> <a href="login.php">Sign in</a></form>
<?php foot();
