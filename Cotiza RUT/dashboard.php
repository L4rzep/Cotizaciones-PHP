<?php
// dashboard.php
// Panel Principal del Sistema / Landing Page Interna

session_start();
if (!isset($_SESSION['usuario_id'])) {
    header("Location: auth/login.php");
    exit;
}

require_once 'config/conexion.php';

// === CONSULTAS PARA EL DASHBOARD DE INICIO ===
$dash_pendientes = 0;
$dash_aceptadas = 0;
$dash_estrella = "N/A";

// Total Pendientes
$sql_pend = "SELECT SUM(total) as tot FROM cotizaciones WHERE estado = 'Pendiente'";
if ($res_pend = $conexion->query($sql_pend)) {
    $row = $res_pend->fetch_assoc();
    $dash_pendientes = floatval($row['tot']);
}

// Total Aceptadas
$sql_acep = "SELECT SUM(total) as tot FROM cotizaciones WHERE estado = 'Aceptada'";
if ($res_acep = $conexion->query($sql_acep)) {
    $row = $res_acep->fetch_assoc();
    $dash_aceptadas = floatval($row['tot']);
}

// Producto Estrella
$sql_top = "SELECT ci.producto, SUM(ci.cantidad) as total_vendido 
            FROM cotizaciones_items ci 
            JOIN cotizaciones c ON ci.cotizacion_id = c.id 
            WHERE c.estado = 'Aceptada' 
            GROUP BY ci.producto 
            ORDER BY total_vendido DESC LIMIT 1";
if ($res_top = $conexion->query($sql_top)) {
    if ($res_top->num_rows > 0) {
        $row = $res_top->fetch_assoc();
        $dash_estrella = $row['producto'];
    }
}

$conexion->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistema de Cotizaciones</title>
    <link rel="icon" href="Logo.png" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <script src="assets/theme.js"></script>
    <style>
        .welcome-banner {
            background: linear-gradient(135deg, #0d6efd 0%, #0dcaf0 100%);
            color: white;
            padding: 3rem 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .action-tile {
            transition: transform 0.2s, box-shadow 0.2s;
            border: none;
            border-radius: 12px;
            text-decoration: none;
            color: inherit;
            display: block;
        }
        .action-tile:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important;
            text-decoration: none;
            color: inherit;
        }
        .tile-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        .metric-card {
            border-radius: 12px;
            border: none;
        }
    </style>
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="dashboard.php">💸 Sistema de Cotizaciones</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="index.php">Nueva Cotización</a></li>
                <li class="nav-item"><a class="nav-link" href="buscar.php">Buscar y Ver</a></li>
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

<div class="container pb-5">

    <!-- Banner de Bienvenida -->
    <div class="welcome-banner text-center">
        <h1 class="fw-bold mb-3">¡Hola, <?php echo htmlspecialchars($_SESSION['usuario_nombre']); ?>! 👋</h1>
        <h4 class="fw-light">¿Qué vamos a hacer hoy? Selecciona una acción para comenzar.</h4>
    </div>

    <!-- Azulejos / Tiles de Acción Rápida -->
    <div class="row g-4 mb-5">
        <div class="col-md-3 col-sm-6">
            <a href="index.php" class="card action-tile h-100 p-4 text-center shadow-sm text-primary">
                <i class="bi bi-file-earmark-plus tile-icon"></i>
                <h5 class="fw-bold">Nueva Cotización</h5>
                <p class="text-muted small mb-0">Generar un documento</p>
            </a>
        </div>
        <div class="col-md-3 col-sm-6">
            <a href="buscar.php" class="card action-tile h-100 p-4 text-center shadow-sm text-success">
                <i class="bi bi-search tile-icon"></i>
                <h5 class="fw-bold">Historial / Buscar</h5>
                <p class="text-muted small mb-0">Rastrear ventas</p>
            </a>
        </div>
        <div class="col-md-3 col-sm-6">
            <a href="clientes.php" class="card action-tile h-100 p-4 text-center shadow-sm text-warning">
                <i class="bi bi-people tile-icon"></i>
                <h5 class="fw-bold">Clientes</h5>
                <p class="text-muted small mb-0">Directorio de empresas</p>
            </a>
        </div>
        <div class="col-md-3 col-sm-6">
            <a href="inventario.php" class="card action-tile h-100 p-4 text-center shadow-sm text-info">
                <i class="bi bi-box-seam tile-icon"></i>
                <h5 class="fw-bold">Inventario</h5>
                <p class="text-muted small mb-0">Gestión de productos</p>
            </a>
        </div>
    </div>

    <!-- Resumen de Métricas (Procedentes de la Fase 10) -->
    <h4 class="text-muted border-bottom pb-2 mb-4"><i class="bi bi-graph-up-arrow"></i> Resumen de Operaciones</h4>
    
    <div class="row text-center mb-4 g-3">
        <div class="col-md-4">
            <div class="card metric-card bg-warning text-dark h-100 p-4 shadow-sm">
                <div class="card-body p-0">
                    <h6 class="card-title text-uppercase mb-3"><i class="bi bi-hourglass-split"></i> Total Pendientes</h6>
                    <h2 class="mb-0 fw-bold">$ <?php echo number_format($dash_pendientes, 0, ',', '.'); ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card metric-card bg-success text-white h-100 p-4 shadow-sm">
                <div class="card-body p-0">
                    <h6 class="card-title text-uppercase mb-3"><i class="bi bi-check-circle-fill"></i> Ventas Cerradas</h6>
                    <h2 class="mb-0 fw-bold">$ <?php echo number_format($dash_aceptadas, 0, ',', '.'); ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card metric-card bg-primary text-white h-100 p-4 shadow-sm">
                <div class="card-body p-0">
                    <h6 class="card-title text-uppercase mb-3"><i class="bi bi-star-fill text-warning"></i> Prod. Estrella</h6>
                    <h4 class="mb-0 fw-bold mt-2"><?php echo htmlspecialchars(mb_strimwidth($dash_estrella, 0, 25, '...')); ?></h4>
                </div>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

