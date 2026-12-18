<!-- //
require_once 'config.php';
session_destroy();
header('Location: index.php');
exit;
?>

<?php
require_once 'config.php';

// Ambil informasi cookie session
$cookieParams = session_get_cookie_params();

// Hapus seluruh data session
session_unset();

// Hapus cookie session dari browser
setcookie(session_name(), '', [
    'expires' => time() - 42000,
    'path' => $cookieParams['path'],
    'domain' => $cookieParams['domain'],
    'secure' => $cookieParams['secure'],
    'httponly' => $cookieParams['httponly'],
    'samesite' => $cookieParams['samesite'] ?? 'Lax'
]);

// Hancurkan session
session_destroy();

// Kembali ke halaman login
header('Location: index.php');
exit;

?>

