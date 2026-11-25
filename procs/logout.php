<?php
session_start();    // iniciamos la sesión
session_unset();    // borra las variables de sesión
session_destroy();  // destruye la sesión
header('Location: ../vistas/foro.php');
exit();
?>
