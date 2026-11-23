<?php
// CONEXIÓN A LA BASE DE DATOS
// Se incluye con require_once en todas las vistas y procesos que necesiten consultar la BD.

$host = 'localhost';
$dbname = 'db_devconnect';
$username = 'root';
$password = '';

try {
    // utf8mb4 para que se guarden bien las tildes, eñes y emojis
    $conexion = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    // Con ERRMODE_EXCEPTION cualquier fallo de SQL lanza una excepción que capturamos con try/catch
    $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo 'Error de conexión: ' . $e->getMessage();
    die();
}
?>
