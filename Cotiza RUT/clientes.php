<?php
// clientes.php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header("Location: auth/login.php");
    exit;
}
require_once 'config/conexion.php';

// Procesar Formulario de Guardar / Actualizar
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['accion'])) {
    $rut = $_POST['rut'];
    $nombre = $_POST['nombre'];
    $giro = $_POST['giro'];
    $direccion = $_POST['direccion'];
    $email = $_POST['email'];
    $telefono = $_POST['telefono'];
    $contacto_nombre = $_POST['contacto_nombre'];

    if ($_POST['accion'] == 'guardar') {
        $sql = "INSERT INTO clientes (rut, nombre, giro, direccion, email, telefono, contacto_nombre) VALUES (?, ?, ?, ?, ?, ?, ?)";
        if ($stmt = $conexion->prepare($sql)) {
            $stmt->bind_param("sssssss", $rut, $nombre, $giro, $direccion, $email, $telefono, $contacto_nombre);
            $stmt->execute();
            $stmt->close();
            header("Location: clientes.php?msg=creado");
            exit;
        }
    } elseif ($_POST['accion'] == 'editar') {
        $id = intval($_POST['id']);
        $sql = "UPDATE clientes SET rut=?, nombre=?, giro=?, direccion=?, email=?, telefono=?, contacto_nombre=? WHERE id=?";
        if ($stmt = $conexion->prepare($sql)) {
            $stmt->bind_param("sssssssi", $rut, $nombre, $giro, $direccion, $email, $telefono, $contacto_nombre, $id);
            $stmt->execute();
            $stmt->close();
            header("Location: clientes.php?msg=editado");
            exit;
        }
    }
}

// Procesar Eliminar
if (isset($_GET['eliminar']) && is_numeric($_GET['eliminar'])) {
    $id = intval($_GET['eliminar']);
    $sql = "DELETE FROM clientes WHERE id=?";
    if ($stmt = $conexion->prepare($sql)) {
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        header("Location: clientes.php?msg=eliminado");
        exit;
    }
}

// Obtener Lista
$clientes = [];
$sql = "SELECT * FROM clientes ORDER BY nombre ASC";
$result = $conexion->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $clientes[] = $row;
    }
}
$conexion->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Clientes Frecuentes</title>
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
                        <li><a class="dropdown-item active" href="clientes.php">👥 Clientes</a></li>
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
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4>👥 Gestión de Clientes</h4>
        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalCliente" onclick="nuevoCliente()">➕ Nuevo Cliente</button>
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
                        <th>RUT</th>
                        <th>Nombre / Razón Social</th>
                        <th>Direccion</th>
                        <th>Teléfono</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($clientes as $c): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($c['rut']); ?></td>
                        <td>
                            <?php echo htmlspecialchars($c['nombre']); ?><br>
                            <small class="text-muted"><?php echo htmlspecialchars($c['email']); ?></small>
                        </td>
                        <td><?php echo htmlspecialchars($c['direccion']); ?></td>
                        <td><?php echo htmlspecialchars($c['telefono']); ?></td>
                        <td>
                            <button class="btn btn-sm btn-primary" onclick="editarCliente(<?php echo htmlspecialchars(json_encode($c)); ?>)">✏️</button>
                            <a href="clientes.php?eliminar=<?php echo $c['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('¿Eliminar cliente?');">🗑️</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(empty($clientes)): ?>
                    <tr><td colspan="5" class="text-center">No hay clientes registrados.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Cliente -->
