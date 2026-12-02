<?php
// La web es privada: lo primero que se ve es el login (si ya hay sesión, login.php manda al foro)
header('Location: vistas/login.php');
exit();
