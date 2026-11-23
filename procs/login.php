<?php
// PROCESO: LOGIN
// Lo llama el formulario de inicio de sesión del modal (vistas/componentes/modal_login.php).
// Comprueba correo y contraseña y, si son correctos, guarda el id del usuario en la sesión.

session_start();

// Si ya ha iniciado sesión no tiene sentido volver a hacer login
if (isset($_SESSION['usuario'])) {
    header('Location: ../vistas/foro.php');
    exit();
}

// Si se entra al archivo sin enviar el formulario, de vuelta al foro
if (!isset($_POST['correo']) || !isset($_POST['contrasena'])) {
    header('Location: ../vistas/foro.php');
    exit();
}

require_once '../conexion/conexion.php';
require_once '../includes/funciones.php';

$correo = limpiarDato($_POST['correo']);
// La contraseña no se limpia: trim/htmlspecialchars la cambiarían y no coincidiría con el hash
$contrasena = $_POST['contrasena'];

if (loginCamposVacios($correo, $contrasena)) {
    $_SESSION['error'] = 'Rellena el correo y la contraseña.';
    header('Location: ../vistas/foro.php');
    exit();
}

if (correoNoValido($correo)) {
    $_SESSION['error'] = 'El formato del correo no es válido.';
    header('Location: ../vistas/foro.php');
    exit();
}

try {
    $sql = "SELECT id_usuario, contrasena FROM usuarios WHERE correo = :correo";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':correo', $correo);
    $stmt->execute();
} catch (PDOException $e) {
    echo "Error al iniciar sesión: " . $e->getMessage();
    die();
}

if ($stmt->rowCount() === 1) {
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    if (password_verify($contrasena, $usuario['contrasena'])) {
        $_SESSION['usuario'] = $usuario['id_usuario'];
        $_SESSION['exito'] = 'Has iniciado sesión correctamente.';
        header('Location: ../vistas/foro.php');
        exit();
    }
}

// Mismo mensaje tanto si falla el correo como la contraseña, para no dar pistas
$_SESSION['error'] = 'Correo o contraseña incorrectos.';
header('Location: ../vistas/foro.php');
exit();
?>
