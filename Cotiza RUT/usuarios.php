<?php
// usuarios.php
// Mantenedor (CRUD) básico de usuarios protegido por sesión.

// 1. Protección de la ruta
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header("Location: auth/login.php");
    exit;
}

require_once 'config/conexion.php';

// --- LÓGICA: AGREGAR NUEVO USUARIO ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['accion']) && $_POST['accion'] == 'agregar') {
    $nombre = trim($_POST['nombre']);
    $email = trim($_POST['email']);
    $password_plana = $_POST['password'];
    
    // Verificamos que el email no exista previamente
    $check_sql = "SELECT id FROM usuarios WHERE email = ?";
    if ($check_stmt = $conexion->prepare($check_sql)) {
        $check_stmt->bind_param("s", $email);
        $check_stmt->execute();
        $check_stmt->store_result();
        
        if ($check_stmt->num_rows > 0) {
            $error = "El correo electrónico ya está registrado.";
        } else {
            /*
             ¿Cómo funciona password_hash()?
             Toma una contraseña en texto plano y aplica el algoritmo BCRYPT
             (recomendado por PHP) para generar un hash seguro de 60 caracteres.
             Genera un 'salt' aleatorio internamente, por lo que nunca habrá dos hashes iguales
             incluso si la contraseña es la misma.
            */
            $password_hash = password_hash($password_plana, PASSWORD_DEFAULT);
            
            $insert_sql = "INSERT INTO usuarios (nombre, email, password) VALUES (?, ?, ?)";
            if ($insert_stmt = $conexion->prepare($insert_sql)) {
                $insert_stmt->bind_param("sss", $nombre, $email, $password_hash);
                if ($insert_stmt->execute()) {
                    $exito = "Usuario agregado correctamente.";
                } else {
                    $error = "Error al agregar usuario: " . $conexion->error;
                }
                $insert_stmt->close();
            }
        }
        $check_stmt->close();
    }
}

// --- LÓGICA: ELIMINAR USUARIO ---
if (isset($_GET['eliminar']) && is_numeric($_GET['eliminar'])) {
    $id_eliminar = intval($_GET['eliminar']);
    
    // Evitar que el usuario se elimine a sí mismo
    if ($id_eliminar == $_SESSION['usuario_id']) {
        $error = "No puedes eliminar tu propio usuario actual.";
    } else {
        $del_sql = "DELETE FROM usuarios WHERE id = ?";
        if ($del_stmt = $conexion->prepare($del_sql)) {
            $del_stmt->bind_param("i", $id_eliminar);
            $del_stmt->execute();
            $del_stmt->close();
            header("Location: usuarios.php?eliminado=1");
            exit;
        }
    }
}

// Obtener lista de usuarios para la tabla
$usuarios = [];
$sql = "SELECT id, nombre, email, fecha_creacion FROM usuarios ORDER BY id DESC";
$result = $conexion->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $usuarios[] = $row;
    }
}
$conexion->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Usuarios</title>
    <link rel="icon" href="Logo.png" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Script Tema UI -->
    <script src="assets/theme.js"></script>
    <style>
        .card { border-radius: 12px; border: none; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .table-hover tbody tr:hover td { background-color: #f1f8ff !important; transition: background-color 0.2s; }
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
                <li class="nav-item"><a class="nav-link" href="buscar.php">Buscar y Ver</a></li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle active" href="#" role="button" data-bs-toggle="dropdown">Mantenedores</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="clientes.php">👥 Clientes</a></li>
                        <li><a class="dropdown-item" href="inventario.php">📦 Inventario</a></li>
                        <li><a class="dropdown-item" href="configuracion.php">⚙️ Empresa</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item active" href="usuarios.php">🔐 Usuarios Sist.</a></li>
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
    
    <!-- Alertas -->
    <?php if(isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            ❌ <?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if(isset($exito)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            ✅ <?php echo $exito; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if(isset($_GET['eliminado'])): ?>
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            🗑️ Usuario eliminado correctamente.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Formulario (Lado Izquierdo) -->
        <div class="col-md-4 mb-4">
            <div class="card p-4 h-100">
                <h5 class="mb-3 text-primary border-bottom pb-2">➕ Agregar Usuario</h5>
                <form action="usuarios.php" method="POST">
                    <input type="hidden" name="accion" value="agregar">
                    
                    <div class="mb-3">
                        <label class="form-label text-muted small">Nombre Completo</label>
                        <input type="text" name="nombre" class="form-control" required placeholder="Ej: Juan Pérez">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label text-muted small">Correo Electrónico</label>
                        <input type="email" name="email" class="form-control" required placeholder="correo@empresa.com">
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label text-muted small">Contraseña Segura</label>
                        <input type="password" name="password" class="form-control" required minlength="6" placeholder="Mínimo 6 caracteres">
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">Guardar Usuario</button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Tabla de Usuarios (Lado Derecho) -->
        <div class="col-md-8 mb-4">
            <div class="card p-4 h-100">
                <h5 class="mb-3 border-bottom pb-2">👥 Usuarios Registrados</h5>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Nombre</th>
                                <th>Email</th>
                                <th>Fecha Registro</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($usuarios as $user): ?>
                            <tr>
                                <td><?php echo $user['id']; ?></td>
                                <td class="fw-bold"><?php echo htmlspecialchars($user['nombre']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><?php echo date('d-m-Y', strtotime($user['fecha_creacion'])); ?></td>
                                <td>
                                    <?php if($user['id'] != $_SESSION['usuario_id']): ?>
                                        <a href="usuarios.php?eliminar=<?php echo $user['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('¿Seguro que deseas eliminar a <?php echo htmlspecialchars($user['nombre']); ?>?');">Eliminar</a>
                                    <?php else: ?>
                                        <span class="badge bg-success">En línea</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

