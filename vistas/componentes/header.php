<?php
// COMPONENTE: CABECERA
// Se incluye desde las vistas (vistas/*.php) después de session_start() y del require de la conexión,
// por eso aquí ya podemos usar $_SESSION y $conexion.
// Uso variables con el sufijo _header para no pisar las variables de la vista que lo incluye.

$usuario_header = false;

if (isset($_SESSION['usuario'])) {
    $id_header = $_SESSION['usuario'];

    try {
        $sql_header = "SELECT username, foto_perfil FROM usuarios WHERE id_usuario = :id_usuario";
        $stmt_header = $conexion->prepare($sql_header);
        $stmt_header->bindParam(':id_usuario', $id_header);
        $stmt_header->execute();
        $usuario_header = $stmt_header->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        echo "Error al cargar la cabecera: " . $e->getMessage();
        die();
    }

    // Si la foto es la de por defecto está en img/, si la subió el usuario está en uploads/
    if ($usuario_header) {
        if ($usuario_header['foto_perfil'] == 'default.jpg') {
            $foto_header = '../img/default.jpg';
        } else {
            $foto_header = '../uploads/' . htmlspecialchars($usuario_header['foto_perfil']);
        }
    }
}
?>
<header>
    <nav>
        <a href="foro.php">DevConnect</a>
        <!-- Enlaces públicos: se ven con y sin sesión -->
        <a href="foro.php">Foro</a>
        <a href="usuarios.php">Usuarios</a>

        <?php if ($usuario_header) { ?>
            <!-- Enlaces privados: solo con sesión iniciada -->
            <a href="mis_preguntas.php">Mis preguntas</a>
            <a href="chat.php">Chat</a>
            <a href="perfil.php">
                <img src="<?php echo $foto_header; ?>" alt="Foto de perfil" width="40" height="40">
                <!-- El username se guardó pasando por limpiarDato(), así que ya está escapado -->
                <span><?php echo $usuario_header['username']; ?></span>
            </a>
            <a href="../procs/logout.php">Cerrar sesión</a>
        <?php } else { ?>
            <!-- popovertarget abre el div con id="modal-login" sin necesidad de JavaScript -->
            <button type="button" popovertarget="modal-login">Iniciar sesión / Registrarse</button>
        <?php } ?>
    </nav>
</header>
