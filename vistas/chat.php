<?php
// VISTA: CHAT PRIVADO
// Privada (hace falta sesión). A la izquierda la lista de amigos aceptados y, si se elige uno
// con chat.php?usuario=X, el historial de mensajes con él y el formulario para escribirle.
// El formulario se envía a ../procs/chat_enviar.php con id_receptor, contenido y archivos[].

session_start();

if (!isset($_SESSION['usuario'])) {
    $_SESSION['error'] = 'Tienes que iniciar sesión para usar el chat.';
    header('Location: foro.php');
    exit();
}

require_once '../conexion/conexion.php';
require_once '../includes/funciones.php';

$mi_id = $_SESSION['usuario'];

try {
    // 1. Mis amigos: los usuarios con los que tengo una amistad aceptada en cualquiera de los dos sentidos
    $sql = "SELECT id_usuario, username, foto_perfil FROM usuarios
            WHERE id_usuario IN (SELECT id_destinatario FROM amistades WHERE id_solicitante = :yo1 AND estado = 'aceptada')
               OR id_usuario IN (SELECT id_solicitante FROM amistades WHERE id_destinatario = :yo2 AND estado = 'aceptada')
            ORDER BY username";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':yo1', $mi_id);
    $stmt->bindParam(':yo2', $mi_id);
    $stmt->execute();
    $amigos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al cargar los amigos: " . $e->getMessage();
    die();
}

// 2. Si se ha elegido un amigo, comprobamos que de verdad lo es y cargamos la conversación
$amigo = false;
$mensajes = array();

