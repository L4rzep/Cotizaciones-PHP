<?php
// conexion.php
// Archivo encargado de establecer la conexión con la base de datos MySQL
// Utiliza la clase mysqli orientada a objetos y maneja errores elegantemente.

$host = 'localhost';
$user = 'root'; // Usuario por defecto en entornos locales (XAMPP, WAMP, etc.)
$password = ''; // Contraseña por defecto (usualmente vacía en entornos locales)
$database = 'cotizaciones';

// Habilitar el reporte de errores de mysqli para usar try/catch
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    // Instanciar la clase mysqli para conectar a la DB
    $conexion = new mysqli($host, $user, $password, $database);
    
    // Establecer el conjunto de caracteres UTF-8 para tildes y eñes
    $conexion->set_charset("utf8mb4");
    
} catch (mysqli_sql_exception $e) {
    // Si la conexión falla, capturamos el error y mostramos un mensaje amigable
    die("<div style='color: red; padding: 20px; font-family: sans-serif;'>
            <strong>Error de Conexión:</strong> No se pudo conectar a la base de datos.<br>
            Asegúrate de haber importado el archivo <kbd>db.sql</kbd> y que tu servidor MySQL esté encendido.<br>
            <em>Detalle técnico: " . $e->getMessage() . "</em>
         </div>");
}
?>
