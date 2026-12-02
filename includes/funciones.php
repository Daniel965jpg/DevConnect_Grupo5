<?php
// Funciones de saneamiento y validación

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

// Devuelve la ruta de la foto de perfil para el src de la imagen
function rutaFoto($foto) {
    if ($foto == 'default.jpg') {
        $ruta = '../img/default.jpg';
    } else {
        $ruta = '../uploads/' . htmlspecialchars($foto);
    }
    return $ruta;
}

// Devuelve true si el archivo es una imagen (por su extensión)
function esImagen($nombre) {
    $array_fichero = explode('.', $nombre);
    $extension = strtolower(end($array_fichero));
    if (in_array($extension, array('jpg', 'jpeg', 'png', 'gif', 'webp'))) {
        $es_imagen = true;
    } else {
        $es_imagen = false;
    }
    return $es_imagen;
}

// Sube un fichero a la carpeta destino; devuelve ok, nombre nuevo y error
function subirArchivo($archivo, $extensionesPermitidas, $tamanoMax, $carpetaDestino) {
    $resultado = array('ok' => false, 'nombre' => '', 'error' => '');

    // Errores de subida de PHP
    if ($archivo['error'] !== UPLOAD_ERR_OK) {
        switch ($archivo['error']) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                $resultado['error'] = 'El fichero excede el tamaño máximo permitido.';
                break;
            case UPLOAD_ERR_PARTIAL:
                $resultado['error'] = 'El fichero no se subió completamente.';
                break;
            case UPLOAD_ERR_NO_FILE:
                $resultado['error'] = 'No se seleccionó ningún fichero.';
                break;
            case UPLOAD_ERR_NO_TMP_DIR:
                $resultado['error'] = 'Falta la carpeta temporal del servidor.';
                break;
            case UPLOAD_ERR_CANT_WRITE:
                $resultado['error'] = 'No se pudo guardar el fichero en el disco.';
                break;
            default:
                $resultado['error'] = 'Error al subir el fichero.';
                break;
        }
        return $resultado;
    }

    // Tamaño (el MAX_FILE_SIZE del formulario se puede saltar)
    if ($archivo['size'] > $tamanoMax) {
        $resultado['error'] = 'El fichero excede el tamaño máximo permitido.';
        return $resultado;
    }

    // Extensión: lo que va después del último punto
    $array_fichero = explode('.', $archivo['name']);
    $extension = strtolower(end($array_fichero));

    if (!in_array($extension, $extensionesPermitidas)) {
        $resultado['error'] = 'Tipo de archivo no permitido.';
        return $resultado;
    }

    // Nombre único para que no se pisen
    $nombre_nuevo = uniqid() . '.' . $extension;

    // Mover a la carpeta definitiva
    if (move_uploaded_file($archivo['tmp_name'], $carpetaDestino . $nombre_nuevo)) {
        $resultado['ok'] = true;
        $resultado['nombre'] = $nombre_nuevo;
    } else {
        $resultado['error'] = 'Error al mover el fichero al servidor.';
    }

    return $resultado;
}

// Borra un fichero si existe; devuelve true si lo ha borrado y false si no existía
function eliminarArchivo($ruta) {
    if (file_exists($ruta)) {
        unlink($ruta);
        $borrado = true;
    } else {
        $borrado = false;
    }
    return $borrado;
}

?>
