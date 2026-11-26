<?php
// VISTA: FORMULARIO DE PREGUNTA (crear o editar)
// - pregunta_form.php        → formulario vacío que se envía a ../procs/pregunta_crear.php
// - pregunta_form.php?id=X   → formulario relleno con la pregunta X que se envía a ../procs/pregunta_editar.php
//                              (solo si la pregunta existe y es del usuario logueado)
// Campos que envía: titulo, descripcion, id_categoria, archivos[] y, al editar, id_pregunta y borrar_adjuntos[].

session_start();

if (!isset($_SESSION['usuario'])) {
    $_SESSION['error'] = 'Tienes que iniciar sesión para publicar una pregunta.';
    header('Location: foro.php');
    exit();
}

require_once '../conexion/conexion.php';
require_once '../includes/funciones.php';

$mi_id = $_SESSION['usuario'];

// Valores por defecto: formulario vacío en modo "crear"
$editando = false;
$id_pregunta = '';
$titulo = '';
$descripcion = '';
$id_categoria = '';
$adjuntos = array();

try {
    // Categorías para el desplegable
    $sql = "SELECT id_categoria, nombre FROM categorias ORDER BY nombre";
    $stmt = $conexion->prepare($sql);
    $stmt->execute();
    $categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al cargar las categorías: " . $e->getMessage();
    die();
}

// Si llega un id estamos editando: cargamos la pregunta y comprobamos que sea mía
if (isset($_GET['id'])) {
    $id_pregunta = limpiarDato($_GET['id']);

    try {
        $sql = "SELECT id_pregunta, id_usuario, id_categoria, titulo, descripcion FROM preguntas WHERE id_pregunta = :id_pregunta";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':id_pregunta', $id_pregunta);
        $stmt->execute();
        $pregunta = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        echo "Error al cargar la pregunta: " . $e->getMessage();
        die();
    }

    if (!$pregunta) {
        $_SESSION['error'] = 'La pregunta que quieres editar no existe.';
        header('Location: foro.php');
        exit();
    }

    // == porque el id de la sesión puede venir como texto y el de la BD como número
    if ($pregunta['id_usuario'] != $mi_id) {
        $_SESSION['error'] = 'Solo puedes editar tus propias preguntas.';
        header('Location: foro.php');
        exit();
    }

    try {
        $sql = "SELECT id_adjunto, ruta_archivo, nombre_original FROM adjuntos WHERE id_pregunta = :id_pregunta";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':id_pregunta', $id_pregunta);
        $stmt->execute();
        $adjuntos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        echo "Error al cargar los adjuntos: " . $e->getMessage();
        die();
    }

    // Precargamos los valores. Ya se guardaron pasando por limpiarDato(), así que se muestran tal cual.
    $editando = true;
    $titulo = $pregunta['titulo'];
    $descripcion = $pregunta['descripcion'];
    $id_categoria = $pregunta['id_categoria'];
}

// Según el modo cambian el proceso de destino y los textos
if ($editando) {
    $accion_form = '../procs/pregunta_editar.php';
    $titulo_pagina = 'Editar pregunta';
    $texto_boton = 'Guardar cambios';
} else {
    $accion_form = '../procs/pregunta_crear.php';
    $titulo_pagina = 'Nueva pregunta';
    $texto_boton = 'Publicar pregunta';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DevConnect - <?php echo $titulo_pagina; ?></title>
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

        <h1><?php echo $titulo_pagina; ?></h1>

        <form action="<?php echo $accion_form; ?>" method="POST" enctype="multipart/form-data" class="formulario">
            <?php if ($editando) { ?>
                <input type="hidden" name="id_pregunta" value="<?php echo $id_pregunta; ?>">
            <?php } ?>
            <!-- Tamaño máximo por fichero: 2 MB (se vuelve a comprobar en el servidor) -->
            <input type="hidden" name="MAX_FILE_SIZE" value="2097152">

            <label for="titulo">Título</label>
            <input type="text" id="titulo" name="titulo" maxlength="150" value="<?php echo $titulo; ?>" required>

            <label for="descripcion">Descripción</label>
            <textarea id="descripcion" name="descripcion" rows="8" required><?php echo $descripcion; ?></textarea>

            <label for="id_categoria">Categoría</label>
            <select id="id_categoria" name="id_categoria" required>
                <option value="">Elige una categoría</option>
                <?php foreach ($categorias as $cat) { ?>
                    <option value="<?php echo $cat['id_categoria']; ?>" <?php if ($id_categoria == $cat['id_categoria']) { echo 'selected'; } ?>>
                        <?php echo $cat['nombre']; ?>
                    </option>
                <?php } ?>
            </select>

            <?php if ($editando && count($adjuntos) > 0) { ?>
                <fieldset>
                    <legend>Adjuntos actuales (marca los que quieras eliminar)</legend>
                    <?php foreach ($adjuntos as $adjunto) { ?>
                        <label>
                            <input type="checkbox" name="borrar_adjuntos[]" value="<?php echo $adjunto['id_adjunto']; ?>">
                            <a href="../uploads/<?php echo htmlspecialchars($adjunto['ruta_archivo']); ?>" target="_blank">
                                <?php echo htmlspecialchars($adjunto['nombre_original']); ?>
                            </a>
                        </label>
                    <?php } ?>
                </fieldset>
            <?php } ?>

            <label for="archivos">Añadir adjuntos (opcional)</label>
            <input type="file" id="archivos" name="archivos[]" multiple>

            <button type="submit" class="boton boton-primario"><?php echo $texto_boton; ?></button>
        </form>

        <?php if ($editando) { ?>
            <a href="pregunta.php?id=<?php echo $id_pregunta; ?>" class="boton boton-secundario">Cancelar</a>
        <?php } else { ?>
            <a href="foro.php" class="boton boton-secundario">Cancelar</a>
        <?php } ?>
    </main>
</body>
</html>
