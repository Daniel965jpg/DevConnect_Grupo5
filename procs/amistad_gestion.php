<?php
// PROCESO: GESTIÓN DE AMISTADES
// Lo llaman los formularios de vistas/usuarios.php (y más adelante vistas/perfil.php).
// Recibe:
//   - accion     → 'enviar', 'aceptar', 'rechazar', 'eliminar' o 'bloquear'
//   - id_usuario → el otro usuario
//   - origen     → (opcional) 'perfil' para volver a perfil.php?id=X en vez de a usuarios.php
//
// Cómo usamos la tabla amistades (una sola fila por pareja de usuarios):
//   - pendiente → id_solicitante envió la solicitud a id_destinatario
//   - aceptada  → son amigos (da igual quién la envió)
//   - bloqueado → id_solicitante ha bloqueado a id_destinatario
//   - Rechazar, eliminar y desbloquear borran la fila, así se puede volver a empezar de cero.

session_start();

if (!isset($_SESSION['usuario'])) {
    $_SESSION['error'] = 'Tienes que iniciar sesión para gestionar amistades.';
    header('Location: ../vistas/foro.php');
    exit();
}

if (!isset($_POST['accion']) || !isset($_POST['id_usuario'])) {
    header('Location: ../vistas/usuarios.php');
    exit();
}

require_once '../conexion/conexion.php';
require_once '../includes/funciones.php';

$mi_id = $_SESSION['usuario'];
$accion = limpiarDato($_POST['accion']);
$id_otro = limpiarDato($_POST['id_usuario']);

// A dónde volvemos. Solo aceptamos valores conocidos para no redirigir a cualquier sitio.
$volver = '../vistas/usuarios.php';
if (isset($_POST['origen']) && $_POST['origen'] == 'perfil') {
    $volver = '../vistas/perfil.php?id=' . $id_otro;
}

$acciones_validas = array('enviar', 'aceptar', 'rechazar', 'eliminar', 'bloquear');
if (!in_array($accion, $acciones_validas)) {
    $_SESSION['error'] = 'Acción no válida.';
    header('Location: ../vistas/usuarios.php');
    exit();
}

// No tiene sentido hacer nada con uno mismo
if ($id_otro == $mi_id) {
    $_SESSION['error'] = 'No puedes hacer esto contigo mismo.';
    header('Location: ../vistas/usuarios.php');
    exit();
}

try {
    // 1. El otro usuario tiene que existir
    $sql = "SELECT id_usuario, username FROM usuarios WHERE id_usuario = :id_usuario";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id_usuario', $id_otro);
    $stmt->execute();
    $otro = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$otro) {
        $_SESSION['error'] = 'El usuario no existe.';
        header('Location: ../vistas/usuarios.php');
        exit();
    }

    // 2. Relación actual entre los dos (puede estar guardada en cualquiera de los dos sentidos)
    $sql = "SELECT id_amistad, id_solicitante, id_destinatario, estado FROM amistades
            WHERE (id_solicitante = :yo1 AND id_destinatario = :otro1)
               OR (id_solicitante = :otro2 AND id_destinatario = :yo2)";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':yo1', $mi_id);
    $stmt->bindParam(':otro1', $id_otro);
    $stmt->bindParam(':otro2', $id_otro);
    $stmt->bindParam(':yo2', $mi_id);
    $stmt->execute();
    $amistad = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al consultar la amistad: " . $e->getMessage();
    die();
}

// 3. Comprobar que la acción tiene sentido según la relación actual.
//    Si algo no cuadra guardamos el error y redirigimos sin tocar la BD.
$error = '';

