DROP DATABASE IF EXISTS db_devconnect;
CREATE DATABASE db_devconnect CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_devconnect;

-- 1. Usuarios (Login, registro y perfil)
CREATE TABLE usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(30) UNIQUE NOT NULL,
    nom_real VARCHAR(100) NOT NULL,
    correo VARCHAR(150) UNIQUE NOT NULL,
    contrasena VARCHAR(255) NOT NULL,
    foto_perfil VARCHAR(255) DEFAULT 'default.jpg'
) ENGINE=InnoDB;

-- 2. Categorías para filtros sumativos (Backend, Frontend, BBDD...)
CREATE TABLE categorias (
    id_categoria INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) UNIQUE NOT NULL
) ENGINE=InnoDB;

-- 3. Preguntas del foro (el estado "resuelta" se saca de respuestas.es_solucion)
CREATE TABLE preguntas (
    id_pregunta INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    id_categoria INT NOT NULL,
    titulo VARCHAR(150) NOT NULL,
    descripcion TEXT NOT NULL,
    fecha_publicacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario),
    FOREIGN KEY (id_categoria) REFERENCES categorias (id_categoria)
) ENGINE=InnoDB;

-- 4. Respuestas a preguntas (máximo 500 caracteres)
CREATE TABLE respuestas (
    id_respuesta INT AUTO_INCREMENT PRIMARY KEY,
    id_pregunta INT NOT NULL,
    id_usuario INT NOT NULL,
    contenido VARCHAR(500) NOT NULL,
    es_solucion TINYINT(1) NOT NULL DEFAULT 0,
    fecha_publicacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pregunta) REFERENCES preguntas (id_pregunta),
    FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario)
) ENGINE=InnoDB;

-- 5. Amistades 
CREATE TABLE amistades (
    id_amistad INT AUTO_INCREMENT PRIMARY KEY,
    id_solicitante INT NOT NULL,
    id_destinatario INT NOT NULL,
    estado ENUM('pendiente', 'aceptada', 'bloqueado') DEFAULT 'pendiente',
    FOREIGN KEY (id_solicitante) REFERENCES usuarios (id_usuario),
    FOREIGN KEY (id_destinatario) REFERENCES usuarios (id_usuario)
) ENGINE=InnoDB;

-- 6. Mensajes privados del chat (contenido NULL por si solo envían un archivo)
CREATE TABLE mensajes (
    id_mensaje INT AUTO_INCREMENT PRIMARY KEY,
    id_emisor INT NOT NULL,
    id_receptor INT NOT NULL,
    contenido VARCHAR(250) NULL,
    fecha_envio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    leido TINYINT(1) NOT NULL DEFAULT 0,
    eliminado TINYINT(1) NOT NULL DEFAULT 0,
    FOREIGN KEY (id_emisor) REFERENCES usuarios (id_usuario),
    FOREIGN KEY (id_receptor) REFERENCES usuarios (id_usuario)
) ENGINE=InnoDB;

-- 7. Adjuntos múltiples (para preguntas, respuestas y mensajes del chat)
CREATE TABLE adjuntos (
    id_adjunto INT AUTO_INCREMENT PRIMARY KEY,
    id_pregunta INT NULL,
    id_respuesta INT NULL,
    id_mensaje INT NULL,
    ruta_archivo VARCHAR(255) NOT NULL,
    nombre_original VARCHAR(255) NOT NULL,
    FOREIGN KEY (id_pregunta) REFERENCES preguntas (id_pregunta),
    FOREIGN KEY (id_respuesta) REFERENCES respuestas (id_respuesta),
    FOREIGN KEY (id_mensaje) REFERENCES mensajes (id_mensaje)
) ENGINE=InnoDB;

-- 8. Likes en preguntas (PK compuesta impide duplicados)
CREATE TABLE likes_preguntas (
    id_usuario INT NOT NULL,
    id_pregunta INT NOT NULL,
    PRIMARY KEY (id_usuario, id_pregunta),
    FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario),
    FOREIGN KEY (id_pregunta) REFERENCES preguntas (id_pregunta)
) ENGINE=InnoDB;

-- 9. Likes en respuestas (PK compuesta impide duplicados)
CREATE TABLE likes_respuestas (
    id_usuario INT NOT NULL,
    id_respuesta INT NOT NULL,
    PRIMARY KEY (id_usuario, id_respuesta),
    FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario),
    FOREIGN KEY (id_respuesta) REFERENCES respuestas (id_respuesta)
) ENGINE=InnoDB;

-- 10. Likes en mensajes del chat (PK compuesta impide duplicados)
CREATE TABLE likes_mensajes (
    id_usuario INT NOT NULL,
    id_mensaje INT NOT NULL,
    PRIMARY KEY (id_usuario, id_mensaje),
    FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario),
    FOREIGN KEY (id_mensaje) REFERENCES mensajes (id_mensaje)
) ENGINE=InnoDB;

-- Categorías base para arrancar el foro
INSERT INTO categorias (nombre) VALUES
('Backend'),
('Frontend'),
('Bases de Datos'),
('Git y DevOps'),
('General');

