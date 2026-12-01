<?php
// PROCESO: EDITAR PREGUNTA
// Lo llama el formulario de vistas/pregunta_form.php?id=X (modo edición).
// Recibe: id_pregunta, titulo, descripcion, id_categoria, archivos[] (nuevos, opcional)
// y borrar_adjuntos[] (ids de los adjuntos que se quieren quitar, opcional).
// Solo el autor puede editar su pregunta.

session_start();

if (!isset($_SESSION['usuario'])) {
    $_SESSION['error'] = 'Tienes que iniciar sesión para editar una pregunta.';
    header('Location: ../vistas/foro.php');
    exit();
}

if (!isset($_POST['id_pregunta']) || !isset($_POST['titulo']) || !isset($_POST['descripcion']) || !isset($_POST['id_categoria'])) {
    header('Location: ../vistas/mis_preguntas.php');
    exit();
}

require_once '../conexion/conexion.php';
require_once '../includes/funciones.php';

$mi_id = $_SESSION['usuario'];
$id_pregunta = limpiarDato($_POST['id_pregunta']);
$titulo = limpiarDato($_POST['titulo']);
$descripcion = limpiarDato($_POST['descripcion']);
$id_categoria = limpiarDato($_POST['id_categoria']);

// Si algo falla volvemos al formulario de edición de esa pregunta
$volver_error = '../vistas/pregunta_form.php?id=' . $id_pregunta;

// 1. Validaciones (el required/maxlength del HTML se puede saltar)
if (empty($titulo) || empty($descripcion) || empty($id_categoria)) {
    $_SESSION['error'] = 'El título, la descripción y la categoría son obligatorios.';
    header('Location: ' . $volver_error);
    exit();
}

if (mb_strlen($titulo) > 150) {
    $_SESSION['error'] = 'El título no puede superar los 150 caracteres.';
    header('Location: ' . $volver_error);
    exit();
}

if (strlen($descripcion) > 65535) {
    $_SESSION['error'] = 'La descripción es demasiado larga.';
    header('Location: ' . $volver_error);
    exit();
}

try {
    // La categoría tiene que existir
    $sql = "SELECT id_categoria FROM categorias WHERE id_categoria = :id_categoria";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id_categoria', $id_categoria);
    $stmt->execute();
    $categoria = $stmt->fetch(PDO::FETCH_ASSOC);

    // La pregunta tiene que existir y ser mía
    $sql = "SELECT id_usuario FROM preguntas WHERE id_pregunta = :id_pregunta";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id_pregunta', $id_pregunta);
    $stmt->execute();
    $pregunta = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al comprobar los datos: " . $e->getMessage();
    die();
}

if (!$pregunta) {
    $_SESSION['error'] = 'La pregunta que quieres editar no existe.';
    header('Location: ../vistas/mis_preguntas.php');
    exit();
}

// == porque el id de la sesión puede venir como texto y el de la BD como número
if ($pregunta['id_usuario'] != $mi_id) {
    $_SESSION['error'] = 'Solo puedes editar tus propias preguntas.';
    header('Location: ../vistas/mis_preguntas.php');
    exit();
}

if (!$categoria) {
    $_SESSION['error'] = 'La categoría elegida no existe.';
    header('Location: ' . $volver_error);
    exit();
}

// 2. Subir primero los archivos nuevos (si hay), igual que al crear la pregunta
$extensiones_permitidas = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'txt', 'zip');
$tamano_maximo = 2 * 1024 * 1024; // 2 MB
$subidos = array();

if (isset($_FILES['archivos'])) {
    $total_archivos = count($_FILES['archivos']['name']);

    for ($i = 0; $i < $total_archivos; $i++) {
        // Posición vacía = no se eligió ningún fichero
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
            // Si falla uno no se cambia nada: borramos los que ya se habían subido en esta petición
            foreach ($subidos as $subido) {
                eliminarArchivo('../uploads/' . $subido['nombre']);
            }
            $_SESSION['error'] = $archivo['name'] . ': ' . $resultado['error'];
            header('Location: ' . $volver_error);
            exit();
        }
    }
}

