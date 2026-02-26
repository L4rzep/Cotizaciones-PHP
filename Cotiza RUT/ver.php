<?php
// ver.php
// Vista dedicada a mostrar los detalles completos de la cotización.
// Utiliza reglas de CSS especiales para impresión (@media print).

// Protección de la ruta con Sesiones
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header("Location: auth/login.php");
    exit;
}

require_once 'config/conexion.php';

// Redirección en caso de que falte ID mediante PHP está desactivado temporalmente 
// porque se implementará mediante JavaScript a petición del usuario.
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $id = 0; // Se inicializa en 0 para que el JS se haga cargo después.
} else {
    $id = intval($_GET['id']);
}

$cotizacion = null;
$items = []; 

if ($id > 0) {
    // Buscamos la cabecera
    // EDUCACIONAL: Fíjate que leemos los datos directamente de la tabla 'cotizaciones'
    // SIN HACER UN JOIN con la tabla 'clientes'. Esto nos garantiza que siempre
    // mostraremos el registro histórico correcto de cómo eran los datos del cliente
    // en el instante preciso en que se emitió este documento (integridad de auditoría).
    $sql = "SELECT * FROM cotizaciones WHERE id = ?";
    if ($stmt = $conexion->prepare($sql)) {
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $cotizacion = $result->fetch_assoc();
        $stmt->close();
    }
    
    // Buscamos el detalle de los items
    if ($cotizacion) {
        $sql = "SELECT * FROM cotizaciones_items WHERE cotizacion_id = ?";
        if ($stmt = $conexion->prepare($sql)) {
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $resultItems = $stmt->get_result();
            while ($row = $resultItems->fetch_assoc()) {
                $items[] = $row;
            }
            $stmt->close();
        }
    }
}

// Cargar la configuración de la Empresa Emisora
$empresa = [];
$sqlEmp = "SELECT * FROM empresa LIMIT 1";
$resEmp = $conexion->query($sqlEmp);
if ($resEmp && $resEmp->num_rows > 0) {
    $empresa = $resEmp->fetch_assoc();
} else {
    // Valores de seguridad por si no se ha corrido el script DB
    $empresa = [
        'nombre' => 'ATARIA TECHNOLOGY',
        'rut' => '77.593.723-8',
        'giro' => 'Desarrollo de Software',
        'direccion' => '',
        'email' => '',
        'telefono' => ''
    ];
}

$conexion->close();