<div class="modal fade" id="modalCliente" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="clientes.php" method="POST">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Nuevo Cliente</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="accion" id="accion" value="guardar">
                    <input type="hidden" name="id" id="cliente_id" value="">
                    
                    <div class="mb-4 text-center">
                        <label class="form-label d-block text-muted small mb-2">Tipo de Cliente</label>
                        <div class="btn-group" role="group">
                            <input type="radio" class="btn-check" name="tipo_cliente" id="btn_cli_natural" value="Persona Natural" autocomplete="off" checked>
                            <label class="btn btn-outline-primary" for="btn_cli_natural">👤 Persona Natural</label>

                            <input type="radio" class="btn-check" name="tipo_cliente" id="btn_cli_empresa" value="Empresa" autocomplete="off">
                            <label class="btn btn-outline-primary" for="btn_cli_empresa">🏢 Empresa</label>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">RUT</label>
                            <input type="text" name="rut" id="cliente_rut" class="form-control" maxlength="12" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label" id="label_cliente_nombre">Nombre Completo</label>
                            <input type="text" name="nombre" id="cliente_nombre" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-3 d-none" id="div_cliente_giro">
                        <label class="form-label">Giro Comercial</label>
                        <input type="text" name="giro" id="cliente_giro" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Dirección</label>
                        <input type="text" name="direccion" id="cliente_direccion" class="form-control">
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" id="cliente_email" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Teléfono</label>
                            <input type="text" name="telefono" id="cliente_telefono" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Nombre Contacto</label>
                            <input type="text" name="contacto_nombre" id="cliente_contacto" class="form-control">
                        </div>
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
    const modalCliente = new bootstrap.Modal(document.getElementById('modalCliente'));
    
    // === LÓGICA DE TIPO DE CLIENTE ===
    const btnCliNatural = document.getElementById('btn_cli_natural');
    const btnCliEmpresa = document.getElementById('btn_cli_empresa');
    const labelClienteNombre = document.getElementById('label_cliente_nombre');
    const divClienteGiro = document.getElementById('div_cliente_giro');
    const inputClienteGiro = document.getElementById('cliente_giro');

    function alternarTipoClienteModal() {
        if (btnCliEmpresa.checked) {
            labelClienteNombre.innerText = 'Razón Social';
            divClienteGiro.classList.remove('d-none');
            inputClienteGiro.setAttribute('required', 'required');
        } else {
            labelClienteNombre.innerText = 'Nombre Completo';
            divClienteGiro.classList.add('d-none');
            inputClienteGiro.removeAttribute('required');
            inputClienteGiro.value = ''; // Limpiar si es natural
        }
    }

    btnCliNatural.addEventListener('change', alternarTipoClienteModal);
    btnCliEmpresa.addEventListener('change', alternarTipoClienteModal);

    // === VALIDACIÓN ESTRICTA Y FORMATEO DE RUT ===
    const rutInput = document.getElementById('cliente_rut');
    
    rutInput.addEventListener('input', function(e) {
        let valorLimpio = this.value.replace(/[^0-9Kk]/g, '').toUpperCase();
        if (valorLimpio.length === 0) {
            this.value = '';
            this.classList.remove('is-valid', 'is-invalid');
            this.setCustomValidity('');
            return;
        }
        
        let rutFormateado = '';
        if (valorLimpio.length > 1) {
            let cuerpo = valorLimpio.slice(0, -1);
            let dvChar = valorLimpio.slice(-1);
            cuerpo = cuerpo.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
            rutFormateado = cuerpo + '-' + dvChar;
        } else {
            rutFormateado = valorLimpio;
        }
        this.value = rutFormateado;

        if (valorLimpio.length >= 8) {
            const cuerpo = valorLimpio.slice(0, -1);
            const dv = valorLimpio.slice(-1);
            let suma = 0;
            let multiplo = 2;
            for (let i = cuerpo.length - 1; i >= 0; i--) {
                suma += parseInt(cuerpo.charAt(i)) * multiplo;
                multiplo = multiplo < 7 ? multiplo + 1 : 2;
            }
            const dvEsperado = 11 - (suma % 11);
            let dvCalculado = (dvEsperado === 11) ? '0' : (dvEsperado === 10) ? 'K' : dvEsperado.toString();
            
            if (dvCalculado === dv) {
                this.classList.remove('is-invalid');
                this.classList.add('is-valid');
                this.setCustomValidity(''); 
            } else {
                this.classList.remove('is-valid');
                this.classList.add('is-invalid');
                this.setCustomValidity('Inválido');
            }
        } else {
            this.classList.remove('is-valid');
            this.classList.add('is-invalid');
            this.setCustomValidity('Inválido');
        }
    });

    function nuevoCliente() {
        document.getElementById('modalTitle').innerText = 'Nuevo Cliente';
        document.getElementById('accion').value = 'guardar';
        document.getElementById('cliente_id').value = '';
        document.getElementById('cliente_rut').value = '';
        document.getElementById('cliente_nombre').value = '';
        document.getElementById('cliente_giro').value = '';
        document.getElementById('cliente_direccion').value = '';
        document.getElementById('cliente_email').value = '';
        document.getElementById('cliente_telefono').value = '';
        document.getElementById('cliente_contacto').value = '';
        
        btnCliNatural.checked = true;
        alternarTipoClienteModal();
        rutInput.classList.remove('is-valid', 'is-invalid');
    }
    function editarCliente(c) {
        document.getElementById('modalTitle').innerText = 'Editar Cliente';
        document.getElementById('accion').value = 'editar';
        document.getElementById('cliente_id').value = c.id;
        document.getElementById('cliente_rut').value = c.rut;
        document.getElementById('cliente_nombre').value = c.nombre;
        document.getElementById('cliente_giro').value = c.giro;
        document.getElementById('cliente_direccion').value = c.direccion;
        document.getElementById('cliente_email').value = c.email;
        document.getElementById('cliente_telefono').value = c.telefono;
        document.getElementById('cliente_contacto').value = c.contacto_nombre;
        
        if (c.giro && c.giro.trim() !== '') {
            btnCliEmpresa.checked = true;
        } else {
            btnCliNatural.checked = true;
        }
        alternarTipoClienteModal();
        rutInput.classList.remove('is-invalid');
        rutInput.classList.add('is-valid');
        
        modalCliente.show();
    }
</script>
</body>
</html>

