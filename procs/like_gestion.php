<?php
// Gestión de likes en preguntas, respuestas y mensajes

session_start();

if (!isset($_SESSION['usuario'])) {
    $_SESSION['error'] = 'Tienes que iniciar sesión.';
    header('Location: ../vistas/login.php');
    exit();
}

// Si se entra por GET o sin los datos, no hay nada que hacer
if (!isset($_POST['tipo']) || !isset($_POST['id'])) {
    header('Location: ../vistas/foro.php');
    exit();
}

require_once '../conexion/conexion.php';
require_once '../includes/funciones.php';

$mi_id = $_SESSION['usuario'];
$tipo = limpiarDato($_POST['tipo']);
$id = limpiarDato($_POST['id']);
// No hace falta comprobar que el id sea un número: va en una consulta preparada,
// y si alguien lo cambia a mano el SELECT no encuentra nada y se avisa con un error.

if ($tipo != 'pregunta' && $tipo != 'respuesta' && $tipo != 'mensaje') {
    $_SESSION['error'] = 'Tipo de like no válido.';
    header('Location: ../vistas/foro.php');
    exit();
}

// Like en un mensaje del chat
if ($tipo == 'mensaje') {
    try {
        // El mensaje tiene que ser de una conversación mía (lo he enviado o recibido yo) y no estar eliminado.
        // Así nadie puede dar like a mensajes de chats ajenos cambiando el id.
        $sql = "SELECT id_emisor, id_receptor FROM mensajes
                WHERE id_mensaje = :id AND eliminado = 0
                  AND (id_emisor = :yo1 OR id_receptor = :yo2)";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':yo1', $mi_id);
        $stmt->bindParam(':yo2', $mi_id);
        $stmt->execute();
        $mensaje = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        echo "Error al comprobar el mensaje: " . $e->getMessage();
        die();
    }

    if (!$mensaje) {
        $_SESSION['error'] = 'No puedes dar like a ese mensaje.';
        header('Location: ../vistas/chat.php');
        exit();
    }

    // El compañero de chat es "el otro" del mensaje (== porque el id de sesión puede venir como texto)
    if ($mensaje['id_emisor'] == $mi_id) {
        $id_otro = $mensaje['id_receptor'];
    } else {
        $id_otro = $mensaje['id_emisor'];
    }

    try {
        // Ya le había dado like?
        $sql = "SELECT COUNT(*) AS total FROM likes_mensajes WHERE id_usuario = :id_usuario AND id_mensaje = :id";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':id_usuario', $mi_id);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($fila['total'] > 0) {
            $sql = "DELETE FROM likes_mensajes WHERE id_usuario = :id_usuario AND id_mensaje = :id";
        } else {
            $sql = "INSERT INTO likes_mensajes (id_usuario, id_mensaje) VALUES (:id_usuario, :id)";
        }
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':id_usuario', $mi_id);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
    } catch (PDOException $e) {
        echo "Error al gestionar el like: " . $e->getMessage();
        die();
    }

    header('Location: ../vistas/chat.php?usuario=' . $id_otro . '#fin');
    exit();
}

// Like en una pregunta o respuesta
if (!isset($_POST['id_pregunta'])) {
    header('Location: ../vistas/foro.php');
    exit();
}

$id_pregunta = limpiarDato($_POST['id_pregunta']);

$volver = '../vistas/pregunta.php?id=' . $id_pregunta;

try {
    // La pregunta tiene que existir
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
        // El like es sobre la propia pregunta: el id tiene que ser el de esa pregunta
        if ($id != $id_pregunta) {
            $_SESSION['error'] = 'Datos no válidos.';
            header('Location: ' . $volver);
            exit();
        }

        // Ya le había dado like?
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
        // La respuesta tiene que ser de ESTA pregunta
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

        // Ya le había dado like?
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

        // Ancla para que al volver la página baje directamente a esa respuesta
        $volver = $volver . '#respuesta-' . $id;
    }
} catch (PDOException $e) {
    echo "Error al gestionar el like: " . $e->getMessage();
    die();
}

// Vuelve a la pregunta; la vista vuelve a contar y el corazón sale relleno o vacío
header('Location: ' . $volver);
exit();
?>