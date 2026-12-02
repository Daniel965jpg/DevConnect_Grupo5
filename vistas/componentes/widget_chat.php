<?php
// Widget plegable de chat con amigos y envío rápido

if (isset($_SESSION['usuario'])) {
    $id_widget = $_SESSION['usuario'];

    try {
        // Mis amigos (amistad aceptada en cualquier sentido)
        $sql_widget = "SELECT id_usuario, username, foto_perfil FROM usuarios
                       WHERE id_usuario IN (SELECT id_destinatario FROM amistades WHERE id_solicitante = :yo1 AND estado = 'aceptada')
                          OR id_usuario IN (SELECT id_solicitante FROM amistades WHERE id_destinatario = :yo2 AND estado = 'aceptada')
                       ORDER BY username";
        $stmt_widget = $conexion->prepare($sql_widget);
        $stmt_widget->bindParam(':yo1', $id_widget);
        $stmt_widget->bindParam(':yo2', $id_widget);
        $stmt_widget->execute();
        $amigos_widget = $stmt_widget->fetchAll(PDO::FETCH_ASSOC);

        // Último mensaje y mensajes sin leer de cada amigo
        $sql_widget = "SELECT id_emisor, contenido, eliminado FROM mensajes
                       WHERE (id_emisor = :yo1 AND id_receptor = :otro1)
                          OR (id_emisor = :otro2 AND id_receptor = :yo2)
                       ORDER BY fecha_envio DESC, id_mensaje DESC
                       LIMIT 1";
        $stmt_ultimo_widget = $conexion->prepare($sql_widget);

        $sql_widget = "SELECT COUNT(*) AS total FROM mensajes
                       WHERE id_emisor = :otro AND id_receptor = :yo AND leido = 0 AND eliminado = 0";
        $stmt_noleidos_widget = $conexion->prepare($sql_widget);

        foreach ($amigos_widget as $i_widget => $amigo_widget) {
            $id_amigo_widget = $amigo_widget['id_usuario'];

            $stmt_ultimo_widget->bindParam(':yo1', $id_widget);
            $stmt_ultimo_widget->bindParam(':otro1', $id_amigo_widget);
            $stmt_ultimo_widget->bindParam(':otro2', $id_amigo_widget);
            $stmt_ultimo_widget->bindParam(':yo2', $id_widget);
            $stmt_ultimo_widget->execute();
            // false si todavía no han hablado
            $amigos_widget[$i_widget]['ultimo'] = $stmt_ultimo_widget->fetch(PDO::FETCH_ASSOC);

            $stmt_noleidos_widget->bindParam(':otro', $id_amigo_widget);
            $stmt_noleidos_widget->bindParam(':yo', $id_widget);
            $stmt_noleidos_widget->execute();
            $fila_widget = $stmt_noleidos_widget->fetch(PDO::FETCH_ASSOC);
            $amigos_widget[$i_widget]['no_leidos'] = $fila_widget['total'];
        }
    } catch (PDOException $e) {
        echo "Error al cargar el chat: " . $e->getMessage();
        die();
    }

    // Total de mensajes sin leer de todos los amigos, para el circulito del botón
    $total_no_leidos_widget = 0;
    foreach ($amigos_widget as $amigo_widget) {
        $total_no_leidos_widget = $total_no_leidos_widget + $amigo_widget['no_leidos'];
    }
?>
<aside class="widget-chat">
    <details>
        <summary>
            <i class="fa-solid fa-comments"></i> Chat
            <?php if ($total_no_leidos_widget > 0) { ?>
                <span class="contador-no-leidos"><?php echo $total_no_leidos_widget; ?></span>
            <?php } ?>
        </summary>

        <!-- Cabecera del widget con el botón para pasar al chat a pantalla completa -->
        <div class="widget-cabecera">
            <strong>Mis chats</strong>
            <a href="chat.php" class="widget-ampliar" title="Abrir el chat completo">
                <i class="fa-solid fa-up-right-and-down-left-from-center"></i> Ampliar
            </a>
        </div>

        <?php if (count($amigos_widget) == 0) { ?>
            <p class="texto-vacio">Aún no tienes amigos. Búscalos en <a href="usuarios.php">Usuarios</a>.</p>
        <?php } ?>

        <ul>
            <?php foreach ($amigos_widget as $amigo_widget) { ?>
                <?php
                $foto_widget = rutaFoto($amigo_widget['foto_perfil']);

                // Texto de vista previa del último mensaje
                $ultimo_widget = $amigo_widget['ultimo'];
                if (!$ultimo_widget) {
                    $previa_widget = 'Sin mensajes todavía';
                } elseif ($ultimo_widget['eliminado'] == 1) {
                    $previa_widget = 'Mensaje eliminado';
                } elseif (empty($ultimo_widget['contenido'])) {
                    // contenido NULL = mensaje que solo lleva archivos
                    $previa_widget = 'Archivo adjunto';
                } else {
                    // Ya está escapado con limpiarDato() al guardarlo
                    $previa_widget = $ultimo_widget['contenido'];
                }

                if ($ultimo_widget && $ultimo_widget['id_emisor'] == $id_widget) {
                    $previa_widget = 'Tú: ' . $previa_widget;
                }
                ?>
                <li>
                    <a href="../procs/chat_leer.php?usuario=<?php echo $amigo_widget['id_usuario']; ?>" class="widget-amigo">
                        <img src="<?php echo $foto_widget; ?>" alt="Foto de <?php echo $amigo_widget['username']; ?>" class="foto-usuario" width="34" height="34">
                        <span class="widget-amigo-texto">
                            <strong><?php echo $amigo_widget['username']; ?></strong>
                            <span><?php echo $previa_widget; ?></span>
                        </span>
                        <?php if ($amigo_widget['no_leidos'] > 0) { ?>
                            <span class="contador-no-leidos" title="Mensajes sin leer"><?php echo $amigo_widget['no_leidos']; ?></span>
                        <?php } ?>
                    </a>

                    <?php // Envío rápido: otro details dentro para que el formulario solo se vea si se pide ?>
                    <details class="widget-responder">
                        <summary>Responder</summary>
                        <form action="../procs/chat_enviar.php" method="POST">
                            <input type="hidden" name="id_receptor" value="<?php echo $amigo_widget['id_usuario']; ?>">
                            <textarea name="contenido" maxlength="250" rows="2" required></textarea>
                            <button type="submit" class="boton-enviar" title="Enviar"><i class="fa-solid fa-paper-plane"></i></button>
                        </form>
                    </details>
                </li>
            <?php } ?>
        </ul>

        <a href="chat.php" class="boton boton-primario widget-boton-completo">
            <i class="fa-solid fa-comments"></i> Abrir el chat completo
        </a>
    </details>
</aside>
<?php
}
?>