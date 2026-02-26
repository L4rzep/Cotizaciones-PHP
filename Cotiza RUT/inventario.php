<?php
// inventario.php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header("Location: auth/login.php");
    exit;
}
require_once 'config/conexion.php';

// Procesar Formulario de Guardar / Actualizar
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['accion'])) {
    $codigo = $_POST['codigo'];
    $nombre = $_POST['nombre'];
    $precio = floatval($_POST['precio']);

    if ($_POST['accion'] == 'guardar') {
        $sql = "INSERT INTO productos (codigo, nombre, precio) VALUES (?, ?, ?)";
        if ($stmt = $conexion->prepare($sql)) {
            $stmt->bind_param("ssd", $codigo, $nombre, $precio);
            $stmt->execute();
            $stmt->close();
            header("Location: inventario.php?msg=creado");
            exit;
        }
    } elseif ($_POST['accion'] == 'editar') {
        $id = intval($_POST['id']);
        $sql = "UPDATE productos SET codigo=?, nombre=?, precio=? WHERE id=?";
        if ($stmt = $conexion->prepare($sql)) {
            $stmt->bind_param("ssdi", $codigo, $nombre, $precio, $id);
            $stmt->execute();
            $stmt->close();
            header("Location: inventario.php?msg=editado");
            exit;
        }
    }
}

// Procesar Eliminar
if (isset($_GET['eliminar']) && is_numeric($_GET['eliminar'])) {
    $id = intval($_GET['eliminar']);
    $sql = "DELETE FROM productos WHERE id=?";
    if ($stmt = $conexion->prepare($sql)) {
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        header("Location: inventario.php?msg=eliminado");
        exit;
    }
}

// Obtener Lista de Productos Normal
$productos = [];
$sql = "SELECT * FROM productos ORDER BY nombre ASC";
$result = $conexion->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $productos[] = $row;
    }
}

// Analítica: Top 5 Productos más Cotizados (Aceptados)
$top_productos = [];
$sql_top = "SELECT ci.producto, SUM(ci.cantidad) as total_vendido 
            FROM cotizaciones_items ci 
            JOIN cotizaciones c ON ci.cotizacion_id = c.id 
            WHERE c.estado = 'Aceptada' 
            GROUP BY ci.producto 
            ORDER BY total_vendido DESC LIMIT 5";
$res_top = $conexion->query($sql_top);

$max_vendido = 0;
if ($res_top) {
    while ($row = $res_top->fetch_assoc()) {
        $top_productos[] = $row;
        if ($row['total_vendido'] > $max_vendido) {
            $max_vendido = $row['total_vendido'];
        }
    }
}

$conexion->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Inventario</title>
    <link rel="icon" href="Logo.png" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="assets/theme.js"></script>
    <style>.card { border-radius: 12px; border: none; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }</style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">💸 Sistema de Cotizaciones</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"></button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="index.php">Nueva Cotización</a></li>
                <li class="nav-item"><a class="nav-link" href="buscar.php">Buscar y Ver</a></li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle active" href="#" role="button" data-bs-toggle="dropdown">Mantenedores</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="clientes.php">👥 Clientes</a></li>
                        <li><a class="dropdown-item active" href="inventario.php">📦 Inventario</a></li>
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
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4>📦 Catálogo de Productos/Servicios</h4>
        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalProd" onclick="nuevoProd()">➕ Nuevo Producto</button>
    </div>

    <?php if(isset($_GET['msg'])): ?>
        <div class="alert alert-info alert-dismissible fade show">
            Operación realizada con éxito.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Cód.</th>
                        <th>Nombre / Descripción</th>
                        <th>Precio Ref. ($)</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($productos as $p): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($p['codigo']); ?></td>
                        <td><?php echo htmlspecialchars($p['nombre']); ?></td>
                        <td>$<?php echo number_format($p['precio'], 2); ?></td>
                        <td>
                            <button class="btn btn-sm btn-primary" onclick="editarProd(<?php echo htmlspecialchars(json_encode($p)); ?>)">✏️</button>
                            <a href="inventario.php?eliminar=<?php echo $p['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('¿Eliminar producto?');">🗑️</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(empty($productos)): ?>
                    <tr><td colspan="4" class="text-center">No hay productos registrados en el inventario.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- SECCIÓN DE REPORTES (ESTUDIO DE MERCADO) -->
    <div class="card mt-5 p-4 border-info">
        <h5 class="text-info border-bottom pb-2 mb-4"><i class="bi bi-bar-chart-fill"></i> Estudio de Mercado: Top 5 Productos Estrellas</h5>
        <?php if(empty($top_productos)): ?>
            <p class="text-muted text-center pt-3">Aún no hay suficientes cotizaciones en estado 'Aceptada' para generar un ranking comercial.</p>
        <?php else: ?>
            <div class="row">
                <div class="col-md-10 offset-md-1">
                    <?php 
                    $colores = ['bg-success', 'bg-primary', 'bg-info', 'bg-warning text-dark', 'bg-secondary'];
                    foreach($top_productos as $index => $top): 
                        // Calculamos porcentaje relativo al más vendido para la barra
                        $porcentaje = ($max_vendido > 0) ? ($top['total_vendido'] / $max_vendido) * 100 : 0;
                        $color = $colores[$index % count($colores)];
                    ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="fw-bold">#<?php echo $index + 1; ?> - <?php echo htmlspecialchars($top['producto']); ?></span>
                                <span class="badge bg-dark rounded-pill"><?php echo intval($top['total_vendido']); ?> unid.</span>
                            </div>
                            <div class="progress" style="height: 20px;">
                                <div class="progress-bar progress-bar-striped progress-bar-animated <?php echo $color; ?>" role="progressbar" style="width: <?php echo $porcentaje; ?>%;" aria-valuenow="<?php echo $porcentaje; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

</div>

<!-- Modal Producto -->
<div class="modal fade" id="modalProd" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="inventario.php" method="POST">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalProdTitle">Nuevo Producto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="accion" id="prod_accion" value="guardar">
                    <input type="hidden" name="id" id="prod_id" value="">
                    
                    <div class="mb-3">
                        <label class="form-label">Código SKU (Opcional)</label>
                        <input type="text" name="codigo" id="prod_codigo" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nombre del Producto o Servicio</label>
                        <input type="text" name="nombre" id="prod_nombre" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Precio Referencial ($)</label>
                        <input type="number" name="precio" id="prod_precio" class="form-control" min="0" step="0.01" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">💾 Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const modalProd = new bootstrap.Modal(document.getElementById('modalProd'));
    function nuevoProd() {
        document.getElementById('modalProdTitle').innerText = 'Nuevo Producto';
        document.getElementById('prod_accion').value = 'guardar';
        document.getElementById('prod_id').value = '';
        document.getElementById('prod_codigo').value = '';
        document.getElementById('prod_nombre').value = '';
        document.getElementById('prod_precio').value = '';
    }
    function editarProd(p) {
        document.getElementById('modalProdTitle').innerText = 'Editar Producto';
        document.getElementById('prod_accion').value = 'editar';
        document.getElementById('prod_id').value = p.id;
        document.getElementById('prod_codigo').value = p.codigo;
        document.getElementById('prod_nombre').value = p.nombre;
        document.getElementById('prod_precio').value = p.precio;
        modalProd.show();
    }
</script>
</body>
</html>

