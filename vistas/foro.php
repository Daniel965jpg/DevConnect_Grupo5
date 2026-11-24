<?php
// VISTA: FORO
// Página principal y pública (se ve sin sesión). Lista las preguntas de la más nueva a la más antigua
// y permite filtrarlas por texto, categoría y estado (resuelta / sin resolver) con un formulario GET.

session_start();

// La conexión se carga aquí porque la cabecera también la necesita
require_once '../conexion/conexion.php';
require_once '../includes/funciones.php';

// Filtros que llegan por GET (si no llegan, se quedan vacíos y se muestran todas)
$buscar = '';
$categoria = '';
$estado = '';

if (isset($_GET['buscar'])) {
    $buscar = limpiarDato($_GET['buscar']);
}
if (isset($_GET['categoria'])) {
    $categoria = limpiarDato($_GET['categoria']);
}
if (isset($_GET['estado'])) {
    $estado = limpiarDato($_GET['estado']);
}

try {
    // Categorías para el desplegable del filtro
    $sql = "SELECT id_categoria, nombre FROM categorias ORDER BY nombre";
    $stmt = $conexion->prepare($sql);
    $stmt->execute();
    $categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Listado de preguntas. Los contadores salen con subconsultas para no complicar el JOIN.
    // "resuelta" cuenta cuántas respuestas de esa pregunta están marcadas como solución (0 o 1).
    $sql = "SELECT preguntas.id_pregunta, preguntas.titulo, preguntas.fecha_publicacion,
                   usuarios.username, categorias.nombre AS categoria,
                   (SELECT COUNT(*) FROM respuestas WHERE respuestas.id_pregunta = preguntas.id_pregunta) AS total_respuestas,
                   (SELECT COUNT(*) FROM likes_preguntas WHERE likes_preguntas.id_pregunta = preguntas.id_pregunta) AS total_likes,
                   (SELECT COUNT(*) FROM respuestas WHERE respuestas.id_pregunta = preguntas.id_pregunta AND respuestas.es_solucion = 1) AS resuelta
            FROM preguntas
            INNER JOIN usuarios ON preguntas.id_usuario = usuarios.id_usuario
            INNER JOIN categorias ON preguntas.id_categoria = categorias.id_categoria
            WHERE 1 = 1";
    // El "WHERE 1 = 1" siempre se cumple; así cada filtro solo tiene que añadir su "AND ..."

    if (!empty($buscar)) {
        $sql .= " AND (preguntas.titulo LIKE :buscar_titulo OR preguntas.descripcion LIKE :buscar_descripcion)";
    }
    if (!empty($categoria)) {
        $sql .= " AND preguntas.id_categoria = :categoria";
    }
    if ($estado == 'resuelta') {
        $sql .= " AND preguntas.id_pregunta IN (SELECT id_pregunta FROM respuestas WHERE es_solucion = 1)";
    }
    if ($estado == 'sin_resolver') {
        $sql .= " AND preguntas.id_pregunta NOT IN (SELECT id_pregunta FROM respuestas WHERE es_solucion = 1)";
    }

    $sql .= " ORDER BY preguntas.fecha_publicacion DESC";

    $stmt = $conexion->prepare($sql);

    // Solo enlazamos los marcadores que hemos metido en el SQL
    if (!empty($buscar)) {
        $buscar_like = '%' . $buscar . '%';
        $stmt->bindParam(':buscar_titulo', $buscar_like);
        $stmt->bindParam(':buscar_descripcion', $buscar_like);
    }
    if (!empty($categoria)) {
        $stmt->bindParam(':categoria', $categoria);
    }

    $stmt->execute();
    $preguntas = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al cargar el foro: " . $e->getMessage();
    die();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DevConnect - Foro</title>
    <link rel="stylesheet" href="../styles/styles.css">
</head>
<body>
    <?php require_once 'componentes/header.php'; ?>

    <?php
    // El modal solo hace falta si no hay nadie logueado
    if (!isset($_SESSION['usuario'])) {
        require_once 'componentes/modal_login.php';
    }
    ?>

    <main>
        <?php
        // Avisos de una sola vez: se muestran y se borran para que no salgan al recargar
        if (isset($_SESSION['error'])) {
            echo "<div class='mensaje-aviso mensaje-aviso-error'>" . $_SESSION['error'] . "</div>";
            unset($_SESSION['error']);
        }
        if (isset($_SESSION['exito'])) {
            echo "<div class='mensaje-aviso mensaje-aviso-exito'>" . $_SESSION['exito'] . "</div>";
            unset($_SESSION['exito']);
        }
        ?>

        <h1>Foro DevConnect</h1>

        <?php if (isset($_SESSION['usuario'])) { ?>
            <a href="pregunta_form.php">Hacer una pregunta</a>
        <?php } ?>

        <!-- Buscador y filtros por GET: se ven en la URL y se puede compartir la búsqueda -->
        <form action="foro.php" method="GET">
            <input type="text" name="buscar" placeholder="Buscar preguntas..." value="<?php echo $buscar; ?>">

            <select name="categoria">
                <option value="">Todas las categorías</option>
                <?php foreach ($categorias as $cat) { ?>
                    <option value="<?php echo $cat['id_categoria']; ?>" <?php if ($categoria == $cat['id_categoria']) { echo 'selected'; } ?>>
                        <?php echo $cat['nombre']; ?>
                    </option>
                <?php } ?>
            </select>

            <select name="estado">
                <option value="">Todas</option>
                <option value="resuelta" <?php if ($estado == 'resuelta') { echo 'selected'; } ?>>Resueltas</option>
                <option value="sin_resolver" <?php if ($estado == 'sin_resolver') { echo 'selected'; } ?>>Sin resolver</option>
            </select>

            <button type="submit">Filtrar</button>
            <a href="foro.php">Quitar filtros</a>
        </form>

        <?php if (count($preguntas) == 0) { ?>
            <p>No hay preguntas que coincidan con la búsqueda.</p>
        <?php } ?>

        <?php foreach ($preguntas as $pregunta) { ?>
            <article>
                <h2>
                    <a href="pregunta.php?id=<?php echo $pregunta['id_pregunta']; ?>"><?php echo $pregunta['titulo']; ?></a>
                </h2>
                <p>
                    Por <strong><?php echo $pregunta['username']; ?></strong>
                    el <?php echo date('d/m/Y H:i', strtotime($pregunta['fecha_publicacion'])); ?>
                    · Categoría: <?php echo $pregunta['categoria']; ?>
                </p>
                <p>
                    <?php echo $pregunta['total_respuestas']; ?> respuestas
                    · <?php echo $pregunta['total_likes']; ?> likes
                    ·
                    <?php if ($pregunta['resuelta'] > 0) { ?>
                        <strong>Resuelta</strong>
                    <?php } else { ?>
                        Sin resolver
                    <?php } ?>
                </p>
            </article>
        <?php } ?>
    </main>
</body>
</html>
