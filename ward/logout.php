
<?php

// Start the session.
session_start();


// Clear all session data.
$_SESSION = [];


// Remove the session cookie.
if (ini_get("session.use_cookies")) {

    $cookieParams = session_get_cookie_params();

    setcookie(
        session_name(),
        "",
        time() - 42000,
        $cookieParams["path"],
        $cookieParams["domain"],
        $cookieParams["secure"],
        $cookieParams["httponly"]
    );

}


// Destroy the session.
session_destroy();


// Redirect to ward login.
header("Location: login.php");
exit;

?>
