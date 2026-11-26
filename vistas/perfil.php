<?php
// VISTA: PERFIL DE USUARIO
// - perfil.php?id=X → perfil del usuario X (público)
// - perfil.php      → mi propio perfil (si hay sesión)
// En el perfil de OTRO (con sesión) salen los botones de amistad → ../procs/amistad_gestion.php (accion, id_usuario, origen=perfil).
// En MI perfil salen mis amigos, las solicitudes que me han llegado y el formulario de edición
// → ../procs/perfil_editar.php (username, nom_real, correo, foto).

session_start();

require_once '../conexion/conexion.php';
require_once '../includes/funciones.php';

$mi_id = '';
if (isset($_SESSION['usuario'])) {
    $mi_id = $_SESSION['usuario'];
}

// De quién es el perfil que queremos ver?
if (isset($_GET['id'])) {
    $id_perfil = limpiarDato($_GET['id']);
} elseif ($mi_id != '') {
    $id_perfil = $mi_id;
} else {
    $_SESSION['error'] = 'Inicia sesión para ver tu perfil.';
    header('Location: foro.php');
    exit();
}

try {
    // Datos del usuario
    $sql = "SELECT id_usuario, username, nom_real, correo, foto_perfil FROM usuarios WHERE id_usuario = :id_usuario";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id_usuario', $id_perfil);
    $stmt->execute();
    $perfil = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al cargar el perfil: " . $e->getMessage();
    die();
}

if (!$perfil) {
    $_SESSION['error'] = 'El usuario que buscas no existe.';
    header('Location: foro.php');
    exit();
}

//Es mi propio perfil? (== porque el id de sesión puede venir como texto)
$es_mio = false;
if ($mi_id != '' && $perfil['id_usuario'] == $mi_id) {
    $es_mio = true;
}

// Foto: la de por defecto está en img/ y las subidas en uploads/
if ($perfil['foto_perfil'] == 'default.jpg') {
    $foto_perfil = '../img/default.jpg';
} else {
    $foto_perfil = '../uploads/' . htmlspecialchars($perfil['foto_perfil']);
}

$amistad = false;
$amigos = array();
$solicitudes = array();

