<?php require 'includes/config.php'; require 'includes/layout.php'; auth(); $s=trim($_GET['s']??''); head('Find Ward'); $l="%$s%"; ?>
<form class="card">Ward name or address<input name="s" value="<?=e($s)?>"><button>Search</button></form>
<div class="card"><table><tr><th>Ward<th>Address<th>Phone<th></tr>
<?php foreach(q('SELECT * FROM wards WHERE name LIKE ? OR address LIKE ?',[$l,$l]) as $w)
 echo '<tr><td>'.e($w['name']).'<td>'.e($w['address']).'<td>'.e($w['phone']).'<td><a href="book.php?ward='.$w['id'].'">Book</a>'; ?></table></div>
<?php foot();
