<?php
// Avisos de una sola vez guardados en $_SESSION['error'] y $_SESSION['exito']

if (isset($_SESSION['error'])) {
    echo "<div class='aviso aviso-error'>" . $_SESSION['error'] . "</div>";
    unset($_SESSION['error']);
}
if (isset($_SESSION['exito'])) {
    echo "<div class='aviso aviso-exito'>" . $_SESSION['exito'] . "</div>";
    unset($_SESSION['exito']);
}
?>