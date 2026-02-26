<?php
// Protegiendo la ruta con Sesiones
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header("Location: auth/login.php");
    exit;
}
require_once 'config/conexion.php';

// Obtener catálogo de productos
$productosData = [];
$sql_prod = "SELECT codigo, nombre, precio FROM productos ORDER BY nombre ASC";
$res_prod = $conexion->query($sql_prod);
if ($res_prod) {
    while ($p = $res_prod->fetch_assoc()) {
        $productosData[] = $p;
    }
}

// Obtener catálogo de clientes
$clientesData = [];
$sql_cli = "SELECT * FROM clientes ORDER BY nombre ASC";
$res_cli = $conexion->query($sql_cli);
if ($res_cli) {
    while ($c = $res_cli->fetch_assoc()) {
        $clientesData[] = $c;
    }
}

// Obtener el próximo ID de cotización
$sql_max = "SELECT MAX(id) as max_id FROM cotizaciones";
$res_max = $conexion->query($sql_max);
$max_id = 0;
if ($res_max && $row = $res_max->fetch_assoc()) {
    $max_id = intval($row['max_id']);
}
$next_id = $max_id + 1;
$next_cotizacion = 'COT-' . str_pad($next_id, 3, '0', STR_PAD_LEFT);

$conexion->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nueva Cotización</title>
    <link rel="icon" href="Logo.png" type="image/png">
    <!-- Incluimos Bootstrap 5 desde su CDN oficial para un diseño limpio y moderno -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <!-- Script Tema UI -->
    <script src="assets/theme.js"></script>
    <style>
        .card { border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); border: none; }
        .navbar-brand { font-weight: bold; }
    </style>
</head>
<body class="bg-light">

