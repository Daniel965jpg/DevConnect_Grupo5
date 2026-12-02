<?php
// Abre el chat y marca como leídos los mensajes recibidos

session_start();

if (!isset($_SESSION['usuario'])) {
    $_SESSION['error'] = 'Tienes que iniciar sesión para usar el chat.';
    header('Location: ../vistas/login.php');
    exit();
}

if (!isset($_GET['usuario'])) {
    header('Location: ../vistas/chat.php');
    exit();
}

require_once '../conexion/conexion.php';
require_once '../includes/funciones.php';

$mi_id = $_SESSION['usuario'];
$id_amigo = limpiarDato($_GET['usuario']);

// Una sola modificación → sin transacción. Solo toca mensajes dirigidos a mí
try {
    $sql = "UPDATE mensajes SET leido = 1 WHERE id_emisor = :id_amigo AND id_receptor = :yo AND leido = 0";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id_amigo', $id_amigo);
    $stmt->bindParam(':yo', $mi_id);
    $stmt->execute();
} catch (PDOException $e) {
    echo "Error al marcar los mensajes como leídos: " . $e->getMessage();
    die();
}

// chat.php vuelve a comprobar que sois amigos antes de enseñar nada
header('Location: ../vistas/chat.php?usuario=' . $id_amigo . '#fin');
exit();
?>
