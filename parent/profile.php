<?php require 'includes/config.php';
require 'includes/layout.php';
$p = auth();
$m = '';
if ($_POST) {
  if (!post('name') || !preg_match('/^9\d{9}$/', post('phone'))) $m = 'Enter a name and 10-digit mobile number.';
  else {
    q('UPDATE parents SET name=?,phone=? WHERE id=?', [post('name'), post('phone'), $p]);
    $m = 'Profile saved.';
  }
}
$u = q('SELECT * FROM parents WHERE id=?', [$p])->fetch_assoc();
head('My Profile', $m); ?>
<form method="post" class="card"><?= token() ?>Name<input name="name" value="<?= e($u['name']) ?>">Email<input value="<?= e($u['email']) ?>" disabled>Mobile<input name="phone" value="<?= e($u['phone']) ?>"><button>Save profile</button></form>
<?php foot();
