<?php
session_start();

// ------------------------------
// CLEAR ALL SESSION VARIABLES
// ------------------------------
$_SESSION = [];

// ------------------------------
// DELETE SESSION COOKIE
// ------------------------------
if (ini_get("session.use_cookies")) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// ------------------------------
// DESTROY SESSION COMPLETELY
// ------------------------------
session_destroy();

// ------------------------------
// REDIRECT TO HOME PAGE
// ------------------------------
header("Location: index.php");
exit;
