<?php
// configuracion.php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header("Location: auth/login.php");
    exit;
}

require_once 'config/conexion.php';

// Manejar POST para actualizar configuración
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = 1; // Siempre editamos el ID 1 según los requerimientos
    $nombre = $_POST['nombre'];
    $rut = $_POST['rut'];
    $giro = $_POST['giro'];
    $direccion = $_POST['direccion'];
    $email = $_POST['email'];
    $sitio_web = $_POST['sitio_web'];
    $telefono = $_POST['telefono'];

    $sql = "UPDATE empresa SET nombre=?, rut=?, giro=?, direccion=?, email=?, sitio_web=?, telefono=? WHERE id=?";
    if ($stmt = $conexion->prepare($sql)) {
        $stmt->bind_param("sssssssi", $nombre, $rut, $giro, $direccion, $email, $sitio_web, $telefono, $id);
        if ($stmt->execute()) {
            $exito = "Configuración actualizada correctamente.";
        } else {
            $error = "Error al actualizar: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Obtener datos actuales
$empresa = null;
$sql = "SELECT * FROM empresa LIMIT 1";
$result = $conexion->query($sql);
if ($result && $result->num_rows > 0) {
    $empresa = $result->fetch_assoc();
} else {
    // Si la tabla estaba vacía (no se ha corrido el script SQL), evitamos errores en la vista
    $empresa = [
        'nombre' => '', 'rut' => '', 'giro' => '', 'direccion' => '', 'email' => '', 'sitio_web' => '', 'telefono' => ''
    ];
}
$conexion->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuración de Empresa</title>
    <link rel="icon" href="Logo.png" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="assets/theme.js"></script>
    <style>
        .card { border-radius: 12px; border: none; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">💸 Sistema de Cotizaciones</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="index.php">Nueva Cotización</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="buscar.php">Buscar y Ver</a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle active" href="#" role="button" data-bs-toggle="dropdown">Mantenedores</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="clientes.php">👥 Clientes</a></li>
                        <li><a class="dropdown-item" href="inventario.php">📦 Inventario</a></li>
                        <li><a class="dropdown-item active" href="configuracion.php">⚙️ Empresa</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="usuarios.php">🔐 Usuarios Sist.</a></li>
                    </ul>
                </li>
            </ul>
            <div class="d-flex align-items-center">
                <span class="text-white me-3 fw-bold">👋 Hola, <?php echo htmlspecialchars($_SESSION['usuario_nombre']); ?></span>
                <a href="auth/logout.php" class="btn btn-sm btn-danger shadow-sm">Cerrar Sesión</a>
                <button id="theme-toggle" class="btn btn-sm btn-outline-light ms-3">🌗 Tema</button>
            </div>
        </div>
    </div>
</nav>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <?php if(isset($exito)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    ✅ <?php echo htmlspecialchars($exito); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if(isset($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    ❌ <?php echo htmlspecialchars($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="card p-4">
                <h4 class="mb-4 text-center text-primary">⚙️ Configuración Mi Empresa</h4>
                <form action="configuracion.php" method="POST">
                    
                    <div class="row mb-3">
                        <div class="col-md-8">
                            <label class="form-label">Razón Social</label>
                            <input type="text" name="nombre" class="form-control" value="<?php echo htmlspecialchars($empresa['nombre']); ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">RUT Empresa</label>
                            <input type="text" name="rut" class="form-control" value="<?php echo htmlspecialchars($empresa['rut']); ?>" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Giro Comercial</label>
                        <input type="text" name="giro" class="form-control" value="<?php echo htmlspecialchars($empresa['giro']); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Dirección Comercial</label>
                        <input type="text" name="direccion" class="form-control" value="<?php echo htmlspecialchars($empresa['direccion']); ?>" required>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-4">
                            <label class="form-label">Email de Contacto</label>
                            <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($empresa['email']); ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Sitio Web</label>
                            <input type="text" name="sitio_web" class="form-control" value="<?php echo htmlspecialchars($empresa['sitio_web'] ?? ''); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Teléfono</label>
                            <input type="text" name="telefono" class="form-control" value="<?php echo htmlspecialchars($empresa['telefono']); ?>" required>
                        </div>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg">💾 Guardar Configuración</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

