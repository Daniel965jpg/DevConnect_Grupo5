<!-- COMPONENTE: MODAL DE LOGIN Y REGISTRO -->
<!-- Con el atributo popover el navegador se encarga de abrirlo y cerrarlo (botón del header, tecla Esc o clic fuera). -->
<div id="modal-login" popover>
    <button type="button" popovertarget="modal-login" popovertargetaction="hide">Cerrar</button>

    <section>
        <h2>Iniciar sesión</h2>
        <form action="../procs/login.php" method="POST">
            <label for="login-correo">Correo</label>
            <input type="email" id="login-correo" name="correo" maxlength="150" required>

            <label for="login-contrasena">Contraseña</label>
            <input type="password" id="login-contrasena" name="contrasena" required>

            <button type="submit">Entrar</button>
        </form>
    </section>

    <section>
        <h2>Crear cuenta</h2>
        <form action="../procs/registro.php" method="POST">
            <label for="registro-username">Nombre de usuario</label>
            <input type="text" id="registro-username" name="username" maxlength="30" required>

            <label for="registro-nombre">Nombre real</label>
            <input type="text" id="registro-nombre" name="nom_real" maxlength="100" required>

            <label for="registro-correo">Correo</label>
            <input type="email" id="registro-correo" name="correo" maxlength="150" required>

            <label for="registro-contrasena">Contraseña (mínimo 8 caracteres)</label>
            <input type="password" id="registro-contrasena" name="contrasena" minlength="8" required>

            <label for="registro-contrasena2">Repite la contraseña</label>
            <input type="password" id="registro-contrasena2" name="contrasena2" minlength="8" required>

            <button type="submit">Registrarme</button>
        </form>
    </section>
</div>
