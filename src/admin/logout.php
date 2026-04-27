<?php
session_start();

// Uništi sesiju
$_SESSION = array();

// Uništi session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Konačno uništi sesiju
session_destroy();

// Relativni redirect na login
header('Location: login.php');
exit;