<?php
// Cabecera con navegación y datos del usuario

$usuario_header = false;

if (isset($_SESSION['usuario'])) {
    $id_header = $_SESSION['usuario'];

    try {
        $sql_header = "SELECT username, nom_real, foto_perfil FROM usuarios WHERE id_usuario = :id_usuario";
        $stmt_header = $conexion->prepare($sql_header);
        $stmt_header->bindParam(':id_usuario', $id_header);
        $stmt_header->execute();
        $usuario_header = $stmt_header->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        echo "Error al cargar la cabecera: " . $e->getMessage();
        die();
    }

    // rutaFoto() (funciones.php) decide si la foto está en img/ (la de por defecto) o en uploads/
    if ($usuario_header) {
        $foto_header = rutaFoto($usuario_header['foto_perfil']);
    }
}
?>
<header class="cabecera-sitio">
    <nav class="barra-navegacion">
        <!-- Logo recortado (img/logo_hexora_recorte.jpg). En el CSS, mix-blend-mode: screen funde su fondo negro con la cabecera -->
        <a href="foro.php" class="logo-marca">
            <img src="../img/logo_hexora_recorte.jpg" alt="Hexora" width="127" height="40">
        </a>
        <!-- Todas las vistas que incluyen la cabecera son privadas, así que siempre hay sesión -->
        <a href="foro.php"><i class="fa-solid fa-house"></i> Foro</a>
        <a href="usuarios.php"><i class="fa-solid fa-users"></i> Usuarios</a>

        <?php if ($usuario_header) { ?>
            <a href="mis_preguntas.php"><i class="fa-solid fa-circle-question"></i> Mis preguntas</a>
            <a href="chat.php"><i class="fa-solid fa-comments"></i> Chat</a>
            <a href="perfil.php" class="enlace-perfil">
                <img src="<?php echo $foto_header; ?>" alt="Foto de perfil" width="40" height="40">
                <!-- El nombre real se guardó pasando por limpiarDato(), así que ya está escapado -->
                <span><?php echo $usuario_header['nom_real']; ?></span>
            </a>
            <a href="../procs/logout.php" class="boton-cerrar-sesion"><i class="fa-solid fa-right-from-bracket"></i> Salir</a>
        <?php } ?>
    </nav>
</header>