// 3. Adjuntos que el usuario ha marcado para borrar (checkboxes borrar_adjuntos[])
$borrar_adjuntos = array();
if (isset($_POST['borrar_adjuntos']) && is_array($_POST['borrar_adjuntos'])) {
    $borrar_adjuntos = $_POST['borrar_adjuntos'];
}

// Aquí guardamos los nombres de los ficheros que se podrán borrar del servidor al terminar
$ficheros_a_borrar = array();

// 4. Guardar en la BD. Hay varias modificaciones encadenadas (UPDATE + INSERT + DELETE) → transacción
try {
    $conexion->beginTransaction();

    $sql = "UPDATE preguntas SET titulo = :titulo, descripcion = :descripcion, id_categoria = :id_categoria
            WHERE id_pregunta = :id_pregunta AND id_usuario = :id_usuario";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':titulo', $titulo);
    $stmt->bindParam(':descripcion', $descripcion);
    $stmt->bindParam(':id_categoria', $id_categoria);
    $stmt->bindParam(':id_pregunta', $id_pregunta);
    $stmt->bindParam(':id_usuario', $mi_id);
    $stmt->execute();

    // Insertar los adjuntos nuevos
    $sql = "INSERT INTO adjuntos (id_pregunta, ruta_archivo, nombre_original) VALUES (:id_pregunta, :ruta_archivo, :nombre_original)";
    $stmt_insertar = $conexion->prepare($sql);

    foreach ($subidos as $subido) {
        $ruta_archivo = $subido['nombre'];
        $nombre_original = $subido['original'];
        $stmt_insertar->bindParam(':id_pregunta', $id_pregunta);
        $stmt_insertar->bindParam(':ruta_archivo', $ruta_archivo);
        $stmt_insertar->bindParam(':nombre_original', $nombre_original);
        $stmt_insertar->execute();
    }

    // Borrar los adjuntos marcados. Se comprueba en el WHERE que pertenecen a ESTA pregunta
    // (los ids del formulario se pueden cambiar a mano).
    $sql = "SELECT ruta_archivo FROM adjuntos WHERE id_adjunto = :id_adjunto AND id_pregunta = :id_pregunta";
    $stmt_buscar = $conexion->prepare($sql);

    $sql = "DELETE FROM adjuntos WHERE id_adjunto = :id_adjunto AND id_pregunta = :id_pregunta";
    $stmt_borrar = $conexion->prepare($sql);

    foreach ($borrar_adjuntos as $id_adjunto_marcado) {
        $id_adjunto = limpiarDato($id_adjunto_marcado);

        $stmt_buscar->bindParam(':id_adjunto', $id_adjunto);
        $stmt_buscar->bindParam(':id_pregunta', $id_pregunta);
        $stmt_buscar->execute();
        $adjunto = $stmt_buscar->fetch(PDO::FETCH_ASSOC);

        // Si no existe o es de otra pregunta, se ignora
        if ($adjunto) {
            $stmt_borrar->bindParam(':id_adjunto', $id_adjunto);
            $stmt_borrar->bindParam(':id_pregunta', $id_pregunta);
            $stmt_borrar->execute();
            $ficheros_a_borrar[] = $adjunto['ruta_archivo'];
        }
    }

    $conexion->commit();
} catch (PDOException $e) {
    $conexion->rollBack();
    // Si la BD no ha guardado nada, los ficheros nuevos ya no sirven
    foreach ($subidos as $subido) {
        eliminarArchivo('../uploads/' . $subido['nombre']);
    }
    echo "Error al guardar los cambios: " . $e->getMessage();
    die();
}

// 5. Con la transacción confirmada ya es seguro borrar del servidor los ficheros quitados
foreach ($ficheros_a_borrar as $fichero) {
    eliminarArchivo('../uploads/' . $fichero);
}

$_SESSION['exito'] = 'Pregunta actualizada.';
header('Location: ../vistas/pregunta.php?id=' . $id_pregunta);
exit();
?>
