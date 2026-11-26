<?php
// VISTA: MIS PREGUNTAS
// Privada (hace falta sesión). Lista las preguntas que ha publicado el usuario logueado
// con su categoría, si están resueltas y cuántas respuestas tienen.
// Desde aquí se puede ver, editar (pregunta_form.php?id=X) o eliminar (../procs/pregunta_eliminar.php).

session_start();

if (!isset($_SESSION['usuario'])) {
    $_SESSION['error'] = 'Tienes que iniciar sesión para ver tus preguntas.';
    header('Location: foro.php');
    exit();
}

// La conexión se carga aquí porque la cabecera y el widget también la necesitan
require_once '../conexion/conexion.php';
require_once '../includes/funciones.php';

$mi_id = $_SESSION['usuario'];

try {
    // Solo mis preguntas. Los contadores salen con subconsultas, igual que en el foro
    $sql = "SELECT preguntas.id_pregunta, preguntas.titulo, preguntas.fecha_publicacion,
                   categorias.nombre AS categoria,
                   (SELECT COUNT(*) FROM respuestas WHERE respuestas.id_pregunta = preguntas.id_pregunta) AS total_respuestas,
                   (SELECT COUNT(*) FROM respuestas WHERE respuestas.id_pregunta = preguntas.id_pregunta AND respuestas.es_solucion = 1) AS resuelta
            FROM preguntas
            INNER JOIN categorias ON preguntas.id_categoria = categorias.id_categoria
            WHERE preguntas.id_usuario = :id_usuario
            ORDER BY preguntas.fecha_publicacion DESC";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id_usuario', $mi_id);
    $stmt->execute();
    $preguntas = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al cargar tus preguntas: " . $e->getMessage();
    die();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DevConnect - Mis preguntas</title>
    <link rel="stylesheet" href="../styles/styles.css">
</head>
<body>
    <?php require_once 'componentes/header.php'; ?>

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

        <h1>Mis preguntas</h1>

        <a href="pregunta_form.php" class="boton boton-primario">Hacer una pregunta</a>

        <?php if (count($preguntas) == 0) { ?>
            <p>Todavía no has publicado ninguna pregunta.</p>
        <?php } ?>

        <?php foreach ($preguntas as $pregunta) { ?>
            <article class="tarjeta-pregunta">
                <h2><?php echo $pregunta['titulo']; ?></h2>
                <p>
                    Publicada el <?php echo date('d/m/Y H:i', strtotime($pregunta['fecha_publicacion'])); ?>
                    · <span class="etiqueta-categoria"><?php echo $pregunta['categoria']; ?></span>
                </p>
                <p>
                    <?php echo $pregunta['total_respuestas']; ?> respuestas
                    ·
                    <?php if ($pregunta['resuelta'] > 0) { ?>
                        <span class="etiqueta-solucion">Resuelta</span>
                    <?php } else { ?>
                        <span class="etiqueta-pendiente">Abierta</span>
                    <?php } ?>
                </p>

                <div class="grupo-botones acciones-pregunta">
                <a href="pregunta.php?id=<?php echo $pregunta['id_pregunta']; ?>" class="boton boton-secundario">Ver</a>
                <a href="pregunta_form.php?id=<?php echo $pregunta['id_pregunta']; ?>" class="boton boton-secundario">Editar</a>

                <!-- Eliminar modifica la BD, así que va por POST a un proceso -->
                <form action="../procs/pregunta_eliminar.php" method="POST">
                    <input type="hidden" name="id_pregunta" value="<?php echo $pregunta['id_pregunta']; ?>">
                    <button type="submit" class="boton boton-peligro">Eliminar</button>
                </form>
                </div>
            </article>
        <?php } ?>
    </main>

    <?php require_once 'componentes/widget_chat.php'; ?>
</body>
</html>
