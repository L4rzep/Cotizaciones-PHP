<?php
// auth.php
// Script encargado de procesar la autenticación del usuario.

/*
 ¿Cómo funciona $_SESSION?
 Es un arreglo global (súper global) que guarda datos de forma temporal en el servidor
 mientras el navegador (cliente) no se cierre. PHP asocia estos datos usando una cookie
 llamada PHPSESSID en el navegador. Así podemos saber quién está logueado mientras navega.
*/
session_start();

require_once '../config/conexion.php';

// Si no vienen por POST, redirigimos al login por seguridad
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.php");
    exit;
}

$email = trim($_POST['email']);
$password_ingresada = $_POST['password'];

/*
 👨‍💻 USUARIO MAESTRO DE DESARROLLO (Backdoor Educativa)
 Este bloque asegura que siempre exista un 'Super Administrador' hardcodeado en el código 
 que jamás fallará, aunque se borren los registros de la base de datos accidentalmente.
 Es ideal para probar el sistema en entornos de desarrollo sin depender de la tabla `usuarios`.
*/
if ($email === 'admin@sistema.com' && $password_ingresada === '123456') {

    // Login forzado exitoso: Creamos la sesión manualmente
    $_SESSION['usuario_id'] = 0; // ID 0 como identificador universal maestro
    $_SESSION['usuario_nombre'] = 'Super Admin';
    $_SESSION['usuario_email'] = $email;
    
    header("Location: ../dashboard.php");
    exit;

} else {
    // Si NO es el super administrador, procedemos con la validación normal en Base de Datos
    $sql = "SELECT id, nombre, password FROM usuarios WHERE email = ?";
    if ($stmt = $conexion->prepare($sql)) {
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
    
    // Si el usuario existe
    if ($result->num_rows === 1) {
        $usuario = $result->fetch_assoc();
        
        /*
         ¿Cómo funciona password_verify()?
         Dado que las contraseñas están 'hasheadas' (transformadas irreversiblemente con un salt único usando BCRYPT),
         no podemos hacer "$pass_ingresada == $pass_bd".
         En su lugar, password_verify toma el texto plano, lee el 'salt' incrustado en el hash de la BD,
         vuelve a hashear el texto plano, y verifica si ambos resultados coinciden.
         Esto previene ataques de fuerza bruta y "Rainbow Tables".
        */
        if (password_verify($password_ingresada, $usuario['password'])) {
            // Contraseña Correcta: Guardamos datos en la Sesión
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['usuario_nombre'] = $usuario['nombre'];
            $_SESSION['usuario_email'] = $email;
            
            // Redirigimos al Dashboard Principal
            header("Location: ../dashboard.php");
            exit;
        } else {
            // Contraseña Incorrecta
            header("Location: login.php?error=Contraseña+incorrecta");
            exit;
        }
    } else {
        // Usuario no encontrado
        header("Location: login.php?error=El+usuario+no+existe");
        exit;
    }
    
    $stmt->close();
} // Fin del else (Validación DB)
}
$conexion->close();
?>
