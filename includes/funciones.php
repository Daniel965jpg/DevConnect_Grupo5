<?php
// FUNCIONES DE SANEAMIENTO Y VALIDACIÓN
// Aquí solo van funciones "puras": no usan la conexión, ni $_POST, ni redirigen.

// Quita espacios sobrantes y convierte los caracteres especiales en entidades HTML (evita XSS)
function limpiarDato($dato) {
    $dato = trim($dato);
    $dato = htmlspecialchars($dato);
    return $dato;
}

// Devuelve true si alguno de los dos campos del login está vacío
function loginCamposVacios($correo, $contrasena) {
    if (empty($correo) || empty($contrasena)) {
        $error = true;
    } else {
        $error = false;
    }
    return $error;
}

// Devuelve true si falta algún campo del formulario de registro
function registroCamposVacios($username, $nom_real, $correo, $contrasena, $contrasena2) {
    if (empty($username) || empty($nom_real) || empty($correo) || empty($contrasena) || empty($contrasena2)) {
        $error = true;
    } else {
        $error = false;
    }
    return $error;
}

// Devuelve true si el nombre de usuario tiene algo que no sean letras, números o guion bajo
function usernameNoValido($username) {
    if (!preg_match('/^[a-zA-Z0-9_]*$/', $username)) {
        $error = true;
    } else {
        $error = false;
    }
    return $error;
}

// Devuelve true si el correo no tiene un formato válido
function correoNoValido($correo) {
    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = true;
    } else {
        $error = false;
    }
    return $error;
}
?>