<!-- Navbar responsiva y profesional -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">💸 Sistema de Cotizaciones</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link active" href="index.php">Nueva Cotización</a></li>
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

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            
            <?php if(isset($_GET['exito'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    ✅ La cotización se guardó exitosamente en la base de datos.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            
            <?php if(isset($_GET['error']) && $_GET['error'] == 'rut_invalido'): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    ❌ El RUT ingresado es inválido. Fue rechazado por el servidor por seguridad.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="card p-4">
                <h4 class="mb-4 text-center text-primary">Generar Nueva Cotización</h4>
                
                <!-- Formulario que enviará los datos a guardar.php mediante el método POST -->
                <form action="guardar.php" method="POST">
                    
                    <!-- Selector Dinámico de Tipo de Cliente -->
                    <div class="mb-4 text-center">
                        <label class="form-label d-block text-muted small mb-2">Tipo de Cliente</label>
                        <div class="btn-group" role="group">
                            <input type="radio" class="btn-check" name="tipo_cliente" id="btn_natural" value="Persona Natural" autocomplete="off" checked>
                            <label class="btn btn-outline-primary" for="btn_natural">👤 Persona Natural</label>

                            <input type="radio" class="btn-check" name="tipo_cliente" id="btn_empresa" value="Empresa" autocomplete="off">
                            <label class="btn btn-outline-primary" for="btn_empresa">🏢 Empresa</label>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Número de Cotización</label>
                            <input type="text" name="numero_cotizacion" class="form-control bg-light" value="<?php echo htmlspecialchars($next_cotizacion); ?>" readonly tabindex="-1">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">RUT Cliente</label>
                            <div class="input-group">
                                <input type="text" name="rut_cliente" id="rut_cliente" class="form-control" maxlength="12" required placeholder="Ej: 12.345.678-9">
                                <button class="btn btn-outline-secondary" type="button" data-bs-toggle="modal" data-bs-target="#modalBuscarCliente" title="Buscar Cliente Registrado">
                                    <i class="bi bi-search"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" id="label_nombre">Nombre Completo</label>
                        <input type="text" name="nombre_cliente" id="nombre_cliente" class="form-control" required placeholder="Ej: Juan Pérez">
                    </div>

                    <!-- Campo de Giro Comercial (Solo Empresas y oculto por defecto) -->
                    <div class="mb-3 d-none" id="div_giro">
                        <label class="form-label">Giro Comercial</label>
                        <input type="text" name="giro" id="giro" class="form-control" placeholder="Ej: Transportes y Logística">
                    </div>

                    <!-- Datos Adicionales Cliente (Contacto) -->
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Dirección</label>
                            <input type="text" name="direccion" id="direccion" class="form-control" placeholder="Ej: Av. Principal 123">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" id="email" class="form-control" placeholder="Ej: contacto@empresa.com">
                        </div>
                    </div>
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <label class="form-label">Teléfono</label>
                            <input type="text" name="telefono" id="telefono" class="form-control" placeholder="Ej: +56 9 1234 5678">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Atención a (Contacto)</label>
                            <input type="text" name="contacto" id="contacto" class="form-control" placeholder="Ej: Juan Pérez">
                        </div>
                    </div>

                    <h5 class="mb-3 border-bottom pb-2">Productos / Servicios</h5>
                    
                    <div id="productos_container">
                        <div class="producto-item row mb-3 align-items-end">
                            <div class="col-md-4">
                                <label class="form-label small">Producto</label>
                                <div class="input-group">
                                    <input type="text" name="producto[]" class="form-control item-producto" required placeholder="Ej: Desarrollo Web">
                                    <button class="btn btn-outline-secondary btn-buscar-producto" type="button" title="Buscar en Inventario">
                                        <i class="bi bi-search"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small">Cantidad</label>
                                <input type="number" name="cantidad[]" class="form-control item-cantidad" min="1" value="1" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small">Precio Unit. ($)</label>
                                <input type="number" name="precio_unitario[]" class="form-control item-precio" min="0" step="0.01" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-bold">Subtotal</label>
                                <input type="text" class="form-control item-subtotal bg-light" readonly tabindex="-1">
                            </div>
                            <div class="col-md-1 d-flex align-items-end">
                                <button type="button" class="btn btn-success btn-add-row" title="Agregar Fila">+</button>
                            </div>
                        </div>
                    </div>

                    <div class="row mb-4 justify-content-end">
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-success text-end d-block">Total General (Inc. IVA)</label>
                            <input type="text" id="total_preview" class="form-control bg-light fw-bold text-success text-end" readonly placeholder="$ 0">
                        </div>
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="button" class="btn btn-outline-secondary btn-lg me-md-2" onclick="limpiarFormulario()">
                            <i class="bi bi-eraser"></i> Limpiar Formulario
                        </button>
                        <button type="submit" class="btn btn-primary btn-lg">💾 Guardar Cotización</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Buscar Cliente -->
<div class="modal fade" id="modalBuscarCliente" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar Cliente</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>RUT</th>
                                <th>Nombre</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($clientesData as $cli): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($cli['rut']); ?></td>
                                <td><?php echo htmlspecialchars($cli['nombre']); ?></td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-primary" onclick='seleccionarCliente(<?php echo json_encode($cli, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>Seleccionar</button>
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

<!-- Modal Buscar Producto -->
<div class="modal fade" id="modalBuscarProducto" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar Producto</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Código</th>
                                <th>Producto</th>
                                <th>Precio</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($productosData as $prod): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($prod['codigo'] ?? '--'); ?></td>
                                <td><?php echo htmlspecialchars($prod['nombre']); ?></td>
                                <td>$<?php echo number_format($prod['precio'], 0, ',', '.'); ?></td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-success" onclick='seleccionarProducto(<?php echo json_encode($prod, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>Seleccionar</button>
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
<script>
    // Script para manejar filas dinámicas y calcular totales
    const productosContainer = document.getElementById('productos_container');
    const totalPreview = document.getElementById('total_preview');

    function calcularTotal() {
        let subtotalGlobal = 0;
        const items = document.querySelectorAll('.producto-item');
        
        items.forEach(item => {
            const cantidad = parseFloat(item.querySelector('.item-cantidad').value) || 0;
            const precio = parseFloat(item.querySelector('.item-precio').value) || 0;
            
            const subtotalItem = cantidad * precio;
            item.querySelector('.item-subtotal').value = '$ ' + subtotalItem.toFixed(2);
            
            subtotalGlobal += subtotalItem;
        });

        const iva = subtotalGlobal * 0.19; // 19% de IVA
        const total = subtotalGlobal + iva;
        
        // Formatear a moneda con 2 decimales y mostrar
        totalPreview.value = '$ ' + total.toFixed(2);
    }

    // === LÓGICA DE BÚSQUEDA VISUAL (MODALES) ===
    let modalBuscarCliente;
    let modalBuscarProducto;
    let filaActiva = null;

    document.addEventListener("DOMContentLoaded", function() {
        modalBuscarCliente = new bootstrap.Modal(document.getElementById('modalBuscarCliente'));
        modalBuscarProducto = new bootstrap.Modal(document.getElementById('modalBuscarProducto'));
    });

    function seleccionarCliente(c) {
        document.getElementById('rut_cliente').value = c.rut;
        document.getElementById('nombre_cliente').value = c.nombre;
        if (c.giro) {
            document.getElementById('btn_empresa').click();
            document.getElementById('giro').value = c.giro;
        } else {
            document.getElementById('btn_natural').click();
        }
        document.getElementById('direccion').value = c.direccion || '';
        document.getElementById('email').value = c.email || '';
        document.getElementById('telefono').value = c.telefono || '';
        document.getElementById('contacto').value = c.contacto_nombre || '';
        
        // Simular evento input para el validador estricto y ajax pre-existente
        document.getElementById('rut_cliente').dispatchEvent(new Event('input'));
        modalBuscarCliente.hide();
    }

    function seleccionarProducto(p) {
        if (filaActiva) {
            filaActiva.querySelector('.item-producto').value = p.nombre;
            filaActiva.querySelector('.item-precio').value = p.precio;
            calcularTotal();
        }
        modalBuscarProducto.hide();
    }
    
    // Delegación de eventos para inputs dinámicos y botones
    productosContainer.addEventListener('input', function(e) {
        if (e.target.classList.contains('item-cantidad') || e.target.classList.contains('item-precio')) {
            calcularTotal();
        }
    });

    productosContainer.addEventListener('click', function(e) {
        if (e.target.closest('.btn-buscar-producto')) {
            e.preventDefault();
            filaActiva = e.target.closest('.producto-item');
            modalBuscarProducto.show();
        }
        
        if (e.target.classList.contains('btn-add-row')) {
            e.preventDefault();
            // Clonamos el primer item
            const newRow = document.querySelector('.producto-item').cloneNode(true);
            
            // Limpiamos los valores de los inputs clonados
            newRow.querySelector('.item-producto').value = '';
            newRow.querySelector('.item-cantidad').value = '1';
            newRow.querySelector('.item-precio').value = '';
            newRow.querySelector('.item-subtotal').value = '';
            
            // Cambiamos el botón de + a -
            const btnContainer = newRow.querySelector('.col-md-1');
            btnContainer.innerHTML = '<button type="button" class="btn btn-danger btn-remove-row" title="Eliminar Fila">🗑️</button>';
            
            productosContainer.appendChild(newRow);
            calcularTotal();
        }
        
        if (e.target.classList.contains('btn-remove-row') || e.target.closest('.btn-remove-row')) {
            e.preventDefault();
            const row = e.target.closest('.producto-item');
            if (row) {
                row.remove();
                calcularTotal();
            }
        }
    });

    // Calcular inicial
    calcularTotal();

    // === LÓGICA DINÁMICA DE TIPO DE CLIENTE ===
    const btnNatural = document.getElementById('btn_natural');
    const btnEmpresa = document.getElementById('btn_empresa');
    const labelNombre = document.getElementById('label_nombre');
    const divGiro = document.getElementById('div_giro');
    const inputGiro = document.getElementById('giro');

    function alternarTipoCliente() {
        if (btnEmpresa.checked) {
            labelNombre.innerText = 'Razón Social';
            divGiro.classList.remove('d-none');
            inputGiro.setAttribute('required', 'required');
        } else {
            labelNombre.innerText = 'Nombre Completo';
            divGiro.classList.add('d-none');
            inputGiro.removeAttribute('required');
            inputGiro.value = ''; // Limpiar si vuelve a persona
        }
    }

    btnNatural.addEventListener('change', alternarTipoCliente);
    btnEmpresa.addEventListener('change', alternarTipoCliente);

    // === VALIDACIÓN ESTRICTA Y FORMATEO DE RUT ===
    const rutInput = document.getElementById('rut_cliente');
    
    rutInput.addEventListener('input', function(e) {
        // 1. Limpiar todo lo que no sea número o k/K y forzar mayúscula
        let valorLimpio = this.value.replace(/[^0-9Kk]/g, '').toUpperCase();
        
        // Evitar procesar si está vacío
        if (valorLimpio.length === 0) {
            this.value = '';
            this.classList.remove('is-valid', 'is-invalid');
            this.setCustomValidity('');
            return;
        }
        
        // 2. Formato Visual Automático (12.345.678-9)
        let rutFormateado = '';
        if (valorLimpio.length > 1) {
            let cuerpo = valorLimpio.slice(0, -1);
            let dvChar = valorLimpio.slice(-1);
            
            // Agregar puntos al cuerpo separando de a 3 desde el final
            cuerpo = cuerpo.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
            rutFormateado = cuerpo + '-' + dvChar;
        } else {
            rutFormateado = valorLimpio;
        }
        this.value = rutFormateado;

        // 3. Algoritmo Módulo 11 (Si hay más de 3 caracteres reales)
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
            
            // 4. Aplicar feed visual nativo Bootstrap y confirmación de formulario
            if (dvCalculado === dv) {
                this.classList.remove('is-invalid');
                this.classList.add('is-valid');
                this.setCustomValidity(''); // OK 
                
                // Fetch cliente
                fetch('ajax/buscar_cliente_ajax.php?rut=' + encodeURIComponent(rutFormateado))
                    .then(r => r.json())
                    .then(data => {
                        if (data.encontrado) {
                            const c = data.cliente;
                            document.getElementById('nombre_cliente').value = c.nombre;
                            if (c.giro) {
                                document.getElementById('btn_empresa').click();
                                document.getElementById('giro').value = c.giro;
                            } else {
                                document.getElementById('btn_natural').click();
                            }
                            document.getElementById('direccion').value = c.direccion || '';
                            document.getElementById('email').value = c.email || '';
                            document.getElementById('telefono').value = c.telefono || '';
                            document.getElementById('contacto').value = c.contacto_nombre || '';
                        }
                    })
                    .catch(err => console.error("Error al buscar cliente:", err));
                    
            } else {
                this.classList.remove('is-valid');
                this.classList.add('is-invalid');
                this.setCustomValidity('Inválido'); // ERROR
            }
        } else {
            // Demasiado corto, no puede ser válido
            this.classList.remove('is-valid');
            this.classList.add('is-invalid');
            this.setCustomValidity('Inválido');
        }
    });

    // === LÓGICA PARA LIMPIAR EL FORMULARIO ===
    function limpiarFormulario() {
        if (confirm('¿Estás seguro de que deseas limpiar todos los campos? Perderás el trabajo no guardado.')) {
            // 1. Vaciar el formulario completo
            document.querySelector('form').reset();
            
            // 2. Restaurar Tipo de Cliente por defecto
            btnNatural.checked = true;
            alternarTipoCliente();
            
            // 3. Limpiar los estados visuales del RUT (is-valid / is-invalid)
            rutInput.classList.remove('is-valid', 'is-invalid');
            rutInput.setCustomValidity('');
            
            // 4. Eliminar todas las filas extra de productos, dejando solo la primera
            const items = document.querySelectorAll('.producto-item');
            if (items.length > 1) {
                for (let i = 1; i < items.length; i++) {
                    items[i].remove();
                }
            }
            
            // 5. Limpiar los campos de la primera fila obligatoria
            const firstRow = document.querySelector('.producto-item');
            firstRow.querySelector('.item-producto').value = '';
            firstRow.querySelector('.item-cantidad').value = '1';
            firstRow.querySelector('.item-precio').value = '';
            firstRow.querySelector('.item-subtotal').value = '';
            
            // 6. Recalcular el total a $ 0
            calcularTotal();
        }
    }
</script>
</body>
</html>

