<?php

session_start();

// Página privada: sin sesión, al login
if (!isset($_SESSION['usuario'])) {
    header('Location: login.php');
    exit();
}

require_once '../conexion/conexion.php';
require_once '../includes/funciones.php';

// Sin id no hay nada que mostrar
if (!isset($_GET['id'])) {
    header('Location: foro.php');
    exit();
}

$id_pregunta = limpiarDato($_GET['id']);

$mi_id = $_SESSION['usuario'];

try {
    // Datos de la pregunta con su autor y su categoría
    $sql = "SELECT preguntas.id_pregunta, preguntas.id_usuario, preguntas.titulo, preguntas.descripcion,
                   preguntas.fecha_publicacion, usuarios.username, categorias.nombre AS categoria
            FROM preguntas
            INNER JOIN usuarios ON preguntas.id_usuario = usuarios.id_usuario
            INNER JOIN categorias ON preguntas.id_categoria = categorias.id_categoria
            WHERE preguntas.id_pregunta = :id_pregunta";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id_pregunta', $id_pregunta);
    $stmt->execute();
    $pregunta = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al cargar la pregunta: " . $e->getMessage();
    die();
}

// Si el id no existe (o lo han cambiado a mano en la URL) volvemos al foro avisando
if (!$pregunta) {
    $_SESSION['error'] = 'La pregunta que buscas no existe.';
    header('Location: foro.php');
    exit();
}

try {
    // Adjuntos de la pregunta
    $sql = "SELECT ruta_archivo, nombre_original FROM adjuntos WHERE id_pregunta = :id_pregunta";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id_pregunta', $id_pregunta);
    $stmt->execute();
    $adjuntos_pregunta = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Total de likes de la pregunta
    $sql = "SELECT COUNT(*) AS total FROM likes_preguntas WHERE id_pregunta = :id_pregunta";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id_pregunta', $id_pregunta);
    $stmt->execute();
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);
    $likes_pregunta = $fila['total'];

    // Le he dado like yo? (para que el botón diga "Like" o "Quitar like")
    $sql = "SELECT COUNT(*) AS total FROM likes_preguntas WHERE id_pregunta = :id_pregunta AND id_usuario = :id_usuario";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id_pregunta', $id_pregunta);
    $stmt->bindParam(':id_usuario', $mi_id);
    $stmt->execute();
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);
    $mi_like_pregunta = $fila['total'];

    // Respuestas: primero la solución y luego por orden de llegada
    $sql = "SELECT respuestas.id_respuesta, respuestas.contenido, respuestas.es_solucion, respuestas.fecha_publicacion,
                   usuarios.username,
                   (SELECT COUNT(*) FROM likes_respuestas WHERE likes_respuestas.id_respuesta = respuestas.id_respuesta) AS total_likes,
                   (SELECT COUNT(*) FROM likes_respuestas WHERE likes_respuestas.id_respuesta = respuestas.id_respuesta AND likes_respuestas.id_usuario = :id_usuario) AS mi_like
            FROM respuestas
            INNER JOIN usuarios ON respuestas.id_usuario = usuarios.id_usuario
            WHERE respuestas.id_pregunta = :id_pregunta
            ORDER BY respuestas.es_solucion DESC, respuestas.fecha_publicacion ASC";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id_usuario', $mi_id);
    $stmt->bindParam(':id_pregunta', $id_pregunta);
    $stmt->execute();
    $respuestas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Adjuntos de cada respuesta (consulta preparada una vez fuera del foreach)
    $sql = "SELECT ruta_archivo, nombre_original FROM adjuntos WHERE id_respuesta = :id_respuesta";
    $stmt_adjuntos = $conexion->prepare($sql);

    foreach ($respuestas as $i => $respuesta) {
        $id_respuesta = $respuesta['id_respuesta'];
        $stmt_adjuntos->bindParam(':id_respuesta', $id_respuesta);
        $stmt_adjuntos->execute();
        // Guardamos los adjuntos dentro de la propia respuesta para usarlos luego en el HTML
        $respuestas[$i]['adjuntos'] = $stmt_adjuntos->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    echo "Error al cargar la pregunta: " . $e->getMessage();
    die();
}

