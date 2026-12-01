<?php
// PROCESO: ENVIAR MENSAJE DE CHAT
// Lo llama el formulario de vistas/chat.php?usuario=X.
// Recibe: id_receptor, contenido (puede ir vacío si se manda algún archivo) y archivos[].
// Solo se puede escribir a amigos con la amistad aceptada.

session_start();

if (!isset($_SESSION['usuario'])) {
    $_SESSION['error'] = 'Tienes que iniciar sesión para usar el chat.';
    header('Location: ../vistas/foro.php');
    exit();
}

if (!isset($_POST['id_receptor']) || !isset($_POST['contenido'])) {
    header('Location: ../vistas/chat.php');
    exit();
}

require_once '../conexion/conexion.php';
require_once '../includes/funciones.php';

$mi_id = $_SESSION['usuario'];
$id_receptor = limpiarDato($_POST['id_receptor']);
$contenido = limpiarDato($_POST['contenido']);

// 1. Tiene que haber una amistad ACEPTADA entre los dos (en cualquiera de los dos sentidos)
try {
    $sql = "SELECT id_amistad FROM amistades
            WHERE estado = 'aceptada'
              AND ((id_solicitante = :yo1 AND id_destinatario = :otro1)
                OR (id_solicitante = :otro2 AND id_destinatario = :yo2))";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':yo1', $mi_id);
    $stmt->bindParam(':otro1', $id_receptor);
    $stmt->bindParam(':otro2', $id_receptor);
    $stmt->bindParam(':yo2', $mi_id);
    $stmt->execute();
    $amistad = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al comprobar la amistad: " . $e->getMessage();
    die();
}

if (!$amistad) {
    $_SESSION['error'] = 'Solo puedes enviar mensajes a tus amigos.';
    header('Location: ../vistas/chat.php');
    exit();
}

// A partir de aquí ya sabemos que el receptor es válido
$volver = '../vistas/chat.php?usuario=' . $id_receptor . '#fin';

if (mb_strlen($contenido) > 250) {
    $_SESSION['error'] = 'El mensaje no puede superar los 250 caracteres.';
    header('Location: ' . $volver);
    exit();
}

// 2. Subir los adjuntos (si hay), igual que en las respuestas del foro
$extensiones_permitidas = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'txt', 'zip');
$tamano_maximo = 2 * 1024 * 1024; // 2 MB
$subidos = array();

if (isset($_FILES['archivos'])) {
    $total_archivos = count($_FILES['archivos']['name']);

    for ($i = 0; $i < $total_archivos; $i++) {
        // Posición vacía = no se eligió fichero
        if (empty($_FILES['archivos']['name'][$i])) {
            continue;
        }

        $archivo = array(
            'name' => $_FILES['archivos']['name'][$i],
            'tmp_name' => $_FILES['archivos']['tmp_name'][$i],
            'error' => $_FILES['archivos']['error'][$i],
            'size' => $_FILES['archivos']['size'][$i]
        );

        $resultado = subirArchivo($archivo, $extensiones_permitidas, $tamano_maximo, '../uploads/');

        if ($resultado['ok']) {
            $subidos[] = array('nombre' => $resultado['nombre'], 'original' => $archivo['name']);
        } else {
            // Si falla uno no se envía nada y se borran los que ya se habían subido
            foreach ($subidos as $subido) {
                eliminarArchivo('../uploads/' . $subido['nombre']);
            }
            $_SESSION['error'] = $archivo['name'] . ': ' . $resultado['error'];
            header('Location: ' . $volver);
            exit();
        }
    }
}

// 3. El texto puede ir vacío solo si se manda al menos un archivo
$hay_adjuntos = false;
if (count($subidos) > 0) {
    $hay_adjuntos = true;
}

if (empty($contenido) && !$hay_adjuntos) {
    $_SESSION['error'] = 'Escribe un mensaje o adjunta un archivo.';
    header('Location: ' . $volver);
    exit();
}

// Si no hay texto guardamos NULL (la columna contenido lo permite) en vez de una cadena vacía
if (empty($contenido)) {
    $contenido = null;
}

// 4. Guardar en la BD. Mensaje solo → un INSERT sin transacción.
//    Mensaje + adjuntos → varios INSERT encadenados dentro de una transacción.
try {
    if ($hay_adjuntos) {
        $conexion->beginTransaction();
    }

    $sql = "INSERT INTO mensajes (id_emisor, id_receptor, contenido) VALUES (:id_emisor, :id_receptor, :contenido)";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id_emisor', $mi_id);
    $stmt->bindParam(':id_receptor', $id_receptor);
    $stmt->bindParam(':contenido', $contenido);
    $stmt->execute();

    if ($hay_adjuntos) {
        $id_mensaje = $conexion->lastInsertId();

        $sql = "INSERT INTO adjuntos (id_mensaje, ruta_archivo, nombre_original) VALUES (:id_mensaje, :ruta_archivo, :nombre_original)";
        $stmt_adjunto = $conexion->prepare($sql);

        foreach ($subidos as $subido) {
            $ruta_archivo = $subido['nombre'];
            $nombre_original = $subido['original'];
            $stmt_adjunto->bindParam(':id_mensaje', $id_mensaje);
            $stmt_adjunto->bindParam(':ruta_archivo', $ruta_archivo);
            $stmt_adjunto->bindParam(':nombre_original', $nombre_original);
            $stmt_adjunto->execute();
        }

        $conexion->commit();
    }
} catch (PDOException $e) {
    if ($hay_adjuntos) {
        $conexion->rollBack();
        foreach ($subidos as $subido) {
            eliminarArchivo('../uploads/' . $subido['nombre']);
        }
    }
    echo "Error al enviar el mensaje: " . $e->getMessage();
    die();
}

// Sin mensaje de éxito: en un chat basta con ver el mensaje nuevo al final
header('Location: ' . $volver);
exit();
?>
