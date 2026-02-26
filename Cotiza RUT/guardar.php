<?php
// guardar.php
// Este archivo procesa los datos enviados desde el formulario e inserta en la DB.
// Por seguridad, los cálculos matemáticos (Subtotal, IVA, Total) se rehacen aquí en el servidor.

// Protección del backend con Sesiones
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header("Location: auth/login.php");
    exit;
}

// 1. Incluimos el archivo de conexión
require_once 'config/conexion.php';

// 2. Verificamos si la petición es POST (si los datos fueron enviados)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 3. Capturamos los datos enviados por el formulario usando el arreglo asociativo $_POST
    $tipo_cliente      = $_POST['tipo_cliente'];
    $rut_cliente       = $_POST['rut_cliente'];
    
    // Función para validar RUT en PHP (Módulo 11 como segunda capa defensiva)
    function validarRut($rut) {
        // Limpiamos todo caracter que no sea número o la letra K
        $rutLimpio = preg_replace('/[^0-9Kk]/', '', strtoupper($rut));
        if (strlen($rutLimpio) < 8) return false;
        
        // Separamos el cuerpo numérico del dígito verificador
        $cuerpo = substr($rutLimpio, 0, -1);
        $dv = substr($rutLimpio, -1);
        
        // Algoritmo Módulo 11 (Serie 2 a 7)
        $suma = 0;
        $multiplo = 2;
        for ($i = strlen($cuerpo) - 1; $i >= 0; $i--) {
            $suma += $multiplo * intval($cuerpo[$i]);
            $multiplo = ($multiplo < 7) ? $multiplo + 1 : 2;
        }
        
        // Calculamos el DV esperado con resto 11
        $dvEsperado = 11 - ($suma % 11);
        $dvCalculado = ($dvEsperado == 11) ? '0' : (($dvEsperado == 10) ? 'K' : strval($dvEsperado));
        
        return $dv === $dvCalculado;
    }

    // Validamos el RUT recibido por POST antes de insertar
    if (!validarRut($rut_cliente)) {
        // Detenemos la ejecución con el mensaje de error claro solicitado
        die("Error: El RUT ingresado no es válido");
    }

    // EDUCACIONAL: Capturamos los datos estáticos del cliente al momento de cotizar.
    // Razón Técnica: Esto asegura la "integridad histórica" de la cotización. Si el cliente
    // cambia de dirección o teléfono en el futuro dentro del mantenedor de 'Clientes',
    // esta cotización ya emitida mantendrá la información exacta que era válida en su momento
    // de creación. Esto es fundamental para trazabilidad legal y evitar perder datos históricos de auditoría.
    $nombre_cliente    = $_POST['nombre_cliente'];
    $giro              = isset($_POST['giro']) ? trim($_POST['giro']) : null;
    $direccion         = isset($_POST['direccion']) ? trim($_POST['direccion']) : null;
    $email             = isset($_POST['email']) ? trim($_POST['email']) : null;
    $telefono          = isset($_POST['telefono']) ? trim($_POST['telefono']) : null;
    $contacto          = isset($_POST['contacto']) ? trim($_POST['contacto']) : null;
    
    // Arrays de items
    $productos         = isset($_POST['producto']) ? $_POST['producto'] : [];
    $cantidades        = isset($_POST['cantidad']) ? $_POST['cantidad'] : [];
    $precios           = isset($_POST['precio_unitario']) ? $_POST['precio_unitario'] : [];
    
    // 4. Lógica Matemática del Lado del Servidor (Backend)
    // Nunca confíes únicamente en lo que envía el navegador por seguridad.
    $subtotalGlobal = 0;
    $itemsValidos = [];
    
    if (is_array($productos)) {
        for ($i = 0; $i < count($productos); $i++) {
            $prod = trim($productos[$i]);
            if (empty($prod)) continue;
            
            $cant = floatval($cantidades[$i]);
            $prec = floatval($precios[$i]);
            $subtItem = $cant * $prec;
            
            $subtotalGlobal += $subtItem;
            
            $itemsValidos[] = [
                'producto' => $prod,
                'cantidad' => $cant,
                'precio' => $prec,
                'subtotal' => $subtItem
            ];
        }
    }
    
    $iva      = $subtotalGlobal * 0.19; // IVA en Chile o genérico del 19%
    $total    = $subtotalGlobal + $iva;
    
    // 5. Preparamos la consulta SQL utilizando "Prepared Statements"
    // Esto es crucial para proteger el sistema contra inyección SQL.
    $sql = "INSERT INTO cotizaciones (
                tipo_cliente,
                rut_cliente, 
                nombre_cliente,
                giro,
                direccion,
                email,
                telefono,
                contacto,
                subtotal, 
                iva, 
                total
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
    // 6. Preparamos y ejecutamos la consulta
    if ($stmt = $conexion->prepare($sql)) {
        // "ssssssssddd" le dice a mysqli el tipo de cada variable:
        // s = string, d = double (decimales)
        $stmt->bind_param("ssssssssddd", 
            $tipo_cliente, 
            $rut_cliente, 
            $nombre_cliente,
            $giro,
            $direccion,
            $email,
            $telefono,
            $contacto,
            $subtotalGlobal, 
            $iva, 
            $total
        );
        
        if ($stmt->execute()) {
            // Obtenemos el ID de la cabecera insertada
            $cotizacion_id = $conexion->insert_id;
            $stmt->close();
            
            // Insertar los items iterando sobre los validados
            $sqlItem = "INSERT INTO cotizaciones_items (cotizacion_id, producto, cantidad, precio, subtotal_item) VALUES (?, ?, ?, ?, ?)";
            if ($stmtItem = $conexion->prepare($sqlItem)) {
                foreach ($itemsValidos as $item) {
                    // isddd = integer, string, double, double, double
                    $stmtItem->bind_param("isddd", $cotizacion_id, $item['producto'], $item['cantidad'], $item['precio'], $item['subtotal']);
                    $stmtItem->execute();
                }
                $stmtItem->close();
            }

            // 7. Si se guardó correctamente, redirigimos al index con un parámetro 'exito'
            header("Location: index.php?exito=1");
            exit;
        } else {
            echo "Error al guardar los datos de cabecera: " . $stmt->error;
            $stmt->close();
        }

    } else {
        echo "Error en la preparación SQL: " . $conexion->error;
    }
    
    $conexion->close();
} else {
    // Si alguien intenta acceder directamente a guardar.php, lo devolvemos al inicio
    header("Location: index.php");
    exit;
}
?>

