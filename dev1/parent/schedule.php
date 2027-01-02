<?php require 'includes/config.php';
require 'includes/layout.php';
$p = auth();
$kids = q('SELECT * FROM children WHERE user_id=?', [$p])->fetch_all(MYSQLI_ASSOC);
head('Vaccination Schedule');
if (!$kids) echo '<p>Add a child first. <a href="children.php">Add child</a></p>';
foreach ($kids as $c) {
  if (!empty($_GET['child']) && $_GET['child'] != $c['id']) continue;
  echo '<div class="card"><h2>' . e($c['name']) . '</h2><table><tr><th>Vaccine<th>Dose<th>Age<th>Due date<th>Status</tr>';
  foreach (q("SELECT v.*,(SELECT COUNT(*) FROM appointments a WHERE a.vaccine_id=v.id AND a.child_id=? AND a.status='Completed') done FROM vaccines v ORDER BY v.id", [$c['id']]) as $v) {
    if ($v['girls_only'] && $c['gender'] !== 'Female') continue;
    $due = (new DateTime($c['date_of_birth']))->modify($v['due_after']);
    $st = $v['done'] ? 'Completed' : ($due < new DateTime('today') ? 'Overdue / not recorded' : 'Upcoming');
    echo '<tr><td>' . e($v['name']) . '<td>' . e($v['dose_number']) . '<td>' . e($v['recommended_age']) . '<td>' . $due->format('Y-m-d') . "<td>$st";
  }
  echo '</table></div>';
}
foot();
