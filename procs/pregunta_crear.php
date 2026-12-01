<?php
// PROCESO: CREAR PREGUNTA
// Lo llama el formulario de vistas/pregunta_form.php (modo "nueva pregunta").
// Recibe: titulo, descripcion, id_categoria y archivos[] (opcional, varios ficheros).
// Primero sube los ficheros y, si todos están bien, guarda la pregunta y sus adjuntos.

session_start();

if (!isset($_SESSION['usuario'])) {
    $_SESSION['error'] = 'Tienes que iniciar sesión para publicar una pregunta.';
    header('Location: ../vistas/foro.php');
    exit();
}

if (!isset($_POST['titulo']) || !isset($_POST['descripcion']) || !isset($_POST['id_categoria'])) {
    header('Location: ../vistas/pregunta_form.php');
    exit();
}

require_once '../conexion/conexion.php';
require_once '../includes/funciones.php';

$mi_id = $_SESSION['usuario'];
$titulo = limpiarDato($_POST['titulo']);
$descripcion = limpiarDato($_POST['descripcion']);
$id_categoria = limpiarDato($_POST['id_categoria']);

// Si algo falla volvemos al formulario
$volver_error = '../vistas/pregunta_form.php';

// 1. Validaciones (el required/maxlength del HTML se puede saltar)
if (empty($titulo) || empty($descripcion) || empty($id_categoria)) {
    $_SESSION['error'] = 'El título, la descripción y la categoría son obligatorios.';
    header('Location: ' . $volver_error);
    exit();
}

// titulo es VARCHAR(150)
if (mb_strlen($titulo) > 150) {
    $_SESSION['error'] = 'El título no puede superar los 150 caracteres.';
    header('Location: ' . $volver_error);
    exit();
}

// descripcion es TEXT, que admite como máximo 65.535 bytes (por eso strlen y no mb_strlen)
if (strlen($descripcion) > 65535) {
    $_SESSION['error'] = 'La descripción es demasiado larga.';
    header('Location: ' . $volver_error);
    exit();
}

// La categoría tiene que existir (el value del select se puede cambiar a mano)
try {
    $sql = "SELECT id_categoria FROM categorias WHERE id_categoria = :id_categoria";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id_categoria', $id_categoria);
    $stmt->execute();
    $categoria = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al comprobar la categoría: " . $e->getMessage();
    die();
}

if (!$categoria) {
    $_SESSION['error'] = 'La categoría elegida no existe.';
    header('Location: ' . $volver_error);
    exit();
}

// 2. Subir los adjuntos (si hay). Con name="archivos[]" PHP agrupa los datos por campo,
//    así que montamos a mano el array de cada fichero para pasárselo a subirArchivo().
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
            // Si falla uno no se guarda nada: borramos los que ya se habían subido
            foreach ($subidos as $subido) {
                eliminarArchivo('../uploads/' . $subido['nombre']);
            }
            $_SESSION['error'] = $archivo['name'] . ': ' . $resultado['error'];
            header('Location: ' . $volver_error);
            exit();
        }
    }
}

// 3. Guardar en la BD.
//    Sin adjuntos es un único INSERT → sin transacción.
//    Con adjuntos son varios INSERT encadenados (pregunta + adjuntos) → transacción.
$hay_adjuntos = false;
if (count($subidos) > 0) {
    $hay_adjuntos = true;
}

try {
    if ($hay_adjuntos) {
        $conexion->beginTransaction();
    }

    $sql = "INSERT INTO preguntas (id_usuario, id_categoria, titulo, descripcion) VALUES (:id_usuario, :id_categoria, :titulo, :descripcion)";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id_usuario', $mi_id);
    $stmt->bindParam(':id_categoria', $id_categoria);
    $stmt->bindParam(':titulo', $titulo);
    $stmt->bindParam(':descripcion', $descripcion);
    $stmt->execute();

    // Lo necesitamos siempre: para los adjuntos y para redirigir a la pregunta nueva
    $id_pregunta = $conexion->lastInsertId();

    if ($hay_adjuntos) {
        $sql = "INSERT INTO adjuntos (id_pregunta, ruta_archivo, nombre_original) VALUES (:id_pregunta, :ruta_archivo, :nombre_original)";
        $stmt_adjunto = $conexion->prepare($sql);

        foreach ($subidos as $subido) {
            $ruta_archivo = $subido['nombre'];
            $nombre_original = $subido['original'];
            $stmt_adjunto->bindParam(':id_pregunta', $id_pregunta);
            $stmt_adjunto->bindParam(':ruta_archivo', $ruta_archivo);
            $stmt_adjunto->bindParam(':nombre_original', $nombre_original);
            $stmt_adjunto->execute();
        }

        $conexion->commit();
    }
} catch (PDOException $e) {
    if ($hay_adjuntos) {
        $conexion->rollBack();
        // Si la BD no ha guardado nada, los ficheros ya no sirven
        foreach ($subidos as $subido) {
            eliminarArchivo('../uploads/' . $subido['nombre']);
        }
    }
    echo "Error al guardar la pregunta: " . $e->getMessage();
    die();
}

$_SESSION['exito'] = 'Pregunta publicada.';
header('Location: ../vistas/pregunta.php?id=' . $id_pregunta);
exit();
?>
