<?php
// Perfil de usuario (el propio o el de otro con ?id=)

session_start();

if (!isset($_SESSION['usuario'])) {
    header('Location: login.php');
    exit();
}

require_once '../conexion/conexion.php';
require_once '../includes/funciones.php';

$mi_id = $_SESSION['usuario'];

// De quién es el perfil que queremos ver? Sin ?id= es el mío
if (isset($_GET['id'])) {
    $id_perfil = limpiarDato($_GET['id']);
} else {
    $id_perfil = $mi_id;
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

// Es mi propio perfil? (== porque el id de sesión puede venir como texto)
$es_mio = false;
if ($perfil['id_usuario'] == $mi_id) {
    $es_mio = true;
}

// Foto: la de por defecto está en img/ y las subidas en uploads/ (lo decide rutaFoto())
$foto_perfil = rutaFoto($perfil['foto_perfil']);

$amistad = false;
$total_solicitudes = 0;

try {
    // Sus preguntas, de la más nueva a la más antigua
    $sql = "SELECT preguntas.id_pregunta, preguntas.titulo, preguntas.fecha_publicacion, categorias.nombre AS categoria,
                   (SELECT COUNT(*) FROM respuestas WHERE respuestas.id_pregunta = preguntas.id_pregunta) AS total_respuestas,
                   (SELECT COUNT(*) FROM respuestas WHERE respuestas.id_pregunta = preguntas.id_pregunta AND respuestas.es_solucion = 1) AS resuelta
            FROM preguntas
            INNER JOIN categorias ON preguntas.id_categoria = categorias.id_categoria
            WHERE preguntas.id_usuario = :id_usuario
            ORDER BY preguntas.fecha_publicacion DESC";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id_usuario', $id_perfil);
    $stmt->execute();
    $preguntas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Sus amigos (amistad aceptada en cualquiera de los dos sentidos), con la foto para la lista
    $sql = "SELECT id_usuario, username, foto_perfil FROM usuarios
            WHERE id_usuario IN (SELECT id_destinatario FROM amistades WHERE id_solicitante = :id1 AND estado = 'aceptada')
               OR id_usuario IN (SELECT id_solicitante FROM amistades WHERE id_destinatario = :id2 AND estado = 'aceptada')
            ORDER BY username";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id1', $id_perfil);
    $stmt->bindParam(':id2', $id_perfil);
    $stmt->execute();
    $amigos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($es_mio) {
        // Cuántas solicitudes me han llegado (se aceptan o rechazan desde el chat)
        $sql = "SELECT COUNT(*) AS total FROM amistades WHERE id_destinatario = :yo AND estado = 'pendiente'";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':yo', $mi_id);
        $stmt->execute();
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);
        $total_solicitudes = $fila['total'];
    } else {
        // Perfil de otro: relación entre los dos (en cualquiera de los dos sentidos)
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
    <title>Hexora - Perfil de <?php echo $perfil['username']; ?></title>
    <link rel="icon" type="image/png" href="../img/favicon_hexora.png?v=2">
    <!-- FontAwesome por CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../styles/styles.css">
</head>
<body>
    <?php require_once 'componentes/header.php'; ?>

    <main class="contenedor-principal">
        <?php require_once 'componentes/avisos.php'; ?>

        <div class="pagina-perfil">
            <!-- Tarjeta del usuario -->
            <aside class="tarjeta-perfil">
                <img src="<?php echo $foto_perfil; ?>" alt="Foto de <?php echo $perfil['username']; ?>" class="foto-perfil" width="120" height="120">
                <h1><?php echo $perfil['username']; ?></h1>
                <p class="nombre-real"><?php echo $perfil['nom_real']; ?></p>
                <?php if ($es_mio) { ?>
                    <!-- El correo solo lo ve el propio usuario -->
                    <p class="dato-perfil"><i class="fa-regular fa-envelope"></i> <?php echo $perfil['correo']; ?></p>
                <?php } ?>

                <!-- Contadores -->
                <div class="contadores-perfil">
                    <div>
                        <strong><?php echo count($preguntas); ?></strong>
                        <span>Preguntas</span>
                    </div>
                    <div>
                        <strong><?php echo count($amigos); ?></strong>
                        <span>Amigos</span>
                    </div>
                </div>

                <!-- Editar mis datos (solo en mi perfil); details lo abre sin modal ni JavaScript -->
                <?php if ($es_mio) { ?>
                    <details class="editar-perfil" id="editar-perfil">
                        <summary><i class="fa-solid fa-pen"></i> Editar mis datos</summary>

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
                    </details>
                <?php } ?>

                <?php if ($es_mio) { ?>
                    <?php if ($total_solicitudes > 0) { ?>
                        <a href="chat.php?vista=solicitudes" class="boton boton-primario boton-ancho">
                            <i class="fa-solid fa-user-plus"></i> Solicitudes pendientes: <?php echo $total_solicitudes; ?>
                        </a>
                    <?php } ?>

                <?php } elseif (!$amistad) { ?>
                    <!-- Sin relación: puedo enviar solicitud o bloquear -->
                    <form action="../procs/amistad_gestion.php" method="POST" class="acciones-perfil">
                        <input type="hidden" name="id_usuario" value="<?php echo $perfil['id_usuario']; ?>">
                        <input type="hidden" name="origen" value="perfil">
                        <button type="submit" name="accion" value="enviar" class="boton boton-primario"><i class="fa-solid fa-user-plus"></i> Enviar solicitud</button>
                        <button type="submit" name="accion" value="bloquear" class="boton boton-peligro"><i class="fa-solid fa-ban"></i> Bloquear</button>
                    </form>

                <?php } elseif ($amistad['estado'] == 'aceptada') { ?>
                    <p class="estado-amistad"><i class="fa-solid fa-user-check"></i> Sois amigos</p>
                    <!-- El chat se abre pasando por chat_leer.php, que marca los mensajes como leídos -->
                    <a href="../procs/chat_leer.php?usuario=<?php echo $perfil['id_usuario']; ?>" class="boton boton-primario boton-ancho"><i class="fa-solid fa-comments"></i> Abrir chat</a>
                    <form action="../procs/amistad_gestion.php" method="POST" class="acciones-perfil">
                        <input type="hidden" name="id_usuario" value="<?php echo $perfil['id_usuario']; ?>">
                        <input type="hidden" name="origen" value="perfil">
                        <button type="submit" name="accion" value="eliminar" class="boton boton-secundario">Eliminar amigo</button>
                        <button type="submit" name="accion" value="bloquear" class="boton boton-peligro">Bloquear</button>
                    </form>

                <?php } elseif ($amistad['estado'] == 'pendiente' && $amistad['id_solicitante'] == $mi_id) { ?>
                    <!-- La he enviado yo: puedo cancelarla (eliminar borra la fila) -->
                    <p class="estado-amistad"><i class="fa-regular fa-clock"></i> Solicitud enviada</p>
                    <form action="../procs/amistad_gestion.php" method="POST" class="acciones-perfil">
                        <input type="hidden" name="id_usuario" value="<?php echo $perfil['id_usuario']; ?>">
                        <input type="hidden" name="origen" value="perfil">
                        <button type="submit" name="accion" value="eliminar" class="boton boton-secundario">Cancelar solicitud</button>
                        <button type="submit" name="accion" value="bloquear" class="boton boton-peligro">Bloquear</button>
                    </form>

                <?php } elseif ($amistad['estado'] == 'pendiente') { ?>
                    <!-- Me la ha enviado el otro -->
                    <p class="estado-amistad"><i class="fa-solid fa-user-clock"></i> Te ha enviado una solicitud</p>
                    <form action="../procs/amistad_gestion.php" method="POST" class="acciones-perfil">
                        <input type="hidden" name="id_usuario" value="<?php echo $perfil['id_usuario']; ?>">
                        <input type="hidden" name="origen" value="perfil">
                        <button type="submit" name="accion" value="aceptar" class="boton boton-primario">Aceptar</button>
                        <button type="submit" name="accion" value="rechazar" class="boton boton-secundario">Rechazar</button>
                        <button type="submit" name="accion" value="bloquear" class="boton boton-peligro">Bloquear</button>
                    </form>

                <?php } elseif ($amistad['id_solicitante'] == $mi_id) { ?>
                    <!-- Bloqueado por mí: en amistades el que bloquea queda como id_solicitante -->
                    <p class="estado-amistad"><i class="fa-solid fa-ban"></i> Has bloqueado a este usuario</p>
                    <form action="../procs/amistad_gestion.php" method="POST" class="acciones-perfil">
                        <input type="hidden" name="id_usuario" value="<?php echo $perfil['id_usuario']; ?>">
                        <input type="hidden" name="origen" value="perfil">
                        <button type="submit" name="accion" value="eliminar" class="boton boton-secundario">Desbloquear</button>
                    </form>

                <?php } else { ?>
                    <!-- Me ha bloqueado el otro: no puedo hacer nada -->
                    <p class="estado-amistad">No puedes interactuar con este usuario.</p>
                <?php } ?>
            </aside>

            <!-- Columna derecha -->
            <div class="contenido-perfil">
                <!-- Preguntas publicadas -->
                <section>
                    <h2><i class="fa-solid fa-circle-question"></i> Preguntas de <?php echo $perfil['username']; ?></h2>
                    <?php if (count($preguntas) == 0) { ?>
                        <p class="texto-vacio">Todavía no ha publicado ninguna pregunta.</p>
                    <?php } ?>

                    <?php foreach ($preguntas as $pregunta) { ?>
                        <article class="tarjeta-pregunta tarjeta-pregunta-compacta">
                            <h3>
                                <a href="pregunta.php?id=<?php echo $pregunta['id_pregunta']; ?>"><?php echo $pregunta['titulo']; ?></a>
                            </h3>
                            <p class="datos-pregunta">
                                <span class="etiqueta-categoria"><?php echo $pregunta['categoria']; ?></span>
                                <span><i class="fa-regular fa-calendar"></i> <?php echo date('d/m/Y', strtotime($pregunta['fecha_publicacion'])); ?></span>
                                <span><i class="fa-regular fa-comment"></i> <?php echo $pregunta['total_respuestas']; ?></span>
                                <?php if ($pregunta['resuelta'] > 0) { ?>
                                    <span class="etiqueta-solucion">Resuelta</span>
                                <?php } else { ?>
                                    <span class="etiqueta-pendiente">Sin resolver</span>
                                <?php } ?>
                            </p>
                        </article>
                    <?php } ?>
                </section>

                <!-- Amigos -->
                <section>
                    <h2><i class="fa-solid fa-user-group"></i> Amigos</h2>
                    <?php if (count($amigos) == 0) { ?>
                        <?php if ($es_mio) { ?>
                            <p class="texto-vacio">Todavía no tienes amigos. Búscalos en <a href="usuarios.php">Usuarios</a>.</p>
                        <?php } else { ?>
                            <p class="texto-vacio">Todavía no tiene amigos.</p>
                        <?php } ?>
                    <?php } ?>

                    <ul class="lista-amigos-perfil">
                        <?php foreach ($amigos as $amigo) { ?>
                            <li>
                                <a href="perfil.php?id=<?php echo $amigo['id_usuario']; ?>" class="amigo-perfil">
                                    <img src="<?php echo rutaFoto($amigo['foto_perfil']); ?>" alt="Foto de <?php echo $amigo['username']; ?>" class="foto-usuario" width="40" height="40">
                                    <span><?php echo $amigo['username']; ?></span>
                                </a>
                                <?php if ($es_mio) { ?>
                                    <a href="../procs/chat_leer.php?usuario=<?php echo $amigo['id_usuario']; ?>" class="boton-icono" title="Abrir chat">
                                        <i class="fa-solid fa-comment"></i>
                                    </a>
                                <?php } ?>
                            </li>
                        <?php } ?>
                    </ul>
                </section>
            </div>
        </div>
    </main>
    <?php require_once 'componentes/widget_chat.php'; ?>
</body>
</html>
