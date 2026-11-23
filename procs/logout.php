<?php
// PROCESO: CERRAR SESIÓN
// Se llama desde el enlace "Cerrar sesión" de la cabecera.

session_start();
session_unset();    // borra las variables de sesión
session_destroy();  // destruye la sesión

// Abrimos una sesión nueva y vacía solo para poder mostrar el aviso en el foro
session_start();
$_SESSION['exito'] = 'Has cerrado sesión.';

// Evita que con el botón "atrás" se vea la página cacheada con la sesión abierta
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

header('Location: ../vistas/foro.php');
exit();
?>