if (isset($_GET['usuario'])) {
    $id_amigo = limpiarDato($_GET['usuario']);

    try {
        // Que la amistad exista y esté aceptada (alguien podría cambiar el id en la URL)
        $sql = "SELECT id_amistad FROM amistades
                WHERE estado = 'aceptada'
                  AND ((id_solicitante = :yo1 AND id_destinatario = :otro1)
                    OR (id_solicitante = :otro2 AND id_destinatario = :yo2))";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':yo1', $mi_id);
        $stmt->bindParam(':otro1', $id_amigo);
        $stmt->bindParam(':otro2', $id_amigo);
        $stmt->bindParam(':yo2', $mi_id);
        $stmt->execute();
        $amistad = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        echo "Error al comprobar la amistad: " . $e->getMessage();
        die();
    }

    if (!$amistad) {
        $_SESSION['error'] = 'Solo puedes chatear con tus amigos.';
        header('Location: chat.php');
        exit();
    }

    try {
        // Datos del amigo para la cabecera de la conversación
        $sql = "SELECT id_usuario, username FROM usuarios WHERE id_usuario = :id_amigo";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':id_amigo', $id_amigo);
        $stmt->execute();
        $amigo = $stmt->fetch(PDO::FETCH_ASSOC);

        // Mensajes entre los dos (los que yo le mando y los que él me manda), del más antiguo al más nuevo
        $sql = "SELECT id_mensaje, id_emisor, contenido, fecha_envio, eliminado FROM mensajes
                WHERE (id_emisor = :yo1 AND id_receptor = :otro1)
                   OR (id_emisor = :otro2 AND id_receptor = :yo2)
                ORDER BY fecha_envio ASC, id_mensaje ASC";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':yo1', $mi_id);
        $stmt->bindParam(':otro1', $id_amigo);
        $stmt->bindParam(':otro2', $id_amigo);
        $stmt->bindParam(':yo2', $mi_id);
        $stmt->execute();
        $mensajes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Adjuntos de cada mensaje (preparada una vez, ejecutada en cada vuelta)
        $sql = "SELECT ruta_archivo, nombre_original FROM adjuntos WHERE id_mensaje = :id_mensaje";
        $stmt_adjuntos = $conexion->prepare($sql);

        foreach ($mensajes as $i => $mensaje) {
            $id_mensaje = $mensaje['id_mensaje'];
            $stmt_adjuntos->bindParam(':id_mensaje', $id_mensaje);
            $stmt_adjuntos->execute();
            $mensajes[$i]['adjuntos'] = $stmt_adjuntos->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (PDOException $e) {
        echo "Error al cargar la conversación: " . $e->getMessage();
        die();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DevConnect - Chat</title>
    <link rel="stylesheet" href="../styles/styles.css">
</head>
<body>
    <?php require_once 'componentes/header.php'; ?>

    <main class="contenedor-principal pagina-chat">
        <?php
        if (isset($_SESSION['error'])) {
            echo "<div class='aviso aviso-error'>" . $_SESSION['error'] . "</div>";
            unset($_SESSION['error']);
        }
        if (isset($_SESSION['exito'])) {
            echo "<div class='aviso aviso-exito'>" . $_SESSION['exito'] . "</div>";
            unset($_SESSION['exito']);
        }
        ?>

        <h1>Chat</h1>

        <!-- LISTA DE AMIGOS -->
        <aside class="lista-amigos">
            <h2>Mis amigos</h2>
            <?php if (count($amigos) == 0) { ?>
                <p>Todavía no tienes amigos. Búscalos en <a href="usuarios.php">Usuarios</a>.</p>
            <?php } ?>
            <ul>
                <?php foreach ($amigos as $fila_amigo) { ?>
                    <?php
                    if ($fila_amigo['foto_perfil'] == 'default.jpg') {
                        $foto = '../img/default.jpg';
                    } else {
                        $foto = '../uploads/' . htmlspecialchars($fila_amigo['foto_perfil']);
                    }
                    ?>
                    <li>
                        <!-- Pasa por un proceso que marca como leídos sus mensajes y vuelve aquí -->
                        <a href="../procs/chat_leer.php?usuario=<?php echo $fila_amigo['id_usuario']; ?>">
                            <img src="<?php echo $foto; ?>" alt="Foto de <?php echo $fila_amigo['username']; ?>" width="30" height="30">
                            <?php echo $fila_amigo['username']; ?>
                        </a>
                    </li>
                <?php } ?>
            </ul>
        </aside>

        <!-- CONVERSACIÓN -->
        <section class="conversacion">
            <?php if (!$amigo) { ?>
                <p>Elige un amigo de la lista para ver la conversación.</p>
            <?php } else { ?>
                <h2>Conversación con <?php echo $amigo['username']; ?></h2>

                <?php if (count($mensajes) == 0) { ?>
                    <p>Aún no hay mensajes. ¡Escribe el primero!</p>
                <?php } ?>

                <?php foreach ($mensajes as $mensaje) { ?>
                    <?php
                    // Clase distinta según quién lo ha enviado, para poder ponerlos a un lado u otro con CSS
                    if ($mensaje['id_emisor'] == $mi_id) {
                        $clase = 'mensaje mensaje-mio';
                        $autor = 'Tú';
                    } else {
                        $clase = 'mensaje mensaje-otro';
                        $autor = $amigo['username'];
                    }
                    ?>
                    <div class="<?php echo $clase; ?>">
                        <p>
                            <strong><?php echo $autor; ?></strong>
                            · <?php echo date('d/m/Y H:i', strtotime($mensaje['fecha_envio'])); ?>
                        </p>

                        <?php if ($mensaje['eliminado'] == 1) { ?>
                            <!-- Borrado lógico: el mensaje sigue en la BD pero no se enseña su contenido -->
                            <p><em>Mensaje eliminado</em></p>
                        <?php } else { ?>
                            <?php if (!empty($mensaje['contenido'])) { ?>
                                <p><?php echo nl2br($mensaje['contenido']); ?></p>
                            <?php } ?>

                            <?php if (count($mensaje['adjuntos']) > 0) { ?>
                                <ul>
                                    <?php foreach ($mensaje['adjuntos'] as $adjunto) { ?>
                                        <?php
                                        // Si la extensión es de imagen se muestra la miniatura; si no, el nombre del archivo
                                        $partes = explode('.', $adjunto['ruta_archivo']);
                                        $extension = strtolower(end($partes));
                                        ?>
                                        <li>
                                            <a href="../uploads/<?php echo htmlspecialchars($adjunto['ruta_archivo']); ?>" target="_blank" rel="noopener noreferrer">
                                                <?php if (in_array($extension, array('jpg', 'jpeg', 'png', 'gif', 'webp'))) { ?>
                                                    <img src="../uploads/<?php echo htmlspecialchars($adjunto['ruta_archivo']); ?>" alt="<?php echo htmlspecialchars($adjunto['nombre_original']); ?>" width="200">
                                                <?php } else { ?>
                                                    <?php echo htmlspecialchars($adjunto['nombre_original']); ?>
                                                <?php } ?>
                                            </a>
                                        </li>
                                    <?php } ?>
                                </ul>
                            <?php } ?>

                            <?php if ($mensaje['id_emisor'] == $mi_id) { ?>
                                <!-- Solo se pueden borrar los mensajes propios que no estén ya eliminados -->
                                <form action="../procs/mensaje_eliminar.php" method="POST">
                                    <input type="hidden" name="id_mensaje" value="<?php echo $mensaje['id_mensaje']; ?>">
                                    <input type="hidden" name="id_receptor" value="<?php echo $amigo['id_usuario']; ?>">
                                    <button type="submit" class="boton-peligro boton-pequeno">Eliminar</button>
                                </form>
                            <?php } ?>
                        <?php } ?>
                    </div>
                <?php } ?>

                <!-- Ancla para que al redirigir con chat.php?usuario=X#fin la página baje al último mensaje -->
                <div id="fin"></div>

                <!-- El texto puede ir vacío si se manda solo un archivo (contenido admite NULL en la BD) -->
                <form action="../procs/chat_enviar.php" method="POST" enctype="multipart/form-data" class="formulario">
                    <input type="hidden" name="id_receptor" value="<?php echo $amigo['id_usuario']; ?>">
                    <input type="hidden" name="MAX_FILE_SIZE" value="2097152">

                    <label for="contenido">Mensaje (máximo 250 caracteres)</label>
                    <textarea id="contenido" name="contenido" maxlength="250" rows="3"></textarea>

                    <label for="archivos">Adjuntos (opcional)</label>
                    <input type="file" id="archivos" name="archivos[]" multiple>

                    <button type="submit">Enviar</button>
                </form>
            <?php } ?>
        </section>
    </main>
</body>
</html>