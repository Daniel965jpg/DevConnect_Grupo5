<?php
// PROCESO: MARCAR RESPUESTA COMO SOLUCIÓN
// Lo llama el botón "Marcar como solución" de vistas/pregunta.php (solo lo ve el autor de la pregunta).
// Recibe: id_respuesta e id_pregunta.
// Una pregunta solo puede tener una solución, así que primero se desmarca la anterior y luego se marca la nueva.

session_start();

if (!isset($_SESSION['usuario'])) {
    $_SESSION['error'] = 'Tienes que iniciar sesión.';
    header('Location: ../vistas/foro.php');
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
    // 1. La pregunta tiene que existir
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

    // 2. Solo el autor de la pregunta puede elegir la solución
    if ($pregunta['id_usuario'] != $mi_id) {
        $_SESSION['error'] = 'Solo el autor de la pregunta puede marcar la solución.';
        header('Location: ' . $volver);
        exit();
    }

    // 3. La respuesta tiene que ser de ESTA pregunta (los ids ocultos se pueden cambiar a mano)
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

// 4. Dos UPDATE que van juntos → transacción. Si fallara el segundo, la pregunta
//    se quedaría sin solución, así que con rollBack() se deshace también el primero.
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