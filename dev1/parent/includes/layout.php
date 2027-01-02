<?php
function head($title,$msg=''){
  $in=!empty($_SESSION['pid']); ?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=e($title)?> — ImmuniCare</title>
<link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;600&family=Plus+Jakarta+Sans:wght@700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css"></head><body class="<?=$in?'app':'guest'?>">
<?php if($in): ?><aside><div class="brand"><b>+</b><span>ImmuniCare<small>Parent Portal</small></span></div><nav>
<?php foreach(['index'=>'Overview','children'=>'My Children','schedule'=>'Vaccination Schedule','wards'=>'Find Ward','book'=>'Appointments','profile'=>'My Profile'] as $f=>$n)
 echo '<a href="'.$f.'.php"'.(basename($_SERVER['PHP_SELF'])==="$f.php"?' class="on"':'').">$n</a>"; ?>
</nav><a class="out" href="logout.php">Sign Out</a></aside><?php endif; ?>
<main><header><h1><?=e($title)?></h1><p>Ward Vaccination Portal · <?=date('F j, Y')?></p></header><div class="body">
<?php if($msg) echo '<p class="msg">'.e($msg).'</p>'; }
function foot(){echo '</div><footer>© '.date('Y').' ImmuniCare · Child Vaccination Management System</footer></main></body></html>';}