// Solo el autor de la pregunta puede marcar la solución (== porque el id de sesión puede venir como texto)
$soy_autor = false;
if ($mi_id == $pregunta['id_usuario']) {
    $soy_autor = true;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hexora - <?php echo $pregunta['titulo']; ?></title>
    <link rel="icon" type="image/png" href="../img/favicon_hexora.png?v=2">
    <!-- FontAwesome por CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../styles/styles.css">
</head>
<body>
    <?php require_once 'componentes/header.php'; ?>

    <main class="contenedor-principal">
        <?php require_once 'componentes/avisos.php'; ?>

        <a href="foro.php" class="boton boton-secundario">Volver al foro</a>

        <!-- Pregunta -->
        <article class="tarjeta-pregunta">
            <h1><?php echo $pregunta['titulo']; ?></h1>
            <p>
                Por <strong><?php echo $pregunta['username']; ?></strong>
                el <?php echo date('d/m/Y H:i', strtotime($pregunta['fecha_publicacion'])); ?>
                · <span class="etiqueta-categoria"><?php echo $pregunta['categoria']; ?></span>
            </p>

            <!-- La descripción ya está escapada con limpiarDato(); nl2br solo convierte los saltos de línea en <br> -->
            <p><?php echo nl2br($pregunta['descripcion']); ?></p>

            <?php if (count($adjuntos_pregunta) > 0) { ?>
                <h3>Adjuntos</h3>
                <ul class="lista-adjuntos">
                    <?php foreach ($adjuntos_pregunta as $adjunto) { ?>
                        <li>
                            <!-- target="_blank" abre en pestaña nueva; rel="noopener noreferrer" evita que la pestaña nueva controle esta -->
                            <a href="../uploads/<?php echo htmlspecialchars($adjunto['ruta_archivo']); ?>" target="_blank" rel="noopener noreferrer">
                                <!-- Si es una imagen se ve la miniatura; si no, el nombre del archivo -->
                                <?php if (esImagen($adjunto['ruta_archivo'])) { ?>
                                    <img src="../uploads/<?php echo htmlspecialchars($adjunto['ruta_archivo']); ?>" alt="<?php echo htmlspecialchars($adjunto['nombre_original']); ?>" width="200">
                                <?php } else { ?>
                                    <?php echo htmlspecialchars($adjunto['nombre_original']); ?>
                                <?php } ?>
                            </a>
                        </li>
                    <?php } ?>
                </ul>
            <?php } ?>

            <!-- Like de la pregunta: corazón relleno si ya le he dado, contorno si no (la clase "liked" la decide PHP) -->
            <?php
            if ($mi_like_pregunta > 0) {
                $clase_like = 'btn-like liked';
                $icono_like = 'fa-solid fa-heart';
                $titulo_like = 'Quitar like';
            } else {
                $clase_like = 'btn-like';
                $icono_like = 'fa-regular fa-heart';
                $titulo_like = 'Me gusta';
            }
            ?>
            <form action="../procs/like_gestion.php" method="POST" class="form-like">
                <input type="hidden" name="tipo" value="pregunta">
                <input type="hidden" name="id" value="<?php echo $pregunta['id_pregunta']; ?>">
                <input type="hidden" name="id_pregunta" value="<?php echo $pregunta['id_pregunta']; ?>">
                <button type="submit" class="<?php echo $clase_like; ?>" title="<?php echo $titulo_like; ?>">
                    <i class="<?php echo $icono_like; ?>"></i>
                    <span class="like-contador"><?php echo $likes_pregunta; ?></span>
                </button>
            </form>
        </article>

        <!-- Respuestas -->
        <section>
            <h2><?php echo count($respuestas); ?> respuestas</h2>

            <?php foreach ($respuestas as $respuesta) { ?>
                <!-- La respuesta marcada como solución lleva una clase extra para poder destacarla con CSS -->
                <!-- id="respuesta-X": like_gestion.php vuelve con #respuesta-X para no perder la posición -->
                <article id="respuesta-<?php echo $respuesta['id_respuesta']; ?>" class="respuesta<?php if ($respuesta['es_solucion'] == 1) { echo ' respuesta-solucion'; } ?>">
                    <?php if ($respuesta['es_solucion'] == 1) { ?>
                        <p class="etiqueta-solucion"><i class="fa-solid fa-circle-check"></i> Solución aceptada</p>
                    <?php } ?>

                    <p>
                        <strong><?php echo $respuesta['username']; ?></strong>
                        el <?php echo date('d/m/Y H:i', strtotime($respuesta['fecha_publicacion'])); ?>
                    </p>
                    <p><?php echo nl2br($respuesta['contenido']); ?></p>

                    <?php if (count($respuesta['adjuntos']) > 0) { ?>
                        <ul class="lista-adjuntos">
                            <?php foreach ($respuesta['adjuntos'] as $adjunto) { ?>
                                <li>
                                    <a href="../uploads/<?php echo htmlspecialchars($adjunto['ruta_archivo']); ?>" target="_blank" rel="noopener noreferrer">
                                        <?php if (esImagen($adjunto['ruta_archivo'])) { ?>
                                            <img src="../uploads/<?php echo htmlspecialchars($adjunto['ruta_archivo']); ?>" alt="<?php echo htmlspecialchars($adjunto['nombre_original']); ?>" width="200">
                                        <?php } else { ?>
                                            <?php echo htmlspecialchars($adjunto['nombre_original']); ?>
                                        <?php } ?>
                                    </a>
                                </li>
                            <?php } ?>
                        </ul>
                    <?php } ?>

                    <div class="acciones-respuesta">
                        <?php
                        // Igual que en la pregunta: el corazón cambia según si ya le he dado like
                        if ($respuesta['mi_like'] > 0) {
                            $clase_like = 'btn-like liked';
                            $icono_like = 'fa-solid fa-heart';
                            $titulo_like = 'Quitar like';
                        } else {
                            $clase_like = 'btn-like';
                            $icono_like = 'fa-regular fa-heart';
                            $titulo_like = 'Me gusta';
                        }
                        ?>
                        <form action="../procs/like_gestion.php" method="POST" class="form-like">
                            <input type="hidden" name="tipo" value="respuesta">
                            <input type="hidden" name="id" value="<?php echo $respuesta['id_respuesta']; ?>">
                            <input type="hidden" name="id_pregunta" value="<?php echo $pregunta['id_pregunta']; ?>">
                            <button type="submit" class="<?php echo $clase_like; ?>" title="<?php echo $titulo_like; ?>">
                                <i class="<?php echo $icono_like; ?>"></i>
                                <span class="like-contador"><?php echo $respuesta['total_likes']; ?></span>
                            </button>
                        </form>

                        <?php if ($soy_autor && $respuesta['es_solucion'] == 0) { ?>
                            <form action="../procs/respuesta_solucion.php" method="POST">
                                <input type="hidden" name="id_respuesta" value="<?php echo $respuesta['id_respuesta']; ?>">
                                <input type="hidden" name="id_pregunta" value="<?php echo $pregunta['id_pregunta']; ?>">
                                <button type="submit" class="boton boton-secundario boton-pequeno">
                                    <i class="fa-solid fa-check"></i> Marcar como solución
                                </button>
                            </form>
                        <?php } ?>
                    </div>
                </article>
            <?php } ?>
        </section>

        <!-- Formulario para responder -->
        <section>
            <h2>Tu respuesta</h2>
            <form action="../procs/respuesta_crear.php" method="POST" enctype="multipart/form-data" class="formulario">
                <input type="hidden" name="id_pregunta" value="<?php echo $pregunta['id_pregunta']; ?>">
                <!-- Tamaño máximo por fichero: 2 MB (se vuelve a comprobar en el servidor) -->
                <input type="hidden" name="MAX_FILE_SIZE" value="2097152">

                <label for="contenido">Respuesta (máximo 500 caracteres)</label>
                <textarea id="contenido" name="contenido" maxlength="500" rows="5" required></textarea>

                <label for="archivos">Adjuntos (opcional)</label>
                <input type="file" id="archivos" name="archivos[]" multiple>

                <button type="submit" class="boton boton-primario">Responder</button>
            </form>
        </section>
    </main>

    <?php require_once 'componentes/widget_chat.php'; ?>
</body>
</html>