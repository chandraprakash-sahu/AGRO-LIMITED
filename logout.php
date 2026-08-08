<?php
require_once 'config.php';

// Fully clear and destroy the session rather than unsetting a few keys,
// so nothing from this login (Google avatar, OTP state, etc.) lingers.
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"], $params["secure"], $params["httponly"]
    );
}
session_destroy();

// Redirect to home page
header("Location: index.php");
exit();
?>