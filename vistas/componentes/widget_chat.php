<?php
// COMPONENTE: WIDGET DE CHAT
// Ventanita plegable con mis amigos, el último mensaje de cada conversación y un envío rápido.
// Sin JavaScript: <details>/<summary> hace que se abra y se cierre con un clic.
// Se incluye desde las vistas DESPUÉS de session_start() y del require de la conexión
// (igual que header.php). Las variables llevan el sufijo _widget para no pisar las de la vista.
// El envío rápido va a ../procs/chat_enviar.php (id_receptor y contenido), que vuelve a chat.php?usuario=X#fin.

if (isset($_SESSION['usuario'])) {
    $id_widget = $_SESSION['usuario'];

    try {
        // 1. Mis amigos (amistad aceptada en cualquiera de los dos sentidos)
        $sql_widget = "SELECT id_usuario, username FROM usuarios
                       WHERE id_usuario IN (SELECT id_destinatario FROM amistades WHERE id_solicitante = :yo1 AND estado = 'aceptada')
                          OR id_usuario IN (SELECT id_solicitante FROM amistades WHERE id_destinatario = :yo2 AND estado = 'aceptada')
                       ORDER BY username";
        $stmt_widget = $conexion->prepare($sql_widget);
        $stmt_widget->bindParam(':yo1', $id_widget);
        $stmt_widget->bindParam(':yo2', $id_widget);
        $stmt_widget->execute();
        $amigos_widget = $stmt_widget->fetchAll(PDO::FETCH_ASSOC);

        // 2. Para cada amigo: último mensaje y cuántos suyos tengo sin leer.
        //    Las dos consultas se preparan una vez fuera del foreach y se ejecutan dentro.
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
?>
<aside class="widget-chat">
    <details>
        <summary>Chat (<?php echo count($amigos_widget); ?> amigos)</summary>

        <?php if (count($amigos_widget) == 0) { ?>
            <p>Aún no tienes amigos. Búscalos en <a href="usuarios.php">Usuarios</a>.</p>
        <?php } ?>

        <ul>
            <?php foreach ($amigos_widget as $amigo_widget) { ?>
                <?php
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
                    <a href="../procs/chat_leer.php?usuario=<?php echo $amigo_widget['id_usuario']; ?>">
                        <strong><?php echo $amigo_widget['username']; ?></strong>
                    </a>
                    <?php if ($amigo_widget['no_leidos'] > 0) { ?>
                        <span>(<?php echo $amigo_widget['no_leidos']; ?> sin leer)</span>
                    <?php } ?>
                    <p><?php echo $previa_widget; ?></p>

                    <?php // Envío rápido: otro details dentro para que el formulario solo se vea si se pide ?>
                    <details>
                        <summary>Responder</summary>
                        <form action="../procs/chat_enviar.php" method="POST">
                            <input type="hidden" name="id_receptor" value="<?php echo $amigo_widget['id_usuario']; ?>">
                            <textarea name="contenido" maxlength="250" rows="2" required></textarea>
                            <button type="submit">Enviar</button>
                        </form>
                    </details>
                </li>
            <?php } ?>
        </ul>

        <a href="chat.php">Abrir el chat completo</a>
    </details>
</aside>
<?php
}
?>
