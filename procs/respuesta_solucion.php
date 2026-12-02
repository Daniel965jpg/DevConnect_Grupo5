<?php
// Marcar una respuesta como solución

session_start();

if (!isset($_SESSION['usuario'])) {
    $_SESSION['error'] = 'Tienes que iniciar sesión.';
    header('Location: ../vistas/login.php');
    exit();
}

if (!isset($_POST['id_respuesta']) || !isset($_POST['id_pregunta'])) {
    header('Location: ../vistas/foro.php');
    exit();
}

require_once '../conexion/conexion.php';
require_once '../includes/funciones.php';

$mi_id = $_SESSION['usuario'];
$id_respuesta = limpiarDato($_POST['id_respuesta']);
$id_pregunta = limpiarDato($_POST['id_pregunta']);

try {
    // La pregunta tiene que existir
    $sql = "SELECT id_pregunta, id_usuario FROM preguntas WHERE id_pregunta = :id_pregunta";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id_pregunta', $id_pregunta);
    $stmt->execute();
    $pregunta = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$pregunta) {
        $_SESSION['error'] = 'La pregunta no existe.';
        header('Location: ../vistas/foro.php');
        exit();
    }

    $volver = '../vistas/pregunta.php?id=' . $id_pregunta;

    // Solo el autor de la pregunta puede elegir la solución
    if ($pregunta['id_usuario'] != $mi_id) {
        $_SESSION['error'] = 'Solo el autor de la pregunta puede marcar la solución.';
        header('Location: ' . $volver);
        exit();
    }

    // La respuesta tiene que ser de ESTA pregunta
    $sql = "SELECT id_respuesta FROM respuestas WHERE id_respuesta = :id_respuesta AND id_pregunta = :id_pregunta";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id_respuesta', $id_respuesta);
    $stmt->bindParam(':id_pregunta', $id_pregunta);
    $stmt->execute();
    $respuesta = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al comprobar la respuesta: " . $e->getMessage();
    die();
}

if (!$respuesta) {
    $_SESSION['error'] = 'Esa respuesta no pertenece a esta pregunta.';
    header('Location: ' . $volver);
    exit();
}

// Cambio de solución (transacción: desmarcar la anterior y marcar la nueva)
try {
    $conexion->beginTransaction();

    // Quitar la solución anterior (si la había) de las respuestas de esta pregunta
    $sql = "UPDATE respuestas SET es_solucion = 0 WHERE id_pregunta = :id_pregunta";
    $stmt1 = $conexion->prepare($sql);
    $stmt1->bindParam(':id_pregunta', $id_pregunta);
    $stmt1->execute();

    // Marcar la elegida
    $sql = "UPDATE respuestas SET es_solucion = 1 WHERE id_respuesta = :id_respuesta AND id_pregunta = :id_pregunta";
    $stmt2 = $conexion->prepare($sql);
    $stmt2->bindParam(':id_respuesta', $id_respuesta);
    $stmt2->bindParam(':id_pregunta', $id_pregunta);
    $stmt2->execute();

    $conexion->commit();
} catch (PDOException $e) {
    $conexion->rollBack();
    echo "Error al marcar la solución: " . $e->getMessage();
    die();
}

$_SESSION['exito'] = 'Respuesta marcada como solución.';
header('Location: ' . $volver);
exit();
?>