<?php
// PROCESO: REGISTRO
// Lo llama el formulario "Crear cuenta" del modal (vistas/componentes/modal_login.php).
// Valida los datos, comprueba que el usuario o el correo no existan ya, guarda el usuario
// y lo deja con la sesión iniciada.

session_start();

if (isset($_SESSION['usuario'])) {
    header('Location: ../vistas/foro.php');
    exit();
}

if (!isset($_POST['username']) || !isset($_POST['nom_real']) || !isset($_POST['correo']) || !isset($_POST['contrasena']) || !isset($_POST['contrasena2'])) {
    header('Location: ../vistas/foro.php');
    exit();
}

require_once '../conexion/conexion.php';
require_once '../includes/funciones.php';

$username = limpiarDato($_POST['username']);
$nom_real = limpiarDato($_POST['nom_real']);
$correo = limpiarDato($_POST['correo']);
// Las contraseñas tal cual, se van a encriptar
$contrasena = $_POST['contrasena'];
$contrasena2 = $_POST['contrasena2'];

// Validaciones en el servidor (el required/maxlength del HTML se puede saltar)
if (registroCamposVacios($username, $nom_real, $correo, $contrasena, $contrasena2)) {
    $_SESSION['error'] = 'Todos los campos del registro son obligatorios.';
    header('Location: ../vistas/foro.php');
    exit();
}

if (usernameNoValido($username)) {
    $_SESSION['error'] = 'El nombre de usuario solo puede tener letras, números y guion bajo.';
    header('Location: ../vistas/foro.php');
    exit();
}

// Los límites coinciden con el tamaño de las columnas de la tabla usuarios
if (mb_strlen($username) < 3 || mb_strlen($username) > 30) {
    $_SESSION['error'] = 'El nombre de usuario debe tener entre 3 y 30 caracteres.';
    header('Location: ../vistas/foro.php');
    exit();
}

if (mb_strlen($nom_real) > 100) {
    $_SESSION['error'] = 'El nombre real no puede superar los 100 caracteres.';
    header('Location: ../vistas/foro.php');
    exit();
}

if (mb_strlen($correo) > 150 || correoNoValido($correo)) {
    $_SESSION['error'] = 'El correo no es válido.';
    header('Location: ../vistas/foro.php');
    exit();
}

if (strlen($contrasena) < 8) {
    $_SESSION['error'] = 'La contraseña debe tener al menos 8 caracteres.';
    header('Location: ../vistas/foro.php');
    exit();
}

if ($contrasena != $contrasena2) {
    $_SESSION['error'] = 'Las contraseñas no coinciden.';
    header('Location: ../vistas/foro.php');
    exit();
}

// Comprobar duplicados antes del INSERT (username y correo son UNIQUE en la BD)
try {
    $sql = "SELECT id_usuario FROM usuarios WHERE username = :username OR correo = :correo";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':username', $username);
    $stmt->bindParam(':correo', $correo);
    $stmt->execute();
    $existe = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al comprobar el usuario: " . $e->getMessage();
    die();
}

if ($existe) {
    $_SESSION['error'] = 'Ese nombre de usuario o correo ya está registrado.';
    header('Location: ../vistas/foro.php');
    exit();
}

// Un solo INSERT, así que no hace falta transacción.
// La foto_perfil no se pone: la BD le asigna 'default.jpg' por defecto.
$hash = password_hash($contrasena, PASSWORD_DEFAULT);

try {
    $sql = "INSERT INTO usuarios (username, nom_real, correo, contrasena) VALUES (:username, :nom_real, :correo, :contrasena)";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':username', $username);
    $stmt->bindParam(':nom_real', $nom_real);
    $stmt->bindParam(':correo', $correo);
    $stmt->bindParam(':contrasena', $hash);
    $stmt->execute();
} catch (PDOException $e) {
    echo "Error al registrar el usuario: " . $e->getMessage();
    die();
}

// Dejamos al usuario ya logueado con el id que acaba de generar el INSERT
$_SESSION['usuario'] = $conexion->lastInsertId();
$_SESSION['exito'] = 'Cuenta creada correctamente. ¡Bienvenido a DevConnect!';
header('Location: ../vistas/foro.php');
exit();
?>
