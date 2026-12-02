<?php
// Vista del chat a pantalla completa (lista de amigos y conversación)

session_start();

if (!isset($_SESSION['usuario'])) {
    $_SESSION['error'] = 'Tienes que iniciar sesión para usar el chat.';
    header('Location: login.php');
    exit();
}

require_once '../conexion/conexion.php';
require_once '../includes/funciones.php';

$mi_id = $_SESSION['usuario'];

// Pestaña de la columna izquierda: por defecto "chats"
$vista = 'chats';
if (isset($_GET['vista']) && $_GET['vista'] == 'solicitudes') {
    $vista = 'solicitudes';
}

// Texto del buscador de usuarios (va por GET porque solo es una búsqueda)
$buscar = '';
if (isset($_GET['buscar'])) {
    $buscar = limpiarDato($_GET['buscar']);
}

$resultados = array();
$amigos = array();
$recibidas = array();
$enviadas = array();

// Mi nombre y foto ya los carga componentes/header.php ($usuario_header y $foto_header)

try {
    // Buscador: usuarios cuyo username o nombre real contiene el texto (menos yo)
    if (!empty($buscar)) {
        $buscar_like = '%' . $buscar . '%';
        $sql = "SELECT id_usuario, username, nom_real, foto_perfil FROM usuarios
                WHERE (username LIKE :buscar_username OR nom_real LIKE :buscar_nombre) AND id_usuario != :yo
                ORDER BY username";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':buscar_username', $buscar_like);
        $stmt->bindParam(':buscar_nombre', $buscar_like);
        $stmt->bindParam(':yo', $mi_id);
        $stmt->execute();
        $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Relación con cada resultado (preparada una vez fuera, ejecutada en cada vuelta)
        $sql = "SELECT id_solicitante, estado FROM amistades
                WHERE (id_solicitante = :yo1 AND id_destinatario = :otro1)
                   OR (id_solicitante = :otro2 AND id_destinatario = :yo2)";
        $stmt_relacion = $conexion->prepare($sql);

        foreach ($resultados as $i => $resultado) {
            $id_otro = $resultado['id_usuario'];
            $stmt_relacion->bindParam(':yo1', $mi_id);
            $stmt_relacion->bindParam(':otro1', $id_otro);
            $stmt_relacion->bindParam(':otro2', $id_otro);
            $stmt_relacion->bindParam(':yo2', $mi_id);
            $stmt_relacion->execute();
            // false si no hay ninguna relación entre los dos
            $resultados[$i]['amistad'] = $stmt_relacion->fetch(PDO::FETCH_ASSOC);
        }
    }

    if ($vista == 'chats') {
        // Mis amigos: amistad aceptada en cualquier sentido
        $sql = "SELECT id_usuario, username, foto_perfil FROM usuarios
                WHERE id_usuario IN (SELECT id_destinatario FROM amistades WHERE id_solicitante = :yo1 AND estado = 'aceptada')
                   OR id_usuario IN (SELECT id_solicitante FROM amistades WHERE id_destinatario = :yo2 AND estado = 'aceptada')
                ORDER BY username";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':yo1', $mi_id);
        $stmt->bindParam(':yo2', $mi_id);
        $stmt->execute();
        $amigos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Último mensaje y mensajes sin leer de cada amigo (las dos consultas se preparan una vez fuera del foreach)
        $sql = "SELECT id_emisor, contenido, fecha_envio, eliminado FROM mensajes
                WHERE (id_emisor = :yo1 AND id_receptor = :otro1)
                   OR (id_emisor = :otro2 AND id_receptor = :yo2)
                ORDER BY fecha_envio DESC, id_mensaje DESC
                LIMIT 1";
        $stmt_ultimo = $conexion->prepare($sql);

        $sql = "SELECT COUNT(*) AS total FROM mensajes
                WHERE id_emisor = :otro AND id_receptor = :yo AND leido = 0 AND eliminado = 0";
        $stmt_no_leidos = $conexion->prepare($sql);

        foreach ($amigos as $i => $fila_amigo) {
            $id_otro = $fila_amigo['id_usuario'];

            $stmt_ultimo->bindParam(':yo1', $mi_id);
            $stmt_ultimo->bindParam(':otro1', $id_otro);
            $stmt_ultimo->bindParam(':otro2', $id_otro);
            $stmt_ultimo->bindParam(':yo2', $mi_id);
            $stmt_ultimo->execute();
            $amigos[$i]['ultimo'] = $stmt_ultimo->fetch(PDO::FETCH_ASSOC);

            $stmt_no_leidos->bindParam(':otro', $id_otro);
            $stmt_no_leidos->bindParam(':yo', $mi_id);
            $stmt_no_leidos->execute();
            $fila = $stmt_no_leidos->fetch(PDO::FETCH_ASSOC);
            $amigos[$i]['no_leidos'] = $fila['total'];
        }
    } else {
        // Solicitudes que me han enviado A MÍ y siguen pendientes
        $sql = "SELECT id_usuario, username, foto_perfil FROM usuarios
                WHERE id_usuario IN (SELECT id_solicitante FROM amistades WHERE id_destinatario = :yo AND estado = 'pendiente')
                ORDER BY username";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':yo', $mi_id);
        $stmt->execute();
        $recibidas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Solicitudes que he enviado yo y todavía no han contestado
        $sql = "SELECT id_usuario, username, foto_perfil FROM usuarios
                WHERE id_usuario IN (SELECT id_destinatario FROM amistades WHERE id_solicitante = :yo AND estado = 'pendiente')
                ORDER BY username";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':yo', $mi_id);
        $stmt->execute();
        $enviadas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    echo "Error al cargar el chat: " . $e->getMessage();
    die();
}

// Si se ha elegido un amigo, comprobamos que lo es y cargamos la conversación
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
        $sql = "SELECT id_usuario, username, nom_real, foto_perfil FROM usuarios WHERE id_usuario = :id_amigo";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':id_amigo', $id_amigo);
        $stmt->execute();
        $amigo = $stmt->fetch(PDO::FETCH_ASSOC);

        // Mensajes entre los dos, del más antiguo al más nuevo, con total_likes y mi_like
        $sql = "SELECT mensajes.id_mensaje, mensajes.id_emisor, mensajes.contenido, mensajes.fecha_envio, mensajes.eliminado,
                       (SELECT COUNT(*) FROM likes_mensajes WHERE likes_mensajes.id_mensaje = mensajes.id_mensaje) AS total_likes,
                       (SELECT COUNT(*) FROM likes_mensajes WHERE likes_mensajes.id_mensaje = mensajes.id_mensaje AND likes_mensajes.id_usuario = :yo3) AS mi_like
                FROM mensajes
                WHERE (mensajes.id_emisor = :yo1 AND mensajes.id_receptor = :otro1)
                   OR (mensajes.id_emisor = :otro2 AND mensajes.id_receptor = :yo2)
                ORDER BY mensajes.fecha_envio ASC, mensajes.id_mensaje ASC";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':yo3', $mi_id);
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

// Las pestañas conservan la conversación abierta (si la hay) para no cerrarla al cambiar de pestaña
$extra_url = '';
if ($amigo) {
    $extra_url = '&usuario=' . $amigo['id_usuario'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hexora - Chat</title>
    <link rel="icon" type="image/png" href="../img/favicon_hexora.png?v=2">
    <!-- FontAwesome por CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../styles/styles.css">
</head>
<body class="pagina-chat-completa">
    <?php require_once 'componentes/header.php'; ?>

    <!-- conversacion-abierta: en el móvil solo se ve una columna (la lista o la conversación) -->
    <main class="app-chat<?php if ($amigo) { echo ' conversacion-abierta'; } ?>">
        <?php require_once 'componentes/chat_lista.php'; ?>

        <?php require_once 'componentes/chat_conversacion.php'; ?>
    </main>

    <?php if ($amigo) { ?>
        <!-- La recarga automática solo tiene sentido con una conversación abierta -->
        <script src="../js/chat.js"></script>
    <?php } ?>
</body>
</html>