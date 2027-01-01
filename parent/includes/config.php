<?php
session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli('localhost','root','','immunicare_parent');  // change database name here
$db->set_charset('utf8mb4');
function q($sql,$p=[]){
  global $db;
  $s=$db->prepare($sql);
  if($p) $s->bind_param(str_repeat('s',count($p)),...$p);
  $s->execute();
  return $s->get_result();
}
function e($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function go($u){header("Location: $u");exit;}
function auth(){if(empty($_SESSION['pid']))go('login.php');return $_SESSION['pid'];}
$_SESSION['t'] ??= bin2hex(random_bytes(16));
function token(){return '<input type="hidden" name="t" value="'.$_SESSION['t'].'">';}
if($_SERVER['REQUEST_METHOD']==='POST' && !hash_equals($_SESSION['t'],$_POST['t']??''))die('Session expired. Go back and reload.');
function post($k){return trim($_POST[$k]??'');}
function validDate($d){$x=DateTime::createFromFormat('Y-m-d',$d);return $x && $x->format('Y-m-d')===$d;}
