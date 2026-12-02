<?php
// Panel derecho del chat: la conversación abierta
?>
        <!-- Panel derecho -->
        <section class="chat-panel">
            <?php
            // Avisos de una sola vez (errores al enviar, solicitudes aceptadas...)
            if (isset($_SESSION['error'])) {
                echo "<div class='aviso aviso-error aviso-chat'>" . $_SESSION['error'] . "</div>";
                unset($_SESSION['error']);
            }
            if (isset($_SESSION['exito'])) {
                echo "<div class='aviso aviso-exito aviso-chat'>" . $_SESSION['exito'] . "</div>";
                unset($_SESSION['exito']);
            }
            ?>

            <?php if (!$amigo) { ?>
                <!-- Pantalla de bienvenida: no hay ninguna conversación abierta -->
                <div class="chat-bienvenida">
                    <img src="../img/logo_hexora_recorte.jpg" alt="Hexora" class="logo-bienvenida" width="254" height="80">
                    <h2>Chat de Hexora</h2>
                    <p>Elige una conversación de la izquierda o busca a alguien para enviarle una solicitud de amistad.</p>
                </div>
            <?php } else { ?>
                <!-- Cabecera de la conversación -->
                <header class="chat-panel-cabecera">
                    <a href="perfil.php?id=<?php echo $amigo['id_usuario']; ?>" class="chat-contacto">
                        <img src="<?php echo rutaFoto($amigo['foto_perfil']); ?>" alt="Foto de <?php echo $amigo['username']; ?>" class="foto-usuario" width="42" height="42">
                        <div>
                            <strong><?php echo $amigo['username']; ?></strong>
                            <small><?php echo $amigo['nom_real']; ?></small>
                        </div>
                    </a>
                    <a href="chat.php" class="boton-icono" title="Cerrar conversación"><i class="fa-solid fa-xmark"></i></a>
                </header>

                <!-- Mensajes. El id="chat-mensajes" lo usa chat.js para bajar al último mensaje -->
                <div class="chat-mensajes" id="chat-mensajes">
                    <?php if (count($mensajes) == 0) { ?>
                        <p class="texto-vacio chat-sin-mensajes">Aún no hay mensajes. ¡Escribe el primero!</p>
                    <?php } ?>

                    <?php foreach ($mensajes as $mensaje) { ?>
                        <?php
                        // Los míos van a la derecha y los suyos a la izquierda; lo decide la clase CSS
                        if ($mensaje['id_emisor'] == $mi_id) {
                            $clase = 'burbuja burbuja-mia';
                        } else {
                            $clase = 'burbuja burbuja-otro';
                        }
                        ?>
                        <div class="<?php echo $clase; ?>">
                            <?php if ($mensaje['eliminado'] == 1) { ?>
                                <!-- Borrado lógico: el mensaje sigue en la BD pero no se enseña su contenido -->
                                <p class="burbuja-eliminada"><i class="fa-solid fa-ban"></i> Mensaje eliminado</p>
                            <?php } else { ?>
                                <?php if (count($mensaje['adjuntos']) > 0) { ?>
                                    <ul class="burbuja-adjuntos">
                                        <?php foreach ($mensaje['adjuntos'] as $adjunto) { ?>
                                            <li>
                                                <a href="../uploads/<?php echo htmlspecialchars($adjunto['ruta_archivo']); ?>" target="_blank" rel="noopener noreferrer">
                                                    <!-- Si es una imagen se ve la miniatura; si no, el nombre del archivo -->
                                                    <?php if (esImagen($adjunto['ruta_archivo'])) { ?>
                                                        <img src="../uploads/<?php echo htmlspecialchars($adjunto['ruta_archivo']); ?>" alt="<?php echo htmlspecialchars($adjunto['nombre_original']); ?>" width="220">
                                                    <?php } else { ?>
                                                        <i class="fa-solid fa-file-arrow-down"></i> <?php echo htmlspecialchars($adjunto['nombre_original']); ?>
                                                    <?php } ?>
                                                </a>
                                            </li>
                                        <?php } ?>
                                    </ul>
                                <?php } ?>

                                <?php if (!empty($mensaje['contenido'])) { ?>
                                    <!-- Ya está escapado con limpiarDato(); nl2br solo convierte los saltos de línea -->
                                    <p><?php echo nl2br($mensaje['contenido']); ?></p>
                                <?php } ?>
                            <?php } ?>

                            <!-- Pie de la burbuja: hora, like y eliminar -->
                            <div class="burbuja-pie">
                                <?php if ($mensaje['eliminado'] == 0) { ?>
                                    <?php
                                    // Corazón relleno si ya le he dado like, contorno si no
                                    if ($mensaje['mi_like'] > 0) {
                                        $clase_like = 'btn-like liked';
                                        $icono_like = 'fa-solid fa-heart';
                                        $titulo_like = 'Quitar like';
                                    } else {
                                        $clase_like = 'btn-like';
                                        $icono_like = 'fa-regular fa-heart';
                                        $titulo_like = 'Me gusta';
                                    }
                                    ?>
                                    <form action="../procs/like_gestion.php" method="POST" class="form-like">
                                        <input type="hidden" name="tipo" value="mensaje">
                                        <input type="hidden" name="id" value="<?php echo $mensaje['id_mensaje']; ?>">
                                        <button type="submit" class="<?php echo $clase_like; ?>" title="<?php echo $titulo_like; ?>">
                                            <i class="<?php echo $icono_like; ?>"></i>
                                            <!-- En el chat el número solo sale si hay algún like -->
                                            <?php if ($mensaje['total_likes'] > 0) { ?>
                                                <span class="like-contador"><?php echo $mensaje['total_likes']; ?></span>
                                            <?php } ?>
                                        </button>
                                    </form>

                                    <?php if ($mensaje['id_emisor'] == $mi_id) { ?>
                                        <!-- Solo se pueden borrar los mensajes propios -->
                                        <form action="../procs/mensaje_eliminar.php" method="POST">
                                            <input type="hidden" name="id_mensaje" value="<?php echo $mensaje['id_mensaje']; ?>">
                                            <input type="hidden" name="id_receptor" value="<?php echo $amigo['id_usuario']; ?>">
                                            <button type="submit" class="boton-borrar-mensaje" title="Eliminar mensaje">
                                                <i class="fa-regular fa-trash-can"></i>
                                            </button>
                                        </form>
                                    <?php } ?>
                                <?php } ?>
                                <time><?php echo date('d/m H:i', strtotime($mensaje['fecha_envio'])); ?></time>
                            </div>
                        </div>
                    <?php } ?>

                    <!-- Ancla para que al redirigir con chat.php?usuario=X#fin la página baje al último mensaje -->
                    <div id="fin"></div>
                </div>

                <!-- Barra para escribir. El texto puede ir vacío si se manda solo un archivo (contenido admite NULL en la BD) -->
                <form action="../procs/chat_enviar.php" method="POST" enctype="multipart/form-data" class="chat-escribir">
                    <!-- El id="id-receptor" lo usa chat.js para saber a qué chat volver al recargar -->
                    <input type="hidden" id="id-receptor" name="id_receptor" value="<?php echo $amigo['id_usuario']; ?>">
                    <input type="hidden" name="MAX_FILE_SIZE" value="2097152">

                    <!-- El clip es el label del input de archivos; chat.js escribe en el span cuántos hay elegidos -->
                    <label for="archivos" id="boton-adjuntar" class="boton-adjuntar" title="Adjuntar archivos">
                        <i class="fa-solid fa-paperclip"></i>
                        <span id="contador-archivos" class="badge-archivos"></span>
                    </label>
                    <input type="file" id="archivos" name="archivos[]" multiple class="input-archivos">

                    <textarea id="contenido" name="contenido" maxlength="250" rows="1" placeholder="Escribe un mensaje"></textarea>

                    <button type="submit" class="boton-enviar" title="Enviar">
                        <i class="fa-solid fa-paper-plane"></i>
                    </button>
                </form>
            <?php } ?>
        </section>