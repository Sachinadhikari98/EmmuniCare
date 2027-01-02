<?php require 'includes/config.php';
require 'includes/layout.php';
$p = auth();
$m = '';
if ($_POST) {
  if (isset($_POST['cancel'])) q("UPDATE appointments a JOIN children c ON c.id=a.child_id SET a.status='Cancelled' WHERE a.id=? AND c.user_id=? AND a.status='Pending'", [post('cancel'), $p]);
  else {
    $c = post('child');
    $v = post('vaccine');
    $w = post('ward');
    $d = post('date');
    $kid = q('SELECT * FROM children WHERE id=? AND user_id=?', [$c, $p])->fetch_assoc();
    $vac = q('SELECT * FROM vaccines WHERE id=?', [$v])->fetch_assoc();
    if (!$kid || !$vac || !q('SELECT 1 FROM wards WHERE id=?', [$w])->fetch_assoc() || !validDate($d) || $d < date('Y-m-d')) $m = 'Choose a child, vaccine, ward and a date from today.';
    elseif ($vac['girls_only'] && $kid['gender'] !== 'Female') $m = 'This vaccine is scheduled for girls only.';
    elseif ($d < (new DateTime($kid['date_of_birth']))->modify($vac['due_after'])->format('Y-m-d')) $m = 'That date is before the child reaches the recommended age.';
    elseif (q("SELECT 1 FROM appointments WHERE child_id=? AND vaccine_id=? AND status IN('Pending','Approved','Completed')", [$c, $v])->fetch_assoc()) $m = 'This dose is already booked or completed.';
    else {
      q('INSERT INTO appointments(user_id,child_id,ward_id,vaccine_id,appointment_date) VALUES(?,?,?,?,?)', [$p, $c, $w, $v, $d]);
      $m = 'Appointment requested.';
    }
  }
}
function options($name, $rows)
{
  echo ucfirst($name) . "<select name='$name' required>";
  foreach ($rows as $r) echo "<option value='{$r['id']}'" . (($_GET[$name] ?? '') == $r['id'] ? ' selected' : '') . '>' . e($r['label']) . '</option>';
  echo '</select>';
}
head('Appointments', $m); ?>
<form method="post" class="card">
  <h2>Book appointment</h2><?= token() ?>
  <?php options('child', q('SELECT id,name label FROM children WHERE user_id=?', [$p]));
  options('vaccine', q("SELECT id,CONCAT(name,' — dose ',dose_number) label FROM vaccines ORDER BY id"));
  options('ward', q('SELECT id,name label FROM wards')); ?>
  Date<input type="date" name="date" min="<?= date('Y-m-d') ?>" required><button>Book appointment</button>
</form>
<div class="card">
  <table>
    <tr>
      <th>Date
      <th>Child
      <th>Vaccine
      <th>Ward
      <th>Status
      <th>
    </tr>
    <?php foreach (q('SELECT a.*,c.name child,v.name vaccine,w.name ward FROM appointments a JOIN children c ON c.id=a.child_id JOIN vaccines v ON v.id=a.vaccine_id JOIN wards w ON w.id=a.ward_id WHERE c.user_id=? ORDER BY appointment_date DESC', [$p]) as $a): ?>
      <tr>
        <td><?= e($a['appointment_date']) ?>
        <td><?= e($a['child']) ?>
        <td><?= e($a['vaccine']) ?>
        <td><?= e($a['ward']) ?>
        <td><?= e($a['status']) ?>
        <td>
          <?php if ($a['status'] === 'Pending'): ?><form method="post"><?= token() ?><button name="cancel" value="<?= $a['id'] ?>">Cancel</button></form><?php endif;
                                                                                                                                              endforeach; ?>
  </table>
</div>
<?php foot();
