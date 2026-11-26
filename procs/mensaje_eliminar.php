<?php
// PROCESO: ELIMINAR MENSAJE DE CHAT
// Lo llama el botón "Eliminar" de vistas/chat.php?usuario=X.
// Recibe: id_mensaje e id_receptor (el compañero de chat, solo para volver a la conversación).
// Borrado lógico: el mensaje se queda en la BD con eliminado = 1 y el chat enseña "Mensaje eliminado".
// Solo se pueden borrar los mensajes propios.

session_start();

if (!isset($_SESSION['usuario'])) {
    $_SESSION['error'] = 'Tienes que iniciar sesión para usar el chat.';
    header('Location: ../vistas/foro.php');
    exit();
}

if (!isset($_POST['id_mensaje']) || !isset($_POST['id_receptor'])) {
    header('Location: ../vistas/chat.php');
    exit();
}

require_once '../conexion/conexion.php';
require_once '../includes/funciones.php';

$mi_id = $_SESSION['usuario'];
$id_mensaje = limpiarDato($_POST['id_mensaje']);
$id_receptor = limpiarDato($_POST['id_receptor']);

$volver = '../vistas/chat.php?usuario=' . $id_receptor . '#fin';

try {
    // El mensaje tiene que existir y haberlo enviado yo
    $sql = "SELECT id_emisor FROM mensajes WHERE id_mensaje = :id_mensaje";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id_mensaje', $id_mensaje);
    $stmt->execute();
    $mensaje = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al comprobar el mensaje: " . $e->getMessage();
    die();
}

// == porque el id de la sesión puede venir como texto y el de la BD como número
if (!$mensaje || $mensaje['id_emisor'] != $mi_id) {
    $_SESSION['error'] = 'Solo puedes eliminar tus propios mensajes.';
    header('Location: ' . $volver);
    exit();
}

// Una sola modificación → sin transacción. Con el id de emisor en el WHERE por seguridad
try {
    $sql = "UPDATE mensajes SET eliminado = 1 WHERE id_mensaje = :id_mensaje AND id_emisor = :id_emisor";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id_mensaje', $id_mensaje);
    $stmt->bindParam(':id_emisor', $mi_id);
    $stmt->execute();
} catch (PDOException $e) {
    echo "Error al eliminar el mensaje: " . $e->getMessage();
    die();
}

header('Location: ' . $volver);
exit();
?>
