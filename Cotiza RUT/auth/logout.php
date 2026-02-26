<?php
// logout.php
// Script para destruir la sesión activa y sacar al usuario de la aplicación.

session_start();

// Borramos todas las variables de sesión del arreglo
$_SESSION = array();

// Si se desea destruir la sesión completamente, también hay que borrar la cookie de sesión.
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Finalmente, destruimos la sesión en sí del lado del servidor.
session_destroy();

// Redirigimos al login con un mensaje de éxito.
header("Location: login.php?logout=1");
exit;
?>
