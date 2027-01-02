<?php require 'includes/config.php';
require 'includes/layout.php';
$p = auth();
$m = '';
if ($_POST) {
  if (isset($_POST['del'])) {
    if (q('SELECT 1 FROM appointments WHERE child_id=?', [post('del')])->fetch_assoc()) $m = 'A child with appointment records cannot be removed.';
    else q('DELETE FROM children WHERE id=? AND user_id=?', [post('del'), $p]);
  } else {
    $n = post('name');
    $d = post('date_of_birth');
    $g = post('gender');
    if (!$n || !validDate($d) || $d > date('Y-m-d') || !in_array($g, ['Male', 'Female', 'Other'])) $m = 'Check the name, birth date and gender.';
    else {
      q('INSERT INTO children(user_id,name,date_of_birth,gender) VALUES(?,?,?,?)', [$p, $n, $d, $g]);
      $m = 'Child added.';
    }
  }
}
head('My Children', $m); ?>
<form method="post" class="card">
  <h2>Add child</h2><?= token() ?>Name<input name="name" required>Date of birth<input type="date" name="date_of_birth" max="<?= date('Y-m-d') ?>" required>Gender<select name="gender">
    <option>Female</option>
    <option>Male</option>
    <option>Other</option>
  </select><button>Add child</button>
</form>
<div class="card">
  <table>
    <tr>
      <th>Name
      <th>Born
      <th>Gender
      <th>
    </tr>
    <?php foreach (q('SELECT * FROM children WHERE user_id=?', [$p]) as $c): ?>
      <tr>
        <td><?= e($c['name']) ?>
        <td><?= e($c['date_of_birth']) ?>
        <td><?= e($c['gender']) ?>
        <td><a href="schedule.php?child=<?= $c['id'] ?>">Schedule</a>
          <form method="post" style="display:inline"><?= token() ?><button name="del" value="<?= $c['id'] ?>">Remove</button></form>
        <?php endforeach; ?>
  </table>
</div>
<?php foot();
