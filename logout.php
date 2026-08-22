<?php
// Start the session
session_start();

// Unset all session variables
$_SESSION = [];

// Destroy the session cookie
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}

// Destroy the session data
session_destroy();

// Redirect to the general entry point (e.g., the login page or index)
// Assuming your login page is at ../login.php or ../index.html
header('Location: index.html'); 
exit;
?>