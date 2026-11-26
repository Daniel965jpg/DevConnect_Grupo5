<?php
// PROCESO: DAR / QUITAR LIKE (toggle)
// Lo llaman los botones "Like" / "Quitar like" de vistas/pregunta.php (uno por la pregunta y otro por cada respuesta).
// Recibe por POST: tipo ('pregunta' o 'respuesta'), id (de la pregunta o de la respuesta) e id_pregunta (para volver a la vista).
// Si el usuario ya tenía like se borra; si no lo tenía se inserta.

session_start();

if (!isset($_SESSION['usuario'])) {
    $_SESSION['error'] = 'Tienes que iniciar sesión.';
    header('Location: ../vistas/foro.php');
    exit();
}

// Si se entra por GET o sin los datos, no hay nada que hacer
if ($_SERVER['REQUEST_METHOD'] != 'POST' || !isset($_POST['tipo']) || !isset($_POST['id']) || !isset($_POST['id_pregunta'])) {
    header('Location: ../vistas/foro.php');
    exit();
}

require_once '../conexion/conexion.php';
require_once '../includes/funciones.php';

$mi_id = $_SESSION['usuario'];
$tipo = limpiarDato($_POST['tipo']);
$id = limpiarDato($_POST['id']);
$id_pregunta = limpiarDato($_POST['id_pregunta']);

// Los ids tienen que ser números enteros positivos (los campos ocultos se pueden cambiar a mano)
if (!ctype_digit($id) || $id < 1 || !ctype_digit($id_pregunta) || $id_pregunta < 1) {
    $_SESSION['error'] = 'Datos no válidos.';
    header('Location: ../vistas/foro.php');
    exit();
}

if ($tipo != 'pregunta' && $tipo != 'respuesta') {
    $_SESSION['error'] = 'Tipo de like no válido.';
    header('Location: ../vistas/foro.php');
    exit();
}

$volver = '../vistas/pregunta.php?id=' . $id_pregunta;

try {
    // 1. La pregunta tiene que existir
    $sql = "SELECT id_pregunta FROM preguntas WHERE id_pregunta = :id_pregunta";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id_pregunta', $id_pregunta);
    $stmt->execute();
    $pregunta = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$pregunta) {
        $_SESSION['error'] = 'La pregunta no existe.';
        header('Location: ../vistas/foro.php');
        exit();
    }

    if ($tipo == 'pregunta') {
        // 2. El like es sobre la propia pregunta: el id tiene que ser el de esa pregunta
        if ($id != $id_pregunta) {
            $_SESSION['error'] = 'Datos no válidos.';
            header('Location: ' . $volver);
            exit();
        }

        // ¿Ya le había dado like?
        $sql = "SELECT COUNT(*) AS total FROM likes_preguntas WHERE id_usuario = :id_usuario AND id_pregunta = :id";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':id_usuario', $mi_id);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($fila['total'] > 0) {
            // Ya había like: se quita
            $sql = "DELETE FROM likes_preguntas WHERE id_usuario = :id_usuario AND id_pregunta = :id";
        } else {
            // No había like: se añade
            $sql = "INSERT INTO likes_preguntas (id_usuario, id_pregunta) VALUES (:id_usuario, :id)";
        }
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':id_usuario', $mi_id);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
    } else {
        // 2. La respuesta tiene que ser de ESTA pregunta
        $sql = "SELECT id_respuesta FROM respuestas WHERE id_respuesta = :id AND id_pregunta = :id_pregunta";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':id_pregunta', $id_pregunta);
        $stmt->execute();
        $respuesta = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$respuesta) {
            $_SESSION['error'] = 'Esa respuesta no pertenece a esta pregunta.';
            header('Location: ' . $volver);
            exit();
        }

        // 3. ¿Ya le había dado like?
        $sql = "SELECT COUNT(*) AS total FROM likes_respuestas WHERE id_usuario = :id_usuario AND id_respuesta = :id";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':id_usuario', $mi_id);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($fila['total'] > 0) {
            $sql = "DELETE FROM likes_respuestas WHERE id_usuario = :id_usuario AND id_respuesta = :id";
        } else {
            $sql = "INSERT INTO likes_respuestas (id_usuario, id_respuesta) VALUES (:id_usuario, :id)";
        }
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':id_usuario', $mi_id);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
    }
} catch (PDOException $e) {
    echo "Error al gestionar el like: " . $e->getMessage();
    die();
}

// Vuelve a la pregunta; la vista vuelve a contar y el botón cambia entre "Like" y "Quitar like"
header('Location: ' . $volver);
exit();
?>