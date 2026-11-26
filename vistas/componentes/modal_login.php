<!-- COMPONENTE: MODALES DE LOGIN Y REGISTRO -->
<!-- Son dos popover distintos. El navegador los abre y los cierra solo (botón del header, tecla Esc o clic fuera), sin JavaScript. -->

<!-- Pantalla 1: iniciar sesión -->
<div id="modal-login" popover>
    <div class="grupo-botones grupo-botones-modal">
        <button type="button" class="boton boton-secundario boton-cerrar-modal" popovertarget="modal-login" popovertargetaction="hide">Cerrar</button>
    </div>

    <h2>Iniciar sesión</h2>
    <form action="../procs/login.php" method="POST">
        <label for="login-correo">Correo</label>
        <input type="email" id="login-correo" name="correo" maxlength="150" required>

        <label for="login-contrasena">Contraseña</label>
        <input type="password" id="login-contrasena" name="contrasena" required>

        <div class="grupo-botones">
            <button type="submit" class="boton boton-primario">Entrar</button>
            <!-- Abre el modal de registro; el de login queda debajo, tapado por CSS -->
            <button type="button" class="boton boton-secundario" popovertarget="modal-registro" popovertargetaction="show">¿No tienes cuenta? Regístrate</button>
        </div>
    </form>
</div>

<!-- Pantalla 2: crear cuenta -->
<div id="modal-registro" popover>
    <div class="grupo-botones grupo-botones-modal">
        <!-- Se cierra el de login (el de debajo) y con él se cierran los dos -->
        <button type="button" class="boton boton-secundario boton-cerrar-modal" popovertarget="modal-login" popovertargetaction="hide">Cerrar</button>
    </div>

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

        <div class="grupo-botones">
            <button type="submit" class="boton boton-primario">Registrarme</button>
            <!-- Cierra este modal y deja a la vista el de login -->
            <button type="button" class="boton boton-secundario" popovertarget="modal-registro" popovertargetaction="hide">¿Ya tienes cuenta? Inicia sesión</button>
        </div>
    </form>
</div>
