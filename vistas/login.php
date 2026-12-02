<?php
// Pantalla de inicio de sesión

session_start();

// Si ya ha iniciado sesión no tiene sentido enseñarle el login: directo al foro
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
    <title>Hexora - Iniciar sesión</title>
    <link rel="icon" type="image/png" href="../img/favicon_hexora.png?v=2">
    <!-- FontAwesome por CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../styles/styles.css">
</head>
<body class="pagina-acceso">
    <main class="tarjeta-acceso">
        <img src="../img/logo_hexora_recorte.jpg" alt="Hexora" class="logo-acceso">

        <h1>Iniciar sesión</h1>
        <p class="texto-acceso">Entra para preguntar, responder y chatear con otros desarrolladores.</p>

        <?php require_once 'componentes/avisos.php'; ?>

        <form action="../procs/login.php" method="POST" class="formulario">
            <label for="login-correo">Correo</label>
            <input type="email" id="login-correo" name="correo" maxlength="150" required>

            <label for="login-contrasena">Contraseña</label>
            <input type="password" id="login-contrasena" name="contrasena" required>

            <button type="submit" class="boton boton-primario">Entrar</button>
        </form>

        <p class="texto-acceso">¿No tienes cuenta? <a href="registro.php">Regístrate</a></p>
    </main>

</body>
</html>
