<?php
// PROCESO: CREAR RESPUESTA
// Lo llama el formulario "Tu respuesta" de vistas/pregunta.php.
// Recibe: id_pregunta, contenido y archivos[] (opcional, varios ficheros).
// Primero sube los ficheros y, si todos están bien, guarda la respuesta y sus adjuntos.

session_start();

if (!isset($_SESSION['usuario'])) {
    $_SESSION['error'] = 'Tienes que iniciar sesión para responder.';
    header('Location: ../vistas/foro.php');
    exit();
}

// Si no llegan los campos es que no se ha enviado el formulario por POST
if (!isset($_POST['id_pregunta']) || !isset($_POST['contenido'])) {
    header('Location: ../vistas/foro.php');
    exit();
}

require_once '../conexion/conexion.php';
require_once '../includes/funciones.php';

$mi_id = $_SESSION['usuario'];
$id_pregunta = limpiarDato($_POST['id_pregunta']);
$contenido = limpiarDato($_POST['contenido']);

// La página a la que volvemos siempre (salvo que la pregunta no exista)
$volver = '../vistas/pregunta.php?id=' . $id_pregunta;

// 1. La pregunta tiene que existir (el id podría haberse cambiado a mano en el formulario)
try {
    $sql = "SELECT id_pregunta FROM preguntas WHERE id_pregunta = :id_pregunta";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id_pregunta', $id_pregunta);
    $stmt->execute();
    $pregunta = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al comprobar la pregunta: " . $e->getMessage();
    die();
}

if (!$pregunta) {
    $_SESSION['error'] = 'La pregunta que intentas responder no existe.';
    header('Location: ../vistas/foro.php');
    exit();
}

// 2. Validar el contenido (el maxlength del textarea se puede saltar)
if (empty($contenido)) {
    $_SESSION['error'] = 'La respuesta no puede estar vacía.';
    header('Location: ' . $volver);
    exit();
}

if (mb_strlen($contenido) > 500) {
    $_SESSION['error'] = 'La respuesta no puede superar los 500 caracteres.';
    header('Location: ' . $volver);
    exit();
}

// 3. Subir los adjuntos (si hay). Con name="archivos[]" PHP agrupa los datos por campo:
//    $_FILES['archivos']['name'][0], $_FILES['archivos']['name'][1]...
//    Por eso montamos a mano el array de cada fichero para pasárselo a subirArchivo().
$extensiones_permitidas = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'txt', 'zip');
$tamano_maximo = 2 * 1024 * 1024; // 2 MB
$subidos = array(); // aquí guardamos nombre nuevo y original de cada fichero que se suba bien

if (isset($_FILES['archivos'])) {
    $total_archivos = count($_FILES['archivos']['name']);

    for ($i = 0; $i < $total_archivos; $i++) {
        // Si no se ha elegido ningún fichero el navegador manda una posición con el nombre vacío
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
            // Si falla uno no guardamos nada: borramos los que ya se habían subido para no dejar basura
            foreach ($subidos as $subido) {
                eliminarArchivo('../uploads/' . $subido['nombre']);
            }
            $_SESSION['error'] = $archivo['name'] . ': ' . $resultado['error'];
            header('Location: ' . $volver);
            exit();
        }
    }
}

// 4. Guardar en la BD.
//    Sin adjuntos es un único INSERT → sin transacción.
//    Con adjuntos son varios INSERT encadenados (respuesta + adjuntos) → transacción,
//    para que no quede una respuesta a medias si falla algún adjunto.
$hay_adjuntos = false;
if (count($subidos) > 0) {
    $hay_adjuntos = true;
}

try {
    if ($hay_adjuntos) {
        $conexion->beginTransaction();
    }

    $sql = "INSERT INTO respuestas (id_pregunta, id_usuario, contenido) VALUES (:id_pregunta, :id_usuario, :contenido)";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id_pregunta', $id_pregunta);
    $stmt->bindParam(':id_usuario', $mi_id);
    $stmt->bindParam(':contenido', $contenido);
    $stmt->execute();

    if ($hay_adjuntos) {
        // El id de la respuesta recién creada, para enlazar los adjuntos con ella
        $id_respuesta = $conexion->lastInsertId();

        // Se prepara una vez y se ejecuta para cada fichero
        $sql = "INSERT INTO adjuntos (id_respuesta, ruta_archivo, nombre_original) VALUES (:id_respuesta, :ruta_archivo, :nombre_original)";
        $stmt_adjunto = $conexion->prepare($sql);

        foreach ($subidos as $subido) {
            $ruta_archivo = $subido['nombre'];
            $nombre_original = $subido['original'];
            $stmt_adjunto->bindParam(':id_respuesta', $id_respuesta);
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
    echo "Error al guardar la respuesta: " . $e->getMessage();
    die();
}

$_SESSION['exito'] = 'Respuesta publicada.';
header('Location: ' . $volver);
exit();
?>