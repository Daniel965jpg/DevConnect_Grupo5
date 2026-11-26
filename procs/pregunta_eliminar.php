<?php
// PROCESO: ELIMINAR PREGUNTA
// Lo llama el formulario de vistas/mis_preguntas.php.
// Recibe: id_pregunta. Solo el autor puede borrarla.
// La BD no tiene ON DELETE CASCADE, así que se borra a mano de hijos a padre:
// adjuntos (de la pregunta y de sus respuestas) → likes → respuestas → pregunta.

session_start();

if (!isset($_SESSION['usuario'])) {
    $_SESSION['error'] = 'Tienes que iniciar sesión para eliminar una pregunta.';
    header('Location: ../vistas/foro.php');
    exit();
}

if (!isset($_POST['id_pregunta'])) {
    header('Location: ../vistas/mis_preguntas.php');
    exit();
}

require_once '../conexion/conexion.php';
require_once '../includes/funciones.php';

$mi_id = $_SESSION['usuario'];
$id_pregunta = limpiarDato($_POST['id_pregunta']);

try {
    // 1. La pregunta tiene que existir y ser mía
    $sql = "SELECT id_usuario FROM preguntas WHERE id_pregunta = :id_pregunta";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id_pregunta', $id_pregunta);
    $stmt->execute();
    $pregunta = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al comprobar la pregunta: " . $e->getMessage();
    die();
}

if (!$pregunta) {
    $_SESSION['error'] = 'La pregunta que quieres eliminar no existe.';
    header('Location: ../vistas/mis_preguntas.php');
    exit();
}

// == porque el id de la sesión puede venir como texto y el de la BD como número
if ($pregunta['id_usuario'] != $mi_id) {
    $_SESSION['error'] = 'Solo puedes eliminar tus propias preguntas.';
    header('Location: ../vistas/mis_preguntas.php');
    exit();
}

try {
    // 2. Antes de borrar apuntamos los ficheros de los adjuntos (de la pregunta y de sus respuestas),
    //    porque después ya no podremos consultarlos
    $sql = "SELECT ruta_archivo FROM adjuntos
            WHERE id_pregunta = :id_pregunta
               OR id_respuesta IN (SELECT id_respuesta FROM respuestas WHERE id_pregunta = :id_pregunta2)";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id_pregunta', $id_pregunta);
    $stmt->bindParam(':id_pregunta2', $id_pregunta);
    $stmt->execute();
    $ficheros = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al consultar los adjuntos: " . $e->getMessage();
    die();
}

// 3. Varios DELETE encadenados → transacción: o se borra todo o no se borra nada
try {
    $conexion->beginTransaction();

    // Adjuntos de las respuestas de la pregunta
    $sql = "DELETE FROM adjuntos WHERE id_respuesta IN (SELECT id_respuesta FROM respuestas WHERE id_pregunta = :id_pregunta)";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id_pregunta', $id_pregunta);
    $stmt->execute();

    // Adjuntos de la propia pregunta
    $sql = "DELETE FROM adjuntos WHERE id_pregunta = :id_pregunta";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id_pregunta', $id_pregunta);
    $stmt->execute();

    // Likes de las respuestas de la pregunta
    $sql = "DELETE FROM likes_respuestas WHERE id_respuesta IN (SELECT id_respuesta FROM respuestas WHERE id_pregunta = :id_pregunta)";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id_pregunta', $id_pregunta);
    $stmt->execute();

    // Likes de la pregunta
    $sql = "DELETE FROM likes_preguntas WHERE id_pregunta = :id_pregunta";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id_pregunta', $id_pregunta);
    $stmt->execute();

    // Respuestas
    $sql = "DELETE FROM respuestas WHERE id_pregunta = :id_pregunta";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id_pregunta', $id_pregunta);
    $stmt->execute();

    // Por último la pregunta (con el id de usuario en el WHERE por seguridad)
    $sql = "DELETE FROM preguntas WHERE id_pregunta = :id_pregunta AND id_usuario = :id_usuario";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id_pregunta', $id_pregunta);
    $stmt->bindParam(':id_usuario', $mi_id);
    $stmt->execute();

    $conexion->commit();
} catch (PDOException $e) {
    $conexion->rollBack();
    echo "Error al eliminar la pregunta: " . $e->getMessage();
    die();
}

// 4. Con la transacción confirmada borramos los ficheros físicos
foreach ($ficheros as $fichero) {
    eliminarArchivo('../uploads/' . $fichero['ruta_archivo']);
}

$_SESSION['exito'] = 'Pregunta eliminada.';
header('Location: ../vistas/mis_preguntas.php');
exit();
?>
