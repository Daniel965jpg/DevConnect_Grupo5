<?php
// Edición del perfil del usuario

session_start();

if (!isset($_SESSION['usuario'])) {
    $_SESSION['error'] = 'Tienes que iniciar sesión.';
    header('Location: ../vistas/login.php');
    exit();
}

if (!isset($_POST['username']) || !isset($_POST['nom_real']) || !isset($_POST['correo'])) {
    header('Location: ../vistas/perfil.php');
    exit();
}

require_once '../conexion/conexion.php';
require_once '../includes/funciones.php';

$mi_id = $_SESSION['usuario'];
$username = limpiarDato($_POST['username']);
$nom_real = limpiarDato($_POST['nom_real']);
$correo = limpiarDato($_POST['correo']);

$volver = '../vistas/perfil.php';

// Validaciones en el servidor (las mismas que en el registro)
if (empty($username) || empty($nom_real) || empty($correo)) {
    $_SESSION['error'] = 'El nombre de usuario, el nombre real y el correo son obligatorios.';
    header('Location: ' . $volver);
    exit();
}

if (usernameNoValido($username)) {
    $_SESSION['error'] = 'El nombre de usuario solo puede tener letras, números y guion bajo.';
    header('Location: ' . $volver);
    exit();
}

// Los límites coinciden con el tamaño de las columnas de la tabla usuarios
if (mb_strlen($username) < 3 || mb_strlen($username) > 30) {
    $_SESSION['error'] = 'El nombre de usuario debe tener entre 3 y 30 caracteres.';
    header('Location: ' . $volver);
    exit();
}

if (mb_strlen($nom_real) > 100) {
    $_SESSION['error'] = 'El nombre real no puede superar los 100 caracteres.';
    header('Location: ' . $volver);
    exit();
}

if (mb_strlen($correo) > 150 || correoNoValido($correo)) {
    $_SESSION['error'] = 'El correo no es válido.';
    header('Location: ' . $volver);
    exit();
}

try {
    // Carga de mi usuario (para saber cuál es mi foto actual)
    $sql = "SELECT foto_perfil FROM usuarios WHERE id_usuario = :id_usuario";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id_usuario', $mi_id);
    $stmt->execute();
    $yo = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$yo) {
        $_SESSION['error'] = 'Tu usuario ya no existe.';
        header('Location: ../vistas/foro.php');
        exit();
    }

    // Username y correo no los puede usar OTRO usuario
    $sql = "SELECT id_usuario FROM usuarios WHERE (username = :username OR correo = :correo) AND id_usuario != :id_usuario";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':username', $username);
    $stmt->bindParam(':correo', $correo);
    $stmt->bindParam(':id_usuario', $mi_id);
    $stmt->execute();
    $repetido = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al comprobar los datos: " . $e->getMessage();
    die();
}

if ($repetido) {
    $_SESSION['error'] = 'Ese nombre de usuario o ese correo ya están en uso.';
    header('Location: ' . $volver);
    exit();
}

// Foto nueva (opcional); si no se elige, se deja la que había
$foto_nueva = '';

if (isset($_FILES['foto']) && $_FILES['foto']['error'] != UPLOAD_ERR_NO_FILE) {
    $extensiones_permitidas = array('jpg', 'jpeg', 'png', 'gif');
    $tamano_maximo = 2 * 1024 * 1024; // 2 MB

    $resultado = subirArchivo($_FILES['foto'], $extensiones_permitidas, $tamano_maximo, '../uploads/');

    if (!$resultado['ok']) {
        $_SESSION['error'] = 'Foto: ' . $resultado['error'];
        header('Location: ' . $volver);
        exit();
    }

    $foto_nueva = $resultado['nombre'];
}

// Guardado de los cambios
try {
    if ($foto_nueva != '') {
        $sql = "UPDATE usuarios SET username = :username, nom_real = :nom_real, correo = :correo, foto_perfil = :foto_perfil WHERE id_usuario = :id_usuario";
    } else {
        $sql = "UPDATE usuarios SET username = :username, nom_real = :nom_real, correo = :correo WHERE id_usuario = :id_usuario";
    }
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':username', $username);
    $stmt->bindParam(':nom_real', $nom_real);
    $stmt->bindParam(':correo', $correo);
    if ($foto_nueva != '') {
        $stmt->bindParam(':foto_perfil', $foto_nueva);
    }
    $stmt->bindParam(':id_usuario', $mi_id);
    $stmt->execute();
} catch (PDOException $e) {
    // Si falla el UPDATE, la foto recién subida no se usa: se borra para no dejar basura
    if ($foto_nueva != '') {
        eliminarArchivo('../uploads/' . $foto_nueva);
    }
    echo "Error al guardar el perfil: " . $e->getMessage();
    die();
}

// Borrado de la foto anterior (nunca la de por defecto, que está en img/)
if ($foto_nueva != '' && !empty($yo['foto_perfil']) && $yo['foto_perfil'] != 'default.jpg') {
    eliminarArchivo('../uploads/' . $yo['foto_perfil']);
}

$_SESSION['exito'] = 'Perfil actualizado correctamente.';
header('Location: ' . $volver);
exit();
?>