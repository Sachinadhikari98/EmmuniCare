
<?php
session_start();

// Remove all session variables
$_SESSION = array();

// Destroy the session
session_destroy();

// Return to admin login
header("Location: login.php");
exit;
?>