try {
    // Sus preguntas, de la más nueva a la más antigua
    $sql = "SELECT preguntas.id_pregunta, preguntas.titulo, preguntas.fecha_publicacion, categorias.nombre AS categoria,
                   (SELECT COUNT(*) FROM respuestas WHERE respuestas.id_pregunta = preguntas.id_pregunta AND respuestas.es_solucion = 1) AS resuelta
            FROM preguntas
            INNER JOIN categorias ON preguntas.id_categoria = categorias.id_categoria
            WHERE preguntas.id_usuario = :id_usuario
            ORDER BY preguntas.fecha_publicacion DESC";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id_usuario', $id_perfil);
    $stmt->execute();
    $preguntas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($es_mio) {
        //  Mis amigos (amistad aceptada en cualquiera de los dos sentidos)
        $sql = "SELECT id_usuario, username FROM usuarios
                WHERE id_usuario IN (SELECT id_destinatario FROM amistades WHERE id_solicitante = :yo1 AND estado = 'aceptada')
                   OR id_usuario IN (SELECT id_solicitante FROM amistades WHERE id_destinatario = :yo2 AND estado = 'aceptada')
                ORDER BY username";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':yo1', $mi_id);
        $stmt->bindParam(':yo2', $mi_id);
        $stmt->execute();
        $amigos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Solicitudes pendientes que me han enviado A MÍ
        $sql = "SELECT id_usuario, username FROM usuarios
                WHERE id_usuario IN (SELECT id_solicitante FROM amistades WHERE id_destinatario = :yo AND estado = 'pendiente')
                ORDER BY username";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':yo', $mi_id);
        $stmt->execute();
        $solicitudes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } elseif ($mi_id != '') {
        // Perfil de otro con sesión: relación entre los dos (en cualquiera de los dos sentidos)
        $sql = "SELECT id_solicitante, id_destinatario, estado FROM amistades
                WHERE (id_solicitante = :yo1 AND id_destinatario = :otro1)
                   OR (id_solicitante = :otro2 AND id_destinatario = :yo2)";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':yo1', $mi_id);
        $stmt->bindParam(':otro1', $id_perfil);
        $stmt->bindParam(':otro2', $id_perfil);
        $stmt->bindParam(':yo2', $mi_id);
        $stmt->execute();
        $amistad = $stmt->fetch(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    echo "Error al cargar el perfil: " . $e->getMessage();
    die();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DevConnect - Perfil de <?php echo $perfil['username']; ?></title>
    <link rel="stylesheet" href="../styles/styles.css">
</head>
<body>
    <?php require_once 'componentes/header.php'; ?>

    <?php
    if (!isset($_SESSION['usuario'])) {
        require_once 'componentes/modal_login.php';
    }
    ?>

    <main class="contenedor-principal">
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

        <!-- DATOS DEL USUARIO -->
        <section class="cabecera-perfil">
            <img src="<?php echo $foto_perfil; ?>" alt="Foto de <?php echo $perfil['username']; ?>" class="foto-perfil" width="120" height="120">
            <h1><?php echo $perfil['username']; ?></h1>
            <p><?php echo $perfil['nom_real']; ?></p>
            <?php if ($es_mio) { ?>
                <!-- El correo solo lo ve el propio usuario -->
                <p><?php echo $perfil['correo']; ?></p>
            <?php } ?>
        </section>

        <!-- AMISTAD (perfil de otro y con sesión) -->
        <?php if (!$es_mio && $mi_id != '') { ?>
            <section>
                <h2>Amistad</h2>

                <?php if (!$amistad) { ?>
                    <form action="../procs/amistad_gestion.php" method="POST" class="grupo-botones">
                        <input type="hidden" name="id_usuario" value="<?php echo $perfil['id_usuario']; ?>">
                        <input type="hidden" name="origen" value="perfil">
                        <button type="submit" name="accion" value="enviar" class="boton boton-primario">Enviar solicitud</button>
                        <button type="submit" name="accion" value="bloquear" class="boton boton-peligro">Bloquear</button>
                    </form>

                <?php } elseif ($amistad['estado'] == 'aceptada') { ?>
                    <p>Sois amigos. <a href="chat.php?usuario=<?php echo $perfil['id_usuario']; ?>#fin">Abrir chat</a></p>
                    <form action="../procs/amistad_gestion.php" method="POST" class="grupo-botones">
                        <input type="hidden" name="id_usuario" value="<?php echo $perfil['id_usuario']; ?>">
                        <input type="hidden" name="origen" value="perfil">
                        <button type="submit" name="accion" value="eliminar" class="boton boton-secundario">Eliminar amigo</button>
                        <button type="submit" name="accion" value="bloquear" class="boton boton-peligro">Bloquear</button>
                    </form>

                <?php } elseif ($amistad['estado'] == 'pendiente' && $amistad['id_solicitante'] == $mi_id) { ?>
                    <!-- La he enviado yo: puedo cancelarla (eliminar borra la fila) -->
                    <p>Solicitud enviada, pendiente de respuesta.</p>
                    <form action="../procs/amistad_gestion.php" method="POST" class="grupo-botones">
                        <input type="hidden" name="id_usuario" value="<?php echo $perfil['id_usuario']; ?>">
                        <input type="hidden" name="origen" value="perfil">
                        <button type="submit" name="accion" value="eliminar" class="boton boton-secundario">Cancelar solicitud</button>
                        <button type="submit" name="accion" value="bloquear" class="boton boton-peligro">Bloquear</button>
                    </form>

                <?php } elseif ($amistad['estado'] == 'pendiente') { ?>
                    <!-- Me la ha enviado él/ella -->
                    <p>Te ha enviado una solicitud de amistad.</p>
                    <form action="../procs/amistad_gestion.php" method="POST" class="grupo-botones">
                        <input type="hidden" name="id_usuario" value="<?php echo $perfil['id_usuario']; ?>">
                        <input type="hidden" name="origen" value="perfil">
                        <button type="submit" name="accion" value="aceptar" class="boton boton-primario">Aceptar</button>
                        <button type="submit" name="accion" value="rechazar" class="boton boton-secundario">Rechazar</button>
                        <button type="submit" name="accion" value="bloquear" class="boton boton-peligro">Bloquear</button>
                    </form>

                <?php } elseif ($amistad['id_solicitante'] == $mi_id) { ?>
                    <!-- Bloqueado por mí: en amistades el que bloquea queda como id_solicitante -->
                    <p>Has bloqueado a este usuario.</p>
                    <form action="../procs/amistad_gestion.php" method="POST" class="grupo-botones">
                        <input type="hidden" name="id_usuario" value="<?php echo $perfil['id_usuario']; ?>">
                        <input type="hidden" name="origen" value="perfil">
                        <button type="submit" name="accion" value="eliminar" class="boton boton-secundario">Desbloquear</button>
                    </form>

                <?php } else { ?>
                    <!-- Me ha bloqueado el otro: no puedo hacer nada -->
                    <p>No puedes interactuar con este usuario.</p>
                <?php } ?>
            </section>
        <?php } ?>

        <!-- ZONA PRIVADA (solo en mi perfil) -->
        <?php if ($es_mio) { ?>
            <section>
                <h2>Solicitudes recibidas</h2>
                <?php if (count($solicitudes) == 0) { ?>
                    <p>No tienes solicitudes pendientes.</p>
                <?php } ?>
                <ul class="lista-tarjetas">
                    <?php foreach ($solicitudes as $solicitud) { ?>
                        <li>
                            <a href="perfil.php?id=<?php echo $solicitud['id_usuario']; ?>"><?php echo $solicitud['username']; ?></a>
                            <form action="../procs/amistad_gestion.php" method="POST" class="grupo-botones">
                                <input type="hidden" name="id_usuario" value="<?php echo $solicitud['id_usuario']; ?>">
                                <input type="hidden" name="origen" value="perfil">
                                <button type="submit" name="accion" value="aceptar" class="boton boton-primario">Aceptar</button>
                                <button type="submit" name="accion" value="rechazar" class="boton boton-secundario">Rechazar</button>
                            </form>
                        </li>
                    <?php } ?>
                </ul>
            </section>

            <section>
                <h2>Mis amigos</h2>
                <?php if (count($amigos) == 0) { ?>
                    <p>Todavía no tienes amigos. Búscalos en <a href="usuarios.php">Usuarios</a>.</p>
                <?php } ?>
                <ul class="lista-tarjetas">
                    <?php foreach ($amigos as $amigo) { ?>
                        <li>
                            <a href="perfil.php?id=<?php echo $amigo['id_usuario']; ?>"><?php echo $amigo['username']; ?></a>
                            · <a href="chat.php?usuario=<?php echo $amigo['id_usuario']; ?>#fin">Chat</a>
                        </li>
                    <?php } ?>
                </ul>
            </section>

            <section>
                <h2>Editar mis datos</h2>
                <form action="../procs/perfil_editar.php" method="POST" enctype="multipart/form-data" class="formulario">
                    <!-- Tamaño máximo de la foto: 2 MB (se vuelve a comprobar en el servidor) -->
                    <input type="hidden" name="MAX_FILE_SIZE" value="2097152">

                    <label for="username">Nombre de usuario</label>
                    <input type="text" id="username" name="username" maxlength="30" value="<?php echo $perfil['username']; ?>" required>

                    <label for="nom_real">Nombre real</label>
                    <input type="text" id="nom_real" name="nom_real" maxlength="100" value="<?php echo $perfil['nom_real']; ?>" required>

                    <label for="correo">Correo</label>
                    <input type="email" id="correo" name="correo" maxlength="150" value="<?php echo $perfil['correo']; ?>" required>

                    <label for="foto">Nueva foto de perfil (opcional: jpg, jpeg, png o gif)</label>
                    <input type="file" id="foto" name="foto" accept=".jpg,.jpeg,.png,.gif">

                    <button type="submit" class="boton boton-primario">Guardar cambios</button>
                </form>
            </section>
        <?php } ?>

        <!-- PREGUNTAS PUBLICADAS -->
        <section>
            <h2>Preguntas de <?php echo $perfil['username']; ?></h2>
            <?php if (count($preguntas) == 0) { ?>
                <p>Todavía no ha publicado ninguna pregunta.</p>
            <?php } ?>
            <ul class="lista-tarjetas">
                <?php foreach ($preguntas as $pregunta) { ?>
                    <li>
                        <a href="pregunta.php?id=<?php echo $pregunta['id_pregunta']; ?>"><?php echo $pregunta['titulo']; ?></a>
                        · <?php echo $pregunta['categoria']; ?>
                        · <?php echo date('d/m/Y', strtotime($pregunta['fecha_publicacion'])); ?>
                        <?php if ($pregunta['resuelta'] > 0) { ?>
                            · <span class="etiqueta-solucion">Resuelta</span>
                        <?php } ?>
                    </li>
                <?php } ?>
            </ul>
        </section>
    </main>
    <?php require_once 'componentes/widget_chat.php'; ?>
</body>
</html>