<?php
// buscar.php
// Pantalla para buscar cotizaciones por RUT usando operador LIKE

// Protección de la ruta con Sesiones
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header("Location: auth/login.php");
    exit;
}

require_once 'config/conexion.php';

// --- NUEVA LÓGICA: ELIMINAR COTIZACIÓN ---
if (isset($_GET['eliminar']) && is_numeric($_GET['eliminar'])) {
    $id_eliminar = intval($_GET['eliminar']);
    $sql_del = "DELETE FROM cotizaciones WHERE id = ?";
    if ($stmt_del = $conexion->prepare($sql_del)) {
        $stmt_del->bind_param("i", $id_eliminar);
        $stmt_del->execute();
        $stmt_del->close();
    }
    // Redirigir para limpiar la URL y mostrar alerta
    header("Location: buscar.php?eliminado=1");
}

// --- ACTUALIZAR ESTADO DE COTIZACIÓN ---
if (isset($_GET['cambiar_estado']) && is_numeric($_GET['cambiar_estado']) && isset($_GET['nuevo_estado'])) {
    $id_estado = intval($_GET['cambiar_estado']);
    $nuevo_est = $_GET['nuevo_estado'];
    // Validar el enum
    if (in_array($nuevo_est, ['Pendiente', 'Aceptada', 'Rechazada'])) {
        $sql_upd = "UPDATE cotizaciones SET estado = ? WHERE id = ?";
        if ($stmt_upd = $conexion->prepare($sql_upd)) {
            $stmt_upd->bind_param("si", $nuevo_est, $id_estado);
            $stmt_upd->execute();
            $stmt_upd->close();
        }
    }
    header("Location: buscar.php?actualizado=1");
    exit;
}

// Inicializamos arreglo de resultados
$resultados = [];
$busqueda = "";

if (isset($_GET['rut_busqueda']) && !empty(trim($_GET['rut_busqueda']))) {
    $busqueda = trim($_GET['rut_busqueda']);
    
    // Usamos LIKE para encontrar RUTs similares o exactos
    $sql = "SELECT id, numero_cotizacion, rut_cliente, nombre_cliente, total, fecha, estado 
            FROM cotizaciones 
            WHERE rut_cliente LIKE ?
            ORDER BY fecha DESC";
            
    if ($stmt = $conexion->prepare($sql)) {
        // Concatenamos comodines % para que la búsqueda sea flexible
        $param_busqueda = "%" . $busqueda . "%";
        $stmt->bind_param("s", $param_busqueda);
        $stmt->execute();
        
        $result = $stmt->get_result();
        while ($fila = $result->fetch_assoc()) {
            $resultados[] = $fila;
        }
        $stmt->close();
    }
} else {
    // Si no hay búsqueda, mostramos los últimos 10 registros
    $sql = "SELECT id, numero_cotizacion, rut_cliente, nombre_cliente, total, fecha, estado 
            FROM cotizaciones 
            ORDER BY fecha DESC LIMIT 10";
    $result = $conexion->query($sql);
    
    if($result) {
        while ($fila = $result->fetch_assoc()) {
            $resultados[] = $fila;
        }
    }
}

