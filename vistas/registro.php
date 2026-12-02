<?php
// Pantalla de registro

session_start();

// Con la sesión ya iniciada no hace falta registrarse otra vez
if (isset($_SESSION['usuario'])) {
    header('Location: foro.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hexora - Crear cuenta</title>
    <link rel="icon" type="image/png" href="../img/favicon_hexora.png?v=2">
    <!-- FontAwesome por CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../styles/styles.css">
</head>
<body class="pagina-acceso pagina-registro">
    <main class="tarjeta-acceso tarjeta-registro">
        <img src="../img/logo_hexora_recorte.jpg" alt="Hexora" class="logo-acceso">

        <h1>Crear cuenta</h1>
        <p class="texto-acceso">Regístrate gratis y únete a la comunidad.</p>

        <?php require_once 'componentes/avisos.php'; ?>

        <form action="../procs/registro.php" method="POST" class="formulario">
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

            <button type="submit" class="boton boton-primario">Registrarme</button>
        </form>

        <p class="texto-acceso">¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a></p>
    </main>

</body>
</html>
