<?php
// Columna izquierda del chat: buscador, chats y solicitudes
?>
        <!-- Columna izquierda -->
        <aside class="chat-lateral">
            <!-- Cabecera: mi foto y mi nombre (los datos ya los ha cargado header.php) -->
            <header class="chat-lateral-cabecera">
                <a href="perfil.php" class="chat-yo">
                    <img src="<?php echo $foto_header; ?>" alt="Mi foto" class="foto-usuario" width="40" height="40">
                    <strong><?php echo $usuario_header['username']; ?></strong>
                </a>
            </header>

            <!-- Buscador de usuarios por GET -->
            <form action="chat.php" method="GET" class="chat-buscador">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" name="buscar" placeholder="Buscar usuarios..." value="<?php echo $buscar; ?>">
                <?php if (!empty($buscar)) { ?>
                    <a href="chat.php" title="Quitar búsqueda"><i class="fa-solid fa-xmark"></i></a>
                <?php } ?>
            </form>

            <!-- Pestañas: cambian el valor de ?vista= en la URL -->
            <nav class="chat-pestanas">
                <a href="chat.php?vista=chats<?php echo $extra_url; ?>" class="<?php if ($vista == 'chats') { echo 'activa'; } ?>">
                    <i class="fa-solid fa-comments"></i> Chats
                </a>
                <a href="chat.php?vista=solicitudes<?php echo $extra_url; ?>" class="<?php if ($vista == 'solicitudes') { echo 'activa'; } ?>">
                    <i class="fa-solid fa-user-plus"></i> Solicitudes
                </a>
            </nav>

            <div class="chat-lista">
                <?php if (!empty($buscar)) { ?>
                    <!-- Resultados del buscador -->
                    <p class="chat-lista-titulo">Resultados para "<?php echo $buscar; ?>"</p>
                    <?php if (count($resultados) == 0) { ?>
                        <p class="texto-vacio">No se ha encontrado ningún usuario.</p>
                    <?php } ?>

                    <?php foreach ($resultados as $resultado) { ?>
                        <?php $relacion = $resultado['amistad']; ?>
                        <div class="chat-elemento">
                            <img src="<?php echo rutaFoto($resultado['foto_perfil']); ?>" alt="Foto de <?php echo $resultado['username']; ?>" class="foto-usuario" width="44" height="44">
                            <div class="chat-elemento-texto">
                                <a href="perfil.php?id=<?php echo $resultado['id_usuario']; ?>"><strong><?php echo $resultado['username']; ?></strong></a>
                                <span><?php echo $resultado['nom_real']; ?></span>
                            </div>

                            <?php if (!$relacion) { ?>
                                <!-- Sin relación: se puede enviar solicitud -->
                                <form action="../procs/amistad_gestion.php" method="POST">
                                    <input type="hidden" name="id_usuario" value="<?php echo $resultado['id_usuario']; ?>">
                                    <input type="hidden" name="origen" value="chat">
                                    <button type="submit" name="accion" value="enviar" class="boton-icono" title="Enviar solicitud">
                                        <i class="fa-solid fa-user-plus"></i>
                                    </button>
                                </form>
                            <?php } elseif ($relacion['estado'] == 'aceptada') { ?>
                                <a href="../procs/chat_leer.php?usuario=<?php echo $resultado['id_usuario']; ?>" class="boton-icono" title="Abrir chat">
                                    <i class="fa-solid fa-comment"></i>
                                </a>
                            <?php } elseif ($relacion['estado'] == 'pendiente') { ?>
                                <span class="etiqueta-pendiente">Pendiente</span>
                            <?php } else { ?>
                                <span class="etiqueta-pendiente">Bloqueado</span>
                            <?php } ?>
                        </div>
                    <?php } ?>

                <?php } elseif ($vista == 'chats') { ?>
                    <!-- Pestaña chats -->
                    <?php if (count($amigos) == 0) { ?>
                        <p class="texto-vacio">Aún no tienes chats. Busca usuarios arriba y envíales una solicitud.</p>
                    <?php } ?>

                    <?php foreach ($amigos as $fila_amigo) { ?>
                        <?php
                        // Vista previa del último mensaje
                        $ultimo = $fila_amigo['ultimo'];
                        $hora_ultimo = '';
                        if (!$ultimo) {
                            $previa = 'Sin mensajes todavía';
                        } elseif ($ultimo['eliminado'] == 1) {
                            $previa = 'Mensaje eliminado';
                        } elseif (empty($ultimo['contenido'])) {
                            // contenido NULL = mensaje que solo lleva archivos
                            $previa = 'Archivo adjunto';
                        } else {
                            // Ya está escapado con limpiarDato() al guardarlo
                            $previa = $ultimo['contenido'];
                        }
                        if ($ultimo) {
                            $hora_ultimo = date('H:i', strtotime($ultimo['fecha_envio']));
                            if ($ultimo['id_emisor'] == $mi_id) {
                                $previa = 'Tú: ' . $previa;
                            }
                        }

                        // El chat abierto se marca con una clase para resaltarlo
                        $clase_elemento = 'chat-elemento';
                        if ($amigo && $amigo['id_usuario'] == $fila_amigo['id_usuario']) {
                            $clase_elemento = 'chat-elemento chat-elemento-activo';
                        }
                        ?>
                        <!-- Pasa por chat_leer.php, que marca como leídos sus mensajes y vuelve aquí -->
                        <a href="../procs/chat_leer.php?usuario=<?php echo $fila_amigo['id_usuario']; ?>" class="<?php echo $clase_elemento; ?>">
                            <img src="<?php echo rutaFoto($fila_amigo['foto_perfil']); ?>" alt="Foto de <?php echo $fila_amigo['username']; ?>" class="foto-usuario" width="44" height="44">
                            <div class="chat-elemento-texto">
                                <div class="chat-elemento-fila">
                                    <strong><?php echo $fila_amigo['username']; ?></strong>
                                    <small><?php echo $hora_ultimo; ?></small>
                                </div>
                                <div class="chat-elemento-fila">
                                    <span><?php echo $previa; ?></span>
                                    <?php if ($fila_amigo['no_leidos'] > 0) { ?>
                                        <span class="contador-no-leidos" title="Mensajes sin leer"><?php echo $fila_amigo['no_leidos']; ?></span>
                                    <?php } ?>
                                </div>
                            </div>
                        </a>
                    <?php } ?>

                <?php } else { ?>
                    <!-- Pestaña solicitudes -->
                    <p class="chat-lista-titulo">Recibidas</p>
                    <?php if (count($recibidas) == 0) { ?>
                        <p class="texto-vacio">No tienes solicitudes pendientes.</p>
                    <?php } ?>

                    <?php foreach ($recibidas as $solicitud) { ?>
                        <div class="chat-elemento">
                            <img src="<?php echo rutaFoto($solicitud['foto_perfil']); ?>" alt="Foto de <?php echo $solicitud['username']; ?>" class="foto-usuario" width="44" height="44">
                            <div class="chat-elemento-texto">
                                <a href="perfil.php?id=<?php echo $solicitud['id_usuario']; ?>"><strong><?php echo $solicitud['username']; ?></strong></a>
                                <span>Quiere añadirte</span>
                            </div>
                            <!-- Los dos botones van en el mismo formulario; el valor de "accion" dice cuál se ha pulsado -->
                            <form action="../procs/amistad_gestion.php" method="POST" class="chat-elemento-botones">
                                <input type="hidden" name="id_usuario" value="<?php echo $solicitud['id_usuario']; ?>">
                                <input type="hidden" name="origen" value="chat">
                                <button type="submit" name="accion" value="aceptar" class="boton-icono boton-icono-ok" title="Aceptar">
                                    <i class="fa-solid fa-check"></i>
                                </button>
                                <button type="submit" name="accion" value="rechazar" class="boton-icono boton-icono-peligro" title="Rechazar">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </form>
                        </div>
                    <?php } ?>

                    <p class="chat-lista-titulo">Enviadas</p>
                    <?php if (count($enviadas) == 0) { ?>
                        <p class="texto-vacio">No tienes solicitudes enviadas sin contestar.</p>
                    <?php } ?>

                    <?php foreach ($enviadas as $solicitud) { ?>
                        <div class="chat-elemento">
                            <img src="<?php echo rutaFoto($solicitud['foto_perfil']); ?>" alt="Foto de <?php echo $solicitud['username']; ?>" class="foto-usuario" width="44" height="44">
                            <div class="chat-elemento-texto">
                                <a href="perfil.php?id=<?php echo $solicitud['id_usuario']; ?>"><strong><?php echo $solicitud['username']; ?></strong></a>
                                <span>Esperando respuesta</span>
                            </div>
                            <!-- Cancelar = eliminar la fila de amistades -->
                            <form action="../procs/amistad_gestion.php" method="POST">
                                <input type="hidden" name="id_usuario" value="<?php echo $solicitud['id_usuario']; ?>">
                                <input type="hidden" name="origen" value="chat">
                                <button type="submit" name="accion" value="eliminar" class="boton-icono boton-icono-peligro" title="Cancelar solicitud">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </form>
                        </div>
                    <?php } ?>
                <?php } ?>
            </div>
        </aside>