$conexion->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buscar Cotización</title>
    <link rel="icon" href="Logo.png" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Script Tema UI -->
    <script src="assets/theme.js"></script>
    <style>
        .card { border-radius: 12px; border: none; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        /* Efecto hover personalizado amarillo */
        .table-hover tbody tr:hover td { background-color: #fff3cd !important; transition: background-color 0.2s; }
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
                <li class="nav-item"><a class="nav-link" href="index.php">Nueva Cotización</a></li>
                <li class="nav-item"><a class="nav-link active" href="buscar.php">Buscar y Ver</a></li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">Mantenedores</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="clientes.php">👥 Clientes</a></li>
                        <li><a class="dropdown-item" href="inventario.php">📦 Inventario</a></li>
                        <li><a class="dropdown-item" href="configuracion.php">⚙️ Empresa</a></li>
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
    
    <!-- Alertas -->
    <?php if(isset($_GET['eliminado'])): ?>
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            🗑️ La cotización de prueba ha sido eliminada correctamente.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if(isset($_GET['actualizado'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            ✅ Estado comercial actualizado.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="card p-4 mb-4">
        <form action="buscar.php" method="GET" class="row gx-3 gy-2 align-items-center">
            <div class="col-sm-9">
                <label class="visually-hidden" for="rut_busqueda">RUT Cliente</label>
                <input type="text" class="form-control form-control-lg" id="rut_busqueda" name="rut_busqueda" placeholder="Buscar por RUT Cliente..." value="<?php echo htmlspecialchars($busqueda); ?>">
            </div>
            <div class="col-sm-3">
                <button type="submit" class="btn btn-primary btn-lg w-100">🔍 Buscar</button>
            </div>
        </form>
    </div>

    <div class="card p-4">
        <h5 class="mb-3">
            <?php echo !empty($busqueda) ? "Resultados para: " . htmlspecialchars($busqueda) : "Últimas Cotizaciones"; ?>
        </h5>
        
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>N° Doc.</th>
                        <th>RUT</th>
                        <th>Cliente</th>
                        <th>Fecha</th>
                        <th>Total</th>
                        <th>Estado</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($resultados) > 0): ?>
                        <?php foreach($resultados as $row): ?>
                        <tr>
                            <td><span class="badge bg-secondary"><?php echo 'COT-' . str_pad($row['id'], 3, '0', STR_PAD_LEFT); ?></span></td>
                            <td><?php echo htmlspecialchars($row['rut_cliente']); ?></td>
                            <td><?php echo htmlspecialchars($row['nombre_cliente']); ?></td>
                            <td><?php echo date('d-m-Y H:i', strtotime($row['fecha'])); ?></td>
                            <td>$<?php echo number_format($row['total'], 0, ',', '.'); ?></td>
                            <td>
                                <?php 
                                    $est = $row['estado'] ?? 'Pendiente';
                                    $colorClass = 'badge bg-secondary';
                                    if ($est == 'Pendiente') $colorClass = 'badge bg-warning text-dark';
                                    if ($est == 'Aceptada') $colorClass = 'badge bg-success';
                                    if ($est == 'Rechazada') $colorClass = 'badge bg-danger';
                                ?>
                                <span class="<?php echo $colorClass; ?> dropdown-toggle" style="cursor: pointer;" data-bs-toggle="dropdown" aria-expanded="false">
                                    <?php echo htmlspecialchars($est); ?>
                                </span>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                    <li><h6 class="dropdown-header">Cambiar Estado</h6></li>
                                    <li><a class="dropdown-item" href="buscar.php?cambiar_estado=<?php echo $row['id']; ?>&nuevo_estado=Pendiente">🟡 En Proceso (Pendiente)</a></li>
                                    <li><a class="dropdown-item text-success" href="buscar.php?cambiar_estado=<?php echo $row['id']; ?>&nuevo_estado=Aceptada">✅ Venta Aprobada</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item text-danger" href="buscar.php?cambiar_estado=<?php echo $row['id']; ?>&nuevo_estado=Rechazada">❌ Negocio Perdido</a></li>
                                </ul>
                            </td>
                            <td>
                                <!-- Enlace hacia la vista de impresión, enviando el ID por URL -->
                                <a href="ver.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-info">📄 Ver Factura</a>
                                <!-- Botón de Eliminar con alerta de confirmación nativa JS -->
                                <a href="buscar.php?eliminar=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger ms-1" onclick="return confirm('¿Estás seguro de que deseas eliminar la cotización N° COT-<?php echo str_pad($row['id'], 3, '0', STR_PAD_LEFT); ?>? Esta acción no se puede deshacer.');">🗑️ Eliminar</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">No se encontraron cotizaciones registradas.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