-- ============================================================
-- DATOS DE PRUEBA
-- Contraseñas de los usuarios (hash BCRYPT generado con password_hash):
--   ana_dev / Ana12345   luis_front / Luis12345
--   marta_sql / Marta12345   pablo_ops / Pablo12345
-- Los textos van sin caracteres especiales (& < > " ') porque la app los guarda ya escapados con limpiarDato().
-- ============================================================

-- Usuarios (ids 1 a 4)
INSERT INTO usuarios (username, nom_real, correo, contrasena) VALUES
('ana_dev', 'Ana García López', 'ana@devconnect.test', '$2y$12$rtbnh9KqxM0c9rj7Taaa2epIOKlD.2VRI4EYr/4X1ZdAR98P8TGYy'),
('luis_front', 'Luis Martínez Ruiz', 'luis@devconnect.test', '$2y$12$rnf5wL59pGdUfZToXfJFfO3hHudgOx4Exj.VwszGEVc8rTlMiHXUC'),
('marta_sql', 'Marta Sánchez Gil', 'marta@devconnect.test', '$2y$12$NHYLbPY2ZStHsBwIrkuV.u2MU.qfvycWm6fbZlsE7D6x7UsyrVj.i'),
('pablo_ops', 'Pablo Fernández Díaz', 'pablo@devconnect.test', '$2y$12$m2dkPSlAlUtFT0.qaczhReTGHrZynlN8QOcDwOSdEe3hLa3ZFdVke');

-- Preguntas (categorías: 1 Backend, 2 Frontend, 3 Bases de Datos, 4 Git y DevOps, 5 General)
INSERT INTO preguntas (id_usuario, id_categoria, titulo, descripcion, fecha_publicacion) VALUES
(1, 1, 'Como evitar la inyeccion SQL en PHP', 'Estoy haciendo un login con PDO y no tengo claro si concatenar el correo en la consulta es seguro. Que debo usar?', '2026-11-20 10:15:00'),
(2, 2, 'Centrar un div en vertical con CSS', 'He probado con margin auto pero no se centra en vertical. Cual es la forma mas sencilla de hacerlo?', '2026-11-21 16:40:00'),
(3, 3, 'Diferencia entre INNER JOIN y LEFT JOIN', 'No entiendo cuando me conviene usar LEFT JOIN en vez de INNER JOIN. Alguien me lo explica con un ejemplo?', '2026-11-22 09:05:00'),
(4, 4, 'Como deshacer el ultimo commit sin perder cambios', 'Hice un commit en la rama equivocada. Quiero deshacerlo pero conservar los archivos modificados.', '2026-11-23 18:30:00');

-- Respuestas (una solución por pregunta resuelta; la pregunta 4 se queda sin resolver)
INSERT INTO respuestas (id_pregunta, id_usuario, contenido, es_solucion, fecha_publicacion) VALUES
(1, 3, 'Usa siempre consultas preparadas con prepare() y execute(). Los datos del usuario van en marcadores y nunca dentro del texto SQL.', 1, '2026-11-20 11:00:00'),
(1, 2, 'Ademas valida el formato del correo con filter_var antes de hacer la consulta.', 0, '2026-11-20 12:20:00'),
(2, 1, 'Con flexbox: pon display flex y align-items center en el contenedor, y dale una altura.', 1, '2026-11-21 17:10:00'),
(2, 4, 'Tambien puedes usar display grid con place-items center.', 0, '2026-11-21 18:00:00'),
(3, 1, 'INNER JOIN solo devuelve filas con coincidencia en ambas tablas. LEFT JOIN devuelve todas las de la izquierda aunque no tengan pareja.', 1, '2026-11-22 10:30:00'),
(4, 3, 'Prueba con git reset --soft HEAD~1: deshace el commit pero deja los cambios preparados.', 0, '2026-11-23 19:00:00'),
(4, 1, 'Si ya lo has subido con push, mejor usa git revert para no reescribir la historia.', 0, '2026-11-23 19:45:00');

-- Amistades: ana y luis aceptada, ana y marta aceptada, pablo le envió solicitud a ana (pendiente)
INSERT INTO amistades (id_solicitante, id_destinatario, estado) VALUES
(1, 2, 'aceptada'),
(3, 1, 'aceptada'),
(4, 1, 'pendiente');

-- Mensajes de chat entre amigos (ana-luis y ana-marta)
INSERT INTO mensajes (id_emisor, id_receptor, contenido, fecha_envio, leido) VALUES
(1, 2, 'Hola Luis, viste mi pregunta sobre CSS?', '2026-11-24 09:00:00', 1),
(2, 1, 'Si, ya te he contestado. Prueba con flexbox.', '2026-11-24 09:05:00', 1),
(3, 1, 'Ana, me puedes pasar los apuntes de PDO cuando puedas?', '2026-11-24 10:30:00', 0);

-- Likes en preguntas, respuestas y mensajes
INSERT INTO likes_preguntas (id_usuario, id_pregunta) VALUES
(2, 1), (3, 1), (4, 1), (1, 3);

INSERT INTO likes_respuestas (id_usuario, id_respuesta) VALUES
(1, 1), (2, 1), (2, 3), (3, 5);

INSERT INTO likes_mensajes (id_usuario, id_mensaje) VALUES
(1, 2);
