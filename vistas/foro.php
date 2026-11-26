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

// Paginación por GET: ?pagina=N (por defecto la 1). Se fuerza a entero para que no se cuele otra cosa.
$por_pagina = 5;
$pagina = 1;
if (isset($_GET['pagina'])) {
    $pagina = (int) $_GET['pagina'];
}
if ($pagina < 1) {
    $pagina = 1;
}

try {
    // Categorías para el desplegable del filtro
    $sql = "SELECT id_categoria, nombre FROM categorias ORDER BY nombre";
    $stmt = $conexion->prepare($sql);
    $stmt->execute();
    $categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Listado de preguntas. Los contadores salen con subconsultas para no complicar el JOIN.
    // "resuelta" cuenta cuántas respuestas de esa pregunta están marcadas como solución (0 o 1).
    // Los filtros se montan primero en un trozo de SQL aparte para usar el mismo WHERE
    // tanto en el recuento total (para la paginación) como en el listado.
    // El "WHERE 1 = 1" siempre se cumple; así cada filtro solo tiene que añadir su "AND ..."
    $sql_filtros = " FROM preguntas
            INNER JOIN usuarios ON preguntas.id_usuario = usuarios.id_usuario
            INNER JOIN categorias ON preguntas.id_categoria = categorias.id_categoria
            WHERE 1 = 1";

    if (!empty($buscar)) {
        $sql_filtros .= " AND (preguntas.titulo LIKE :buscar_titulo OR preguntas.descripcion LIKE :buscar_descripcion)";
    }
    if (!empty($categoria)) {
        $sql_filtros .= " AND preguntas.id_categoria = :categoria";
    }
    if ($estado == 'resuelta') {
        $sql_filtros .= " AND preguntas.id_pregunta IN (SELECT id_pregunta FROM respuestas WHERE es_solucion = 1)";
    }
    if ($estado == 'sin_resolver') {
        $sql_filtros .= " AND preguntas.id_pregunta NOT IN (SELECT id_pregunta FROM respuestas WHERE es_solucion = 1)";
    }

    $buscar_like = '%' . $buscar . '%';

    // 1. Cuántas preguntas cumplen los filtros → cuántas páginas hay
    $stmt = $conexion->prepare("SELECT COUNT(*) AS total" . $sql_filtros);
    if (!empty($buscar)) {
        $stmt->bindParam(':buscar_titulo', $buscar_like);
        $stmt->bindParam(':buscar_descripcion', $buscar_like);
    }
    if (!empty($categoria)) {
        $stmt->bindParam(':categoria', $categoria);
    }
    $stmt->execute();
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_preguntas = $fila['total'];

    $total_paginas = ceil($total_preguntas / $por_pagina);
    if ($total_paginas < 1) {
        $total_paginas = 1;
    }
    // Si la página de la URL se pasa del final, mostramos la última
    if ($pagina > $total_paginas) {
        $pagina = $total_paginas;
    }
    $desplazamiento = ($pagina - 1) * $por_pagina;

    // 2. Listado de la página actual. Los contadores salen con subconsultas para no complicar el JOIN.
    // "resuelta" cuenta cuántas respuestas de esa pregunta están marcadas como solución (0 o 1).
    $sql = "SELECT preguntas.id_pregunta, preguntas.titulo, preguntas.fecha_publicacion,
                   usuarios.username, categorias.nombre AS categoria,
                   (SELECT COUNT(*) FROM respuestas WHERE respuestas.id_pregunta = preguntas.id_pregunta) AS total_respuestas,
                   (SELECT COUNT(*) FROM likes_preguntas WHERE likes_preguntas.id_pregunta = preguntas.id_pregunta) AS total_likes,
                   (SELECT COUNT(*) FROM respuestas WHERE respuestas.id_pregunta = preguntas.id_pregunta AND respuestas.es_solucion = 1) AS resuelta"
            . $sql_filtros
            . " ORDER BY preguntas.fecha_publicacion DESC, preguntas.id_pregunta DESC LIMIT :limite OFFSET :desplazamiento";

    $stmt = $conexion->prepare($sql);

    // Solo enlazamos los marcadores que hemos metido en el SQL
    if (!empty($buscar)) {
        $stmt->bindParam(':buscar_titulo', $buscar_like);
        $stmt->bindParam(':buscar_descripcion', $buscar_like);
    }
    if (!empty($categoria)) {
        $stmt->bindParam(':categoria', $categoria);
    }
    // LIMIT y OFFSET tienen que ir como número entero, no como texto
    $stmt->bindParam(':limite', $por_pagina, PDO::PARAM_INT);
    $stmt->bindParam(':desplazamiento', $desplazamiento, PDO::PARAM_INT);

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

    <main class="contenedor-principal">
        <?php
        // Avisos de una sola vez: se muestran y se borran para que no salgan al recargar
        if (isset($_SESSION['error'])) {
            echo "<div class='aviso aviso-error'>" . $_SESSION['error'] . "</div>";
            unset($_SESSION['error']);
        }
        if (isset($_SESSION['exito'])) {
            echo "<div class='aviso aviso-exito'>" . $_SESSION['exito'] . "</div>";
            unset($_SESSION['exito']);
        }
        ?>

        <h1>Foro DevConnect</h1>

        <?php if (isset($_SESSION['usuario'])) { ?>
            <a href="pregunta_form.php" class="boton boton-primario">Hacer una pregunta</a>
        <?php } ?>

        <!-- Buscador y filtros por GET: se ven en la URL y se puede compartir la búsqueda -->
        <form action="foro.php" method="GET" class="formulario-filtros">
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
            <a href="foro.php" class="boton boton-secundario">Quitar filtros</a>
        </form>

        <?php if (count($preguntas) == 0) { ?>
            <p>No hay preguntas que coincidan con la búsqueda.</p>
        <?php } ?>

        <?php foreach ($preguntas as $pregunta) { ?>
            <article class="tarjeta-pregunta">
                <h2>
                    <a href="pregunta.php?id=<?php echo $pregunta['id_pregunta']; ?>"><?php echo $pregunta['titulo']; ?></a>
                </h2>
                <p>
                    Por <strong><?php echo $pregunta['username']; ?></strong>
                    el <?php echo date('d/m/Y H:i', strtotime($pregunta['fecha_publicacion'])); ?>
                    · <span class="etiqueta-categoria"><?php echo $pregunta['categoria']; ?></span>
                </p>
                <p>
                    <?php echo $pregunta['total_respuestas']; ?> respuestas
                    · <?php echo $pregunta['total_likes']; ?> likes
                    ·
                    <?php if ($pregunta['resuelta'] > 0) { ?>
                        <span class="etiqueta-solucion">Resuelta</span>
                    <?php } else { ?>
                        <span class="etiqueta-pendiente">Sin resolver</span>
                    <?php } ?>
                </p>
            </article>
        <?php } ?>

        <!-- PAGINACIÓN: los enlaces conservan los filtros actuales en la URL -->
        <?php if ($total_paginas > 1) { ?>
            <?php
            // Parte común de los enlaces: los mismos filtros que hay ahora mismo
            $filtros_url = 'buscar=' . urlencode($buscar) . '&categoria=' . urlencode($categoria) . '&estado=' . urlencode($estado);
            ?>
            <nav class="paginacion">
                <?php if ($pagina > 1) { ?>
                    <a href="foro.php?<?php echo $filtros_url; ?>&pagina=<?php echo $pagina - 1; ?>">Anterior</a>
                <?php } ?>

                <?php for ($p = 1; $p <= $total_paginas; $p++) { ?>
                    <?php if ($p == $pagina) { ?>
                        <strong class="pagina-actual"><?php echo $p; ?></strong>
                    <?php } else { ?>
                        <a href="foro.php?<?php echo $filtros_url; ?>&pagina=<?php echo $p; ?>"><?php echo $p; ?></a>
                    <?php } ?>
                <?php } ?>

                <?php if ($pagina < $total_paginas) { ?>
                    <a href="foro.php?<?php echo $filtros_url; ?>&pagina=<?php echo $pagina + 1; ?>">Siguiente</a>
                <?php } ?>
            </nav>
        <?php } ?>
    </main>

    <?php require_once 'componentes/widget_chat.php'; ?>
</body>
</html>