// Pequeña función para formatear visualmente el RUT en la vista
function formatearRut($rut) {
    $rutLimpio = preg_replace('/[^0-9Kk]/', '', strtoupper($rut));
    if (strlen($rutLimpio) <= 1) return $rut;
    return substr($rutLimpio, 0, -1) . '-' . substr($rutLimpio, -1);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cotizacion_<?php echo $cotizacion ? 'COT-' . str_pad($cotizacion['id'], 3, '0', STR_PAD_LEFT) : 'NoEncontrada'; ?></title>
    <link rel="icon" href="Logo.png" type="image/png">
    <!-- Fuente moderna e institucional -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <script>
        window.onload = function() {
            const hasId = <?php echo isset($_GET['id']) && !empty($_GET['id']) ? 'true' : 'false'; ?>;
            const hasData = <?php echo $cotizacion ? 'true' : 'false'; ?>;
            if (!hasId || !hasData) {
                alert("ID no proporcionado o cotización no encontrada. Redirigiendo al buscador...");
                window.location.href = 'buscar.php';
            }
        };
    </script>
    <style>
        :root {
            --primary-blue: #1b365d;    /* Azul Corporativo */
            --text-dark: #444444;
            --text-light: #666666;
        }

        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            background-color: #525659; /* Fondo visor PDF típico */
            margin: 0;
            padding: 40px 0;
            display: flex;
            justify-content: center;
        }

        /* Contenedor tipo hoja A4 */
        .page-container {
            width: 210mm;
            min-height: 297mm;
            position: relative;
            background: white;
            margin: auto;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.5);
        }

        /* Capa de Fondo Absoluta para Membrete */
        .page-bg {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            /* Si fondo_membrete.png no está, no rompe, solo queda blanco */
        }

        /* Contenedor de Contenido Relativo */
        .content-wrapper {
            position: relative;
            z-index: 1;
            /* Padding: top 40mm (logo), sides 20mm, bottom 30mm (iconos) */
            padding: 40mm 20mm 30mm 20mm;
            box-sizing: border-box;
            min-height: 297mm;
            display: flex;
            flex-direction: column;
        }

        /* Cabecera / Títulos */
        .header-section {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-bottom: 25px;
            position: relative;
        }

        .cotizacion-numero {
            position: absolute;
            top: -20mm; /* Sube hacia el membrete si es necesario, o déjalo relativo al padding */
            left: 0;
            font-size: 1.2rem;
            font-weight: bold;
            color: var(--primary-blue);
        }

        .document-title {
            font-size: 2rem;
            font-weight: bold;
            color: var(--text-dark);
            text-transform: uppercase;
            letter-spacing: 2px;
            margin: 0 0 10px 0;
            border-bottom: 2px solid var(--primary-blue);
            padding-bottom: 5px;
        }

        /* Sección de Datos (Flexbox) */
        .info-grid {
            display: flex;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 30px;
        }

        .info-col {
            flex: 1;
            font-size: 12px;
            color: var(--text-dark);
            line-height: 1.5;
        }

        .info-title {
            font-size: 13px;
            font-weight: bold;
            color: var(--primary-blue);
            margin-bottom: 8px;
            text-transform: uppercase;
            border-bottom: 1px solid #ccc;
            padding-bottom: 3px;
        }

        .info-data p {
            margin: 0 0 3px 0;
        }

        .info-data strong {
            display: inline-block;
            width: 80px;
        }

        /* Tabla de Productos */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
            font-size: 12px;
            border: 1px solid #4A74B5;
        }

        .items-table th {
            background-color: #4A74B5;
            color: white;
            text-align: left;
            padding: 8px 10px;
            font-weight: bold;
            border: 1px solid #4A74B5;
        }

        .items-table th.text-center { text-align: center; }
        .items-table th.text-right { text-align: right; }

        .items-table td {
            padding: 10px;
            border: 1px solid #4A74B5;
            color: var(--text-dark);
        }

        .items-table td.text-center { text-align: center; }
        .items-table td.text-right { text-align: right; }

        /* Pie de Página (Condiciones) */
        .footer-split {
            margin-top: auto;
            margin-bottom: 150px; /* Empuja el div absoluto y crea espacio en blanco */
        }

        .conditions-box {
            font-size: 11px;
            color: var(--text-light);
            padding-right: 20px;
        }

        .conditions-box h6 {
            color: var(--primary-blue);
            font-size: 12px;
            margin: 0 0 8px 0;
            text-transform: uppercase;
            font-weight: bold;
        }

        .conditions-box p {
            margin: 0 0 4px 0;
        }

        /* Totales dentro del tfoot */
        .items-table tfoot td {
            padding: 6px 10px;
            border: 1px solid #4A74B5;
            color: var(--text-dark);
        }

        .items-table tfoot tr:last-child td {
            background-color: #4A74B5;
            color: white;
            font-weight: bold;
            font-size: 14px;
            border-color: #4A74B5;
        }

        /* Franja Inferior alineada con los íconos */
        #contacto-footer {
            position: absolute;
            bottom: 35mm; 
            left: 30mm;
            display: flex;
            flex-direction: column;
            gap: 8px;
            font-size: 13px;
            color: #555;
        }

        #contacto-footer .fila-contacto {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        #contacto-footer img {
            width: 18px;
            height: 18px;
            object-fit: contain;
        }

        /* Controles (Botones) */
        .controls {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 1000;
            background: rgba(255,255,255,0.95);
            padding: 10px 20px;
            border-radius: 30px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }

        .btn {
            background-color: #333;
            color: white;
            border: none;
            padding: 8px 16px;
            margin: 0 5px;
            border-radius: 20px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary { background-color: var(--primary-blue); }

        /* Reglas de Impresión Strict */
        @media print {
            @page {
                size: A4;
                margin: 0; 
            }
            body {
                background: none;
                padding: 0;
                margin: 0;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }
            .page-container {
                box-shadow: none;
                width: 210mm;
                height: 297mm;
                margin: 0;
                page-break-after: avoid;
            }
            .no-print, .controls {
                display: none !important;
            }
        }
    </style>
</head>
<body>

    <!-- Botones de Acción flotantes -->
    <div class="controls">
        <a href="buscar.php" class="btn">🔙 Volver</a>
        <button onclick="window.print()" class="btn btn-primary">🖨️ Imprimir PDF</button>
    </div>

    <!-- Contenedor Forma A4 -->
    <div class="page-container">
        
        <!-- Capa de Fondo (El Membrete de Imagen) -->
        <img src="assets/fondo_membrete.png" class="page-bg" alt="">

        <!-- Capa Superior de Datos Dinámicos -->
        <div class="content-wrapper">
            
            <header class="header-section">
                <div class="cotizacion-numero">
                    N° COT-<?php echo str_pad($cotizacion['id'] ?? 0, 3, '0', STR_PAD_LEFT); ?>
                </div>
                <!-- El logo grande ya está en el PNG, solo mostramos el título del doc -->
                <h1 class="document-title">Cotización de Servicios</h1>
            </header>

            <section class="info-grid">
                <!-- Izquierda: Cliente -->
                <div class="info-col">
                    <div class="info-title">Atención a</div>
                    <div class="info-data">
                        <p><strong>Cliente:</strong> <?php echo htmlspecialchars($cotizacion['nombre_cliente'] ?? 'Sin Nombre'); ?></p>
                        <p><strong>RUT:</strong> <?php echo htmlspecialchars(formatearRut($cotizacion['rut_cliente'] ?? '')); ?></p>
                        <?php if (isset($cotizacion['tipo_cliente']) && $cotizacion['tipo_cliente'] === 'Empresa' && !empty($cotizacion['giro'])): ?>
                            <p><strong>Giro:</strong> <?php echo htmlspecialchars($cotizacion['giro']); ?></p>
                        <?php endif; ?>
                        <?php if (!empty($cotizacion['contacto'])): ?>
                            <p><strong>Contacto:</strong> <?php echo htmlspecialchars($cotizacion['contacto']); ?></p>
                        <?php endif; ?>
                        <?php if (!empty($cotizacion['email'])): ?>
                            <p><strong>Email:</strong> <?php echo htmlspecialchars($cotizacion['email']); ?></p>
                        <?php endif; ?>
                        <?php if (!empty($cotizacion['telefono'])): ?>
                            <p><strong>Teléfono:</strong> <?php echo htmlspecialchars($cotizacion['telefono']); ?></p>
                        <?php endif; ?>
                        <?php if (!empty($cotizacion['direccion'])): ?>
                            <p><strong>Dirección:</strong> <?php echo htmlspecialchars($cotizacion['direccion']); ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Derecha: Emisor -->
                <div class="info-col">
                    <div class="info-title">De</div>
                    <div class="info-data">
                        <p><strong>Empresa:</strong> <?php echo htmlspecialchars($empresa['nombre']); ?></p>
                        <p><strong>RUT:</strong> <?php echo htmlspecialchars(formatearRut($empresa['rut'])); ?></p>
                        <p><strong>Giro:</strong> <?php echo htmlspecialchars($empresa['giro']); ?></p>
                        <p><strong>Fecha Emisión:</strong> <?php echo date('d-m-Y', strtotime($cotizacion['fecha'] ?? 'now')); ?></p>
                        <p><strong>Validez:</strong> 15 días</p>
                    </div>
                </div>
            </section>

            <!-- Productos -->
            <table class="items-table">
                <thead>
                    <tr>
                        <th style="width: 50%;">Producto / Servicio</th>
                        <th class="text-center" style="width: 10%;">Cant.</th>
                        <th class="text-right" style="width: 20%;">Precio Unit.</th>
                        <th class="text-right" style="width: 20%;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $subtotal = 0;
                    if (!empty($items)):
                        foreach ($items as $item): 
                            $precio = floatval($item['precio'] ?? 0);
                            $cant = floatval($item['cantidad'] ?? 0);
                            $subtotalItem = floatval($item['subtotal_item'] ?? ($precio * $cant));
                            $subtotal += $subtotalItem;
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['producto'] ?? 'Sin descripción'); ?></td>
                        <td class="text-center"><?php echo htmlspecialchars($item['cantidad'] ?? 0); ?></td>
                        <td class="text-right">$ <?php echo number_format($precio, 0, ',', '.'); ?></td>
                        <td class="text-right">$ <?php echo number_format($subtotalItem, 0, ',', '.'); ?></td>
                    </tr>
                    <?php 
                        endforeach; 
                    else:
                    ?>
                    <tr>
                        <td colspan="4" class="text-center" style="color: #999;">No hay productos registrados en esta cotización.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <?php 
                        $iva = $subtotal * 0.19;
                        $totalGeneral = $subtotal + $iva;
                    ?>
                    <tr>
                        <td colspan="3" style="text-align: right; padding-right: 15px;">Subtotal neto:</td>
                        <td class="text-right">$ <?php echo number_format($subtotal, 0, ',', '.'); ?></td>
                    </tr>
                    <tr>
                        <td colspan="3" style="text-align: right; padding-right: 15px;">Impuestos (19% IVA):</td>
                        <td class="text-right">$ <?php echo number_format($iva, 0, ',', '.'); ?></td>
                    </tr>
                    <tr>
                        <td colspan="3" style="text-align: right; padding-right: 15px; border: 1px solid #4A74B5;">Total:</td>
                        <td class="text-right">$ <?php echo number_format($totalGeneral, 0, ',', '.'); ?></td>
                    </tr>
                </tfoot>
            </table>

            <!-- Pie de la Cotización (Condiciones) -->
            <div class="footer-split">
                <!-- Condiciones -->
                <div class="conditions-box">
                    <h6>Condiciones Comerciales</h6>
                    <p>- <strong>Forma de pago:</strong> Contado / Transferencia a 30 Días.</p>
                    <p>- <strong>Tiempo de entrega:</strong> 5 días hábiles desde recepción de OC.</p>
                    <p style="margin-top: 10px; font-style: italic;">
                        Para su aprobación, envíe su Orden de Compra formal al correo de contacto adjunto.
                    </p>
                </div>
            </div>

            <!-- Datos de Contacto Inferiores, posicionados para encajar con los íconos de la base -->
            <div id="contacto-footer">
                <?php if (!empty($empresa['email'])): ?>
                <div class="fila-contacto">
                    <img src="assets/Mail.png" alt="Email">
                    <span><?php echo htmlspecialchars($empresa['email']); ?></span>
                </div>
                <?php endif; ?>

                <?php if (!empty($empresa['sitio_web'])): ?>
                <div class="fila-contacto">
                    <img src="assets/Sitio_Web.png" alt="Web">
                    <span><?php echo htmlspecialchars($empresa['sitio_web']); ?></span>
                </div>
                <?php endif; ?>

                <?php if (!empty($empresa['telefono'])): ?>
                <div class="fila-contacto">
                    <img src="assets/Telefono.png" alt="Tel">
                    <span><?php echo htmlspecialchars($empresa['telefono']); ?></span>
                </div>
                <?php endif; ?>

                <?php if (!empty($empresa['direccion'])): ?>
                <div class="fila-contacto">
                    <img src="assets/Lugar.png" alt="Dir">
                    <span><?php echo htmlspecialchars($empresa['direccion']); ?></span>
                </div>
                <?php endif; ?>
            </div>

        </div> <!-- /.content-wrapper -->
    </div> <!-- /.page-container -->

</body>
</html>

