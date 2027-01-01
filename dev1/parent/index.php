<?php require 'includes/config.php';
require 'includes/layout.php';
if (empty($_SESSION['pid'])) {
    head('Welcome to ImmuniCare'); ?>
    <div class="card">
        <h2>Child vaccination made simple</h2>
        <p>Add your child, check the vaccination schedule, find your ward and book an appointment.</p>
        <a class="btn" href="login.php">Sign in</a> <a href="register.php">Create account</a>
    </div>
<?php foot();
    exit;
}
$p = auth();
head('Parent Dashboard'); ?>
<div class="cards"><?php foreach (
                        [
                            'Children' => 'SELECT COUNT(*) FROM children WHERE parent_id=?',
                            'Pending appointments' => "SELECT COUNT(*) FROM appointments a JOIN children c ON c.id=a.child_id WHERE c.parent_id=? AND a.status='Pending'",
                            'Doses received' => "SELECT COUNT(*) FROM appointments a JOIN children c ON c.id=a.child_id WHERE c.parent_id=? AND a.status='Completed'"
                        ] as $l => $s
                    )
                        echo "<div class='card'>$l<div class='big'>" . q($s, [$p])->fetch_row()[0] . '</div></div>'; ?></div>
<a class="btn" href="children.php">Add child</a>
<?php foot();