if ($accion == 'enviar') {
    if ($amistad) {
        // Ya hay una fila: pendiente, aceptada o bloqueada → no se crea otra (evita duplicados)
        $error = 'Ya existe una relación con este usuario.';
    }
} elseif ($accion == 'aceptar' || $accion == 'rechazar') {
    // Solo se puede responder a una solicitud pendiente que me hayan enviado A MÍ
    if (!$amistad || $amistad['estado'] != 'pendiente' || $amistad['id_destinatario'] != $mi_id) {
        $error = 'No tienes ninguna solicitud pendiente de este usuario.';
    }
} elseif ($accion == 'eliminar') {
    if (!$amistad) {
        $error = 'No tienes ninguna relación con este usuario.';
    } elseif ($amistad['estado'] == 'bloqueado' && $amistad['id_solicitante'] != $mi_id) {
        // Si me ha bloqueado el otro, yo no puedo quitar el bloqueo
        $error = 'No puedes realizar esta acción.';
    }
} elseif ($accion == 'bloquear') {
    if ($amistad && $amistad['estado'] == 'bloqueado') {
        $error = 'Ya existe un bloqueo entre vosotros.';
    }
}

if ($error != '') {
    $_SESSION['error'] = $error;
    header('Location: ' . $volver);
    exit();
}

// Id de la fila actual (si existe), en una variable normal para usarla en bindParam()
$id_amistad = '';
if ($amistad) {
    $id_amistad = $amistad['id_amistad'];
}

// 4. Aplicar el cambio. En cada caso solo se ejecuta UNA sentencia → sin transacción.
try {
    if ($accion == 'enviar') {
        $sql = "INSERT INTO amistades (id_solicitante, id_destinatario, estado) VALUES (:yo, :otro, 'pendiente')";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':yo', $mi_id);
        $stmt->bindParam(':otro', $id_otro);
        $stmt->execute();
        $exito = 'Solicitud de amistad enviada a ' . $otro['username'] . '.';

    } elseif ($accion == 'aceptar') {
        // id_destinatario en el WHERE: solo puedo aceptar solicitudes dirigidas a mí
        $sql = "UPDATE amistades SET estado = 'aceptada'
                WHERE id_amistad = :id_amistad AND id_destinatario = :yo AND estado = 'pendiente'";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':id_amistad', $id_amistad);
        $stmt->bindParam(':yo', $mi_id);
        $stmt->execute();
        $exito = 'Ahora eres amigo de ' . $otro['username'] . '.';

    } elseif ($accion == 'rechazar') {
        $sql = "DELETE FROM amistades
                WHERE id_amistad = :id_amistad AND id_destinatario = :yo AND estado = 'pendiente'";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':id_amistad', $id_amistad);
        $stmt->bindParam(':yo', $mi_id);
        $stmt->execute();
        $exito = 'Solicitud rechazada.';

    } elseif ($accion == 'eliminar') {
        // Sirve para quitar un amigo, cancelar una solicitud o desbloquear (la fila se borra)
        $sql = "DELETE FROM amistades WHERE id_amistad = :id_amistad";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':id_amistad', $id_amistad);
        $stmt->execute();

        if ($amistad['estado'] == 'bloqueado') {
            $exito = 'Has desbloqueado a ' . $otro['username'] . '.';
        } elseif ($amistad['estado'] == 'aceptada') {
            $exito = 'Has eliminado a ' . $otro['username'] . ' de tus amigos.';
        } else {
            $exito = 'Solicitud eliminada.';
        }

    } else {
        // bloquear: si ya había fila la reutilizamos poniéndome a mí como solicitante (el que bloquea);
        // si no había, la creamos directamente como bloqueada
        if ($amistad) {
            $sql = "UPDATE amistades SET id_solicitante = :yo, id_destinatario = :otro, estado = 'bloqueado'
                    WHERE id_amistad = :id_amistad";
            $stmt = $conexion->prepare($sql);
            $stmt->bindParam(':yo', $mi_id);
            $stmt->bindParam(':otro', $id_otro);
            $stmt->bindParam(':id_amistad', $id_amistad);
        } else {
            $sql = "INSERT INTO amistades (id_solicitante, id_destinatario, estado) VALUES (:yo, :otro, 'bloqueado')";
            $stmt = $conexion->prepare($sql);
            $stmt->bindParam(':yo', $mi_id);
            $stmt->bindParam(':otro', $id_otro);
        }
        $stmt->execute();
        $exito = 'Has bloqueado a ' . $otro['username'] . '.';
    }
} catch (PDOException $e) {
    echo "Error al gestionar la amistad: " . $e->getMessage();
    die();
}

$_SESSION['exito'] = $exito;
header('Location: ' . $volver);
exit();
?>