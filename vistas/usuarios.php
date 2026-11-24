<?php

session_start();

require_once '../conexion/conexion.php';
require_once '../includes/funciones.php';

$buscar = '';
if (isset($_GET['buscar'])) {
    $buscar = limpiarDato($_GET['buscar']);
}

$mi_id = '';
if (isset($_SESSION['usuario'])) {
    $mi_id = $_SESSION['usuario'];
}

try {
    // 1. Usuarios (si hay texto, filtramos por username o nombre real)
    $sql = "SELECT id_usuario, username, nom_real, foto_perfil FROM usuarios";
    if (!empty($buscar)) {
        $sql .= " WHERE username LIKE :buscar_username OR nom_real LIKE :buscar_nombre";
    }
    $sql .= " ORDER BY username";

    $stmt = $conexion->prepare($sql);
    if (!empty($buscar)) {
        $buscar_like = '%' . $buscar . '%';
        $stmt->bindParam(':buscar_username', $buscar_like);
        $stmt->bindParam(':buscar_nombre', $buscar_like);
    }
    $stmt->execute();
    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 2. Estado de la amistad con cada usuario (solo si hay sesión).
    //    La amistad puede estar guardada en los dos sentidos (yo → otro u otro → yo), por eso el OR.
    //    Se prepara una vez fuera del foreach y se ejecuta dentro.
    if ($mi_id != '') {
        $sql = "SELECT id_solicitante, id_destinatario, estado FROM amistades
                WHERE (id_solicitante = :yo1 AND id_destinatario = :otro1)
                   OR (id_solicitante = :otro2 AND id_destinatario = :yo2)";
        $stmt_amistad = $conexion->prepare($sql);

        foreach ($usuarios as $i => $usuario) {
            $id_otro = $usuario['id_usuario'];
            $stmt_amistad->bindParam(':yo1', $mi_id);
            $stmt_amistad->bindParam(':otro1', $id_otro);
            $stmt_amistad->bindParam(':otro2', $id_otro);
            $stmt_amistad->bindParam(':yo2', $mi_id);
            $stmt_amistad->execute();
            // false si no hay ninguna relación entre los dos
            $usuarios[$i]['amistad'] = $stmt_amistad->fetch(PDO::FETCH_ASSOC);
        }
    }
} catch (PDOException $e) {
    echo "Error al cargar los usuarios: " . $e->getMessage();
    die();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DevConnect - Usuarios</title>
    <link rel="stylesheet" href="../styles/styles.css">
</head>
<body>
    <?php require_once 'componentes/header.php'; ?>

    <?php
    if (!isset($_SESSION['usuario'])) {
        require_once 'componentes/modal_login.php';
    }
    ?>

    <main>
        <?php
        if (isset($_SESSION['error'])) {
            echo "<div class='mensaje-aviso mensaje-aviso-error'>" . $_SESSION['error'] . "</div>";
            unset($_SESSION['error']);
        }
        if (isset($_SESSION['exito'])) {
            echo "<div class='mensaje-aviso mensaje-aviso-exito'>" . $_SESSION['exito'] . "</div>";
            unset($_SESSION['exito']);
        }
        ?>

        <h1>Usuarios</h1>

        <form action="usuarios.php" method="GET">
            <input type="text" name="buscar" placeholder="Buscar por usuario o nombre..." value="<?php echo $buscar; ?>">
            <button type="submit">Buscar</button>
            <a href="usuarios.php">Ver todos</a>
        </form>

        <?php if (count($usuarios) == 0) { ?>
            <p>No se ha encontrado ningún usuario.</p>
        <?php } ?>

        <ul>
            <?php foreach ($usuarios as $usuario) { ?>
                <?php
                // La foto por defecto está en img/ y las subidas en uploads/
                if ($usuario['foto_perfil'] == 'default.jpg') {
                    $foto = '../img/default.jpg';
                } else {
                    $foto = '../uploads/' . htmlspecialchars($usuario['foto_perfil']);
                }
                ?>
                <li>
                    <img src="<?php echo $foto; ?>" alt="Foto de <?php echo $usuario['username']; ?>" width="50" height="50">
                    <a href="perfil.php?id=<?php echo $usuario['id_usuario']; ?>">
                        <strong><?php echo $usuario['username']; ?></strong>
                    </a>
                    (<?php echo $usuario['nom_real']; ?>)

                    <?php if ($mi_id != '') { ?>
                        <?php if ($usuario['id_usuario'] == $mi_id) { ?>
                            <span>Eres tú</span>

                        <?php } elseif (!$usuario['amistad']) { ?>
                            <!-- No hay ninguna relación: se puede enviar solicitud -->
                            <form action="../procs/amistad_gestion.php" method="POST">
                                <input type="hidden" name="id_usuario" value="<?php echo $usuario['id_usuario']; ?>">
                                <button type="submit" name="accion" value="enviar">Enviar solicitud</button>
                            </form>

                        <?php } elseif ($usuario['amistad']['estado'] == 'aceptada') { ?>
                            <span>Ya sois amigos</span>
                            <a href="chat.php?usuario=<?php echo $usuario['id_usuario']; ?>">Abrir chat</a>

                        <?php } elseif ($usuario['amistad']['estado'] == 'pendiente' && $usuario['amistad']['id_solicitante'] == $mi_id) { ?>
                            <!-- La he enviado yo: toca esperar a que el otro responda -->
                            <span>Solicitud enviada</span>

                        <?php } elseif ($usuario['amistad']['estado'] == 'pendiente') { ?>
                            <!-- Me la ha enviado el otro: puedo aceptarla o rechazarla.
                                 Los dos botones van en el mismo formulario y el valor de "accion" dice cuál se ha pulsado -->
                            <form action="../procs/amistad_gestion.php" method="POST">
                                <input type="hidden" name="id_usuario" value="<?php echo $usuario['id_usuario']; ?>">
                                <button type="submit" name="accion" value="aceptar">Aceptar</button>
                                <button type="submit" name="accion" value="rechazar">Rechazar</button>
                            </form>

                        <?php } else { ?>
                            <span>Bloqueado</span>
                        <?php } ?>
                    <?php } ?>
                </li>
            <?php } ?>
        </ul>
    </main>
</body>
</html>