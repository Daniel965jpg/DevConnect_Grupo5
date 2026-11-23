<?php
// VISTA: FORO
// Página principal. Es pública: se puede ver sin sesión.
// De momento solo carga la cabecera, el modal de login/registro y muestra los avisos de sesión.

session_start();

// La conexión se carga aquí porque la cabecera la necesita para sacar los datos del usuario
require_once '../conexion/conexion.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DevConnect - Foro</title>
    <link rel="stylesheet" href="../styles/styles.css">
</head>
<body>
    <?php require_once 'componentes/header.php'; ?>

    <?php
    // El modal solo hace falta si no hay nadie logueado
    if (!isset($_SESSION['usuario'])) {
        require_once 'componentes/modal_login.php';
    }
    ?>

    <main>
        <?php
        // Avisos de una sola vez: se muestran y se borran para que no salgan al recargar
        if (isset($_SESSION['error'])) {
            echo "<div class='mensaje-aviso mensaje-aviso-error'>" . $_SESSION['error'] . "</div>";
            unset($_SESSION['error']);
        }
        if (isset($_SESSION['exito'])) {
            echo "<div class='mensaje-aviso mensaje-aviso-exito'>" . $_SESSION['exito'] . "</div>";
            unset($_SESSION['exito']);
        }
        ?>

        <h1>Foro DevConnect</h1>
        <p>Aquí aparecerán las preguntas de la comunidad.</p>
    </main>
</body>
</html>
