<?php
// buscar_cliente_ajax.php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}
require_once '../config/conexion.php';

header('Content-Type: application/json');

if (isset($_GET['rut'])) {
    $rut = trim($_GET['rut']);
    $sql = "SELECT * FROM clientes WHERE rut = ? LIMIT 1";
    if ($stmt = $conexion->prepare($sql)) {
        $stmt->bind_param("s", $rut);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            echo json_encode(['encontrado' => true, 'cliente' => $row]);
        } else {
            echo json_encode(['encontrado' => false]);
        }
        $stmt->close();
    }
}
$conexion->close();
?>
